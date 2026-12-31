<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RecoveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_email_and_reset(): void
    {
        config(['mail.default' => 'smtp']);
        Notification::fake();
        $u = User::factory()->create();
        $this->get('/forgot-password')->assertOk()->assertSee('Send reset link');
        $this->post('/forgot-password', ['email' => $u->email])->assertSessionHas('status');
        Notification::assertSentTo($u, ResetPassword::class, function ($n) use ($u) {
            $this->get($n->toMail($u)->actionUrl)->assertOk()->assertSee('Confirm password');
            $data = ['email' => $u->email, 'token' => $n->token, 'password' => 'valid-password', 'password_confirmation' => 'wrong'];
            $this->post('/reset-password', $data)->assertSessionHasErrors('password');
            $data['password_confirmation'] = $data['password'];
            DB::table('sessions')->insert(['id' => 'previous', 'user_id' => $u->id, 'payload' => '', 'last_activity' => time()]);
            $this->post('/reset-password', $data)->assertRedirect('/');
            $this->assertDatabaseMissing('sessions', ['id' => 'previous']);
            $this->assertTrue(Hash::check($data['password'], $u->fresh()->password));
            $this->post('/reset-password', $data)->assertRedirect('/forgot-password');
            $this->post('/access', ['email' => $u->email, 'password' => $data['password']])->assertRedirect('/');
            $this->assertAuthenticatedAs($u);

            return true;
        });
    }

    public function test_offline_recovery(): void
    {
        $u = User::factory()->create(['role' => 'Employee']);
        $this->get('/')->assertSee('Forgot password?');
        $this->get('/forgot-password')->assertOk()->assertSee('Verify code');
        $this->actingAs($u)->post('/recovery/'.$u->id, ['current_password' => 'bad'])->assertSessionHasErrors('current_password');
        $code = $this->post('/recovery/'.$u->id, ['current_password' => 'password'])->assertOk()->viewData('code');
        $this->post('/exit');
        $data = ['email' => $u->email, 'current_password' => $code];
        $r = $this->post('/recovery-code', $data)->assertRedirect();
        $this->get($r->headers->get('Location'))->assertOk()->assertSee('Confirm password');
        $this->post('/recovery-code', $data)->assertSessionHasErrors();
    }

    public function test_permission_and_expiry(): void
    {
        $u = User::factory()->create(['role' => 'Employee']);
        $v = User::factory()->create();
        $this->actingAs($u)->post('/recovery/'.$v->id)->assertForbidden();
        $admin = User::factory()->create(['role' => 'Admin']);
        $link = $this->actingAs($admin)->post('/recovery/'.$v->id, ['current_password' => 'password'])->assertOk()->viewData('link');
        $this->travel(61)->minutes();
        $this->get($link)->assertRedirect('/forgot-password');
    }
}
