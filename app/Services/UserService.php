<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserOtp;
use App\Repositories\UserRepository;
use App\Support\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class UserService
{
    protected $userRepository;

    public function __construct(UserRepository $userRepository)
    {
        $this->userRepository = $userRepository;
    }

    /**
     * Normalize phone to always be stored with the 05 prefix.
     *
     * Examples:
     *  "0512345678" -> "0512345678"
     *  "0512345678"  -> "0512345678"
     *  "12345678"    -> "0512345678"
     */
    protected function normalizePhone(string $phone): string
    {
        // Keep only digits
        $digits = preg_replace('/\D+/', '', $phone ?? '');

        // Strip leading 05 if present (because we will add it ourselves)
        if (str_starts_with($digits, '05')) {
            $digits = substr($digits, 2);
        }

        return '05'.$digits;
    }

    public function createUser(array $data)
    {
        $userData = [
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $this->normalizePhone($data['phone']),
            'password' => Hash::make($data['password']),
            'is_active' => $data['is_active'] ?? true,
            'is_verified' => $data['is_verified'] ?? false,
            'role' => $data['role'] ?? 'delivery',
            'restaurant_id' => $data['restaurant_id'] ?? null,
            'restaurant_branch_id' => $data['restaurant_branch_id'] ?? null,
        ];

        if (isset($data['image'])) {
            $userData['image'] = $data['image']->store('uploads/users', 'public');
        }
        $user = $this->userRepository->create($userData);

        return $user;
    }

    public function updateUser(User $user, array $data)
    {
        $userData = [
            'name' => $data['name'],
            'email' => array_key_exists('email', $data) ? $data['email'] : $user->email,
            'phone' => $this->normalizePhone($data['phone']),
            'is_active' => $data['is_active'] ?? true,
            'is_verified' => $data['is_verified'] ?? false,
            'role' => $data['role'] ?? 'delivery',
        ];

        // Update password if provided
        if (! empty($data['password'])) {
            $userData['password'] = Hash::make($data['password']);
        }

        // Update restaurant/branch associations if provided
        if (isset($data['restaurant_id'])) {
            $userData['restaurant_id'] = $data['restaurant_id'];
        }
        if (isset($data['restaurant_branch_id'])) {
            $userData['restaurant_branch_id'] = $data['restaurant_branch_id'];
        }

        if (isset($data['image'])) {
            if ($user->image) {
                Storage::disk('public')->delete($user->image);
            }
            $userData['image'] = $data['image']->store('uploads/users', 'public');
        }

        return $this->userRepository->update($user, $userData);
    }

    public function deleteUser(User $user)
    {
        return $this->userRepository->delete($user);
    }

    public function findUserByEmail(string $email): ?User
    {
        return $this->userRepository->findByEmail($email);
    }

    public function findUserByPhone(string $phone): ?User
    {
        return $this->userRepository->findByPhone($phone);
    }

    public function verifyUserByEmail(array $data): JsonResponse
    {
        $user = $this->findUserByEmail($data['email']);
        if (! $user) {
            return ApiResponse::error(__('messages.user_not_found'), 404);
        }
        $token = $user->createToken('auth_token')->plainTextToken;

        return ApiResponse::success([
            'token' => $token,
            'user' => $user,
        ], __('messages.email_verified_successfully'));
    }

    public function verifyUserByPhone(array $data): JsonResponse
    {
        $phone = $this->normalizePhone($data['phone']);
        $user = $this->findUserByPhone($phone);
        if (! $user) {
            return ApiResponse::error(__('messages.user_not_found'), 404);
        }

        // Find the OTP record
        $otp = UserOtp::where('phone', $phone)
            ->where('code', $data['code'])
            ->where('purpose', 'verify')
            ->where('expires_at', '>', now())
            ->whereNull('verified_at')
            ->first();

        if (! $otp) {
            return ApiResponse::error(__('messages.verification_code_invalid'), 422);
        }

        // Mark OTP as verified
        $otp->update(['verified_at' => now()]);

        // Mark user as verified
        $user->update(['is_verified' => true]);

        $token = $user->createToken('auth_token')->plainTextToken;

        return ApiResponse::success([
            'token' => $token,
            'user' => $user,
        ], __('messages.phone_verified_successfully'));
    }

    public function registerCustomer(array $data): JsonResponse
    {
        $userData = [
            'name' => $data['name'],
            'email' => $data['email'] ?? null,
            'phone' => $this->normalizePhone($data['phone']),
            'password' => Hash::make($data['password']),
            'is_active' => true,
            'is_verified' => false,
            'role' => 'customer',
        ];

        $user = $this->userRepository->create($userData);
        $token = $user->createToken('auth_token')->plainTextToken;

        return ApiResponse::success([
            'token' => $token,
            'user' => $user,
        ], __('Registration successful.'), 201);
    }

    public function login(array $data): JsonResponse
    {
        // Support logging in by email or phone (API LoginRequest currently uses phone)
        $user = null;

        if (isset($data['email'])) {
            $user = $this->findUserByEmail($data['email']);
        }

        if (! $user && isset($data['phone'])) {
            $user = $this->findUserByPhone($this->normalizePhone($data['phone']));
        }

        if (! $user) {
            return ApiResponse::error(__('messages.user_not_found'), 404);
        }

        if (! $user->is_active) {
            return ApiResponse::error(__('messages.you_account_is_inactivated'), 422);
        }

        if (! Hash::check($data['password'], $user->password)) {
            return ApiResponse::error(__('messages.invalid_password'), 422);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return ApiResponse::success([
            'token' => $token,
            'user' => $user,
        ], __('messages.user_loged_successfully'));
    }

    public function deleteAccount(): JsonResponse
    {
        $user = Auth::user();
        if ($user) {
            $this->userRepository->delete($user);

            return ApiResponse::success(null, __('Your account has been deleted.'));
        }

        return ApiResponse::error(__('No authenticated user found.'), 401);
    }

    public function changePassword(array $data): JsonResponse
    {
        $user = Auth::user();
        if (! $user) {
            return ApiResponse::error(__('No authenticated user found.'), 401);
        }

        if (! Hash::check($data['current_password'], $user->password)) {
            return ApiResponse::error(__('messages.current_password_does_not_match'), 422);
        }

        $data['password'] = Hash::make($data['password']);
        $this->userRepository->update($user, $data);

        return ApiResponse::success(null, __('messages.password_changed_successfully'));
    }

    public function resetPasswordSendOTP(array $data)
    {
        $user = $this->findUserByEmail($data['email']);
        if (! $user) {
            return response()->json([
                'message' => __('messages.user_not_found'),
            ], 404);
        }

        // Generate OTP code
        $code = 123456; // For testing, replace with: Str::random(6);

        // Create or update OTP record
        UserOtp::updateOrCreate(
            [
                'email' => $data['email'],
                'purpose' => 'reset_password',
            ],
            [
                'user_id' => $user->id,
                'code' => $code,
                'expires_at' => Carbon::now()->addMinutes(10),
                'verified_at' => null,
            ]
        );

        // Here send code to user (SMS/Email service)
        return response()->json([
            'message' => __('messages.password_reset_opt_code_sent'),
        ]);
    }

    public function resetPasswordVerifyOTP(array $data)
    {
        $user = $this->findUserByEmail($data['email']);
        if (! $user) {
            return response()->json([
                'message' => __('messages.user_not_found'),
            ], 404);
        }

        // Find the OTP record
        $otp = UserOtp::where('email', $data['email'])
            ->where('code', $data['code'])
            ->where('purpose', 'reset_password')
            ->where('expires_at', '>', now())
            ->whereNull('verified_at')
            ->first();

        if (! $otp) {
            return response()->json(['message' => __('messages.verification_code_invalid')], 422);
        }

        // Mark OTP as verified
        $otp->update(['verified_at' => now()]);

        // Generate reset token
        $resetToken = Str::uuid();

        DB::table('password_reset_tokens')->insert([
            'email' => $user->email,
            'token' => $resetToken,
            'created_at' => now(),
        ]);

        return response()->json([
            'message' => __('messages.password_reset_opt_code_is_verified'),
            'reset_token' => $resetToken,
        ]);
    }

    public function setNewPassword(array $data)
    {

        $record = DB::table('password_reset_tokens')->where('token', $data['reset_token'])->first();

        if (! $record || Carbon::parse($record->created_at)->addMinutes(15) < now()) {
            return response()->json(['message' => __('messages.invalid_or_expired_token')], 422);
        }

        $user = $this->findUserByEmail($record->email);

        if (! $user) {
            return response()->json(['message' => __('messages.user_not_found')], 404);
        }

        $user->update([
            'password' => Hash::make($data['password']),
        ]);

        // delete token after use
        DB::table('password_reset_tokens')->where('token', $data['reset_token'])->delete();

        return response()->json([
            'message' => __('messages.password_changed_successfully'),
        ]);
    }

    public function getUsersByRole(string $role)
    {
        return $this->userRepository->allByRole($role);
    }

    public function paginateUsersByRole(string $role, int $perPage = 15)
    {
        return $this->userRepository->paginateByRole($role, $perPage);
    }
}
