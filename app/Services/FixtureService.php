<?php

/**
 * Service implementation for fixtures, results, events, and standings.
 *
 * @category Service
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Services;

use App\Contracts\Daos\FixtureDaoInterface;
use App\Contracts\Services\FixtureServiceInterface;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * SystemName : Football Planner System
 * ModuleName : Fixtures
 */
class FixtureService implements FixtureServiceInterface
{
    /**
     * Fixture DAO instance.
     *
     * @var FixtureDaoInterface
     */
    private FixtureDaoInterface $fixtureDao;

    /**
     * Create a new service instance.
     */
    public function __construct(FixtureDaoInterface $fixtureDao)
    {
        $this->fixtureDao = $fixtureDao;
    }

    /**
     * Get overview data including fixtures, matches, standings, and stats.
     *
     * @return array<string, mixed>
     */
    public function getOverview(?int $competitionId = null): array
    {
        $fixtures = $this->fixtureDao->listFixtures();
        $competitions = $this->fixtureDao->listCompetitionsWithTeams();
        $compMatches = $this->fixtureDao->listCompetitionMatches($competitionId);
        $players = $this->fixtureDao->listPlayersWithStats();

        $standingSource = $competitionId !== null ? $compMatches : $fixtures;

        return [
            'fixtures' => $fixtures,
            'competitions' => $competitions,
            'competitionMatches' => $compMatches,
            'standings' => $this->computeStandings($standingSource),
            'players' => $players,
        ];
    }

    /**
     * Get tournament standings, rules, podiums, and club table for /league.
     */
    public function getLeagueData(): array
    {
        $competitions = $this->fixtureDao->listCompetitionsWithTeams();
        $allMatches = $this->fixtureDao->listCompetitionMatches(null);
        $fixtures = $this->fixtureDao->listFixtures();

        $matchesByComp = [];
        $knockouts = [];
        foreach ($allMatches as $match) {
            $cid = (int) ($match['competition_id'] ?? 0);
            $matchesByComp[$cid][] = $match;
            $stage = strtolower((string) ($match['stage'] ?? 'group'));
            if ($stage !== 'group') {
                $knockouts[] = $match;
            }
        }

        $tournamentStandings = [];
        $podiums = [];

        foreach ($competitions as $comp) {
            $cid = (int) $comp['id'];
            $rules = $this->parseCompetitionRules(
                (string) ($comp['rules_json'] ?? '')
            );
            $compMatches = $matchesByComp[$cid] ?? [];
            $groupMatches = array_values(array_filter(
                $compMatches,
                function (array $m) {
                    return ($m['status'] ?? '') === 'completed'
                        && strtolower((string) ($m['stage'] ?? 'group')) === 'group';
                }
            ));
            $cardCounts = $this->fixtureDao->listCompetitionCardCounts($cid);

            $format = (string) ($comp['format'] ?? 'round_robin');
            $groupsMap = [];
            foreach ($comp['teams'] as $team) {
                $gName = $format === 'groups'
                    ? (trim((string) ($team['group_name'] ?? '')) ?: 'Group A')
                    : 'Standings';
                $groupsMap[$gName][] = $team['team_name'];
            }
            if ($groupsMap === [] && $groupMatches === []) {
                continue;
            }

            $groups = [];
            ksort($groupsMap);
            foreach ($groupsMap as $gName => $teamNames) {
                $rows = $this->computeGroupTable(
                    $teamNames,
                    $groupMatches,
                    $rules,
                    $cardCounts,
                    $format === 'groups' ? $gName : null
                );
                $groups[] = [
                    'group_name' => $gName,
                    'rows' => $rows,
                ];
            }

            $tournamentStandings[] = [
                'competition_id' => $cid,
                'competition_name' => $comp['name'],
                'season' => $comp['season'] ?? '',
                'format' => $format,
                'has_rules' => !empty($comp['rules_json']),
                'rules' => $rules,
                'groups' => $groups,
            ];

            $podium = $this->extractCompetitionPodium($compMatches);
            if ($podium !== null) {
                $podiums[$cid] = $podium;
            }
        }

        return [
            'tournamentStandings' => $tournamentStandings,
            'podiums' => $podiums,
            'clubStandings' => $this->computeStandings($fixtures),
            'knockouts' => $knockouts,
        ];
    }

    /**
     * Create an individual fixture or competition match.
     *
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function createMatch(array $payload): array
    {
        $matchType = $payload['match_type'] ?? 'fixture';

        if ($matchType === 'competition_match') {
            $homeId = (int) $payload['home_team_id'];
            $awayId = (int) $payload['away_team_id'];
            if ($homeId === $awayId) {
                throw new InvalidArgumentException(
                    'Home team and away team must be different.'
                );
            }

            $id = $this->fixtureDao->createCompetitionMatch([
                'competition_id' => (int) $payload['competition_id'],
                'group_name' => (string) ($payload['group_name'] ?? ''),
                'home_team_id' => $homeId,
                'away_team_id' => $awayId,
                'kickoff' => $payload['kickoff'],
                'venue' => (string) ($payload['venue'] ?? ''),
                'status' => 'scheduled',
            ]);

            return $this->fixtureDao->findCompetitionMatch($id) ?? [];
        }

        $home = trim((string) $payload['home_team']);
        $away = trim((string) $payload['away_team']);
        if (strcasecmp($home, $away) === 0) {
            throw new InvalidArgumentException(
                'Home team and away team must be different.'
            );
        }

        $id = $this->fixtureDao->createFixture([
            'home_team' => $home,
            'away_team' => $away,
            'kickoff' => $payload['kickoff'],
            'competition' => trim((string) ($payload['competition'] ?? 'League')),
            'scope' => $payload['scope'] ?? 'varsity',
            'venue' => trim((string) ($payload['venue'] ?? '')),
            'status' => 'scheduled',
        ]);

        return $this->fixtureDao->findFixture($id) ?? [];
    }

    /**
     * Generate randomized round-robin fixtures in batch.
     *
     * @param array<string, mixed> $payload
     * @return list<array<string, mixed>>
     */
    public function generateBatchSchedule(array $payload): array
    {
        $startDate = Carbon::parse($payload['start_date']);
        $intervalDays = max(1, (int) ($payload['interval_days'] ?? 3));
        $venue = trim((string) ($payload['venue'] ?? 'UCSH Main Pitch'));
        $competitionId = !empty($payload['competition_id'])
            ? (int) $payload['competition_id']
            : null;

        if ($competitionId !== null) {
            return $this->generateCompetitionBatch(
                $competitionId,
                $startDate,
                $intervalDays,
                $venue
            );
        }

        $rawTeams = $payload['teams'] ?? [];
        $teams = array_values(array_unique(array_filter(array_map(
            'trim',
            $rawTeams
        ))));

        if (count($teams) < 2) {
            throw new InvalidArgumentException(
                'Provide at least 2 distinct teams for batch scheduling.'
            );
        }

        shuffle($teams);
        $pairings = $this->buildPairings($teams);
        shuffle($pairings);

        $competitionName = trim(
            (string) ($payload['competition'] ?? 'UCSH League')
        );
        $scope = $payload['scope'] ?? 'varsity';

        return DB::transaction(function () use (
            $pairings,
            $startDate,
            $intervalDays,
            $venue,
            $competitionName,
            $scope
        ) {
            $created = [];
            foreach ($pairings as $index => [$home, $away]) {
                $kickoff = $startDate->copy()
                    ->addDays($index * $intervalDays)
                    ->format('Y-m-d H:i:s');

                $id = $this->fixtureDao->createFixture([
                    'home_team' => $home,
                    'away_team' => $away,
                    'kickoff' => $kickoff,
                    'competition' => $competitionName,
                    'scope' => $scope,
                    'venue' => $venue,
                    'status' => 'scheduled',
                ]);
                $created[] = $this->fixtureDao->findFixture($id) ?? [];
            }

            return $created;
        });
    }

    /**
     * Update match score and status, updating player appearances if needed.
     *
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function updateResult(
        string $matchType,
        int $matchId,
        array $payload
    ): array {
        $existing = $matchType === 'competition_match'
            ? $this->fixtureDao->findCompetitionMatch($matchId)
            : $this->fixtureDao->findFixture($matchId);

        if (!$existing) {
            throw new InvalidArgumentException('Match record not found.');
        }

        $nextStatus = $payload['status'] ?? 'completed';
        $updateData = [
            'home_score' => $payload['home_score'] ?? null,
            'away_score' => $payload['away_score'] ?? null,
            'status' => $nextStatus,
        ];
        if ($matchType === 'competition_match') {
            $updateData['decided_winner_id'] = !empty($payload['decided_winner_id'])
                ? (int) $payload['decided_winner_id']
                : null;
        }

        $becameCompleted = ($existing['status'] ?? '') !== 'completed'
            && $nextStatus === 'completed';

        DB::transaction(function () use (
            $matchType,
            $matchId,
            $updateData,
            $becameCompleted
        ) {
            if ($matchType === 'competition_match') {
                $this->fixtureDao->updateCompetitionMatch($matchId, $updateData);
            } else {
                $this->fixtureDao->updateFixture($matchId, $updateData);
            }

            if ($becameCompleted) {
                $this->fixtureDao->incrementTeamAppearances(1);
            }
        });

        return $matchType === 'competition_match'
            ? ($this->fixtureDao->findCompetitionMatch($matchId) ?? [])
            : ($this->fixtureDao->findFixture($matchId) ?? []);
    }

    /**
     * Delete a fixture or competition match.
     */
    public function deleteMatch(string $matchType, int $matchId): bool
    {
        if ($matchType === 'competition_match') {
            return $this->fixtureDao->deleteCompetitionMatch($matchId);
        }

        return $this->fixtureDao->deleteFixture($matchId);
    }

    /**
     * Get events for a specific fixture or competition match.
     *
     * @return array<string, mixed>
     */
    public function getMatchEvents(string $matchType, int $matchId): array
    {
        $match = $matchType === 'competition_match'
            ? $this->fixtureDao->findCompetitionMatch($matchId)
            : $this->fixtureDao->findFixture($matchId);

        if (!$match) {
            throw new InvalidArgumentException('Match record not found.');
        }

        return [
            'match' => $match,
            'events' => $this->fixtureDao->listMatchEvents($matchType, $matchId),
        ];
    }

    /**
     * Record a goal, card, or injury event and update player stats.
     *
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function recordEvent(
        string $matchType,
        int $matchId,
        array $payload,
        ?User $user
    ): array {
        $match = $matchType === 'competition_match'
            ? $this->fixtureDao->findCompetitionMatch($matchId)
            : $this->fixtureDao->findFixture($matchId);

        if (!$match) {
            throw new InvalidArgumentException('Match record not found.');
        }

        $eventType = $payload['event_type'];
        $playerId = !empty($payload['player_id'])
            ? (int) $payload['player_id']
            : null;
        $baseData = [
            'player_id' => $playerId,
            'fixture_id' => $matchType === 'fixture' ? $matchId : null,
            'competition_match_id' => $matchType === 'competition_match'
                ? $matchId
                : null,
            'player_name' => trim((string) $payload['player_name']),
            'team_name' => trim((string) ($payload['team_name'] ?? '')),
            'minute' => (int) ($payload['minute'] ?? 1),
            'created_by' => $user?->id,
        ];

        DB::transaction(function () use (
            $eventType,
            $baseData,
            $payload,
            $playerId
        ) {
            if ($eventType === 'goal') {
                $this->fixtureDao->createGoalEvent($baseData);
                if ($playerId !== null) {
                    $this->fixtureDao->incrementPlayerGoals($playerId, 1);
                }
            } elseif ($eventType === 'card') {
                $baseData['card_type'] = $payload['card_type'] ?? 'yellow';
                $this->fixtureDao->createCardEvent($baseData);
            } elseif ($eventType === 'injury') {
                $note = trim((string) ($payload['note'] ?? 'Match injury'));
                $baseData['note'] = $note;
                $this->fixtureDao->createInjuryEvent($baseData);
                if ($playerId !== null) {
                    $this->fixtureDao->markPlayerInjured($playerId, $note);
                }
            } else {
                throw new InvalidArgumentException('Unsupported event type.');
            }
        });

        return $this->getMatchEvents($matchType, $matchId);
    }

    /**
     * Delete a match event and adjust stats if needed.
     */
    public function deleteEvent(string $eventType, int $eventId): bool
    {
        return DB::transaction(function () use ($eventType, $eventId) {
            $deleted = $this->fixtureDao->deleteEvent($eventType, $eventId);
            if (!$deleted) {
                return false;
            }

            if ($eventType === 'goal' && !empty($deleted['player_id'])) {
                $this->fixtureDao->incrementPlayerGoals(
                    (int) $deleted['player_id'],
                    -1
                );
            }

            return true;
        });
    }

    /**
     * Generate randomized round-robin matches for a school competition.
     *
     * @return list<array<string, mixed>>
     */
    private function generateCompetitionBatch(
        int $competitionId,
        Carbon $startDate,
        int $intervalDays,
        string $venue
    ): array {
        $competitions = $this->fixtureDao->listCompetitionsWithTeams();
        $target = null;
        foreach ($competitions as $comp) {
            if ((int) $comp['id'] === $competitionId) {
                $target = $comp;
                break;
            }
        }

        if (!$target || count($target['teams']) < 2) {
            throw new InvalidArgumentException(
                'Selected competition must have at least 2 participating teams.'
            );
        }

        $teams = $target['teams'];
        shuffle($teams);
        $pairings = $this->buildPairings($teams);
        shuffle($pairings);

        return DB::transaction(function () use (
            $competitionId,
            $pairings,
            $startDate,
            $intervalDays,
            $venue,
            $target
        ) {
            $created = [];
            $pitch = $venue !== '' ? $venue : ($target['venue'] ?? '');
            foreach ($pairings as $index => [$home, $away]) {
                $kickoff = $startDate->copy()
                    ->addDays($index * $intervalDays)
                    ->format('Y-m-d H:i:s');

                $id = $this->fixtureDao->createCompetitionMatch([
                    'competition_id' => $competitionId,
                    'group_name' => (string) ($home['group_name'] ?? ''),
                    'home_team_id' => (int) $home['id'],
                    'away_team_id' => (int) $away['id'],
                    'kickoff' => $kickoff,
                    'venue' => $pitch,
                    'status' => 'scheduled',
                ]);
                $created[] = $this->fixtureDao->findCompetitionMatch($id) ?? [];
            }

            return $created;
        });
    }

    /**
     * Build unique pair combinations from a list of teams.
     *
     * @param list<mixed> $teams
     * @return list<array{0: mixed, 1: mixed}>
     */
    private function buildPairings(array $teams): array
    {
        $pairs = [];
        $total = count($teams);
        for ($i = 0; $i < $total; $i++) {
            for ($j = $i + 1; $j < $total; $j++) {
                $pairs[] = random_int(0, 1) === 0
                    ? [$teams[$i], $teams[$j]]
                    : [$teams[$j], $teams[$i]];
            }
        }

        return $pairs;
    }

    /**
     * Compute league standings table from completed match rows.
     *
     * @param list<array<string, mixed>> $matches
     * @return list<array<string, mixed>>
     */
    private function computeStandings(array $matches): array
    {
        $table = [];

        foreach ($matches as $match) {
            if (($match['status'] ?? '') !== 'completed') {
                continue;
            }
            if ($match['home_score'] === null || $match['away_score'] === null) {
                continue;
            }

            $home = (string) $match['home_team'];
            $away = (string) $match['away_team'];
            $homeGoals = (int) $match['home_score'];
            $awayGoals = (int) $match['away_score'];

            $this->ensureStandingRow($table, $home);
            $this->ensureStandingRow($table, $away);

            $table[$home]['played']++;
            $table[$away]['played']++;
            $table[$home]['gf'] += $homeGoals;
            $table[$home]['ga'] += $awayGoals;
            $table[$away]['gf'] += $awayGoals;
            $table[$away]['ga'] += $homeGoals;

            if ($homeGoals > $awayGoals) {
                $table[$home]['won']++;
                $table[$home]['points'] += 3;
                $table[$away]['lost']++;
            } elseif ($homeGoals < $awayGoals) {
                $table[$away]['won']++;
                $table[$away]['points'] += 3;
                $table[$home]['lost']++;
            } else {
                $table[$home]['drawn']++;
                $table[$away]['drawn']++;
                $table[$home]['points']++;
                $table[$away]['points']++;
            }
        }

        $rows = array_values(array_map(function ($row) {
            $row['gd'] = $row['gf'] - $row['ga'];

            return $row;
        }, $table));

        usort($rows, function ($a, $b) {
            if ($a['points'] !== $b['points']) {
                return $b['points'] <=> $a['points'];
            }
            if ($a['gd'] !== $b['gd']) {
                return $b['gd'] <=> $a['gd'];
            }
            if ($a['gf'] !== $b['gf']) {
                return $b['gf'] <=> $a['gf'];
            }

            return strcmp($a['team_name'], $b['team_name']);
        });

        return $rows;
    }

    /**
     * Initialize a team row in the standings map if absent.
     *
     * @param array<string, array<string, mixed>> $table
     */
    private function ensureStandingRow(array &$table, string $teamName): void
    {
        if (isset($table[$teamName])) {
            return;
        }

        $table[$teamName] = [
            'team_name' => $teamName,
            'played' => 0,
            'won' => 0,
            'drawn' => 0,
            'lost' => 0,
            'gf' => 0,
            'ga' => 0,
            'gd' => 0,
            'points' => 0,
        ];
    }

    /**
     * Parse competition rules JSON with standard defaults when unset.
     */
    private function parseCompetitionRules(string $rawJson): array
    {
        $decoded = $rawJson !== '' ? json_decode($rawJson, true) : null;
        if (!is_array($decoded)) {
            $decoded = [];
        }

        $tieRaw = trim((string) ($decoded['tie_breakers'] ?? ''));

        return [
            'points_win' => isset($decoded['points_win'])
                ? (int) $decoded['points_win']
                : 3,
            'points_draw' => isset($decoded['points_draw'])
                ? (int) $decoded['points_draw']
                : 1,
            'points_loss' => isset($decoded['points_loss'])
                ? (int) $decoded['points_loss']
                : 0,
            'tie_breakers' => $tieRaw !== ''
                ? $tieRaw
                : 'GD, GF, H2H, GA, WIN, CARDS',
            'card_yellow_pts' => isset($decoded['card_yellow_pts'])
                ? (int) $decoded['card_yellow_pts']
                : 1,
            'card_red_pts' => isset($decoded['card_red_pts'])
                ? (int) $decoded['card_red_pts']
                : 3,
            'rules_text' => trim((string) ($decoded['rules_text'] ?? '')),
        ];
    }

    /**
     * Compute a single competition group table using custom scoring & tie-breakers.
     */
    private function computeGroupTable(
        array $teamNames,
        array $groupMatches,
        array $rules,
        array $cardCounts,
        ?string $groupFilter
    ): array {
        $table = [];
        foreach ($teamNames as $name) {
            $this->ensureStandingRow($table, (string) $name);
            $cards = $cardCounts[$name] ?? ['yellow' => 0, 'red' => 0];
            $table[$name]['fair_play'] =
                ($cards['yellow'] * $rules['card_yellow_pts']) +
                ($cards['red'] * $rules['card_red_pts']);
        }

        $winPts = $rules['points_win'];
        $drawPts = $rules['points_draw'];
        $lossPts = $rules['points_loss'];

        $h2h = [];
        foreach ($groupMatches as $match) {
            if ($match['home_score'] === null || $match['away_score'] === null) {
                continue;
            }
            $home = (string) $match['home_team'];
            $away = (string) $match['away_team'];
            if (
                $groupFilter !== null
                && (!isset($table[$home]) || !isset($table[$away]))
            ) {
                continue;
            }

            $this->ensureStandingRow($table, $home);
            $this->ensureStandingRow($table, $away);
            if (!isset($table[$home]['fair_play'])) {
                $table[$home]['fair_play'] = 0;
            }
            if (!isset($table[$away]['fair_play'])) {
                $table[$away]['fair_play'] = 0;
            }

            $hg = (int) $match['home_score'];
            $ag = (int) $match['away_score'];

            $table[$home]['played']++;
            $table[$away]['played']++;
            $table[$home]['gf'] += $hg;
            $table[$home]['ga'] += $ag;
            $table[$away]['gf'] += $ag;
            $table[$away]['ga'] += $hg;

            if ($hg > $ag) {
                $table[$home]['won']++;
                $table[$home]['points'] += $winPts;
                $table[$away]['lost']++;
                $table[$away]['points'] += $lossPts;
                $h2h[$home][$away] = ($h2h[$home][$away] ?? 0) + $winPts;
                $h2h[$away][$home] = ($h2h[$away][$home] ?? 0) + $lossPts;
            } elseif ($hg < $ag) {
                $table[$away]['won']++;
                $table[$away]['points'] += $winPts;
                $table[$home]['lost']++;
                $table[$home]['points'] += $lossPts;
                $h2h[$away][$home] = ($h2h[$away][$home] ?? 0) + $winPts;
                $h2h[$home][$away] = ($h2h[$home][$away] ?? 0) + $lossPts;
            } else {
                $table[$home]['drawn']++;
                $table[$away]['drawn']++;
                $table[$home]['points'] += $drawPts;
                $table[$away]['points'] += $drawPts;
                $h2h[$home][$away] = ($h2h[$home][$away] ?? 0) + $drawPts;
                $h2h[$away][$home] = ($h2h[$away][$home] ?? 0) + $drawPts;
            }
        }

        $rows = array_values(array_map(function ($row) {
            $row['gd'] = $row['gf'] - $row['ga'];
            $row['fair_play'] = $row['fair_play'] ?? 0;

            return $row;
        }, $table));

        $order = array_values(array_filter(array_map(
            function (string $t) {
                return strtoupper(trim($t));
            },
            explode(',', (string) $rules['tie_breakers'])
        )));

        usort($rows, function ($a, $b) use ($order, $h2h) {
            if ($a['points'] !== $b['points']) {
                return $b['points'] <=> $a['points'];
            }

            foreach ($order as $criterion) {
                $cmp = match ($criterion) {
                    'GD' => $b['gd'] <=> $a['gd'],
                    'GF' => $b['gf'] <=> $a['gf'],
                    'H2H' => ($h2h[$b['team_name']][$a['team_name']] ?? 0)
                        <=> ($h2h[$a['team_name']][$b['team_name']] ?? 0),
                    'GA' => $a['ga'] <=> $b['ga'],
                    'WIN' => $b['won'] <=> $a['won'],
                    'CARDS' => $a['fair_play'] <=> $b['fair_play'],
                    default => 0,
                };
                if ($cmp !== 0) {
                    return $cmp;
                }
            }

            return strcmp($a['team_name'], $b['team_name']);
        });

        return $rows;
    }

    /**
     * Extract Champion, Runner-up, and 3rd Place from completed knockout finals.
     */
    private function extractCompetitionPodium(array $compMatches): ?array
    {
        $champion = null;
        $runnerUp = null;
        $thirdPlace = null;

        foreach ($compMatches as $m) {
            if (($m['status'] ?? '') !== 'completed') {
                continue;
            }
            if ($m['home_score'] === null || $m['away_score'] === null) {
                continue;
            }
            $stage = strtolower((string) ($m['stage'] ?? 'group'));
            $hg = (int) $m['home_score'];
            $ag = (int) $m['away_score'];
            $home = (string) $m['home_team'];
            $away = (string) $m['away_team'];
            $decided = !empty($m['decided_winner_id'])
                ? (int) $m['decided_winner_id']
                : null;

            $winner = null;
            $loser = null;
            if ($hg > $ag) {
                $winner = $home;
                $loser = $away;
            } elseif ($ag > $hg) {
                $winner = $away;
                $loser = $home;
            } elseif ($decided !== null) {
                if ((int) ($m['home_team_id'] ?? 0) === $decided) {
                    $winner = $home;
                    $loser = $away;
                } elseif ((int) ($m['away_team_id'] ?? 0) === $decided) {
                    $winner = $away;
                    $loser = $home;
                }
            }

            if ($stage === 'final' && $winner !== null) {
                $champion = $winner;
                $runnerUp = $loser;
            } elseif ($stage === 'third_place' && $winner !== null) {
                $thirdPlace = $winner;
            }
        }

        if ($champion === null && $thirdPlace === null) {
            return null;
        }

        return [
            'champion' => $champion,
            'runner_up' => $runnerUp,
            'third_place' => $thirdPlace,
        ];
    }
}
