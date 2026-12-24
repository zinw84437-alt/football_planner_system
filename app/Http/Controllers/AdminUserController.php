<?php

/**
 * Controller for admin user account management.
 *
 * @category Controller
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Http\Controllers;

use App\Http\Requests\StoreAdminUserRequest;
use App\Http\Requests\UpdateAdminUserRequest;
use App\Services\Contracts\AdminUserServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * SystemName : Football Planner System
 * ModuleName : AdminUser
 */
class AdminUserController extends Controller
{
    private AdminUserServiceInterface $adminUserService;

    /**
     * Create a new AdminUserController instance.
     */
    public function __construct(AdminUserServiceInterface $adminUserService)
    {
        $this->adminUserService = $adminUserService;
    }

    /**
     * Display the admin user management page.
     */
    public function index(): View
    {
        $data = $this->adminUserService->getManageData();

        return view('admin.users', $data);
    }

    /**
     * Return user accounts and link options as JSON.
     */
    public function list(): JsonResponse
    {
        return response()->json($this->adminUserService->getManageData());
    }

    /**
     * Create a new user account.
     */
    public function store(StoreAdminUserRequest $request): JsonResponse
    {
        $result = $this->adminUserService->createAccount(
            $request->validated()
        );

        return response()->json($result, (int) $result['status']);
    }

    /**
     * Update an existing user account.
     */
    public function update(
        UpdateAdminUserRequest $request,
        int $id
    ): JsonResponse {
        $result = $this->adminUserService->updateAccount(
            $id,
            $request->validated(),
            (int) Auth::id()
        );

        return response()->json($result, (int) $result['status']);
    }

    /**
     * Toggle active/disabled status of a user account.
     */
    public function toggleStatus(Request $request, int $id): JsonResponse
    {
        $isActive = (bool) $request->boolean('is_active');
        $result = $this->adminUserService->toggleActive(
            $id,
            $isActive,
            (int) Auth::id()
        );

        return response()->json($result, (int) $result['status']);
    }

    /**
     * Delete a user account.
     */
    public function destroy(int $id): JsonResponse
    {
        $result = $this->adminUserService->deleteAccount(
            $id,
            (int) Auth::id()
        );

        return response()->json($result, (int) $result['status']);
    }
}
