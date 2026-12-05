<?php

namespace App\Http\Controllers;

use App\Models\EmailVerificationCode;
use App\Models\Order;
use App\Models\ProductReview;
use App\Models\User;
use App\Services\DynamicMailService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CustomerAuthController extends Controller
{
    public function __construct(protected DynamicMailService $mailService) {}

    public function showLogin(Request $request): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('customer.account');
        }

        if ($request->filled('redirect')) {
            $redirect = (string) $request->query('redirect');
            if (str_starts_with($redirect, '/') && ! str_starts_with($redirect, '//')) {
                $request->session()->put('url.intended', $redirect);
            }
        }

        $pendingEmail = session('otp_pending_email');
        $pendingName = session('otp_pending_name');

        return view('pages.customer-login', compact('pendingEmail', 'pendingName'));
    }

    /**
     * Generate and email a 6-digit verification code (OTP) to the customer's email/Gmail.
     */
    public function sendOtp(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => 'required|email|max:150',
            'name' => 'nullable|string|max:100',
        ]);

        $email = Str::lower(trim($validated['email']));
        $name = isset($validated['name']) ? trim((string) $validated['name']) : null;

        // Basic resend cooldown (30s) outside testing environment
        if (! app()->environment('testing')) {
            $recentCode = EmailVerificationCode::where('email', $email)
                ->whereNull('used_at')
                ->where('created_at', '>=', now()->subSeconds(30))
                ->first();

            if ($recentCode) {
                return redirect()->route('customer.login')
                    ->with('otp_pending_email', $email)
                    ->with('error', 'Please wait 30 seconds before requesting another verification code.');
            }
        }

        if (! app()->environment('testing') && ! $this->mailService->isSmtpConfigured()) {
            return back()
                ->withInput()
                ->withErrors(['email' => 'Email delivery is not configured yet. Admin must set Sender Gmail & 16-digit App Password in Admin → Settings → Gmail SMTP.']);
        }

        // Invalidate previous unused codes for this email
        EmailVerificationCode::where('email', $email)->whereNull('used_at')->delete();

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $record = EmailVerificationCode::create([
            'email' => $email,
            'code_hash' => Hash::make($code),
            'name' => $name ?: null,
            'attempts' => 0,
            'expires_at' => now()->addMinutes(10),
            'ip_address' => $request->ip(),
        ]);

        try {
            $this->mailService->sendOtp($email, $code, 10);
        } catch (\Throwable $e) {
            $record->delete();

            return back()
                ->withInput()
                ->withErrors(['email' => 'Could not send verification email. Please verify Gmail SMTP settings in Admin → Settings. ('.$e->getMessage().')']);
        }

        $request->session()->put('otp_pending_email', $email);
        if ($name) {
            $request->session()->put('otp_pending_name', $name);
        }

        return redirect()->route('customer.login')
            ->with('success', "We sent a 6-digit verification code to {$email}. Please check your Gmail inbox (or Spam folder).");
    }

    /**
     * Verify the 6-digit OTP code and log the customer in (auto-creating account if first time).
     */
    public function verifyOtp(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => 'required|email|max:150',
            'code' => 'required|digits:6',
            'name' => 'nullable|string|max:100',
        ]);

        $email = Str::lower(trim($validated['email']));
        $code = trim($validated['code']);

        $record = EmailVerificationCode::where('email', $email)
            ->whereNull('used_at')
            ->latest()
            ->first();

        if (! $record) {
            return back()->withErrors(['code' => 'No active verification code found. Please request a new code.']);
        }

        if ($record->isExpired()) {
            $record->delete();

            return back()->withErrors(['code' => 'This verification code has expired. Please request a new code.']);
        }

        if ($record->attempts >= 5) {
            $record->delete();

            return back()->withErrors(['code' => 'Too many incorrect attempts. Please request a fresh verification code.']);
        }

        if (! Hash::check($code, $record->code_hash)) {
            $record->increment('attempts');

            return back()->withErrors(['code' => 'Invalid verification code. Please check the 6 digits sent to your Gmail.']);
        }

        $record->update(['used_at' => now()]);

        $user = User::where('email', $email)->first();

        if (! $user) {
            $displayName = trim((string) ($validated['name'] ?? $record->name ?? ''));
            if ($displayName === '') {
                $displayName = Str::headline(Str::before($email, '@'));
            }

            $user = User::create([
                'name' => $displayName,
                'email' => $email,
                'password' => Hash::make(Str::random(32)),
                'is_admin' => false,
            ]);
            $user->forceFill(['email_verified_at' => now()])->save();
        } else {
            if (! $user->email_verified_at) {
                $user->forceFill(['email_verified_at' => now()])->save();
            }
            if (! empty($validated['name']) && trim((string) $validated['name']) !== '') {
                $user->update(['name' => trim((string) $validated['name'])]);
            }
        }

        $request->session()->forget(['otp_pending_email', 'otp_pending_name']);

        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->intended(route('customer.account'))
            ->with('success', "Welcome, {$user->name}! Your email has been verified and you are signed in.");
    }

    /**
     * Clear pending OTP email so the customer can enter a different email address.
     */
    public function resetOtp(Request $request): RedirectResponse
    {
        $request->session()->forget(['otp_pending_email', 'otp_pending_name']);

        return redirect()->route('customer.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            return redirect()->intended(route('customer.account'));
        }

        return back()->withErrors(['email' => 'These credentials do not match our customer records.']);
    }

    public function showRegister(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('customer.account');
        }

        return view('pages.customer-register');
    }

    public function register(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:150|unique:users,email',
            'phone' => 'required|string|max:20',
            'password' => 'required|string|min:6|confirmed',
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'password' => Hash::make($request->password),
            'is_admin' => false,
        ]);

        Auth::login($user);

        return redirect()->route('customer.account')->with('success', 'Welcome to Moutoshi Handbag! Your account has been created.');
    }

    public function account(): View|RedirectResponse
    {
        $user = Auth::user();
        if (! $user) {
            return redirect()->route('customer.login');
        }

        $orders = Order::where(function ($q) use ($user) {
            $q->where('customer_email', $user->email);
            if ($user->phone) {
                $q->orWhere('customer_phone', $user->phone);
            }
        })->with('items')->latest()->get();

        $reviews = ProductReview::where('user_id', $user->id)
            ->with('product')
            ->latest()
            ->get();

        return view('pages.customer-account', compact('user', 'orders', 'reviews'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
