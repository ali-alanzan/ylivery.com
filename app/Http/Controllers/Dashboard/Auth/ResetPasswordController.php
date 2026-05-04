<?php

namespace App\Http\Controllers\Dashboard\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\Auth\ResetPasswordRequest;
use App\Http\Requests\Dashboard\Auth\VerifyOTPRequest;
use App\Services\UserService;
use Illuminate\Http\Request;

class ResetPasswordController extends Controller
{
    protected $userService;

    public function __construct(UserService $userService)
    {
        $this->userService = $userService;
    }

    /**
     * Show verify OTP form
     */
    public function showVerifyForm(Request $request)
    {
        $email = $request->session()->get('email') ?? $request->query('email');

        if (! $email) {
            return redirect()->route('dashboard.password.request')
                ->with('error', 'Please request a password reset first.');
        }

        return view('dashboard.auth.verify-otp', compact('email'));
    }

    /**
     * Verify OTP code
     */
    public function verifyOTP(VerifyOTPRequest $request)
    {
        $data = $request->validated();

        // Verify OTP using UserService
        $result = $this->userService->resetPasswordVerifyOTP($data);

        // If it's a JSON response, extract the reset token
        if ($result instanceof \Illuminate\Http\JsonResponse) {
            $responseData = $result->getData(true);

            if (isset($responseData['reset_token'])) {
                return redirect()->route('dashboard.password.reset', [
                    'token' => $responseData['reset_token'],
                    'email' => $data['email'],
                ])->with('success', $responseData['message'] ?? 'OTP verified successfully.');
            }

            // If error, return back with error
            if (isset($responseData['message'])) {
                return back()->withErrors(['code' => $responseData['message']])
                    ->withInput($request->only('email'));
            }
        }

        return back()->withErrors(['code' => 'Invalid verification code.'])
            ->withInput($request->only('email'));
    }

    /**
     * Show reset password form
     */
    public function showResetForm(Request $request, $token = null)
    {
        $email = $request->query('email') ?? $request->session()->get('email');
        $token = $token ?? $request->query('token');

        if (! $token || ! $email) {
            return redirect()->route('dashboard.password.request')
                ->with('error', 'Invalid reset link.');
        }

        return view('dashboard.auth.reset-password', [
            'token' => $token,
            'email' => $email,
        ]);
    }

    /**
     * Reset password
     */
    public function reset(ResetPasswordRequest $request)
    {
        $data = $request->validated();

        // Reset password using UserService
        $result = $this->userService->setNewPassword($data);

        // If it's a JSON response, check for success
        if ($result instanceof \Illuminate\Http\JsonResponse) {
            $responseData = $result->getData(true);

            if (isset($responseData['message'])) {
                // Check if it's an error
                if ($result->getStatusCode() !== 200) {
                    return back()->withErrors(['password' => $responseData['message']])
                        ->withInput($request->only('email', 'token'));
                }

                // Success - redirect to login
                return redirect()->route('dashboard.login')
                    ->with('success', $responseData['message'] ?? 'Password has been reset successfully.');
            }
        }

        return back()->withErrors(['password' => 'Failed to reset password.'])
            ->withInput($request->only('email', 'token'));
    }
}
