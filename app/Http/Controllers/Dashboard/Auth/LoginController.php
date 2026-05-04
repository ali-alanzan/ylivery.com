<?php

namespace App\Http\Controllers\Dashboard\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\Auth\LoginRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    /**
     * Show login form
     */
    public function showLoginForm()
    {
        return view('dashboard.auth.login');
    }

    /**
     * Handle login request
     */
    public function login(LoginRequest $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);
        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $user = Auth::user();
            if ($user->role === 'admin') {
                $request->session()->regenerate();

                return redirect()->route('admin.dashboard');
            } elseif ($user->role === 'restaurant_manager') {
                $request->session()->regenerate();

                return redirect()->route('restaurant.dashboard');
            } elseif ($user->role === 'branch_employee') {
                $request->session()->regenerate();

                return redirect()->route('branch.dashboard');
            } elseif ($user->role === 'delivery') {
                // TODO: later: delivery app / API home
                $request->session()->regenerate();

                return redirect()->route('branch.dashboard');
            } else {
                return redirect()->back()->with('error', 'You are not authorized to access this page.');
            }
        }

        return back()->withErrors([
            'email' => 'The provided credentials do not match our records.',
        ])->onlyInput('email');
    }

    /**
     * Logout method
     */
    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
