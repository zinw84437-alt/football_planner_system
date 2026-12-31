<?php

/**
 * Service implementation for personal account profile editing across all roles.
 *
 * @category Service
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Services;

use App\Contracts\Daos\ProfileDaoInterface;
use App\Contracts\Services\ProfileServiceInterface;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use InvalidArgumentException;

/**
 * SystemName : Football Planner System
 * ModuleName : Profile
 */
class ProfileService implements ProfileServiceInterface
{
    /**
     * Profile DAO instance.
     *
     * @var ProfileDaoInterface
     */
    private ProfileDaoInterface $dao;

    /**
     * Create a new service instance.
     */
    public function __construct(ProfileDaoInterface $dao)
    {
        $this->dao = $dao;
    }

    /**
     * Get the authenticated user's profile data.
     */
    public function getProfile(?User $user): array
    {
        if (!$user) {
            throw new InvalidArgumentException('Authentication required.');
        }

        return $this->dao->findUserProfile((int) $user->id);
    }

    /**
     * Update personal profile fields and optional password.
     */
    public function updateProfile(?User $user, array $payload): array
    {
        if (!$user) {
            throw new InvalidArgumentException('Authentication required.');
        }

        $userId = (int) $user->id;
        $email = trim((string) $payload['email']);

        if ($this->dao->emailExistsForOther($email, $userId)) {
            throw new InvalidArgumentException(
                'This email is already in use by another account.'
            );
        }

        $newPassword = trim((string) ($payload['new_password'] ?? ''));

        $this->dao->updateUserProfile($userId, [
            'full_name' => trim((string) $payload['full_name']),
            'email' => $email,
            'phone' => trim((string) ($payload['phone'] ?? '')),
            'bio' => trim((string) ($payload['bio'] ?? '')),
            'hashed_password' => $newPassword !== ''
                ? Hash::make($newPassword)
                : null,
        ]);

        return $this->dao->findUserProfile($userId);
    }

    /**
     * Store uploaded profile avatar image and return updated profile.
     */
    public function uploadAvatar(?User $user, UploadedFile $file): array
    {
        if (!$user) {
            throw new InvalidArgumentException('Authentication required.');
        }

        $dir = public_path('uploads/avatars');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $ext = $file->getClientOriginalExtension() ?: 'png';
        $filename = 'avatar_' . $user->id . '_' . time() . '.' . $ext;
        $file->move($dir, $filename);

        $this->dao->updateProfileImage(
            (int) $user->id,
            'uploads/avatars/' . $filename
        );

        return $this->dao->findUserProfile((int) $user->id);
    }
}
