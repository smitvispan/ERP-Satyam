<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\LoginOtp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class OtpController extends Controller
{
    private function key(string $email): string
    {
        return 'reset-otp:'.hash('sha256', strtolower($email));
    }

    private function digest(User $user, string $code): string
    {
        return hash_hmac('sha256', $user->id.'|'.$user->getAuthPassword().'|'.$code, config('app.key'));
    }

    public function send(Request $request)
    {
        if (! in_array(config('mail.default'), ['smtp', 'ses', 'postmark', 'resend', 'mailgun'])) {
            return redirect('/forgot-password')->withErrors(['email' => 'Email delivery is off. Use your recovery code or contact an administrator.']);
        }
        $email = $request->is('otp/resend') ? $request->session()->get('otp_email') : $request->validate(['email' => 'required|string|email|max:254'])['email'];
        if (! $email) {
            return redirect('/forgot-password');
        }
        $key = $this->key($email);
        $request->session()->put('otp_email', $email);
        if (Cache::add($key.':cooldown', true, 60)) {
            Cache::lock($key.':lock', 30)->block(3, function () use ($key, $email) {
                $user = User::where('email', $email)->first();
                if (! $user || RateLimiter::tooManyAttempts($key.':sent', 5)) {
                    return;
                }
                RateLimiter::hit($key.':sent', 3600);
                $code = (string) random_int(100000, 999999);
                Cache::put($key, ['hash' => $this->digest($user, $code), 'attempts' => 0, 'expires' => now()->timestamp + 300], 300);
                try {
                    $user->notify(new LoginOtp($code));
                } catch (TransportExceptionInterface) {
                    Cache::forget($key);
                    logger()->warning('Password OTP delivery failed.');
                }
            });
        }

        return redirect('/otp')->with('status', 'If this email is registered, check your inbox and spam folder. Allow 60 seconds between requests.');
    }

    public function show(Request $request)
    {
        if (! $request->session()->has('otp_email')) {
            return redirect('/forgot-password');
        }

        return response()->view('signin', ['first' => false, 'step' => 'otp'])->header('Cache-Control', 'private, no-store');
    }

    public function verify(Request $request)
    {
        $email = $request->session()->get('otp_email');
        if (! $email) {
            return redirect('/forgot-password');
        }
        $code = $request->input('otp');
        if (! is_string($code) || ! preg_match('/^[0-9]{6}$/D', $code)) {
            return redirect('/otp')->withErrors(['otp' => 'Enter all six digits.']);
        }
        $key = $this->key($email);

        return Cache::lock($key.':lock', 30)->block(3, function () use ($request, $key, $email, $code) {
            $row = Cache::get($key);
            $user = User::where('email', $email)->first();
            $ttl = ($row['expires'] ?? 0) - now()->timestamp;
            if (! $user || $ttl <= 0 || ! hash_equals($row['hash'], $this->digest($user, $code))) {
                if ($row && $ttl > 0 && ++$row['attempts'] < 5) {
                    Cache::put($key, $row, $ttl);
                } else {
                    Cache::forget($key);
                }

                return redirect('/otp')->withErrors(['otp' => 'Invalid or expired code. Check the latest email or request a new code.']);
            }
            Cache::forget($key);
            $request->session()->forget('otp_email');

            return redirect('/reset-password/'.Password::createToken($user).'?'.http_build_query(['email' => $email]));
        });
    }
}
