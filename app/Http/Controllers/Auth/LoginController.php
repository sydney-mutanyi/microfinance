<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;

class LoginController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Login Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles authenticating users for the application and
    | redirecting them to your home screen. The controller uses a trait
    | to conveniently provide its functionality to your applications.
    |
    */

    use AuthenticatesUsers;

    /**
     * Where to redirect users after login.
     *
     * @var string
     */
    protected $redirectTo = '/';

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('guest')->except('logout');
        $this->middleware('auth')->only('logout');
    }

    /**
     * The login box accepts an email address or a phone number, because
     * clients can register without an email.
     */
    protected function credentials(Request $request)
    {
        $login = $request->input('email');

        return [
            str_contains($login, '@') ? 'email' : 'phone' => $login,
            'password' => $request->input('password'),
        ];
    }

    /**
     * Redirect users after login based on their role.
     */
    protected function authenticated(Request $request, $user)
    {
        if ($user->status === 'inactive') {
            auth()->logout();
            return redirect('/login')->withErrors([
                'email' => 'Your account has been deactivated. Please contact the administrator.',
            ]);
        }

        if ($user->role === 'admin' || $user->role === 'officer') {
            return redirect()->route('dashboard');
        }

        if ($user->role === 'user') {
            return redirect()->route('portal.dashboard');
        }

        return redirect('/');
    }
}
