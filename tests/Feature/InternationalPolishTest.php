<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Interview;
use App\Models\InterviewMessage;
use App\Models\Job;
use App\Models\User;
use App\Services\AiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InternationalPolishTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_upload_and_remove_profile_avatar_with_initials_fallback(): void
    {
        Storage::fake('public');

        $user = User::factory()->create(['name' => 'Hassnain Bhutta', 'role' => 'candidate']);

        // Default shows first-letter initial in navbar
        $this->actingAs($user)
            ->get(route('jobs.index'))
            ->assertOk()
            ->assertSee('H');

        // Upload valid 1x1 PNG avatar without requiring ext-gd
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        $avatar = UploadedFile::fake()->createWithContent('avatar.png', $pngBytes);
        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => 'Hassnain Bhutta',
                'email' => $user->email,
                'avatar' => $avatar,
            ])
            ->assertRedirect(route('profile.edit'));

        $user->refresh();
        $this->assertNotNull($user->avatar_path);
        Storage::disk('public')->assertExists($user->avatar_path);

        // Navbar renders uploaded avatar URL
        $this->actingAs($user)
            ->get(route('jobs.index'))
            ->assertOk()
            ->assertSee($user->avatarUrl());

        // Remove avatar -> deletes file & falls back to initials
        $oldPath = $user->avatar_path;
        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => 'Hassnain Bhutta',
                'email' => $user->email,
                'remove_avatar' => '1',
            ])
            ->assertRedirect(route('profile.edit'));

        $this->assertNull($user->refresh()->avatar_path);
        Storage::disk('public')->assertMissing($oldPath);
    }

    public function test_pipeline_stage_changes_and_interview_completion_send_mailjet_emails(): void
    {
        Config::set('services.mailjet.api_key', 'mj-key');
        Config::set('services.mailjet.secret_key', 'mj-secret');
        Config::set('services.ai.api_key', '');

        Http::fake([
            'api.mailjet.com/v3.1/send' => Http::response(['Messages' => [['Status' => 'success']]], 200),
        ]);

        $recruiter = User::factory()->create(['role' => 'recruiter', 'email' => 'hr@corp.test', 'company_name' => 'Corp']);
        $candidate = User::factory()->create(['role' => 'candidate', 'email' => 'dev@example.test']);
        $job = Job::create([
            'recruiter_id' => $recruiter->id,
            'title' => 'Laravel Engineer',
            'description' => 'Build APIs and automated workflows.',
            'required_skills' => ['PHP', 'Laravel'],
            'min_experience_years' => 2,
            'min_match_score' => 70,
            'status' => 'open',
        ]);

        $app = Application::create([
            'job_id' => $job->id,
            'candidate_id' => $candidate->id,
            'cv_file_path' => 'cvs/dev.pdf',
            'stage' => 'applied',
        ]);

        // 1. Moving to interview_pending sends invite email
        $this->actingAs($recruiter)
            ->patchJson(route('recruiter.api.applications.stage.update', $app), ['stage' => 'interview_pending'])
            ->assertOk();

        Http::assertSent(fn (Request $req) => str_contains((string) data_get($req->data(), 'Messages.0.Subject'), 'Interview Invitation'));

        // 2. Completing interview sends recruiter notification email
        $interview = $app->refresh()->interview;
        $this->postJson(route('interview.api.start', $interview->access_token))->assertOk();
        for ($i = 1; $i <= AiService::TOTAL_INTERVIEW_QUESTIONS; $i++) {
            $this->postJson(route('interview.api.message', $interview->access_token), [
                'message' => "Detailed answer {$i} covering PHP and Laravel architecture.",
            ])->assertOk();
        }

        Http::assertSent(fn (Request $req) => data_get($req->data(), 'Messages.0.To.0.Email') === 'hr@corp.test'
            && str_contains((string) data_get($req->data(), 'Messages.0.Subject'), 'AI Interview Completed'));

        // 3. Moving to hired sends decision email
        $this->actingAs($recruiter)
            ->patchJson(route('recruiter.api.applications.stage.update', $app), ['stage' => 'hired'])
            ->assertOk();

        Http::assertSent(fn (Request $req) => data_get($req->data(), 'Messages.0.To.0.Email') === 'dev@example.test'
            && str_contains((string) data_get($req->data(), 'Messages.0.Subject'), 'Congratulations'));
    }

    public function test_tab_switch_tracking_transcript_and_reanalyze_endpoint_work(): void
    {
        Storage::fake('public');
        Config::set('services.ai.api_key', '');

        $recruiter = User::factory()->create(['role' => 'recruiter']);
        $candidate = User::factory()->create(['role' => 'candidate']);
        $job = Job::create([
            'recruiter_id' => $recruiter->id,
            'title' => 'PHP Developer',
            'description' => 'Backend development with PHP and Laravel.',
            'required_skills' => ['PHP', 'Laravel'],
            'min_experience_years' => 1,
            'min_match_score' => 50,
            'status' => 'open',
        ]);

        // Create a minimal valid PDF
        $stream = 'BT /F1 12 Tf 72 720 Td (Experienced PHP and Laravel Developer) Tj ET';
        $len = strlen($stream);
        $objects = [
            "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n",
            "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n",
            "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>\nendobj\n",
            "4 0 obj\n<< /Length {$len} >>\nstream\n{$stream}\nendstream\nendobj\n",
            "5 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n",
        ];
        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $obj) {
            $offsets[] = strlen($pdf);
            $pdf .= $obj;
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 6\n0000000000 65535 f \n";
        for ($i = 1; $i <= 5; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF\n";
        Storage::disk('public')->put('cvs/recheck.pdf', $pdf);

        $app = Application::create([
            'job_id' => $job->id,
            'candidate_id' => $candidate->id,
            'cv_file_path' => 'cvs/recheck.pdf',
            'ai_match_score' => 0,
            'stage' => 'applied',
        ]);

        // Re-analyze updates score to 100% and moves stage to interview_pending
        $this->actingAs($recruiter)
            ->postJson(route('recruiter.api.applications.reanalyze', $app))
            ->assertOk()
            ->assertJsonPath('application.ai_match_score', 100)
            ->assertJsonPath('application.stage', 'interview_pending');

        $interview = $app->refresh()->interview;
        $this->assertNotNull($interview);

        // Start interview, record tab switches, and verify transcript + tab_switches in ATS analysis
        $this->postJson(route('interview.api.start', $interview->access_token))->assertOk();
        $this->postJson(route('interview.api.tab-switch', $interview->access_token))
            ->assertOk()
            ->assertJsonPath('tab_switches', 1);

        $this->actingAs($recruiter)
            ->getJson(route('recruiter.api.applications.analysis', $app))
            ->assertOk()
            ->assertJsonPath('interview.tab_switches', 1)
            ->assertJsonCount(1, 'interview.messages');

        // Public job page has OpenGraph share tags
        $this->get(route('jobs.show', $job))
            ->assertOk()
            ->assertSee('og:title', false)
            ->assertSee('Copy Job Link');

        // Recruiter can save private notes and export CSV
        $this->actingAs($recruiter)
            ->patchJson(route('recruiter.api.applications.notes.update', $app), [
                'recruiter_notes' => 'Strong backend fundamentals; schedule final call.',
            ])
            ->assertOk()
            ->assertJsonPath('recruiter_notes', 'Strong backend fundamentals; schedule final call.');

        $this->actingAs($recruiter)
            ->getJson(route('recruiter.api.applications.analysis', $app))
            ->assertOk()
            ->assertJsonPath('recruiter_notes', 'Strong backend fundamentals; schedule final call.');

        $csvResponse = $this->actingAs($recruiter)
            ->get(route('recruiter.jobs.export', $job))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $this->assertStringContainsString($candidate->email, $csvResponse->streamedContent());
    }
}
