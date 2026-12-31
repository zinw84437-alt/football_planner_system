<?php

/**
 * Data access implementation for private coach-to-admin requirement reports.
 *
 * @category Dao
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Daos;

use App\Contracts\Daos\ReportDaoInterface;
use App\Models\TeamRequirement;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * SystemName : Football Planner System
 * ModuleName : Reports
 */
class ReportDao implements ReportDaoInterface
{
    /**
     * List all reports for Admin or reports submitted by a specific Coach.
     */
    public function listReports(
        ?int $submittedByUserId = null,
        ?int $teamId = null,
        ?int $competitionTeamId = null
    ): array {
        $userCol = Schema::hasColumn('users', 'full_name')
            ? 'full_name'
            : 'name';

        $query = DB::table('team_requirements as r')
            ->leftJoin('users as req', 'req.id', '=', 'r.requested_by')
            ->leftJoin('users as rev', 'rev.id', '=', 'r.reviewed_by')
            ->select([
                'r.id',
                'r.team_id',
                'r.competition_team_id',
                'r.team_name',
                'r.title',
                'r.category',
                'r.quantity',
                'r.priority',
                'r.status',
                'r.admin_seen',
                'r.coach_unread',
                'r.reviewed_by',
                'r.reviewed_at',
                'r.replied_at',
                'r.admin_note',
                'r.admin_reply',
                'r.notes',
                'r.requested_by',
                'r.created_at',
                'r.updated_at',
                "req.{$userCol} as coach_name",
                "rev.{$userCol} as reviewer_name",
            ])
            ->orderByDesc('r.created_at');

        if ($submittedByUserId !== null) {
            $query->where('r.requested_by', $submittedByUserId);
        }
        if ($competitionTeamId !== null) {
            $query->where('r.competition_team_id', $competitionTeamId);
        } elseif ($teamId !== null) {
            $query->where('r.team_id', $teamId);
        }

        return $query->get()->map(function ($row) {
            $item = (array) $row;
            $item['id'] = (int) $item['id'];
            $item['team_id'] = $item['team_id'] !== null
                ? (int) $item['team_id']
                : null;
            $item['competition_team_id'] = $item['competition_team_id'] !== null
                ? (int) $item['competition_team_id']
                : null;
            $item['admin_seen'] = (bool) $item['admin_seen'];
            $item['coach_unread'] = (bool) $item['coach_unread'];
            $item['requested_by'] = $item['requested_by'] !== null
                ? (int) $item['requested_by']
                : null;

            return $item;
        })->all();
    }

    /**
     * Find a single report by ID.
     *
     * @return array<string, mixed>|null
     */
    public function findReport(int $id): ?array
    {
        $row = TeamRequirement::query()->find($id);
        if (!$row) {
            return null;
        }

        $data = $row->toArray();
        $data['admin_seen'] = (bool) $data['admin_seen'];
        $data['coach_unread'] = (bool) $data['coach_unread'];

        return $data;
    }

    /**
     * Create a new private report and return its ID.
     *
     * @param array<string, mixed> $data
     */
    public function createReport(array $data): int
    {
        $report = TeamRequirement::query()->create($data);

        return (int) $report->id;
    }

    /**
     * Update a report by ID.
     *
     * @param array<string, mixed> $data
     */
    public function updateReport(int $id, array $data): bool
    {
        $report = TeamRequirement::query()->find($id);
        if (!$report) {
            return false;
        }

        return (bool) $report->update($data);
    }

    /**
     * Delete a report by ID.
     */
    public function deleteReport(int $id): bool
    {
        return TeamRequirement::query()->where('id', $id)->delete() > 0;
    }

    /**
     * Resolve team display name for a varsity or competition team ID.
     */
    public function resolveTeamName(
        int $teamId,
        ?int $competitionTeamId = null
    ): string {
        if ($competitionTeamId !== null && Schema::hasTable('competition_teams')) {
            $compName = DB::table('competition_teams')
                ->where('id', $competitionTeamId)
                ->value('team_name');
            if ($compName) {
                return (string) $compName;
            }
        }

        if (Schema::hasTable('team_profile')) {
            $name = DB::table('team_profile')
                ->where('id', $teamId)
                ->value('team_name');
            if ($name) {
                return (string) $name;
            }
        }

        if (Schema::hasTable('teams')) {
            $name = DB::table('teams')
                ->where('id', $teamId)
                ->value('team_name');
            if ($name) {
                return (string) $name;
            }
        }

        return $competitionTeamId !== null
            ? 'Competition Team #' . $competitionTeamId
            : 'Team #' . $teamId;
    }
}
