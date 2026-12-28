<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\MailjetService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MailjetOtpTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_sends_otp_via_mailjet_and_welcome_email_after_verification(): void
    {
        Config::set('services.mailjet.api_key', 'mj-test-key');
        Config::set('services.mailjet.secret_key', 'mj-test-secret');
        Config::set('services.mailjet.from_email', 'noreply@hiremind.test');
        Config::set('services.mailjet.from_name', 'HIRE_MIIND AI');

        $capturedOtp = null;

        Http::fake([
            'api.mailjet.com/v3.1/send' => function (Request $request) use (&$capturedOtp) {
                $subject = (string) data_get($request->data(), 'Messages.0.Subject', '');
                if (preg_match('/Verification Code:\s*(\d{6})/', $subject, $matches)) {
                    $capturedOtp = $matches[1];
                }

                return Http::response(['Messages' => [['Status' => 'success']]], 200);
            },
        ]);

        // 1. Register as Recruiter -> OTP email sent + redirected to /verify-otp
        $this->post('/register', [
            'name' => 'Zoya Khan',
            'email' => 'zoya@company.test',
            'role' => 'recruiter',
            'company_name' => 'Zoya Tech',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertRedirect(route('otp.notice'));

        $this->assertNotNull($capturedOtp);
        $user = User::where('email', 'zoya@company.test')->firstOrFail();
        $this->assertNull($user->email_verified_at);

        // Unverified recruiter cannot bypass OTP to reach recruiter dashboard
        $this->actingAs($user)
            ->get(route('recruiter.dashboard'))
            ->assertRedirect(route('otp.notice'));

        // 2. Wrong OTP fails validation
        $this->actingAs($user)
            ->post(route('otp.verify'), ['otp' => '000000'])
            ->assertSessionHasErrors('otp');
        $this->assertNull($user->refresh()->email_verified_at);

        // 3. Valid OTP verifies email, sends Welcome email, and redirects to Recruiter Dashboard
        $this->actingAs($user)
            ->post(route('otp.verify'), ['otp' => $capturedOtp])
            ->assertRedirect(route('recruiter.dashboard'))
            ->assertSessionHas('success');

        $user->refresh();
        $this->assertNotNull($user->email_verified_at);
        $this->assertNull($user->registration_otp);
        $this->assertNull($user->registration_otp_expires_at);

        Http::assertSentCount(2);
        Http::assertSent(fn (Request $req) => str_contains((string) data_get($req->data(), 'Messages.0.Subject'), 'Welcome to'));
    }

    public function test_expired_otp_is_rejected_and_resend_issues_new_otp(): void
    {
        Config::set('services.mailjet.api_key', 'mj-test-key');
        Config::set('services.mailjet.secret_key', 'mj-test-secret');

        Http::fake([
            'api.mailjet.com/v3.1/send' => Http::response(['Messages' => [['Status' => 'success']]], 200),
        ]);

        $user = User::factory()->unverified()->create([
            'role' => 'candidate',
            'registration_otp' => Hash::make('123456'),
            'registration_otp_expires_at' => now()->subMinutes(2),
        ]);

        $this->actingAs($user)
            ->post(route('otp.verify'), ['otp' => '123456'])
            ->assertSessionHasErrors('otp');

        $this->actingAs($user)
            ->post(route('otp.resend'))
            ->assertSessionHas('status');

        $user->refresh();
        $this->assertTrue($user->registration_otp_expires_at->isFuture());
        Http::assertSentCount(1);
    }

    public function test_mailjet_service_handles_http_errors_gracefully(): void
    {
        Config::set('services.mailjet.api_key', 'bad-key');
        Config::set('services.mailjet.secret_key', 'bad-secret');

        Http::fake([
            'api.mailjet.com/v3.1/send' => Http::response(['ErrorMessage' => 'Unauthorized'], 401),
        ]);

        $user = User::factory()->create();
        $service = new MailjetService();

        $this->assertFalse($service->sendRegistrationOtp($user, '654321'));
    }
}
