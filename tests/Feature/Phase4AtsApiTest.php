<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Interview;
use App\Models\Job;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase4AtsApiTest extends TestCase
{
    use RefreshDatabase;

    protected function seedJobWithApplicants(): array
    {
        $recruiter = User::factory()->create(['role' => 'recruiter', 'company_name' => 'TechCorp']);
        $otherRecruiter = User::factory()->create(['role' => 'recruiter']);
        $admin = User::factory()->create(['role' => 'admin']);

        $job = Job::create([
            'recruiter_id' => $recruiter->id,
            'title' => 'Senior Laravel Engineer',
            'description' => 'Build scalable HR automation pipelines and APIs.',
            'required_skills' => ['PHP', 'Laravel', 'MySQL', 'React'],
            'min_experience_years' => 3,
            'min_match_score' => 70,
            'status' => 'open',
        ]);

        $highUser = User::factory()->create(['name' => 'Ayesha Malik', 'email' => 'ayesha@example.test', 'role' => 'candidate']);
        $midUser = User::factory()->create(['name' => 'Bilal Ahmed', 'email' => 'bilal@example.test', 'role' => 'candidate']);
        $pendingUser = User::factory()->create(['name' => 'Zainab Ali', 'email' => 'zainab@example.test', 'role' => 'candidate']);

        $highApp = Application::create([
            'job_id' => $job->id,
            'candidate_id' => $highUser->id,
            'cv_file_path' => 'cvs/ayesha.pdf',
            'cv_raw_text' => 'PHP Laravel MySQL React expert',
            'ai_match_score' => 92,
            'ai_matched_skills' => ['PHP', 'Laravel', 'MySQL', 'React'],
            'ai_missing_skills' => [],
            'ai_summary' => 'Outstanding full-stack match.',
            'stage' => 'interview_pending',
        ]);

        Interview::create([
            'application_id' => $highApp->id,
            'access_token' => 'tok_ayesha_123456',
            'status' => 'completed',
            'ai_overall_score' => 89,
            'ai_evaluation_report' => 'Clear architectural thinking and strong Laravel mastery.',
        ]);

        $midApp = Application::create([
            'job_id' => $job->id,
            'candidate_id' => $midUser->id,
            'cv_file_path' => 'cvs/bilal.pdf',
            'ai_match_score' => 65,
            'ai_matched_skills' => ['PHP', 'Laravel'],
            'ai_missing_skills' => ['MySQL', 'React'],
            'ai_summary' => 'Good Laravel fundamentals, lacks React.',
            'stage' => 'shortlisted',
        ]);

        $pendingApp = Application::create([
            'job_id' => $job->id,
            'candidate_id' => $pendingUser->id,
            'cv_file_path' => 'cvs/zainab.pdf',
            'ai_match_score' => null,
            'stage' => 'applied',
        ]);

        return compact('recruiter', 'otherRecruiter', 'admin', 'job', 'highApp', 'midApp', 'pendingApp', 'highUser', 'midUser');
    }

    public function test_api_fetches_applications_sorted_by_score_desc_with_nulls_last(): void
    {
        $data = $this->seedJobWithApplicants();

        $response = $this->actingAs($data['recruiter'])
            ->getJson(route('recruiter.api.jobs.applications.index', $data['job']))
            ->assertOk();

        $ids = collect($response->json('applications'))->pluck('id')->all();
        $this->assertSame([
            $data['highApp']->id,
            $data['midApp']->id,
            $data['pendingApp']->id,
        ], $ids);

        $this->assertSame(3, $response->json('stage_counts.all'));
        $this->assertSame(1, $response->json('stage_counts.applied'));
        $this->assertSame(1, $response->json('stage_counts.shortlisted'));
        $this->assertSame(1, $response->json('stage_counts.interview_pending'));
    }

    public function test_api_supports_search_stage_and_score_filters(): void
    {
        $data = $this->seedJobWithApplicants();

        // Filter by stage
        $this->actingAs($data['recruiter'])
            ->getJson(route('recruiter.api.jobs.applications.index', ['job' => $data['job']->id, 'stage' => 'shortlisted']))
            ->assertOk()
            ->assertJsonCount(1, 'applications')
            ->assertJsonPath('applications.0.id', $data['midApp']->id)
            ->assertJsonPath('stage_counts.all', 3);

        // Search by skill
        $this->actingAs($data['recruiter'])
            ->getJson(route('recruiter.api.jobs.applications.index', ['job' => $data['job']->id, 'search' => 'React']))
            ->assertOk()
            ->assertJsonCount(2, 'applications');

        // Search by candidate name
        $this->actingAs($data['recruiter'])
            ->getJson(route('recruiter.api.jobs.applications.index', ['job' => $data['job']->id, 'search' => 'Ayesha']))
            ->assertOk()
            ->assertJsonCount(1, 'applications')
            ->assertJsonPath('applications.0.candidate.name', 'Ayesha Malik');

        // Score range filter
        $this->actingAs($data['recruiter'])
            ->getJson(route('recruiter.api.jobs.applications.index', ['job' => $data['job']->id, 'min_score' => 80, 'max_score' => 100]))
            ->assertOk()
            ->assertJsonCount(1, 'applications')
            ->assertJsonPath('applications.0.id', $data['highApp']->id);

        // Pending AI filter
        $this->actingAs($data['recruiter'])
            ->getJson(route('recruiter.api.jobs.applications.index', ['job' => $data['job']->id, 'score_status' => 'pending']))
            ->assertOk()
            ->assertJsonCount(1, 'applications')
            ->assertJsonPath('applications.0.id', $data['pendingApp']->id);
    }

    public function test_api_updates_stage_validates_enum_and_creates_interview_on_interview_pending(): void
    {
        $data = $this->seedJobWithApplicants();

        // Reject invalid stage
        $this->actingAs($data['recruiter'])
            ->patchJson(route('recruiter.api.applications.stage.update', $data['midApp']), [
                'stage' => 'invalid_stage',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('stage');

        // Move midApp to interview_pending -> auto-creates interview with token
        $this->assertNull($data['midApp']->interview);

        $response = $this->actingAs($data['recruiter'])
            ->patchJson(route('recruiter.api.applications.stage.update', $data['midApp']), [
                'stage' => 'interview_pending',
            ])
            ->assertOk()
            ->assertJsonPath('application.stage', 'interview_pending')
            ->assertJsonPath('stage_counts.interview_pending', 2)
            ->assertJsonPath('stage_counts.shortlisted', 0);

        $this->assertNotNull($response->json('application.interview.access_token'));
        $this->assertSame('interview_pending', $data['midApp']->refresh()->stage);
        $this->assertNotNull($data['midApp']->interview);
    }

    public function test_api_returns_full_ai_analysis_and_interview_report(): void
    {
        $data = $this->seedJobWithApplicants();

        $this->actingAs($data['recruiter'])
            ->getJson(route('recruiter.api.applications.analysis', $data['highApp']))
            ->assertOk()
            ->assertJsonPath('match_score', 92)
            ->assertJsonPath('matched_skills', ['PHP', 'Laravel', 'MySQL', 'React'])
            ->assertJsonPath('missing_skills', [])
            ->assertJsonPath('summary', 'Outstanding full-stack match.')
            ->assertJsonPath('has_raw_text', true)
            ->assertJsonPath('interview.status', 'completed')
            ->assertJsonPath('interview.ai_overall_score', 89)
            ->assertJsonPath('interview.hiring_recommendation.label', 'Strong Hire')
            ->assertJsonPath('interview.hiring_recommendation.should_hire', true)
            ->assertJsonPath('interview.hiring_recommendation.variant', 'success')
            ->assertJsonPath('interview.access_token', 'tok_ayesha_123456')
            ->assertJsonPath('interview.ai_evaluation_report', 'Clear architectural thinking and strong Laravel mastery.');
    }

    public function test_api_endpoints_enforce_role_and_ownership_authorization(): void
    {
        $data = $this->seedJobWithApplicants();

        // Guest gets 401 on JSON API
        $this->getJson(route('recruiter.api.jobs.applications.index', $data['job']))->assertUnauthorized();

        // Candidate forbidden
        $this->actingAs($data['highUser'])
            ->getJson(route('recruiter.api.jobs.applications.index', $data['job']))
            ->assertForbidden();

        // Other recruiter forbidden across all 3 endpoints
        $this->actingAs($data['otherRecruiter'])
            ->getJson(route('recruiter.api.jobs.applications.index', $data['job']))
            ->assertForbidden();
        $this->actingAs($data['otherRecruiter'])
            ->patchJson(route('recruiter.api.applications.stage.update', $data['highApp']), ['stage' => 'hired'])
            ->assertForbidden();
        $this->actingAs($data['otherRecruiter'])
            ->getJson(route('recruiter.api.applications.analysis', $data['highApp']))
            ->assertForbidden();

        // Admin allowed
        $this->actingAs($data['admin'])
            ->getJson(route('recruiter.api.jobs.applications.index', $data['job']))
            ->assertOk();
    }

    public function test_recruiter_job_show_mounts_ats_board_or_fallback_cleanly(): void
    {
        $data = $this->seedJobWithApplicants();

        $response = $this->actingAs($data['recruiter'])
            ->get(route('recruiter.jobs.show', $data['job']))
            ->assertOk();

        if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot'))) {
            $response
                ->assertSee('id="ats-board-root"', false)
                ->assertSee('data-applications-url', false)
                ->assertSee('ats-board-', false);
        } else {
            $response
                ->assertSee('Ayesha Malik')
                ->assertSee('92%');
        }
    }
}
