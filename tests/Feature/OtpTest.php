<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\LoginOtp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class OtpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['mail.default' => 'smtp']);
        Notification::fake();
    }

    public function test_resend_and_reset(): void
    {
        $user = User::factory()->create();
        $this->get('/forgot-password')->assertOk()->assertSee('Send OTP');
        $this->post('/otp/send', ['email' => $user->email])->assertRedirect('/otp');
        $this->get('/otp')->assertOk()->assertSee('Resend OTP');
        $this->post('/otp/resend');
        Notification::assertSentToTimes($user, LoginOtp::class, 1);
        $this->travel(61)->seconds();
        $this->post('/otp/resend');
        Notification::assertSentToTimes($user, LoginOtp::class, 2);
        $items = Notification::sent($user, LoginOtp::class);
        $code = $items->last()->code;
        $this->assertMatchesRegularExpression('/^[0-9]{6}$/', $code);
        $this->assertStringContainsString($code, $items->last()->toMail($user)->render()->toHtml());
        if ($items->first()->code !== $code) {
            $this->post('/otp/verify', ['otp' => $items->first()->code])->assertSessionHasErrors('otp');
        }
        $result = $this->post('/otp/verify', ['otp' => $code])->assertRedirect();
        $form = $this->get($result->headers->get('Location'))->assertOk()->assertSee('Confirm password');
        $this->post('/otp/verify', ['otp' => $code])->assertRedirect('/forgot-password');
        $this->post('/reset-password', ['email' => $user->email, 'token' => $form->viewData('token'), 'password' => 'new-test-password', 'password_confirmation' => 'new-test-password'])->assertRedirect('/');
        $this->post('/access', ['email' => $user->email, 'password' => 'new-test-password']);
        $this->assertAuthenticatedAs($user);
    }

    public function test_expiry(): void
    {
        $u = User::factory()->create();
        $this->post('/otp/send', ['email' => $u->email]);
        $code = Notification::sent($u, LoginOtp::class)->first()->code;
        $this->travel(300)->seconds();
        $this->post('/otp/verify', ['otp' => $code])->assertSessionHasErrors('otp');
    }

    public function test_attempt_limit(): void
    {
        $u = User::factory()->create();
        $this->post('/otp/send', ['email' => $u->email]);
        $code = Notification::sent($u, LoginOtp::class)->first()->code;
        for ($n = 0; $n < 5; $n++) {
            $this->post('/otp/verify', ['otp' => '000000'])->assertSessionHasErrors('otp');
        }
        $this->post('/otp/verify', ['otp' => $code])->assertSessionHasErrors('otp');
    }

    public function test_disabled_delivery(): void
    {
        config(['mail.default' => 'log']);
        $this->post('/otp/send', ['email' => User::factory()->create()->email])->assertRedirect('/forgot-password');
        Notification::assertNothingSent();
    }
}
