<?php

namespace Tests\Feature\Auth;

use App\Mail\StaffOtpMail;
use App\Models\Setting;
use App\Models\User;
use App\Models\UserOtp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class OtpVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_redirects_to_otp_verification_and_sends_email_when_enabled(): void
    {
        Mail::fake();
        $admin = User::factory()->create([
            'role' => 'admin',
            'email_verified_at' => null,
        ]);

        $response = $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
        ]);

        $this->assertGuest();
        $response->assertRedirect(route('otp.verify', absolute: false));
        $response->assertSessionHas('otp_pending_user_id', $admin->id);

        $code = null;
        Mail::assertSent(StaffOtpMail::class, function (StaffOtpMail $mail) use ($admin, &$code) {
            $code = $mail->code;

            return $mail->hasTo($admin->email) && strlen($mail->code) === 6;
        });

        $this->assertNotNull($code);
        $this->assertDatabaseHas('user_otps', [
            'user_id' => $admin->id,
            'purpose' => 'login',
            'consumed_at' => null,
        ]);

        $verifyResponse = $this->post('/verify-otp', [
            'code' => $code,
        ]);

        $this->assertAuthenticatedAs($admin);
        $verifyResponse->assertRedirect(route('admin.dashboard', absolute: false));
        $this->assertNotNull($admin->fresh()->email_verified_at);
    }

    public function test_invalid_otp_increments_attempts_and_locks_after_five_failures(): void
    {
        Mail::fake();
        $staff = User::factory()->create(['role' => 'user']);

        $this->post('/login', [
            'email' => $staff->email,
            'password' => 'password',
        ]);

        for ($i = 0; $i < 5; $i++) {
            $response = $this->post('/verify-otp', [
                'code' => '999999',
            ]);
            $response->assertSessionHasErrors('code');
            $this->assertGuest();
        }

        $otp = UserOtp::query()->where('user_id', $staff->id)->latest('id')->first();
        $this->assertNotNull($otp);
        $this->assertNotNull($otp->consumed_at);
    }

    public function test_expired_otp_is_rejected(): void
    {
        Mail::fake();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
        ]);

        $code = null;
        Mail::assertSent(StaffOtpMail::class, function (StaffOtpMail $mail) use (&$code) {
            $code = $mail->code;
            return true;
        });

        UserOtp::query()->where('user_id', $admin->id)->update([
            'expires_at' => now()->subMinute(),
        ]);

        $response = $this->post('/verify-otp', [
            'code' => $code,
        ]);

        $response->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_resend_otp_invalidates_previous_code_and_issues_new_code(): void
    {
        Mail::fake();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
        ]);

        $firstCode = null;
        Mail::assertSent(StaffOtpMail::class, function (StaffOtpMail $mail) use (&$firstCode) {
            $firstCode = $mail->code;
            return true;
        });

        $resendResponse = $this->post('/verify-otp/resend');
        $resendResponse->assertRedirect(route('otp.verify', absolute: false));

        $codes = [];
        Mail::assertSent(StaffOtpMail::class, function (StaffOtpMail $mail) use (&$codes) {
            $codes[] = $mail->code;
            return true;
        });
        $secondCode = end($codes);

        $this->post('/verify-otp', ['code' => $firstCode])->assertSessionHasErrors('code');
        $this->assertGuest();

        $this->post('/verify-otp', ['code' => $secondCode])
            ->assertRedirect(route('admin.dashboard', absolute: false));
        $this->assertAuthenticatedAs($admin);
    }

    public function test_admin_can_toggle_login_otp_setting_in_general_settings(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post(route('admin.settings.general.update'), [
            'site_name' => 'RestoMenu',
            'auth_otp_enabled' => '0',
        ])->assertRedirect(route('admin.settings.general'));

        $this->assertFalse(Setting::isLoginOtpEnabled());

        $this->actingAs($admin)->post(route('admin.settings.general.update'), [
            'site_name' => 'RestoMenu',
            'auth_otp_enabled' => '1',
        ])->assertRedirect(route('admin.settings.general'));

        $this->assertTrue(Setting::isLoginOtpEnabled());
    }
}
