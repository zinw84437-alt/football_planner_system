<?php

/**
 * Business logic for public fan portal and fan announcements.
 *
 * @category Service
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Services;

use App\Contracts\Daos\FanPortalDaoInterface;
use App\Contracts\Services\FanPortalServiceInterface;
use App\Models\User;
use Carbon\Carbon;
use InvalidArgumentException;

/**
 * SystemName : Football Planner System
 * ModuleName : FanPortal
 */
class FanPortalService implements FanPortalServiceInterface
{
    /**
     * Fan portal data access instance.
     */
    private FanPortalDaoInterface $fanPortalDao;

    /**
     * Create a new service instance.
     */
    public function __construct(FanPortalDaoInterface $fanPortalDao)
    {
        $this->fanPortalDao = $fanPortalDao;
    }

    /**
     * Build complete public fan portal overview payload.
     */
    public function getPortalOverview(?User $user): array
    {
        $club = $this->fanPortalDao->getClubSummary();
        $allMatches = $this->fanPortalDao->listAllMatches();
        $squads = $this->fanPortalDao->listPublicSquads();
        $tournaments = $this->fanPortalDao->listTournaments();
        $isAdmin = $user !== null && $user->role === 'admin';

        $liveFixtures = [];
        $results = [];
        $now = Carbon::now('Asia/Yangon');

        foreach ($allMatches as $match) {
            $match['home_abbr'] = $this->teamInitials($match['home_team']);
            $match['away_abbr'] = $this->teamInitials($match['away_team']);
            $stage = strtolower((string) ($match['stage'] ?? 'group'));
            $match['stage_label'] = $match['group_name'] !== ''
                ? $match['group_name']
                : ($stage !== 'group'
                    ? ucwords(str_replace('_', ' ', $stage))
                    : ($match['scope'] === 'varsity' ? 'Varsity' : 'Club Match'));

            if ($match['status'] === 'scheduled') {
                $kickoff = Carbon::parse($match['kickoff'], 'Asia/Yangon');
                $diffMinutes = $now->diffInMinutes($kickoff, false);
                $match['is_live'] = $diffMinutes >= -120 && $diffMinutes <= 30;
                $match['is_today'] = $kickoff->isSameDay($now);
                $liveFixtures[] = $match;
            } elseif ($match['status'] === 'completed') {
                $results[] = $match;
            }
        }

        usort($liveFixtures, function (array $a, array $b) {
            return strcmp($a['kickoff'], $b['kickoff']);
        });
        usort($results, function (array $a, array $b) {
            return strcmp($b['kickoff'], $a['kickoff']);
        });

        $spotlight = $liveFixtures[0] ?? ($results[0] ?? null);
        $clubStandings = $this->computeClubStandings($results);
        $tournamentStandings = $this->computeTournamentStandings(
            $tournaments,
            $results
        );
        $topScorers = $this->extractTopScorers($squads);

        return [
            'club' => $club,
            'spotlight' => $spotlight,
            'liveFixtures' => $liveFixtures,
            'results' => $results,
            'clubStandings' => $clubStandings,
            'tournamentStandings' => $tournamentStandings,
            'topScorers' => $topScorers,
            'squads' => $squads,
            'tournaments' => $tournaments,
            'fanNews' => $this->fanPortalDao->listFanAnnouncements(false),
            'adminAnnouncements' => $isAdmin
                ? $this->fanPortalDao->listFanAnnouncements(true)
                : [],
        ];
    }

    /**
     * List fan announcements scoped for public or admin management.
     */
    public function getFanAnnouncements(?User $user): array
    {
        $isAdmin = $user !== null && $user->role === 'admin';

        return [
            'fanNews' => $this->fanPortalDao->listFanAnnouncements(false),
            'adminAnnouncements' => $isAdmin
                ? $this->fanPortalDao->listFanAnnouncements(true)
                : [],
        ];
    }

    /**
     * Create a fan announcement restricted to target_audience = fan.
     */
    public function createAnnouncement(array $data, User $admin): array
    {
        $title = trim((string) ($data['title'] ?? ''));
        $body = trim((string) ($data['body'] ?? ''));

        if ($title === '' || $body === '') {
            throw new InvalidArgumentException(
                'Announcement title and message are required.'
            );
        }

        $isPublished = array_key_exists('is_published', $data)
            ? (bool) $data['is_published']
            : true;

        $id = $this->fanPortalDao->createFanAnnouncement([
            'title' => $title,
            'body' => $body,
            'is_published' => $isPublished,
            'target_audience' => 'fan',
            'team_id' => null,
            'competition_team_id' => null,
            'created_by' => (int) $admin->id,
        ]);

        return $this->fanPortalDao->findFanAnnouncement($id) ?? [];
    }

    /**
     * Update an existing fan announcement restricted to fan audience.
     */
    public function updateAnnouncement(int $id, array $data): array
    {
        $existing = $this->fanPortalDao->findFanAnnouncement($id);
        if (!$existing) {
            throw new InvalidArgumentException('Fan announcement not found.');
        }

        $payload = ['target_audience' => 'fan'];
        if (array_key_exists('title', $data)) {
            $title = trim((string) $data['title']);
            if ($title === '') {
                throw new InvalidArgumentException('Title cannot be empty.');
            }
            $payload['title'] = $title;
        }
        if (array_key_exists('body', $data)) {
            $body = trim((string) $data['body']);
            if ($body === '') {
                throw new InvalidArgumentException('Body cannot be empty.');
            }
            $payload['body'] = $body;
        }
        if (array_key_exists('is_published', $data)) {
            $payload['is_published'] = (bool) $data['is_published'];
        }

        $this->fanPortalDao->updateFanAnnouncement($id, $payload);

        return $this->fanPortalDao->findFanAnnouncement($id) ?? [];
    }

    /**
     * Delete a fan announcement by ID.
     */
    public function deleteAnnouncement(int $id): void
    {
        if (!$this->fanPortalDao->deleteFanAnnouncement($id)) {
            throw new InvalidArgumentException('Fan announcement not found.');
        }
    }

    /**
     * Compute league standings table from completed club fixtures.
     */
    private function computeClubStandings(array $results): array
    {
        $table = [];

        foreach ($results as $match) {
            if ($match['match_type'] !== 'fixture') {
                continue;
            }
            if ($match['home_score'] === null || $match['away_score'] === null) {
                continue;
            }

            $this->accumulateResult(
                $table,
                $match['home_team'],
                $match['away_team'],
                (int) $match['home_score'],
                (int) $match['away_score']
            );
        }

        return $this->sortStandingsTable($table);
    }

    /**
     * Compute standings grouped by tournament and group name.
     */
    private function computeTournamentStandings(
        array $tournaments,
        array $results
    ): array {
        $compTables = [];

        foreach ($tournaments as $comp) {
            $compId = $comp['id'];
            $groups = [];

            foreach ($comp['teams'] as $team) {
                $groupKey = $team['group_name'] !== ''
                    ? $team['group_name']
                    : 'General';
                if (!isset($groups[$groupKey])) {
                    $groups[$groupKey] = [];
                }
                $groups[$groupKey][$team['team_name']] = $this->emptyRow(
                    $team['team_name']
                );
            }

            foreach ($results as $match) {
                $stage = strtolower((string) ($match['stage'] ?? 'group'));
                if (
                    $match['match_type'] !== 'competition_match'
                    || $match['competition_id'] !== $compId
                    || $stage !== 'group'
                ) {
                    continue;
                }
                if (
                    $match['home_score'] === null
                    || $match['away_score'] === null
                ) {
                    continue;
                }

                $groupKey = $match['group_name'] !== ''
                    ? $match['group_name']
                    : 'General';
                if (!isset($groups[$groupKey])) {
                    $groups[$groupKey] = [];
                }

                $this->accumulateResult(
                    $groups[$groupKey],
                    $match['home_team'],
                    $match['away_team'],
                    (int) $match['home_score'],
                    (int) $match['away_score']
                );
            }

            $sortedGroups = [];
            foreach ($groups as $groupName => $rows) {
                $sortedGroups[] = [
                    'group_name' => $groupName,
                    'rows' => $this->sortStandingsTable($rows),
                ];
            }

            $compTables[] = [
                'competition_id' => $compId,
                'competition_name' => $comp['name'],
                'season' => $comp['season'],
                'groups' => $sortedGroups,
            ];
        }

        return $compTables;
    }

    /**
     * Extract top scorers list sorted by goals and appearances.
     */
    private function extractTopScorers(array $squads): array
    {
        $sorted = $squads;
        usort($sorted, function (array $a, array $b) {
            if ($b['goals'] !== $a['goals']) {
                return $b['goals'] <=> $a['goals'];
            }

            return $b['appearances'] <=> $a['appearances'];
        });

        return array_slice($sorted, 0, 10);
    }

    /**
     * Initialize an empty standings row for a team.
     */
    private function emptyRow(string $teamName): array
    {
        return [
            'team_name' => $teamName,
            'played' => 0,
            'won' => 0,
            'drawn' => 0,
            'lost' => 0,
            'gf' => 0,
            'ga' => 0,
            'gd' => 0,
            'pts' => 0,
        ];
    }

    /**
     * Accumulate a completed match scoreline into a standings table.
     */
    private function accumulateResult(
        array &$table,
        string $homeTeam,
        string $awayTeam,
        int $homeScore,
        int $awayScore
    ): void {
        if (!isset($table[$homeTeam])) {
            $table[$homeTeam] = $this->emptyRow($homeTeam);
        }
        if (!isset($table[$awayTeam])) {
            $table[$awayTeam] = $this->emptyRow($awayTeam);
        }

        $table[$homeTeam]['played']++;
        $table[$awayTeam]['played']++;
        $table[$homeTeam]['gf'] += $homeScore;
        $table[$homeTeam]['ga'] += $awayScore;
        $table[$awayTeam]['gf'] += $awayScore;
        $table[$awayTeam]['ga'] += $homeScore;
        $table[$homeTeam]['gd'] = $table[$homeTeam]['gf']
            - $table[$homeTeam]['ga'];
        $table[$awayTeam]['gd'] = $table[$awayTeam]['gf']
            - $table[$awayTeam]['ga'];

        if ($homeScore > $awayScore) {
            $table[$homeTeam]['won']++;
            $table[$homeTeam]['pts'] += 3;
            $table[$awayTeam]['lost']++;
        } elseif ($awayScore > $homeScore) {
            $table[$awayTeam]['won']++;
            $table[$awayTeam]['pts'] += 3;
            $table[$homeTeam]['lost']++;
        } else {
            $table[$homeTeam]['drawn']++;
            $table[$awayTeam]['drawn']++;
            $table[$homeTeam]['pts'] += 1;
            $table[$awayTeam]['pts'] += 1;
        }
    }

    /**
     * Sort standings rows by points, goal difference, goals for, and name.
     */
    private function sortStandingsTable(array $table): array
    {
        $rows = array_values($table);
        usort($rows, function (array $a, array $b) {
            if ($b['pts'] !== $a['pts']) {
                return $b['pts'] <=> $a['pts'];
            }
            if ($b['gd'] !== $a['gd']) {
                return $b['gd'] <=> $a['gd'];
            }
            if ($b['gf'] !== $a['gf']) {
                return $b['gf'] <=> $a['gf'];
            }

            return strcmp($a['team_name'], $b['team_name']);
        });

        return $rows;
    }

    /**
     * Build a two-letter team abbreviation badge for display.
     */
    private function teamInitials(string $teamName): string
    {
        $clean = trim($teamName);
        if ($clean === '') {
            return 'FC';
        }
        $words = preg_split('/\s+/', $clean) ?: [];
        if (count($words) >= 2) {
            return mb_strtoupper(
                mb_substr($words[0], 0, 1) . mb_substr($words[1], 0, 1)
            );
        }

        return mb_strtoupper(mb_substr($clean, 0, 2));
    }
}
