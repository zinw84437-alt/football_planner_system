<?php

/**
 * Data access implementation for fixtures, results, events, and standings.
 *
 * @category Dao
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Daos;

use App\Contracts\Daos\FixtureDaoInterface;
use App\Models\CompetitionMatch;
use App\Models\Fixture;
use App\Models\MatchGoal;
use App\Models\MatchInjury;
use App\Models\PlayerCard;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * SystemName : Football Planner System
 * ModuleName : Fixtures
 */
class FixtureDao implements FixtureDaoInterface
{
    /**
     * List all club/varsity and internal fixtures ordered by kickoff.
     *
     * @return list<array<string, mixed>>
     */
    public function listFixtures(): array
    {
        return Fixture::query()
            ->orderByDesc('kickoff')
            ->get()
            ->map(function (Fixture $fixture) {
                $row = $fixture->toArray();
                $row['match_type'] = 'fixture';

                return $row;
            })
            ->all();
    }

    /**
     * Find a single fixture by ID.
     *
     * @return array<string, mixed>|null
     */
    public function findFixture(int $id): ?array
    {
        $fixture = Fixture::query()->find($id);
        if (!$fixture) {
            return null;
        }

        $row = $fixture->toArray();
        $row['match_type'] = 'fixture';

        return $row;
    }

    /**
     * Create a fixture and return its ID.
     *
     * @param array<string, mixed> $data
     */
    public function createFixture(array $data): int
    {
        if (!Schema::hasColumn('fixtures', 'scope')) {
            unset($data['scope']);
        }

        $fixture = Fixture::query()->create($data);

        return (int) $fixture->id;
    }

    /**
     * Update a fixture by ID.
     *
     * @param array<string, mixed> $data
     */
    public function updateFixture(int $id, array $data): bool
    {
        $fixture = Fixture::query()->find($id);
        if (!$fixture) {
            return false;
        }

        return (bool) $fixture->update($data);
    }

    /**
     * Delete a fixture by ID.
     */
    public function deleteFixture(int $id): bool
    {
        return Fixture::query()->where('id', $id)->delete() > 0;
    }

    /**
     * List all school competitions with their teams for scheduling.
     *
     * @return list<array<string, mixed>>
     */
    public function listCompetitionsWithTeams(): array
    {
        $competitions = DB::table('school_competitions')
            ->orderByDesc('id')
            ->get();

        $teamsByComp = DB::table('competition_teams')
            ->orderBy('team_name')
            ->get()
            ->groupBy('competition_id');

        $result = [];
        foreach ($competitions as $comp) {
            $teams = ($teamsByComp[$comp->id] ?? collect())
                ->map(function ($team) {
                    return [
                        'id' => (int) $team->id,
                        'team_name' => $team->team_name,
                        'group_name' => $team->group_name,
                    ];
                })
                ->values()
                ->all();

            $result[] = [
                'id' => (int) $comp->id,
                'name' => $comp->name,
                'season' => $comp->season,
                'format' => $comp->format ?? 'round_robin',
                'venue' => $comp->venue,
                'scope' => $comp->scope ?? 'internal',
                'rules_json' => $comp->rules_json ?? null,
                'teams' => $teams,
            ];
        }

        return $result;
    }

    /**
     * List competition matches with team names resolved.
     *
     * @return list<array<string, mixed>>
     */
    public function listCompetitionMatches(?int $competitionId = null): array
    {
        $hasPlaceholder = Schema::hasColumn(
            'competition_matches',
            'home_placeholder'
        );
        $hasStage = Schema::hasColumn('competition_matches', 'stage');
        $hasDecided = Schema::hasColumn(
            'competition_matches',
            'decided_winner_id'
        );
        $hasScope = Schema::hasColumn('school_competitions', 'scope');

        $query = DB::table('competition_matches as m')
            ->join('school_competitions as c', 'c.id', '=', 'm.competition_id')
            ->leftJoin('competition_teams as ht', 'ht.id', '=', 'm.home_team_id')
            ->leftJoin('competition_teams as at', 'at.id', '=', 'm.away_team_id')
            ->select([
                'm.id',
                'm.competition_id',
                'c.name as competition_name',
                $hasScope
                    ? 'c.scope as competition_scope'
                    : DB::raw("'internal' as competition_scope"),
                'm.group_name',
                $hasStage ? 'm.stage' : DB::raw("'group' as stage"),
                'm.home_team_id',
                $hasPlaceholder
                    ? DB::raw(
                        "COALESCE(ht.team_name, m.home_placeholder, 'TBD') as home_team"
                    )
                    : DB::raw("COALESCE(ht.team_name, 'TBD') as home_team"),
                'm.away_team_id',
                $hasPlaceholder
                    ? DB::raw(
                        "COALESCE(at.team_name, m.away_placeholder, 'TBD') as away_team"
                    )
                    : DB::raw("COALESCE(at.team_name, 'TBD') as away_team"),
                'm.kickoff',
                'm.venue',
                'm.home_score',
                'm.away_score',
                $hasDecided
                    ? 'm.decided_winner_id'
                    : DB::raw('NULL as decided_winner_id'),
                'm.status',
            ])
            ->orderByDesc('m.kickoff');

        if ($competitionId !== null) {
            $query->where('m.competition_id', $competitionId);
        }

        return $query->get()->map(function ($row) {
            $data = (array) $row;
            $data['match_type'] = 'competition_match';

            return $data;
        })->all();
    }

    /**
     * Find a single competition match by ID.
     *
     * @return array<string, mixed>|null
     */
    public function findCompetitionMatch(int $id): ?array
    {
        $hasPlaceholder = Schema::hasColumn(
            'competition_matches',
            'home_placeholder'
        );
        $hasStage = Schema::hasColumn('competition_matches', 'stage');
        $hasDecided = Schema::hasColumn(
            'competition_matches',
            'decided_winner_id'
        );

        $row = DB::table('competition_matches as m')
            ->join('school_competitions as c', 'c.id', '=', 'm.competition_id')
            ->leftJoin('competition_teams as ht', 'ht.id', '=', 'm.home_team_id')
            ->leftJoin('competition_teams as at', 'at.id', '=', 'm.away_team_id')
            ->select([
                'm.id',
                'm.competition_id',
                'c.name as competition_name',
                'm.group_name',
                $hasStage ? 'm.stage' : DB::raw("'group' as stage"),
                'm.home_team_id',
                $hasPlaceholder
                    ? DB::raw(
                        "COALESCE(ht.team_name, m.home_placeholder, 'TBD') as home_team"
                    )
                    : DB::raw("COALESCE(ht.team_name, 'TBD') as home_team"),
                'm.away_team_id',
                $hasPlaceholder
                    ? DB::raw(
                        "COALESCE(at.team_name, m.away_placeholder, 'TBD') as away_team"
                    )
                    : DB::raw("COALESCE(at.team_name, 'TBD') as away_team"),
                'm.kickoff',
                'm.venue',
                'm.home_score',
                'm.away_score',
                $hasDecided
                    ? 'm.decided_winner_id'
                    : DB::raw('NULL as decided_winner_id'),
                'm.status',
            ])
            ->where('m.id', $id)
            ->first();

        if (!$row) {
            return null;
        }

        $data = (array) $row;
        $data['match_type'] = 'competition_match';

        return $data;
    }

    /**
     * Create a competition match and return its ID.
     *
     * @param array<string, mixed> $data
     */
    public function createCompetitionMatch(array $data): int
    {
        $match = CompetitionMatch::query()->create($data);

        return (int) $match->id;
    }

    /**
     * Update a competition match by ID.
     *
     * @param array<string, mixed> $data
     */
    public function updateCompetitionMatch(int $id, array $data): bool
    {
        $match = CompetitionMatch::query()->find($id);
        if (!$match) {
            return false;
        }

        return (bool) $match->update($data);
    }

    /**
     * Delete a competition match by ID.
     */
    public function deleteCompetitionMatch(int $id): bool
    {
        return CompetitionMatch::query()->where('id', $id)->delete() > 0;
    }

    /**
     * List goal, card, and injury events for a fixture or competition match.
     *
     * @return array<string, list<array<string, mixed>>>
     */
    public function listMatchEvents(string $matchType, int $matchId): array
    {
        $column = $matchType === 'competition_match'
            ? 'competition_match_id'
            : 'fixture_id';

        $goals = [];
        if (Schema::hasTable('match_goals')) {
            $goals = MatchGoal::query()
                ->where($column, $matchId)
                ->orderBy('minute')
                ->get()
                ->toArray();
        }

        $cards = PlayerCard::query()
            ->where($column, $matchId)
            ->orderBy('minute')
            ->get()
            ->toArray();

        $injuries = MatchInjury::query()
            ->where($column, $matchId)
            ->orderBy('minute')
            ->get()
            ->toArray();

        return [
            'goals' => $goals,
            'cards' => $cards,
            'injuries' => $injuries,
        ];
    }

    /**
     * Create a goal event and return its ID.
     *
     * @param array<string, mixed> $data
     */
    public function createGoalEvent(array $data): int
    {
        $goal = MatchGoal::query()->create($data);

        return (int) $goal->id;
    }

    /**
     * Create a card event and return its ID.
     *
     * @param array<string, mixed> $data
     */
    public function createCardEvent(array $data): int
    {
        $card = PlayerCard::query()->create($data);

        return (int) $card->id;
    }

    /**
     * Create an injury event and return its ID.
     *
     * @param array<string, mixed> $data
     */
    public function createInjuryEvent(array $data): int
    {
        $injury = MatchInjury::query()->create($data);

        return (int) $injury->id;
    }

    /**
     * Delete an event by category and ID.
     *
     * @return array<string, mixed>|null
     */
    public function deleteEvent(string $eventType, int $eventId): ?array
    {
        $model = match ($eventType) {
            'goal' => MatchGoal::query()->find($eventId),
            'card' => PlayerCard::query()->find($eventId),
            'injury' => MatchInjury::query()->find($eventId),
            default => null,
        };

        if (!$model) {
            return null;
        }

        $snapshot = $model->toArray();
        $model->delete();

        return $snapshot;
    }

    /**
     * List players with goal and discipline stats.
     *
     * @return list<array<string, mixed>>
     */
    public function listPlayersWithStats(): array
    {
        $cardCounts = DB::table('player_cards')
            ->whereNotNull('player_id')
            ->selectRaw(
                "player_id,
                SUM(CASE WHEN card_type = 'yellow' THEN 1 ELSE 0 END) as yellow_cards,
                SUM(CASE WHEN card_type = 'red' THEN 1 ELSE 0 END) as red_cards"
            )
            ->groupBy('player_id')
            ->get()
            ->keyBy('player_id');

        $injuryCounts = DB::table('match_injuries')
            ->whereNotNull('player_id')
            ->selectRaw('player_id, COUNT(*) as injury_count')
            ->groupBy('player_id')
            ->get()
            ->keyBy('player_id');

        return DB::table('players')
            ->orderByDesc('goals')
            ->orderByDesc('appearances')
            ->orderBy('shirt_number')
            ->get()
            ->map(function ($player) use ($cardCounts, $injuryCounts) {
                $cards = $cardCounts[$player->id] ?? null;
                $injuries = $injuryCounts[$player->id] ?? null;

                return [
                    'id' => (int) $player->id,
                    'team_id' => $player->team_id !== null
                        ? (int) $player->team_id
                        : null,
                    'full_name' => $player->full_name,
                    'shirt_number' => $player->shirt_number,
                    'position' => $player->position,
                    'availability' => $player->availability,
                    'appearances' => (int) $player->appearances,
                    'goals' => (int) $player->goals,
                    'yellow_cards' => (int) ($cards->yellow_cards ?? 0),
                    'red_cards' => (int) ($cards->red_cards ?? 0),
                    'injuries' => (int) ($injuries->injury_count ?? 0),
                ];
            })
            ->all();
    }

    /**
     * List yellow and red card totals per team inside a competition.
     */
    public function listCompetitionCardCounts(int $competitionId): array
    {
        if (!Schema::hasTable('player_cards')) {
            return [];
        }

        $rows = DB::table('player_cards as pc')
            ->join(
                'competition_matches as cm',
                'cm.id',
                '=',
                'pc.competition_match_id'
            )
            ->where('cm.competition_id', $competitionId)
            ->selectRaw(
                "pc.team_name,
                SUM(CASE WHEN pc.card_type = 'yellow' THEN 1 ELSE 0 END) as yellow_cards,
                SUM(CASE WHEN pc.card_type = 'red' THEN 1 ELSE 0 END) as red_cards"
            )
            ->groupBy('pc.team_name')
            ->get();

        $map = [];
        foreach ($rows as $row) {
            $teamName = trim((string) ($row->team_name ?? ''));
            if ($teamName === '') {
                continue;
            }
            $map[$teamName] = [
                'yellow' => (int) ($row->yellow_cards ?? 0),
                'red' => (int) ($row->red_cards ?? 0),
            ];
        }

        return $map;
    }

    /**
     * Increment a player's goal count.
     */
    public function incrementPlayerGoals(int $playerId, int $delta): void
    {
        $player = DB::table('players')->where('id', $playerId)->first();
        if (!$player) {
            return;
        }

        $nextGoals = max(0, (int) $player->goals + $delta);
        DB::table('players')
            ->where('id', $playerId)
            ->update(['goals' => $nextGoals]);
    }

    /**
     * Increment appearances for active players in a team.
     */
    public function incrementTeamAppearances(int $teamId = 1): void
    {
        DB::table('players')
            ->where('team_id', $teamId)
            ->where('availability', 'available')
            ->whereIn('lineup_role', ['starter', 'bench'])
            ->increment('appearances');
    }

    /**
     * Mark a player as injured with optional note.
     */
    public function markPlayerInjured(int $playerId, string $note): void
    {
        DB::table('players')
            ->where('id', $playerId)
            ->update([
                'availability' => 'injured',
                'availability_note' => $note,
                'availability_updated_at' => now(),
            ]);
    }
}
