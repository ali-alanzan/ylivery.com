<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\Admin\StoreRequest;
use App\Http\Requests\Dashboard\Admin\UpdateRequest;
use App\Models\User;
use App\Services\UserService;

class AdminUserController extends Controller
{
    protected UserService $userService;

    public function __construct(UserService $userService)
    {
        $this->userService = $userService;
    }

    public function index()
    {
        $admins = $this->userService->paginateUsersByRole('admin', 20);

        return view('dashboard.admins.index', compact('admins'));
    }

    public function create()
    {
        return view('dashboard.admins.create');
    }

    public function store(StoreRequest $request)
    {
        $data = $request->validated();
        $data['role'] = 'admin';

        $this->userService->createUser($data);

        return redirect()
            ->route('admin.admins.index')
            ->with('success', __('Admin created successfully'));
    }

    public function edit(User $admin)
    {
        return view('dashboard.admins.edit', compact('admin'));
    }

    public function update(UpdateRequest $request, User $admin)
    {
        $data = $request->validated();
        $data['role'] = 'admin';

        // If password empty, let UserService/update logic skip changing it
        if (empty($data['password'])) {
            unset($data['password'], $data['password_confirmation']);
        }

        $this->userService->updateUser($admin, $data);

        return redirect()
            ->route('admin.admins.index')
            ->with('success', __('Admin updated successfully'));
    }

    public function destroy(User $admin)
    {
        $this->userService->deleteUser($admin);

        return redirect()
            ->route('admin.admins.index')
            ->with('success', __('Admin deleted successfully'));
    }
}
