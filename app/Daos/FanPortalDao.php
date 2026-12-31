<?php

/**
 * Data access implementation for public fan portal and fan news.
 *
 * @category Dao
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Daos;

use App\Contracts\Daos\FanPortalDaoInterface;
use App\Models\FanAnnouncement;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * SystemName : Football Planner System
 * ModuleName : FanPortal
 */
class FanPortalDao implements FanPortalDaoInterface
{
    /**
     * Fetch public club and team summary metadata.
     */
    public function getClubSummary(): array
    {
        $profile = Schema::hasTable('team_profile')
            ? DB::table('team_profile')->where('id', 1)->first()
            : null;
        $settings = Schema::hasTable('club_settings')
            ? DB::table('club_settings')->where('id', 1)->first()
            : null;

        return [
            'team_name' => (string) (
                $profile->team_name
                ?? $settings->club_name
                ?? 'UCSH Football Hub'
            ),
            'team_logo' => $profile->team_logo ?? null,
            'coach_name' => (string) ($profile->coach_name ?? ''),
            'home_venue' => (string) (
                $profile->home_venue
                ?? $settings->home_ground
                ?? ''
            ),
            'competition' => (string) (
                $profile->competition
                ?? $settings->competition
                ?? 'League'
            ),
            'season' => (string) (
                $profile->season
                ?? $settings->season
                ?? '2026/27'
            ),
            'description' => (string) ($profile->description ?? ''),
        ];
    }

    /**
     * List club and competition fixtures with goals and cards.
     */
    public function listAllMatches(): array
    {
        $matches = [];
        $hasFixScope = Schema::hasTable('fixtures')
            && Schema::hasColumn('fixtures', 'scope');

        if (Schema::hasTable('fixtures')) {
            $fixtureRows = DB::table('fixtures')
                ->orderBy('kickoff')
                ->get();

            foreach ($fixtureRows as $row) {
                $matches[] = [
                    'id' => (int) $row->id,
                    'match_type' => 'fixture',
                    'competition_id' => null,
                    'group_name' => '',
                    'home_team_id' => null,
                    'away_team_id' => null,
                    'home_team' => (string) $row->home_team,
                    'away_team' => (string) $row->away_team,
                    'kickoff' => (string) $row->kickoff,
                    'competition' => (string) ($row->competition ?? 'League'),
                    'venue' => (string) ($row->venue ?? ''),
                    'scope' => $hasFixScope
                        ? (string) ($row->scope ?? 'varsity')
                        : 'varsity',
                    'home_score' => $row->home_score !== null
                        ? (int) $row->home_score
                        : null,
                    'away_score' => $row->away_score !== null
                        ? (int) $row->away_score
                        : null,
                    'status' => (string) $row->status,
                    'goals' => [],
                    'cards' => [],
                ];
            }
        }

        if (
            Schema::hasTable('competition_matches')
            && Schema::hasTable('competition_teams')
            && Schema::hasTable('school_competitions')
        ) {
            $hasCompScope = Schema::hasColumn('school_competitions', 'scope');
            $hasStage = Schema::hasColumn('competition_matches', 'stage');
            $hasPlaceholders = Schema::hasColumn(
                'competition_matches',
                'home_placeholder'
            );

            $selectCols = [
                'm.id',
                'm.competition_id',
                'm.group_name',
                'm.home_team_id',
                'm.away_team_id',
                'ht.team_name as home_team',
                'at.team_name as away_team',
                'm.kickoff',
                'm.venue',
                'm.home_score',
                'm.away_score',
                'm.status',
                'sc.name as competition_name',
                $hasCompScope
                    ? 'sc.scope as competition_scope'
                    : DB::raw("'internal' as competition_scope"),
            ];
            if ($hasStage) {
                $selectCols[] = 'm.stage';
            }
            if ($hasPlaceholders) {
                $selectCols[] = 'm.home_placeholder';
                $selectCols[] = 'm.away_placeholder';
            }

            $compRows = DB::table('competition_matches as m')
                ->join(
                    'school_competitions as sc',
                    'sc.id',
                    '=',
                    'm.competition_id'
                )
                ->leftJoin(
                    'competition_teams as ht',
                    'ht.id',
                    '=',
                    'm.home_team_id'
                )
                ->leftJoin(
                    'competition_teams as at',
                    'at.id',
                    '=',
                    'm.away_team_id'
                )
                ->select($selectCols)
                ->orderBy('m.kickoff')
                ->get();

            foreach ($compRows as $row) {
                $homeName = trim((string) (
                    $row->home_team
                    ?? ($row->home_placeholder ?? '')
                    ?: 'TBD'
                ));
                $awayName = trim((string) (
                    $row->away_team
                    ?? ($row->away_placeholder ?? '')
                    ?: 'TBD'
                ));
                $stage = $hasStage && !empty($row->stage)
                    ? (string) $row->stage
                    : 'group';

                $matches[] = [
                    'id' => (int) $row->id,
                    'match_type' => 'competition_match',
                    'competition_id' => (int) $row->competition_id,
                    'group_name' => (string) ($row->group_name ?? ''),
                    'stage' => $stage,
                    'home_team_id' => $row->home_team_id ? (int) $row->home_team_id : null,
                    'away_team_id' => $row->away_team_id ? (int) $row->away_team_id : null,
                    'home_team' => $homeName,
                    'away_team' => $awayName,
                    'kickoff' => (string) $row->kickoff,
                    'competition' => (string) $row->competition_name,
                    'venue' => (string) ($row->venue ?? ''),
                    'scope' => (string) ($row->competition_scope ?? 'internal'),
                    'home_score' => $row->home_score !== null
                        ? (int) $row->home_score
                        : null,
                    'away_score' => $row->away_score !== null
                        ? (int) $row->away_score
                        : null,
                    'status' => (string) $row->status,
                    'goals' => [],
                    'cards' => [],
                ];
            }
        }

        return $this->attachMatchEvents($matches);
    }

    /**
     * List public club squad players without private notes.
     */
    public function listPublicSquads(): array
    {
        if (!Schema::hasTable('players')) {
            return [];
        }

        $hasCaptain = Schema::hasColumn('players', 'is_captain');
        $teamNames = [];
        if (Schema::hasTable('team_profile')) {
            $profiles = DB::table('team_profile')->get();
            foreach ($profiles as $profile) {
                $teamNames[(int) $profile->id] = (string) $profile->team_name;
            }
        }

        $players = DB::table('players')
            ->whereNotNull('team_id')
            ->orderBy('team_id')
            ->orderByRaw(
                "CASE lineup_role WHEN 'starter' THEN 1 "
                . "WHEN 'bench' THEN 2 ELSE 3 END"
            )
            ->orderBy('shirt_number')
            ->orderBy('full_name')
            ->get();

        return $players->map(function ($row) use ($hasCaptain, $teamNames) {
            $teamId = (int) ($row->team_id ?? 1);

            return [
                'id' => (int) $row->id,
                'team_id' => $teamId,
                'team_name' => $teamNames[$teamId] ?? ('Team #' . $teamId),
                'full_name' => (string) $row->full_name,
                'shirt_number' => $row->shirt_number !== null
                    ? (int) $row->shirt_number
                    : null,
                'position' => (string) ($row->position ?? ''),
                'lineup_role' => (string) ($row->lineup_role ?? 'reserve'),
                'is_captain' => $hasCaptain
                    ? (bool) ($row->is_captain ?? false)
                    : false,
                'availability' => (string) ($row->availability ?? 'available'),
                'appearances' => (int) ($row->appearances ?? 0),
                'goals' => (int) ($row->goals ?? 0),
            ];
        })->all();
    }

    /**
     * List school competitions with teams and rosters.
     */
    public function listTournaments(): array
    {
        if (!Schema::hasTable('school_competitions')) {
            return [];
        }

        $competitions = DB::table('school_competitions')
            ->orderByDesc('id')
            ->get();

        $teamsByComp = Schema::hasTable('competition_teams')
            ? DB::table('competition_teams')
                ->orderBy('group_name')
                ->orderBy('team_name')
                ->get()
                ->groupBy('competition_id')
            : collect();

        $rostersByTeam = collect();
        if (
            Schema::hasTable('competition_team_players')
            && Schema::hasTable('players')
        ) {
            $hasRosterCap = Schema::hasColumn(
                'competition_team_players',
                'is_captain'
            );
            $rostersByTeam = DB::table('competition_team_players as ctp')
                ->join('players as p', 'p.id', '=', 'ctp.player_id')
                ->select([
                    'ctp.competition_team_id',
                    'ctp.shirt_number',
                    'ctp.position',
                    'ctp.lineup_role',
                    $hasRosterCap
                        ? 'ctp.is_captain'
                        : DB::raw('0 as is_captain'),
                    'p.full_name',
                    'p.appearances',
                    'p.goals',
                ])
                ->orderBy('ctp.shirt_number')
                ->orderBy('p.full_name')
                ->get()
                ->groupBy('competition_team_id');
        }

        return $competitions->map(function ($comp) use (
            $teamsByComp,
            $rostersByTeam
        ) {
            $teams = ($teamsByComp[$comp->id] ?? collect())
                ->map(function ($team) use ($rostersByTeam) {
                    $roster = ($rostersByTeam[$team->id] ?? collect())
                        ->map(function ($player) {
                            return [
                                'full_name' => (string) $player->full_name,
                                'shirt_number' => $player->shirt_number !== null
                                    ? (int) $player->shirt_number
                                    : null,
                                'position' => (string) ($player->position ?? ''),
                                'lineup_role' => (string) (
                                    $player->lineup_role ?? 'starter'
                                ),
                                'is_captain' => (bool) (
                                    $player->is_captain ?? false
                                ),
                                'appearances' => (int) ($player->appearances ?? 0),
                                'goals' => (int) ($player->goals ?? 0),
                            ];
                        })
                        ->values()
                        ->all();

                    return [
                        'id' => (int) $team->id,
                        'team_name' => (string) $team->team_name,
                        'group_name' => (string) ($team->group_name ?? ''),
                        'players' => $roster,
                    ];
                })
                ->values()
                ->all();

            return [
                'id' => (int) $comp->id,
                'name' => (string) $comp->name,
                'season' => (string) ($comp->season ?? ''),
                'format' => (string) ($comp->format ?? 'round_robin'),
                'scope' => (string) ($comp->scope ?? 'internal'),
                'starts_on' => !empty($comp->starts_on)
                    ? (string) $comp->starts_on
                    : null,
                'ends_on' => !empty($comp->ends_on)
                    ? (string) $comp->ends_on
                    : null,
                'venue' => (string) ($comp->venue ?? ''),
                'status' => (string) ($comp->status ?? 'planning'),
                'notes' => (string) ($comp->notes ?? ''),
                'teams' => $teams,
            ];
        })->all();
    }

    /**
     * List fan-targeted announcements from news_announcements.
     */
    public function listFanAnnouncements(bool $includeDrafts): array
    {
        if (!Schema::hasTable('news_announcements')) {
            return [];
        }

        $userCol = Schema::hasColumn('users', 'full_name')
            ? 'full_name'
            : 'name';

        $query = DB::table('news_announcements as n')
            ->leftJoin('users as u', 'u.id', '=', 'n.created_by')
            ->select([
                'n.id',
                'n.title',
                'n.body',
                'n.is_published',
                'n.target_audience',
                'n.created_by',
                'n.created_at',
                'n.updated_at',
                "u.{$userCol} as author_name",
            ])
            ->where('n.target_audience', 'fan')
            ->orderByDesc('n.created_at')
            ->orderByDesc('n.id');

        if (!$includeDrafts) {
            $query->where('n.is_published', true);
        }

        return $query->get()->map(function ($row) {
            return [
                'id' => (int) $row->id,
                'title' => (string) $row->title,
                'body' => (string) $row->body,
                'is_published' => (bool) $row->is_published,
                'target_audience' => (string) $row->target_audience,
                'author_name' => (string) ($row->author_name ?? 'Admin'),
                'created_at' => (string) $row->created_at,
                'updated_at' => (string) $row->updated_at,
            ];
        })->all();
    }

    /**
     * Find a fan-targeted announcement by ID.
     */
    public function findFanAnnouncement(int $id): ?array
    {
        $record = FanAnnouncement::query()
            ->where('id', $id)
            ->where('target_audience', 'fan')
            ->first();

        return $record ? $record->toArray() : null;
    }

    /**
     * Create a new fan-targeted announcement and return its ID.
     */
    public function createFanAnnouncement(array $data): int
    {
        $record = FanAnnouncement::query()->create($data);

        return (int) $record->id;
    }

    /**
     * Update an existing fan-targeted announcement.
     */
    public function updateFanAnnouncement(int $id, array $data): bool
    {
        $record = FanAnnouncement::query()
            ->where('id', $id)
            ->where('target_audience', 'fan')
            ->first();

        if (!$record) {
            return false;
        }

        return (bool) $record->update($data);
    }

    /**
     * Delete a fan-targeted announcement by ID.
     */
    public function deleteFanAnnouncement(int $id): bool
    {
        return FanAnnouncement::query()
            ->where('id', $id)
            ->where('target_audience', 'fan')
            ->delete() > 0;
    }

    /**
     * Attach goal and card event summaries onto match arrays.
     */
    private function attachMatchEvents(array $matches): array
    {
        if ($matches === []) {
            return [];
        }

        $fixtureGoals = collect();
        $compGoals = collect();
        if (Schema::hasTable('match_goals')) {
            $goalRows = DB::table('match_goals')
                ->orderBy('minute')
                ->get();
            $fixtureGoals = $goalRows
                ->whereNotNull('fixture_id')
                ->groupBy('fixture_id');
            $compGoals = $goalRows
                ->whereNotNull('competition_match_id')
                ->groupBy('competition_match_id');
        }

        $fixtureCards = collect();
        $compCards = collect();
        if (Schema::hasTable('player_cards')) {
            $cardRows = DB::table('player_cards')
                ->orderBy('minute')
                ->get();
            $fixtureCards = $cardRows
                ->whereNotNull('fixture_id')
                ->groupBy('fixture_id');
            $compCards = $cardRows
                ->whereNotNull('competition_match_id')
                ->groupBy('competition_match_id');
        }

        return array_map(function (array $match) use (
            $fixtureGoals,
            $compGoals,
            $fixtureCards,
            $compCards
        ) {
            $id = $match['id'];
            $isComp = $match['match_type'] === 'competition_match';

            $goals = $isComp
                ? ($compGoals[$id] ?? collect())
                : ($fixtureGoals[$id] ?? collect());
            $cards = $isComp
                ? ($compCards[$id] ?? collect())
                : ($fixtureCards[$id] ?? collect());

            $match['goals'] = $goals->map(function ($g) {
                return [
                    'player_name' => (string) $g->player_name,
                    'team_name' => (string) ($g->team_name ?? ''),
                    'minute' => (int) $g->minute,
                ];
            })->values()->all();

            $match['cards'] = $cards->map(function ($c) {
                return [
                    'player_name' => (string) $c->player_name,
                    'team_name' => (string) ($c->team_name ?? ''),
                    'card_type' => (string) $c->card_type,
                    'minute' => (int) $c->minute,
                ];
            })->values()->all();

            return $match;
        }, $matches);
    }
}
