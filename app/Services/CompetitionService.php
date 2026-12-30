<?php

/**
 * Service implementation for competitions, teams, and squad assignments.
 *
 * @category Service
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Services;

use App\Contracts\Daos\CompetitionDaoInterface;
use App\Contracts\Services\CompetitionServiceInterface;
use Carbon\Carbon;

/**
 * SystemName : Football Planner System
 * ModuleName : Competition
 */
class CompetitionService implements CompetitionServiceInterface
{
    private CompetitionDaoInterface $competitionDao;

    /**
     * Create a new CompetitionService instance.
     */
    public function __construct(CompetitionDaoInterface $competitionDao)
    {
        $this->competitionDao = $competitionDao;
    }

    /**
     * Get competitions, selected competition, teams, and squad lists.
     *
     * @return array<string, mixed>
     */
    public function getOverviewData(?int $competitionId = null): array
    {
        $competitions = $this->competitionDao->listCompetitions();
        $selected = null;

        if ($competitionId !== null && $competitionId > 0) {
            foreach ($competitions as $comp) {
                if ((int) $comp['id'] === $competitionId) {
                    $selected = $comp;
                    break;
                }
            }
        }

        if (! $selected && $competitions !== []) {
            $selected = $competitions[0];
        }

        $selectedId = $selected ? (int) $selected['id'] : 0;

        return [
            'competitions' => $competitions,
            'selected' => $selected,
            'teams' => $selectedId > 0
                ? $this->competitionDao->listTeams($selectedId)
                : [],
            'matches' => $selectedId > 0
                ? $this->competitionDao->listCompetitionMatches($selectedId)
                : [],
            'coaches' => $this->competitionDao->listCoaches(),
            'squad_players' => $selectedId > 0
                ? $this->competitionDao->listSquadPlayers($selectedId)
                : [],
            'available_players' => $this->competitionDao
                ->listAvailablePlayers(),
        ];
    }

    /**
     * Create a new school competition.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function createCompetition(array $data, int $userId): array
    {
        $name = trim((string) ($data['name'] ?? ''));
        $season = trim((string) ($data['season'] ?? ''));
        if ($this->competitionDao->competitionNameSeasonExists($name, $season)) {
            return $this->fail(
                409,
                'Competition with this name and season already exists.'
            );
        }

        $id = $this->competitionDao->createCompetition([
            'name' => $name,
            'season' => $season,
            'format' => (string) ($data['format'] ?? 'round_robin'),
            'starts_on' => ! empty($data['starts_on'])
                ? $data['starts_on']
                : null,
            'ends_on' => ! empty($data['ends_on'])
                ? $data['ends_on']
                : null,
            'venue' => trim((string) ($data['venue'] ?? '')),
            'status' => (string) ($data['status'] ?? 'planning'),
            'notes' => trim((string) ($data['notes'] ?? '')),
            'created_by' => $userId > 0 ? $userId : null,
        ]);

        return ['ok' => true, 'status' => 201, 'id' => $id];
    }

    /**
     * Update an existing school competition.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function updateCompetition(int $id, array $data): array
    {
        if (! $this->competitionDao->findCompetition($id)) {
            return $this->fail(404, 'Competition not found.');
        }

        $name = trim((string) ($data['name'] ?? ''));
        $season = trim((string) ($data['season'] ?? ''));
        if ($this->competitionDao->competitionNameSeasonExists(
            $name,
            $season,
            $id
        )) {
            return $this->fail(
                409,
                'Competition with this name and season already exists.'
            );
        }

        $status = (string) ($data['status'] ?? 'planning');
        if (
            $status === 'completed'
            && $this->competitionDao->countUnfinishedMatches($id) > 0
        ) {
            return $this->fail(
                422,
                'Cannot complete competition while scheduled matches remain.'
            );
        }

        $this->competitionDao->updateCompetition($id, [
            'name' => $name,
            'season' => $season,
            'format' => (string) ($data['format'] ?? 'round_robin'),
            'starts_on' => ! empty($data['starts_on'])
                ? $data['starts_on']
                : null,
            'ends_on' => ! empty($data['ends_on'])
                ? $data['ends_on']
                : null,
            'venue' => trim((string) ($data['venue'] ?? '')),
            'status' => $status,
            'notes' => trim((string) ($data['notes'] ?? '')),
        ]);

        return ['ok' => true, 'status' => 200];
    }

    /**
     * Delete a school competition.
     *
     * @return array<string, mixed>
     */
    public function deleteCompetition(int $id): array
    {
        if (! $this->competitionDao->findCompetition($id)) {
            return $this->fail(404, 'Competition not found.');
        }

        $this->competitionDao->deleteCompetition($id);

        return ['ok' => true, 'status' => 200];
    }

    /**
     * Add a participating team to a competition.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function createTeam(int $competitionId, array $data): array
    {
        if (! $this->competitionDao->findCompetition($competitionId)) {
            return $this->fail(404, 'Competition not found.');
        }

        $teamName = trim((string) ($data['team_name'] ?? ''));
        if ($this->competitionDao->teamNameExists($competitionId, $teamName)) {
            return $this->fail(409, 'Team name already exists in tournament.');
        }

        $coachId = ! empty($data['coach_id']) ? (int) $data['coach_id'] : null;

        $id = $this->competitionDao->createTeam([
            'competition_id' => $competitionId,
            'team_name' => $teamName,
            'group_name' => trim((string) ($data['group_name'] ?? '')),
            'coach_id' => $coachId,
        ]);

        if ($coachId !== null) {
            $this->competitionDao->assignCoachToTeam($coachId, $id);
        }

        return ['ok' => true, 'status' => 201, 'id' => $id];
    }

    /**
     * Update a participating team in a competition.
     */
    public function updateTeam(int $teamId, array $data): array
    {
        $team = $this->competitionDao->findTeam($teamId);
        if (! $team) {
            return $this->fail(404, 'Competition team not found.');
        }

        $compId = (int) $team['competition_id'];
        $teamName = trim((string) ($data['team_name'] ?? ''));
        if ($this->competitionDao->teamNameExists($compId, $teamName, $teamId)) {
            return $this->fail(409, 'Team name already exists in tournament.');
        }

        $coachId = ! empty($data['coach_id']) ? (int) $data['coach_id'] : null;

        $this->competitionDao->updateTeam($teamId, [
            'team_name' => $teamName,
            'group_name' => trim((string) ($data['group_name'] ?? '')),
            'coach_id' => $coachId,
        ]);

        $this->competitionDao->assignCoachToTeam($coachId, $teamId);

        return ['ok' => true, 'status' => 200];
    }

    /**
     * Delete a participating team from a competition.
     *
     * @return array<string, mixed>
     */
    public function deleteTeam(int $teamId): array
    {
        if (! $this->competitionDao->findTeam($teamId)) {
            return $this->fail(404, 'Competition team not found.');
        }

        $this->competitionDao->deleteTeam($teamId);

        return ['ok' => true, 'status' => 200];
    }

    /**
     * Assign a player to a participating competition team.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function assignSquadPlayer(int $competitionId, array $data): array
    {
        if (! $this->competitionDao->findCompetition($competitionId)) {
            return $this->fail(404, 'Competition not found.');
        }

        $teamId = (int) ($data['competition_team_id'] ?? 0);
        $team = $this->competitionDao->findTeam($teamId);
        if (! $team || (int) $team['competition_id'] !== $competitionId) {
            return $this->fail(422, 'Selected team is not in this competition.');
        }

        $playerId = ! empty($data['player_id']) ? (int) $data['player_id'] : 0;
        $customName = trim((string) ($data['player_name'] ?? ''));
        $lineupRole = ! empty($data['lineup_role'])
            ? (string) $data['lineup_role']
            : 'starter';
        $shirt = $data['shirt_number'] ?? null;
        $shirtVal = $shirt !== '' && $shirt !== null ? (int) $shirt : null;
        $position = trim((string) ($data['position'] ?? ''));

        if ($playerId > 0) {
            if (! $this->competitionDao->playerExists($playerId)) {
                return $this->fail(422, 'Selected player was not found.');
            }
            if ($this->competitionDao->playerAssignedInCompetition(
                $competitionId,
                $playerId
            )) {
                return $this->fail(
                    409,
                    'Player is already assigned in this competition.'
                );
            }
        } elseif ($customName !== '') {
            $schoolPlayer = $this->competitionDao
                ->findSchoolPlayerByName($customName);
            if ($schoolPlayer) {
                $playerId = (int) $schoolPlayer['id'];
                if ($this->competitionDao->playerAssignedInCompetition(
                    $competitionId,
                    $playerId
                )) {
                    return $this->fail(
                        409,
                        'Player is already assigned in this competition.'
                    );
                }
                if ($shirtVal === null && ! empty($schoolPlayer['shirt_number'])) {
                    $shirtVal = (int) $schoolPlayer['shirt_number'];
                }
                if ($position === '' && ! empty($schoolPlayer['position'])) {
                    $position = (string) $schoolPlayer['position'];
                }
            } else {
                $playerId = $this->competitionDao->createCustomPlayer([
                    'team_id' => null,
                    'full_name' => $customName,
                    'shirt_number' => $shirtVal,
                    'position' => $position,
                    'lineup_role' => $lineupRole,
                    'availability' => 'available',
                    'availability_note' => '',
                ]);
            }
        } else {
            return $this->fail(
                422,
                'Participating team player name is required.'
            );
        }

        $id = $this->competitionDao->assignPlayer([
            'competition_id' => $competitionId,
            'competition_team_id' => $teamId,
            'player_id' => $playerId,
            'shirt_number' => $shirtVal,
            'position' => $position,
            'lineup_role' => $lineupRole,
        ]);

        return ['ok' => true, 'status' => 201, 'id' => $id];
    }

    /**
     * Update an existing competition squad player assignment.
     */
    public function updateSquadPlayer(int $assignmentId, array $data): array
    {
        $existing = $this->competitionDao->findAssignment($assignmentId);
        if (! $existing) {
            return $this->fail(404, 'Squad assignment not found.');
        }

        $teamId = (int) ($data['competition_team_id'] ?? 0);
        $team = $this->competitionDao->findTeam($teamId);
        if (
            ! $team
            || (int) $team['competition_id'] !== (int) $existing['competition_id']
        ) {
            return $this->fail(422, 'Selected team is not in this competition.');
        }

        $shirt = array_key_exists('shirt_number', $data)
            ? $data['shirt_number']
            : ($existing['shirt_number'] ?? null);
        $customName = trim((string) ($data['player_name'] ?? ''));
        $lineupRole = ! empty($data['lineup_role'])
            ? (string) $data['lineup_role']
            : (string) ($existing['lineup_role'] ?? 'starter');
        $position = array_key_exists('position', $data)
            ? trim((string) $data['position'])
            : (string) ($existing['position'] ?? '');

        $this->competitionDao->updateSquadPlayer(
            $assignmentId,
            [
                'competition_team_id' => $teamId,
                'shirt_number' => $shirt !== '' && $shirt !== null
                    ? (int) $shirt
                    : null,
                'position' => $position,
                'lineup_role' => $lineupRole,
            ],
            $existing['player_team_id'] === null ? $customName : null
        );

        return ['ok' => true, 'status' => 200];
    }

    /**
     * Update competition status with unfinished-match guard.
     */
    public function updateCompetitionStatus(int $id, string $status): array
    {
        if (! $this->competitionDao->findCompetition($id)) {
            return $this->fail(404, 'Competition not found.');
        }

        if (! in_array($status, ['planning', 'active', 'completed'], true)) {
            return $this->fail(422, 'Invalid competition status.');
        }

        if (
            $status === 'completed'
            && $this->competitionDao->countUnfinishedMatches($id) > 0
        ) {
            return $this->fail(
                422,
                'Cannot complete competition while scheduled matches remain.'
            );
        }

        $this->competitionDao->updateCompetition($id, ['status' => $status]);

        return ['ok' => true, 'status' => 200];
    }

    /**
     * Randomly assign participating teams into Group A and Group B.
     */
    public function randomDrawGroups(int $competitionId): array
    {
        if (! $this->competitionDao->findCompetition($competitionId)) {
            return $this->fail(404, 'Competition not found.');
        }

        $teams = $this->competitionDao->listTeams($competitionId);
        if (count($teams) < 2) {
            return $this->fail(
                422,
                'Add at least 2 teams before drawing groups.'
            );
        }

        shuffle($teams);
        foreach ($teams as $idx => $team) {
            $group = $idx % 2 === 0 ? 'Group A' : 'Group B';
            $this->competitionDao->updateTeamGroup((int) $team['id'], $group);
        }

        return ['ok' => true, 'status' => 200];
    }

    /**
     * Generate randomized round-robin fixtures for a competition.
     */
    public function randomDrawFixtures(int $competitionId): array
    {
        $comp = $this->competitionDao->findCompetition($competitionId);
        if (! $comp) {
            return $this->fail(404, 'Competition not found.');
        }

        $teams = $this->competitionDao->listTeams($competitionId);
        if (count($teams) < 2) {
            return $this->fail(
                422,
                'Add at least 2 teams before drawing fixtures.'
            );
        }

        $buckets = [];
        if (($comp['format'] ?? 'round_robin') === 'groups') {
            foreach ($teams as $team) {
                $g = trim((string) ($team['group_name'] ?? '')) ?: 'Group A';
                $buckets[$g][] = $team;
            }
        } else {
            $buckets[''] = $teams;
        }

        $existingMatches = $this->competitionDao->listCompetitionMatches(
            $competitionId
        );
        $existingPairs = [];
        foreach ($existingMatches as $em) {
            $h = (int) ($em['home_team_id'] ?? 0);
            $a = (int) ($em['away_team_id'] ?? 0);
            if ($h > 0 && $a > 0) {
                $existingPairs[min($h, $a) . '-' . max($h, $a)] = true;
            }
        }

        $baseDate = ! empty($comp['starts_on'])
            ? Carbon::parse($comp['starts_on'])->setTime(15, 0)
            : now()->addDay()->setTime(15, 0);
        $venue = (string) ($comp['venue'] ?? '');
        $rows = [];
        $slot = count($existingMatches);
        $hasEligibleGroup = false;

        foreach ($buckets as $groupName => $groupTeams) {
            if (count($groupTeams) < 2) {
                continue;
            }
            $hasEligibleGroup = true;
            shuffle($groupTeams);
            $count = count($groupTeams);
            for ($i = 0; $i < $count; $i++) {
                for ($j = $i + 1; $j < $count; $j++) {
                    $home = $groupTeams[$i];
                    $away = $groupTeams[$j];
                    $homeId = (int) $home['id'];
                    $awayId = (int) $away['id'];
                    if ($homeId === $awayId) {
                        continue;
                    }
                    $pairKey = min($homeId, $awayId) . '-' . max($homeId, $awayId);
                    if (isset($existingPairs[$pairKey])) {
                        continue;
                    }
                    $existingPairs[$pairKey] = true;
                    if (random_int(0, 1) === 1) {
                        $tmp = $homeId;
                        $homeId = $awayId;
                        $awayId = $tmp;
                    }
                    $rows[] = [
                        'competition_id' => $competitionId,
                        'group_name' => $groupName,
                        'home_team_id' => $homeId,
                        'away_team_id' => $awayId,
                        'kickoff' => $baseDate->copy()
                            ->addDays($slot)
                            ->format('Y-m-d H:i:s'),
                        'venue' => $venue,
                        'status' => 'scheduled',
                    ];
                    $slot++;
                }
            }
        }

        if (! $hasEligibleGroup) {
            return $this->fail(
                422,
                'Each group needs at least 2 teams to generate matches.'
            );
        }

        if ($rows === []) {
            return $this->fail(
                422,
                'All round-robin matches for these teams are already generated.'
            );
        }

        $created = $this->competitionDao->createCompetitionMatches($rows);

        return ['ok' => true, 'status' => 201, 'created' => $created];
    }

    /**
     * Create a single match inside a competition.
     */
    public function createSingleMatch(int $competitionId, array $data): array
    {
        $comp = $this->competitionDao->findCompetition($competitionId);
        if (! $comp) {
            return $this->fail(404, 'Competition not found.');
        }

        $homeId = ! empty($data['home_team_id'])
            ? (int) $data['home_team_id']
            : null;
        $awayId = ! empty($data['away_team_id'])
            ? (int) $data['away_team_id']
            : null;
        $homePh = trim((string) ($data['home_placeholder'] ?? ''));
        $awayPh = trim((string) ($data['away_placeholder'] ?? ''));

        if (
            ($homeId === null && $homePh === '')
            || ($awayId === null && $awayPh === '')
        ) {
            return $this->fail(
                422,
                'Select teams or provide placeholder labels for both sides.'
            );
        }

        if ($homeId !== null && $awayId !== null && $homeId === $awayId) {
            return $this->fail(
                422,
                'Select two different participating teams.'
            );
        }

        $stage = (string) ($data['stage'] ?? 'group');
        if (
            ! in_array(
                $stage,
                ['group', 'knockout', 'third_place', 'final'],
                true
            )
        ) {
            $stage = 'group';
        }

        $kickoff = trim((string) ($data['kickoff'] ?? ''));
        if ($kickoff === '') {
            return $this->fail(422, 'Kickoff date and time are required.');
        }

        $this->competitionDao->createCompetitionMatches([
            [
                'competition_id' => $competitionId,
                'group_name' => trim((string) ($data['group_name'] ?? '')),
                'stage' => $stage,
                'home_team_id' => $homeId,
                'home_placeholder' => $homeId === null ? $homePh : null,
                'away_team_id' => $awayId,
                'away_placeholder' => $awayId === null ? $awayPh : null,
                'kickoff' => str_replace('T', ' ', $kickoff),
                'venue' => trim(
                    (string) ($data['venue'] ?? $comp['venue'] ?? '')
                ),
                'status' => 'scheduled',
            ],
        ]);

        return ['ok' => true, 'status' => 201];
    }

    /**
     * Save scoring and fair-play rules for a competition.
     */
    public function updateRules(int $id, array $data): array
    {
        if (! $this->competitionDao->findCompetition($id)) {
            return $this->fail(404, 'Competition not found.');
        }

        $toNullableInt = static function ($val): ?int {
            if ($val === null || $val === '') {
                return null;
            }

            return (int) $val;
        };

        $rules = [
            'points_win' => $toNullableInt($data['points_win'] ?? null),
            'points_draw' => $toNullableInt($data['points_draw'] ?? null),
            'points_loss' => $toNullableInt($data['points_loss'] ?? null),
            'tie_breakers' => trim((string) ($data['tie_breakers'] ?? '')),
            'card_yellow_pts' => $toNullableInt($data['card_yellow_pts'] ?? null),
            'card_red_pts' => $toNullableInt($data['card_red_pts'] ?? null),
            'rules_text' => trim((string) ($data['rules_text'] ?? '')),
        ];

        $this->competitionDao->updateCompetition($id, [
            'rules_json' => json_encode($rules),
        ]);

        return ['ok' => true, 'status' => 200];
    }

    /**
     * Clear scoring and fair-play rules for a competition.
     */
    public function clearRules(int $id): array
    {
        if (! $this->competitionDao->findCompetition($id)) {
            return $this->fail(404, 'Competition not found.');
        }

        $this->competitionDao->updateCompetition($id, [
            'rules_json' => null,
        ]);

        return ['ok' => true, 'status' => 200];
    }

    /**
     * Remove a player from a competition squad.
     *
     * @return array<string, mixed>
     */
    public function removeSquadPlayer(int $assignmentId): array
    {
        if (! $this->competitionDao->assignmentExists($assignmentId)) {
            return $this->fail(404, 'Squad assignment not found.');
        }

        $this->competitionDao->removeSquadPlayer($assignmentId);

        return ['ok' => true, 'status' => 200];
    }

    /**
     * Build a standard failure response array.
     *
     * @return array<string, mixed>
     */
    private function fail(int $status, string $message): array
    {
        return [
            'ok' => false,
            'status' => $status,
            'message' => $message,
        ];
    }
}
