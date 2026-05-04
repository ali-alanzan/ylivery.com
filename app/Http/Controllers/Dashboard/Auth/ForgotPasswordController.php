<?php

namespace App\Http\Controllers\Dashboard\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\Auth\ForgotPasswordRequest;
use App\Services\UserService;

class ForgotPasswordController extends Controller
{
    protected $userService;

    public function __construct(UserService $userService)
    {
        $this->userService = $userService;
    }

    /**
     * Show forgot password form
     */
    public function showForgotPasswordForm()
    {
        return view('dashboard.auth.forgot-password');
    }

    /**
     * Send password reset OTP
     */
    public function sendResetLink(ForgotPasswordRequest $request)
    {
        $data = $request->validated();

        // Check if user exists and is admin
        $user = $this->userService->findUserByEmail($data['email']);

        if (! $user) {
            return back()->withErrors([
                'email' => 'We could not find a user with that email address.',
            ])->onlyInput('email');
        }

        // Check if user is admin
        if ($user->role !== 'admin') {
            return back()->withErrors([
                'email' => 'This email is not authorized to reset password.',
            ])->onlyInput('email');
        }

        // Send OTP using UserService
        $result = $this->userService->resetPasswordSendOTP($data);

        // If it's a JSON response, extract the message
        if ($result instanceof \Illuminate\Http\JsonResponse) {
            $responseData = $result->getData(true);
            $message = $responseData['message'] ?? 'Password reset code has been sent to your email.';
        } else {
            $message = 'Password reset code has been sent to your email.';
        }

        return redirect()->route('dashboard.password.verify')
            ->with('success', $message)
            ->with('email', $data['email']);
    }
}
