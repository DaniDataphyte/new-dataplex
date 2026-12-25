<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AccountAccessTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->artisan('migrate', ['--no-interaction' => true]);
    }

    public function test_registration_returns_to_filtered_public_page_and_only_creates_readers(): void
    {
        $this->get('/?q=health')->assertOk()->assertSee('Sign in');
        $this->get('/login')->assertSee('Forgot password?')->assertDontSee('Staff sign in');
        $this->get('/register')->assertOk();
        $this->post('/register', [
            'name' => 'Researcher', 'email' => 'reader@example.test',
            'password' => 'reader-test-password', 'password_confirmation' => 'reader-test-password',
            'is_staff' => true,
        ])->assertRedirect('/?q=health');
        $this->assertAuthenticated();
        $this->assertFalse((bool) User::firstOrFail()->is_staff);
        $this->get('/studio')->assertForbidden()->assertSee('Browse the data library');
        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_reader_can_sign_in_but_cannot_resume_staff_page(): void
    {
        $reader = User::factory()->create();
        $this->get('/studio/datasets/create')->assertRedirect('/login');
        $this->get('/login')->assertOk();
        $this->post('/login', ['email' => $reader->email, 'password' => 'incorrect'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/login', ['email' => $reader->email, 'password' => 'password'])
            ->assertRedirect('/')->assertSessionHas('status');
        $this->assertAuthenticatedAs($reader);
    }

    public function test_staff_can_resume_staff_page_and_gets_studio_for_direct_sign_in(): void
    {
        $staff = User::factory()->create(['is_staff' => true, 'email' => 'Editor@Example.test']);
        $credentials = ['email' => 'editor@example.test', 'password' => 'password'];
        $this->get('/studio/datasets/create')->assertRedirect('/login');
        $this->post('/login', $credentials)->assertRedirect('/studio/datasets/create');
        $this->get('/studio/datasets/create')->assertOk();
        $this->post('/logout');
        $this->post('/login', $credentials)->assertRedirect('/studio');
        $this->assertAuthenticatedAs($staff);
    }

    public function test_invalid_or_foreign_destination_falls_back_to_library(): void
    {
        $reader = User::factory()->create();
        foreach (['https://other.example/', url('/').'/unavailable', url('/').'/login'] as $target) {
            $this->withSession(['url.intended' => $target])->post('/login', ['email' => $reader->email, 'password' => 'password'])->assertRedirect('/');
            $this->post('/logout');
        }
    }

    public function test_password_recovery_is_private_and_reset_link_works_once(): void
    {
        Notification::fake();
        $reader = User::factory()->create(['email' => 'Reader@Example.test']);
        $this->get('/login?from='.urlencode('/?q=budget'));
        $this->get('/forgot-password')->assertOk();
        $message = 'If an account uses that email address, you will receive a password reset link.';
        foreach (['missing@example.test', 'reader@example.test'] as $email) {
            $this->post('/forgot-password', compact('email'))->assertSessionHas('status', $message);
        }
        $notifications = Notification::sent($reader, ResetPassword::class);
        $this->assertCount(1, $notifications);
        $notice = $notifications->first();
        $url = $notice->toMail($reader)->actionUrl;
        $this->assertStringStartsWith(config('app.url').'/reset-password/', $url);
        $this->get($url)->assertOk()->assertSee('Choose a new password');
        $form = ['token' => $notice->token, 'email' => $reader->email, 'password' => 'recovered-password', 'password_confirmation' => 'recovered-password'];
        $this->post('/reset-password', $form)->assertRedirect('/login');
        $this->assertTrue(Hash::check($form['password'], $reader->fresh()->password));
        $this->assertGuest();
        $this->post('/reset-password', $form)->assertSessionHasErrors('email');
        $this->post('/login', ['email' => $reader->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->post('/login', ['email' => $reader->email, 'password' => $form['password']])->assertRedirect('/?q=budget');
    }

    public function test_expired_reset_token_and_duplicate_registration_are_rejected(): void
    {
        $reader = User::factory()->create(['email' => 'Reader@Example.test']);
        $form = ['name' => 'Duplicate', 'email' => 'reader@example.test', 'password' => 'example-passphrase', 'password_confirmation' => 'example-passphrase'];
        $this->post('/register', $form)->assertSessionHasErrors('email');
        $token = Password::createToken($reader);
        $this->travel(61)->minutes();
        $this->post('/reset-password', $form + ['token' => $token])->assertSessionHasErrors('email');
        $this->assertDatabaseCount('users', 1);
        $this->assertTrue(Hash::check('password', $reader->fresh()->password));
    }
}
