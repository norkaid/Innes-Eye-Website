<?php

namespace Tests\Feature;

use App\Core\Auth;
use App\Core\DB;
use Tests\Feature\Concerns\BooksAppointments;
use Tests\Support\Factory;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use BooksAppointments;

    public function test_auth_pages_render(): void
    {
        $this->get('/login')->assertOk()->assertSee('Sign in')->assertSee('Forgot your password?');
        $this->get('/forgot-password')->assertOk()->assertSee('Email reset link');
        $this->get('/reset-password/abc?email=a@example.com')->assertOk()->assertSee('Choose a new password');
    }

    public function test_staff_login_redirects_to_admin_and_customer_to_account(): void
    {
        $staff = $this->staff('receptionist');
        $this->post('/login', ['email' => $staff->email, 'password' => 'Password-123'])->assertRedirect('/admin');
        $this->assertNotNull($staff->refresh()->last_login_at);
        $this->post('/logout')->assertRedirect('/');
        $this->assertNull(Auth::user());

        $customer = Factory::user();
        $this->post('/login', ['email' => $customer->email, 'password' => 'Password-123'])->assertRedirect('/account');
        // Signed-in users are sent away from the guest pages.
        $this->get('/login')->assertRedirect('/account');
    }

    public function test_login_returns_to_the_intended_page(): void
    {
        $customer = Factory::user();
        $this->get('/account/notifications')->assertRedirect('/login');
        $this->post('/login', ['email' => $customer->email, 'password' => 'Password-123'])->assertRedirect('/account/notifications');
    }

    public function test_wrong_password_and_inactive_accounts_fail(): void
    {
        $user = Factory::user();
        $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        $inactive = Factory::user(['is_active' => false]);
        $this->post('/login', ['email' => $inactive->email, 'password' => 'Password-123'])->assertSessionHasErrors('email');
        $this->assertNull($this->session()->get('auth_user_id'));
    }

    public function test_login_is_throttled_per_account(): void
    {
        $user = Factory::user();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'wrong']);
        }
        $this->post('/login', ['email' => $user->email, 'password' => 'Password-123'])->assertSessionHasErrors('email');
        $this->assertStringContainsString('Too many sign-in attempts', implode(' ', $this->session()->getFlash('errors')['email']));
        $this->assertNull($this->session()->get('auth_user_id'));
    }

    public function test_password_reset_flow(): void
    {
        $user = Factory::user();

        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('success');
        // Same response for unknown emails (no account enumeration).
        $this->post('/forgot-password', ['email' => 'nobody@example.com'])->assertSessionHas('success');

        $mails = array_values(array_filter($this->sentMail(), fn ($m) => $m['to'] === $user->email));
        $this->assertCount(1, $mails);
        $this->assertCount(1, $this->sentMail());
        $this->assertTrue((bool) preg_match('#/reset-password/([a-f0-9]{64})\?email=([^"&\s<]+)#', $mails[0]['text'], $m));
        $token = $m[1];
        // Only a hash of the token is stored.
        $this->assertSame(0, DB::table('password_reset_tokens')->where('token', $token)->count());

        $this->get('/reset-password/'.$token.'?email='.urlencode($user->email))->assertOk();
        $this->post('/reset-password', ['token' => 'wrong-token', 'email' => $user->email, 'password' => 'Brand-New-Pass-1', 'password_confirmation' => 'Brand-New-Pass-1'])
            ->assertSessionHasErrors('email');
        $this->post('/reset-password', ['token' => $token, 'email' => $user->email, 'password' => 'Brand-New-Pass-1', 'password_confirmation' => 'Brand-New-Pass-1'])
            ->assertRedirect('/login');
        // A token works only once.
        $this->post('/reset-password', ['token' => $token, 'email' => $user->email, 'password' => 'Brand-New-Pass-2', 'password_confirmation' => 'Brand-New-Pass-2'])
            ->assertSessionHasErrors('email');
        $this->post('/login', ['email' => $user->email, 'password' => 'Brand-New-Pass-1'])->assertRedirect('/account');
    }

    public function test_reset_links_expire_after_an_hour(): void
    {
        $now = $this->freezeMonday();
        $user = Factory::user();
        $this->post('/forgot-password', ['email' => $user->email]);
        preg_match('#/reset-password/([a-f0-9]{64})#', $this->sentMail()[0]['text'], $m);

        $this->travelTo($now->addMinutes(61));
        $this->post('/reset-password', ['token' => $m[1], 'email' => $user->email, 'password' => 'Brand-New-Pass-1', 'password_confirmation' => 'Brand-New-Pass-1'])
            ->assertSessionHasErrors('email');
    }

    public function test_weak_passwords_are_rejected(): void
    {
        $this->post('/register', ['first_name' => 'A', 'last_name' => 'B', 'email' => 'a@example.com', 'password' => 'password', 'password_confirmation' => 'password', 'privacy_consent' => '1'])
            ->assertSessionHasErrors('password');
    }
}
