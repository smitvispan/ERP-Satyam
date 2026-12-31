<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_and_photo_are_private(): void
    {
        Storage::fake('local');
        $user = User::factory()->create(['role' => 'Employee', 'module_rights' => []]);
        $other = User::factory()->create(['role' => 'Admin']);
        $this->get('/profile')->assertRedirect('/');
        $this->patch('/profile')->assertRedirect('/');
        $this->actingAs($user)->get('/')->assertSee('Edit Profile');
        $this->get('/profile')->assertOk()->assertSee('Save changes');
        $data = ['name' => 'Worker', 'email' => $user->email];
        $this->patch('/profile', $data + ['id' => $other->id, 'role' => 'Admin', 'module_rights' => ['Orders' => ['view']], 'photo' => UploadedFile::fake()->image('me.png', 180, 160)])->assertRedirect('/profile');
        $this->assertSame('Worker', $user->refresh()->name);
        $this->assertSame('Employee', $user->role);
        $this->assertSame([], $user->module_rights);
        $this->assertNotSame('Worker', $other->refresh()->name);
        $this->get('/profile/photo')->assertOk()->assertHeader('content-type', 'image/jpeg');
        $this->actingAs($other)->get('/profile/photo')->assertNotFound();
        $this->actingAs($user)->patch('/profile', $data + ['remove_photo' => '1'])->assertRedirect('/profile');
        $this->get('/profile/photo')->assertNotFound();
        $this->patch('/profile', $data + ['photo' => UploadedFile::fake()->create('bad.txt', 4)])->assertSessionHasErrors('photo');
    }

    public function test_sensitive_edits_require_current_password(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $data = ['name' => 'Staff', 'email' => 'updated@example.test'];
        $this->actingAs($user)->patch('/profile', $data)->assertSessionHasErrors('current_password');
        $this->patch('/profile', ['email' => $other->email, 'current_password' => 'password'] + $data)->assertSessionHasErrors('email');
        $this->patch('/profile', ['password' => 'another-password', 'current_password' => 'password'] + $data)->assertSessionHasErrors('password');
        $this->patch('/profile', $data + ['current_password' => 'password', 'password' => 'another-password', 'password_confirmation' => 'another-password'])->assertRedirect('/profile');
        $this->assertSame($data['email'], $user->refresh()->email);
        $this->assertNull($user->email_verified_at);
        $this->assertTrue(Hash::check('another-password', $user->password));
        $this->assertAuthenticatedAs($user);
    }
}
