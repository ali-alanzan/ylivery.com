<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Auth\ChangePasswordRequest;
use App\Http\Requests\Api\Auth\CustomerRegisterRequest;
use App\Http\Requests\Api\Auth\EditProfileRequest;
use App\Http\Requests\Api\Auth\LoginRequest;
use App\Http\Requests\Api\Auth\VerifyRequest;
use App\Services\UserService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function __construct(
        protected UserService $userService,
    ) {}

    public function register(CustomerRegisterRequest $request)
    {
        return $this->userService->registerCustomer($request->validated());
    }

    public function verifyPhone(VerifyRequest $request)
    {
        return $this->userService->verifyUserByPhone($request->validated());
    }

    public function login(LoginRequest $request)
    {
        return $this->userService->login($request->validated());
    }

    public function logout(Request $request)
    {
        $user = $request->user();
        if ($user) {
            $currentToken = $user->currentAccessToken();
            if ($currentToken) {
                $user->tokens()->where('id', $currentToken->id)->delete();
            }
        }

        return ApiResponse::success(null, __('messages.logged_out_successfully'));
    }

    /**
     * Revoke the current token and issue a new one (mobile-friendly session rotation).
     */
    public function refresh(Request $request)
    {
        $user = $request->user();
        $currentToken = $user->currentAccessToken();
        if ($currentToken) {
            $user->tokens()->where('id', $currentToken->id)->delete();
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return ApiResponse::success([
            'token' => $token,
            'user' => $user->fresh(),
        ], __('Token refreshed successfully.'));
    }

    public function profile()
    {
        $user = Auth::user();

        return ApiResponse::success($user, __('Profile retrieved successfully.'));
    }

    public function deleteAccount()
    {
        return $this->userService->deleteAccount();
    }

    public function editProfile(EditProfileRequest $request)
    {
        $user = Auth::user();
        $updated = $this->userService->updateUser($user, $request->validated());

        return ApiResponse::success($updated, __('Profile updated successfully.'));
    }

    public function changePassword(ChangePasswordRequest $request)
    {
        return $this->userService->changePassword($request->validated());
    }
}
