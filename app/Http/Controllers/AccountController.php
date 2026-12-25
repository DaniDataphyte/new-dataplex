<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class AccountController extends Controller
{
    public function loginForm(Request $request)
    {
        $this->rememberSource($request);

        return view('login');
    }

    public function registerForm(Request $request)
    {
        $this->rememberSource($request);

        return view('auth.register');
    }

    private function rememberSource(Request $request): void
    {
        $from = $request->query('from');
        if (is_string($from) && str_starts_with($from, '/') && ! str_starts_with($from, '//')) {
            $request->session()->put('url.intended', $request->getSchemeAndHttpHost().$from);

            return;
        }
        // The auth middleware already records protected deep links. For a
        // voluntary sign-in, remember the local page rendered before this form.
        if (! $request->session()->has('url.intended')) {
            $request->session()->put('url.intended', $request->session()->previousUrl());
        }
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);
        $credentials['email'] = $this->accountEmail($credentials['email']);
        if (! Auth::attempt($credentials)) {
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }
        $request->session()->regenerate();

        return $this->destination($request);
    }

    private function accountEmail(string $email): string
    {
        // Preserve the spelling on accounts created by the staff CLI.
        return User::where('email', $email)->value('email')
            ?? User::whereRaw('lower(email) = ?', [Str::lower($email)])->value('email')
            ?? Str::lower($email);
    }

    private function passwordRules(): array
    {
        return ['required', 'string', 'confirmed', 'min:12', 'max:72', function ($attribute, $value, $fail) {
            if (is_string($value) && strlen($value) > 72) {
                $fail('The password must be 72 bytes or fewer.');
            }
        }];
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'password' => $this->passwordRules(),
        ]);
        $data['email'] = $this->accountEmail($data['email']);
        try {
            $user = User::create($data);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'This email already has an account. Sign in or reset your password.']);
        }
        event(new Registered($user));
        Auth::login($user);
        $request->session()->regenerate();

        return $this->destination($request);
    }

    private function destination(Request $request): RedirectResponse
    {
        $staff = $request->user()->can('studio');
        $fallback = $staff ? '/studio' : '/';
        $target = $request->session()->pull('url.intended');
        if (! is_string($target) || ! str_starts_with($target, $request->getSchemeAndHttpHost().'/')) {
            return redirect($fallback);
        }

        $local = substr($target, strlen($request->getSchemeAndHttpHost()));
        $path = parse_url($local, PHP_URL_PATH);
        if (! is_string($path) || str_starts_with($local, '//') || str_contains(rawurldecode($path), '\\')) {
            return redirect($fallback);
        }
        try {
            $route = Route::getRoutes()->match(Request::create($target, 'GET'));
        } catch (HttpExceptionInterface) {
            return redirect($fallback);
        }

        if (in_array('can:studio', $route->gatherMiddleware(), true)) {
            return $staff ? redirect($local) : redirect('/')->with('status', 'This page requires staff access. You can browse the data library here.');
        }
        if ($route->named('visualisation')) {
            $chart = DB::table('charts')->join('datasets', 'datasets.id', '=', 'charts.dataset_id')
                ->join('editions', 'editions.chart_id', '=', 'charts.id')
                ->where('charts.slug', $route->parameter('slug'))->where('datasets.access', 'public');
            if ($route->parameter('version') !== null) {
                $chart->where('editions.number', $route->parameter('version'));
            }
            if ($chart->exists()) {
                return redirect($local);
            }
        }

        return redirect($route->named('library') ? $local : $fallback);
    }

    public function sendReset(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email']]);
        Password::sendResetLink(['email' => $this->accountEmail($data['email'])]);

        return back()->with('status', 'If an account uses that email address, you will receive a password reset link.');
    }

    public function resetForm(Request $request, string $token)
    {
        return response()->view('auth.reset', ['token' => $token, 'email' => $request->string('email')->toString()])
            ->header('Referrer-Policy', 'no-referrer')->header('Cache-Control', 'no-store');
    }

    public function reset(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'], 'token' => ['required', 'string'],
            'password' => $this->passwordRules(),
        ]);
        $data['email'] = $this->accountEmail($data['email']);
        $status = Password::reset($data, function (User $user, string $password) {
            $user->password = $password;
            $user->setRememberToken(Str::random(60));
            $user->save();
            event(new PasswordReset($user));
        });
        if ($status !== Password::PasswordReset) {
            throw ValidationException::withMessages(['email' => 'This reset link is invalid or has expired. Request a new link to continue.']);
        }

        return redirect()->route('login')->with('status', 'Password updated. Sign in with your new password.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('library');
    }
}
