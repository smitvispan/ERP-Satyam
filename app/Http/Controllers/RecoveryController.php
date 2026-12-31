<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class RecoveryController extends Controller
{
    public static function url(User $user, string $token): string
    {
        return rtrim(config('app.url'), '/').'/reset-password/'.rawurlencode($token).'?'.http_build_query(['email' => $user->email]);
    }

    private function screen(string $step, array $data = [])
    {
        return response()->view('signin', ['step' => $step, 'first' => false, 'mailEnabled' => ! in_array(config('mail.default'), ['log', 'array']), ...$data])->header('Cache-Control', 'private, no-store')->header('Referrer-Policy', 'no-referrer');
    }

    public function forgot()
    {
        return $this->screen('forgot');
    }

    public function email(Request $request)
    {
        $data = $request->validate(['email' => 'required|email|max:254']);
        if (in_array(config('mail.default'), ['log', 'array'])) {
            return redirect('/forgot-password')->withErrors(['email' => 'Email delivery is off. Use a recovery code or ask your administrator for a link.']);
        }
        ResetPassword::createUrlUsing(fn ($user, $token) => self::url($user, $token));
        try {
            Password::sendResetLink($data);
        } catch (TransportExceptionInterface $error) {
            logger()->warning('Password reset mail delivery failed.');
        }

        return redirect('/forgot-password')->with('status', 'If this email is registered, check your inbox and spam folder for a one-time link. Wait one minute before requesting another.');
    }

    public function form(Request $request, string $token)
    {
        $email = $request->query('email');
        $user = is_string($email) ? User::where('email', $email)->first() : null;
        if (! $user || ! Password::tokenExists($user, $token)) {
            return redirect('/forgot-password')->withErrors(['email' => 'That link is invalid, expired or already used. Request a new one.']);
        }

        return $this->screen('reset', compact('email', 'token'));
    }

    public function issue(Request $request, User $member)
    {
        $actor = $request->user();
        abort_unless($actor->is($member) || $actor->role === 'Admin', 403);
        $request->validate(['current_password' => 'required|string|current_password']);
        if ($actor->is($member)) {
            $code = bin2hex(random_bytes(16));
            $member->forceFill(['recovery_hash' => Hash::make($code)])->save();

            return $this->screen('saved', compact('code'));
        }
        $link = self::url($member, Password::createToken($member));

        return $this->screen('issued', compact('link'));
    }

    public function recover(Request $request)
    {
        $data = $request->validate(['email' => 'required|email|max:254', 'current_password' => 'required|string|max:64']);
        $user = User::where('email', $data['email'])->first();
        $hash = $user?->recovery_hash;
        if (! $hash || ! Hash::check($data['current_password'], $hash)) {
            return redirect('/forgot-password')->withErrors(['email' => 'Check your email and recovery code.']);
        }

        return DB::transaction(function () use ($user, $hash) {
            if (! User::whereKey($user->id)->where('recovery_hash', $hash)->update(['recovery_hash' => null])) {
                return redirect('/forgot-password')->withErrors(['email' => 'Code already used.']);
            }

            return redirect(self::url($user, Password::createToken($user)));
        });
    }

    public function update(Request $request)
    {
        $data = $request->validate(['email' => 'required|email|max:254', 'token' => 'required|string|max:256', 'password' => 'required|string|min:10|max:72|confirmed']);
        $status = DB::transaction(function () use ($data) {
            DB::table('password_reset_tokens')->where('email', $data['email'])->lockForUpdate()->first();

            return Password::reset($data, function (User $user, string $password) {
                $user->forceFill(['password' => Hash::make($password), 'remember_token' => Str::random(60), 'recovery_hash' => null])->save();
                DB::table('sessions')->where('user_id', $user->id)->delete();
                event(new PasswordReset($user));
            });
        });
        if ($status !== Password::PASSWORD_RESET) {
            return redirect('/forgot-password')->withErrors(['email' => 'This link is invalid or expired. Request a new one.']);
        }
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/')->with('status', 'Password updated. Sign in with your new password.');
    }
}
