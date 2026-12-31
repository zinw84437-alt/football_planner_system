<?php

/**
 * Service implementation for admin user management.
 *
 * @category Service
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Services;

use App\Contracts\Daos\AdminUserDaoInterface;
use App\Contracts\Daos\ClubSettingsDaoInterface;
use App\Contracts\Services\AdminUserServiceInterface;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * SystemName : Football Planner System
 * ModuleName : AdminUser
 */
class AdminUserService implements AdminUserServiceInterface
{
    private AdminUserDaoInterface $adminUserDao;
    private ClubSettingsDaoInterface $clubSettingsDao;

    /**
     * Create a new AdminUserService instance.
     */
    public function __construct(
        AdminUserDaoInterface $adminUserDao,
        ClubSettingsDaoInterface $clubSettingsDao
    ) {
        $this->adminUserDao = $adminUserDao;
        $this->clubSettingsDao = $clubSettingsDao;
    }

    /**
     * Get users, unlinked players, competition teams, and club name.
     *
     * @return array<string, mixed>
     */
    public function getManageData(): array
    {
        $profile = $this->clubSettingsDao->getTeamProfile();

        return [
            'users' => $this->adminUserDao->listUsers(),
            'players' => $this->adminUserDao->listUnlinkedPlayers(),
            'competition_teams' => $this->adminUserDao->listCompetitionTeams(),
            'club_name' => (string) ($profile['team_name'] ?? 'Phoenix F.C'),
        ];
    }

    /**
     * Create a new Admin, Coach, or Player account.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function createAccount(array $data): array
    {
        $fullName = trim((string) ($data['full_name'] ?? ''));
        if ($this->adminUserDao->fullNameExists($fullName)) {
            return $this->fail(409, 'Username is already in use.');
        }

        $email = $this->generateInternalEmail($fullName);

        $role = (string) ($data['role'] ?? '');
        $playerCheck = $this->resolvePlayerLink($role, $data['player_id'] ?? null);
        if (! $playerCheck['ok']) {
            return $playerCheck;
        }

        $coachCheck = $this->resolveCoachAssignment($role, $data);
        if (! $coachCheck['ok']) {
            return $coachCheck;
        }

        $id = $this->adminUserDao->createUser([
            'full_name' => trim((string) ($data['full_name'] ?? '')),
            'email' => $email,
            'password_hash' => Hash::make((string) ($data['password'] ?? '')),
            'role' => $role,
            'player_id' => $playerCheck['player_id'],
            'coach_team_id' => $coachCheck['coach_team_id'],
            'coach_competition_team_id' => $coachCheck['coach_comp_team_id'],
            'is_active' => true,
        ]);

        return ['ok' => true, 'status' => 201, 'id' => $id];
    }

    /**
     * Update an existing user account.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function updateAccount(
        int $id,
        array $data,
        int $currentUserId
    ): array {
        $existing = $this->adminUserDao->findUserById($id);
        if (! $existing) {
            return $this->fail(404, 'Account not found.');
        }

        $fullName = trim((string) ($data['full_name'] ?? ''));
        if ($this->adminUserDao->fullNameExists($fullName, $id)) {
            return $this->fail(409, 'Username is already in use.');
        }

        $email = trim((string) ($existing->email ?? ''));
        if ($email === '') {
            $email = $this->generateInternalEmail($fullName, $id);
        }

        $role = (string) ($data['role'] ?? '');
        if ($id === $currentUserId && $role !== 'admin') {
            return $this->fail(422, 'Cannot change your own admin role.');
        }

        $wasActiveAdmin = $existing->role === 'admin' && $existing->isActive();
        if ($wasActiveAdmin && $role !== 'admin') {
            if ($this->adminUserDao->countOtherActiveAdmins($id) === 0) {
                return $this->fail(422, 'Another active admin is required.');
            }
        }

        $playerCheck = $this->resolvePlayerLink(
            $role,
            $data['player_id'] ?? null,
            $id
        );
        if (! $playerCheck['ok']) {
            return $playerCheck;
        }

        $coachCheck = $this->resolveCoachAssignment($role, $data);
        if (! $coachCheck['ok']) {
            return $coachCheck;
        }

        $password = (string) ($data['password'] ?? '');
        $payload = [
            'full_name' => $fullName,
            'email' => $email,
            'role' => $role,
            'player_id' => $playerCheck['player_id'],
            'coach_team_id' => $coachCheck['coach_team_id'],
            'coach_competition_team_id' => $coachCheck['coach_comp_team_id'],
        ];

        if ($password !== '') {
            $payload['password_hash'] = Hash::make($password);
        }

        $this->adminUserDao->updateUser($id, $payload);

        return ['ok' => true, 'status' => 200];
    }

    /**
     * Toggle active status of an account.
     *
     * @return array<string, mixed>
     */
    public function toggleActive(
        int $id,
        bool $isActive,
        int $currentUserId
    ): array {
        if ($id === $currentUserId) {
            return $this->fail(422, 'Cannot disable your own admin account.');
        }

        $existing = $this->adminUserDao->findUserById($id);
        if (! $existing) {
            return $this->fail(404, 'Account not found.');
        }

        $isAdmin = $existing->role === 'admin' && $existing->isActive();
        if ($isAdmin && ! $isActive) {
            if ($this->adminUserDao->countOtherActiveAdmins($id) === 0) {
                return $this->fail(422, 'Another active admin is required.');
            }
        }

        $this->adminUserDao->updateActiveStatus($id, $isActive);

        return ['ok' => true, 'status' => 200];
    }

    /**
     * Delete a user account.
     *
     * @return array<string, mixed>
     */
    public function deleteAccount(int $id, int $currentUserId): array
    {
        if ($id === $currentUserId) {
            return $this->fail(422, 'Cannot delete your own admin account.');
        }

        $existing = $this->adminUserDao->findUserById($id);
        if (! $existing) {
            return $this->fail(404, 'Account not found.');
        }

        if ($existing->role === 'admin' && $existing->isActive()) {
            if ($this->adminUserDao->countOtherActiveAdmins($id) === 0) {
                return $this->fail(422, 'Another active admin is required.');
            }
        }

        $this->adminUserDao->deleteUser($id);

        return ['ok' => true, 'status' => 200];
    }

    /**
     * Validate player link when role is player.
     *
     * @return array<string, mixed>
     */
    private function resolvePlayerLink(
        string $role,
        mixed $rawPlayerId,
        ?int $ignoreUserId = null
    ): array {
        if ($role !== 'player') {
            return ['ok' => true, 'player_id' => null];
        }

        $playerId = filter_var($rawPlayerId, FILTER_VALIDATE_INT);
        if ($playerId === false || $playerId <= 0) {
            return $this->fail(422, 'Please select a player to link.');
        }

        if (! $this->adminUserDao->playerExists($playerId)) {
            return $this->fail(422, 'Selected player was not found.');
        }

        if ($this->adminUserDao->isPlayerLinked($playerId, $ignoreUserId)) {
            return $this->fail(409, 'This player already has an account.');
        }

        return ['ok' => true, 'player_id' => (int) $playerId];
    }

    /**
     * Validate club or competition team link when role is coach.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function resolveCoachAssignment(string $role, array $data): array
    {
        if ($role !== 'coach') {
            return [
                'ok' => true,
                'coach_team_id' => null,
                'coach_comp_team_id' => null,
            ];
        }

        $rawRef = trim((string) ($data['coach_team_ref'] ?? ''));
        if ($rawRef === '' || $rawRef === 'club:1') {
            return [
                'ok' => true,
                'coach_team_id' => 1,
                'coach_comp_team_id' => null,
            ];
        }

        if (str_starts_with($rawRef, 'comp:')) {
            $compTeamId = filter_var(substr($rawRef, 5), FILTER_VALIDATE_INT);
            if ($compTeamId === false || $compTeamId <= 0) {
                return $this->fail(422, 'Invalid competition team selection.');
            }
            if (! $this->adminUserDao->competitionTeamExists($compTeamId)) {
                return $this->fail(422, 'Selected competition team not found.');
            }

            return [
                'ok' => true,
                'coach_team_id' => null,
                'coach_comp_team_id' => (int) $compTeamId,
            ];
        }

        return $this->fail(422, 'Invalid coach team assignment.');
    }

    /**
     * Generate a unique internal email address for username-based accounts.
     */
    private function generateInternalEmail(
        string $fullName,
        ?int $ignoreUserId = null
    ): string {
        $base = Str::slug($fullName, '-');
        if ($base === '') {
            $base = 'user';
        }

        $candidate = $base . '@ucsh.local';
        $suffix = 2;
        while ($this->adminUserDao->emailExists($candidate, $ignoreUserId)) {
            $candidate = $base . '-' . $suffix . '@ucsh.local';
            $suffix++;
        }

        return $candidate;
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
