<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Services\Account\OtpService;
use App\Services\Shop\CustomerActivityLog;
use App\Support\Seo\SeoData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Shopper sign-up (verified by a 6-digit email code), log in / out and password reset.
 * Browsing is open to everyone; the cart and checkout need a verified account.
 */
class AccountAuthController extends Controller
{
    private const VERIFY_EMAIL = 'account.verify_email';
    private const RESET_EMAIL = 'account.reset_email';
    private const RESET_OK = 'account.reset_ok';

    public function __construct(private OtpService $otp) {}

    public function showLogin(): View
    {
        return view('storefront.account.login', ['seo' => SeoData::make('Log in', 'Log in to your account.')->noindex()]);
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email', 'max:160'],
            'password' => ['required', 'string', 'max:200'],
        ]);
        $email = mb_strtolower(trim($data['email']));

        $throttle = 'customer-login:'.$email.'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($throttle, 5)) {
            return back()->onlyInput('email')->withErrors(['email' => 'Too many tries. Please wait '.ceil(RateLimiter::availableIn($throttle) / 60).' minute(s) and try again.']);
        }

        if (! Auth::guard('customer')->validate(['email' => $email, 'password' => $data['password']])) {
            RateLimiter::hit($throttle, 300);
            CustomerActivityLog::record(Customer::where('email', $email)->value('id'), 'login_failed', 'Wrong password when logging in');

            return back()->onlyInput('email')->withErrors(['email' => 'That email and password don\'t match an account.']);
        }
        RateLimiter::clear($throttle);

        $customer = Customer::where('email', $email)->firstOrFail();
        if (! $customer->isVerified()) {
            return $this->startVerification($request, $customer);
        }

        return $this->signIn($request, $customer, $request->boolean('remember'));
    }

    public function showRegister(): View
    {
        return view('storefront.account.register', ['seo' => SeoData::make('Create account', 'Create your account.')->noindex()]);
    }

    public function register(Request $request): RedirectResponse
    {
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email'))), 'phone' => preg_replace('/\D/', '', (string) $request->input('phone'))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'string', 'email:rfc', 'max:160'],
            'phone' => ['required', 'regex:/^[6-9][0-9]{9}$/'],
            'password' => ['required', 'string', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [
            'phone.regex' => 'Enter a 10-digit Indian mobile number.',
        ]);

        $customer = Customer::where('email', $data['email'])->first();
        if ($customer?->isVerified()) {
            return back()->withInput($request->except('password', 'password_confirmation'))
                ->withErrors(['email' => 'This email already has an account. Please log in.']);
        }

        // A sign-up that never finished verifying is simply replaced.
        $customer ??= new Customer;
        $customer->fill($data)->save();
        CustomerActivityLog::record($customer, 'signed_up', 'Created an account');

        return $this->startVerification($request, $customer);
    }

    public function showVerify(Request $request): View|RedirectResponse
    {
        $email = $request->session()->get(self::VERIFY_EMAIL);
        if (! $email) {
            return redirect()->route('account.register');
        }

        return view('storefront.account.verify', [
            'email' => $email,
            'action' => route('account.verify'),
            'resend' => route('account.verify.resend'),
            'seo' => SeoData::make('Verify your email', 'Enter your code.')->noindex(),
        ]);
    }

    public function verify(Request $request): RedirectResponse
    {
        $email = $request->session()->get(self::VERIFY_EMAIL);
        $customer = $email ? Customer::where('email', $email)->first() : null;
        if (! $customer) {
            return redirect()->route('account.register');
        }

        $result = $this->otp->check('verify', $email, $this->code($request));
        if ($result !== 'ok') {
            return back()->withErrors(['code' => $result === 'wrong' ? 'That code is not right. Please check and try again.' : 'That code has expired. Press "Send a new code".']);
        }

        $customer->forceFill(['email_verified_at' => now()])->save();
        $request->session()->forget(self::VERIFY_EMAIL);
        CustomerActivityLog::record($customer, 'email_verified', 'Verified their email address');

        return $this->signIn($request, $customer, false, 'Your account is ready. Welcome, '.$customer->name.'!');
    }

    public function resendVerify(Request $request): RedirectResponse
    {
        $email = $request->session()->get(self::VERIFY_EMAIL);
        $customer = $email ? Customer::where('email', $email)->first() : null;
        if (! $customer) {
            return redirect()->route('account.register');
        }

        return $this->otp->send('verify', $customer->email, $customer->name)
            ? back()->with('status', 'A new code is on its way to '.$customer->email.'.')
            : back()->withErrors(['code' => 'Please wait a minute before asking for another code.']);
    }

    public function showForgot(): View
    {
        return view('storefront.account.forgot', ['seo' => SeoData::make('Forgot password', 'Reset your password.')->noindex()]);
    }

    public function forgot(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'string', 'email', 'max:160']]);
        $email = mb_strtolower(trim($data['email']));

        // Same answer whether or not the account exists, so this can't be used to discover who shops here.
        if ($customer = Customer::where('email', $email)->first()) {
            $this->otp->send('reset', $customer->email, $customer->name);
            CustomerActivityLog::record($customer, 'password_reset_requested', 'Asked for a password reset code');
        }
        $request->session()->put(self::RESET_EMAIL, $email);
        $request->session()->forget(self::RESET_OK);

        return redirect()->route('account.reset')->with('status', 'If '.$email.' has an account, a code is on its way to it.');
    }

    public function showReset(Request $request): View|RedirectResponse
    {
        $email = $request->session()->get(self::RESET_EMAIL);
        if (! $email) {
            return redirect()->route('account.forgot');
        }

        return view('storefront.account.reset', [
            'email' => $email,
            'seo' => SeoData::make('Set a new password', 'Reset your password.')->noindex(),
        ]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $email = $request->session()->get(self::RESET_EMAIL);
        if (! $email) {
            return redirect()->route('account.forgot');
        }

        $data = $request->validate([
            'code' => ['required', 'string'],
            'password' => ['required', 'string', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        $customer = Customer::where('email', $email)->first();
        $result = $customer ? $this->otp->check('reset', $email, $this->code($request)) : 'wrong';
        if ($result !== 'ok') {
            return back()->withErrors(['code' => $result === 'wrong' ? 'That code is not right. Please check and try again.' : 'That code has expired. Please ask for a new one.']);
        }

        // The code proves they own the email, so it also counts as verifying it.
        $customer->forceFill([
            'password' => $data['password'],
            'remember_token' => Str::random(60),
            'email_verified_at' => $customer->email_verified_at ?? now(),
        ])->save();
        $request->session()->forget(self::RESET_EMAIL);
        CustomerActivityLog::record($customer, 'password_reset', 'Reset their password with an email code');

        return $this->signIn($request, $customer, false, 'Your password has been changed.');
    }

    public function logout(Request $request): RedirectResponse
    {
        if ($customer = Auth::guard('customer')->user()) {
            CustomerActivityLog::record($customer, 'logout', 'Logged out');
        }
        Auth::guard('customer')->logout();
        // Keep the rest of the session (a staff login in the same browser), but rotate the CSRF token.
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('status', 'You have logged out.');
    }

    private function startVerification(Request $request, Customer $customer): RedirectResponse
    {
        $request->session()->put(self::VERIFY_EMAIL, $customer->email);
        $sent = $this->otp->send('verify', $customer->email, $customer->name);

        return redirect()->route('account.verify.show')->with('status', $sent
            ? 'We have emailed a 6-digit code to '.$customer->email.'.'
            : 'We sent a code to '.$customer->email.' a moment ago. Enter it below, or wait a minute to ask for a new one.');
    }

    private function signIn(Request $request, Customer $customer, bool $remember, ?string $message = null): RedirectResponse
    {
        Auth::guard('customer')->login($customer, $remember);
        $request->session()->regenerate();
        $customer->forceFill(['last_login_at' => now()])->save();
        CustomerActivityLog::record($customer, 'login', $remember ? 'Logged in (remember me)' : 'Logged in');

        return redirect()->intended(route('account.show'))->with('status', $message ?? 'Welcome back, '.$customer->name.'!');
    }

    private function code(Request $request): string
    {
        return preg_replace('/\D/', '', (string) $request->input('code'));
    }
}
