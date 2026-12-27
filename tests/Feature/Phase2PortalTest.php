<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Job;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Phase2PortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_role_based_dashboard_redirects_properly(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $recruiter = User::factory()->create(['role' => 'recruiter']);
        $candidate = User::factory()->create(['role' => 'candidate']);

        $this->actingAs($admin)->get('/dashboard')->assertRedirect(route('admin.dashboard'));
        $this->actingAs($recruiter)->get('/dashboard')->assertRedirect(route('recruiter.dashboard'));
        $this->actingAs($candidate)->get('/dashboard')->assertRedirect(route('jobs.index'));
    }

    public function test_middleware_protects_role_portals(): void
    {
        $recruiter = User::factory()->create(['role' => 'recruiter']);
        $candidate = User::factory()->create(['role' => 'candidate']);
        $admin = User::factory()->create(['role' => 'admin']);

        $job = Job::create([
            'recruiter_id' => $recruiter->id,
            'title' => 'PHP Developer',
            'description' => 'Build clean Laravel applications and APIs.',
            'required_skills' => ['PHP', 'Laravel'],
            'min_experience_years' => 2,
            'min_match_score' => 70,
            'status' => 'open',
        ]);

        // Guest redirects
        $this->get(route('recruiter.dashboard'))->assertRedirect(route('login'));
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->get(route('candidate.applications.index'))->assertRedirect(route('login'));

        // Candidate cannot access recruiter or admin portals
        $this->actingAs($candidate)->get(route('recruiter.dashboard'))->assertForbidden();
        $this->actingAs($candidate)->get(route('recruiter.jobs.create'))->assertForbidden();
        $this->actingAs($candidate)->get(route('admin.dashboard'))->assertForbidden();

        // Recruiter cannot access admin or candidate-only routes
        $this->actingAs($recruiter)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($recruiter)->get(route('candidate.applications.index'))->assertForbidden();
        $this->actingAs($recruiter)->post(route('candidate.applications.store', $job))->assertForbidden();

        // Admin can access admin and recruiter portals
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($admin)->get(route('recruiter.jobs.show', $job))->assertOk();
    }

    public function test_recruiter_can_perform_full_job_crud_and_view_stats(): void
    {
        $recruiter = User::factory()->create(['role' => 'recruiter', 'company_name' => 'Acme Labs']);

        $this->actingAs($recruiter)
            ->post(route('recruiter.jobs.store'), [
                'title' => 'Senior Laravel Engineer',
                'description' => 'Architect scalable Laravel APIs and mentor backend engineers.',
                'required_skills' => 'PHP, Laravel, MySQL, PHP, REST APIs ',
                'min_experience_years' => 4,
                'min_match_score' => 75,
                'status' => 'open',
            ])
            ->assertRedirect();

        $job = Job::where('title', 'Senior Laravel Engineer')->firstOrFail();
        $this->assertSame(['PHP', 'Laravel', 'MySQL', 'REST APIs'], $job->required_skills);
        $this->assertSame($recruiter->id, $job->recruiter_id);

        // Dashboard reflects stats
        $this->actingAs($recruiter)
            ->get(route('recruiter.dashboard'))
            ->assertOk()
            ->assertSee('Senior Laravel Engineer')
            ->assertSee('Total Jobs');

        // Edit job
        $this->actingAs($recruiter)
            ->put(route('recruiter.jobs.update', $job), [
                'title' => 'Lead Laravel Engineer',
                'description' => 'Lead backend architecture and review engineering deliverables.',
                'required_skills' => 'PHP, Laravel, Docker',
                'min_experience_years' => 5,
                'min_match_score' => 80,
                'status' => 'open',
            ])
            ->assertRedirect(route('recruiter.jobs.show', $job));

        $job->refresh();
        $this->assertSame('Lead Laravel Engineer', $job->title);
        $this->assertSame(['PHP', 'Laravel', 'Docker'], $job->required_skills);

        // Toggle open -> closed -> open
        $this->actingAs($recruiter)->patch(route('recruiter.jobs.toggle-status', $job))->assertRedirect();
        $this->assertSame('closed', $job->refresh()->status);

        $this->actingAs($recruiter)->patch(route('recruiter.jobs.toggle-status', $job))->assertRedirect();
        $this->assertSame('open', $job->refresh()->status);

        // Delete job
        $this->actingAs($recruiter)->delete(route('recruiter.jobs.destroy', $job))
            ->assertRedirect(route('recruiter.jobs.index'));
        $this->assertDatabaseMissing('jobs', ['id' => $job->id]);
    }

    public function test_recruiter_cannot_manage_another_recruiters_job(): void
    {
        $owner = User::factory()->create(['role' => 'recruiter']);
        $other = User::factory()->create(['role' => 'recruiter']);

        $job = Job::create([
            'recruiter_id' => $owner->id,
            'title' => 'Private Role',
            'description' => 'Confidential opening belonging to another recruiter.',
            'required_skills' => ['PHP'],
            'min_experience_years' => 3,
            'min_match_score' => 70,
            'status' => 'open',
        ]);

        $this->actingAs($other)->get(route('recruiter.jobs.show', $job))->assertForbidden();
        $this->actingAs($other)->get(route('recruiter.jobs.edit', $job))->assertForbidden();
        $this->actingAs($other)->patch(route('recruiter.jobs.toggle-status', $job))->assertForbidden();
        $this->actingAs($other)->delete(route('recruiter.jobs.destroy', $job))->assertForbidden();
    }

    public function test_public_job_board_supports_search_and_status_filter(): void
    {
        $recruiter = User::factory()->create(['role' => 'recruiter', 'company_name' => 'TechCorp']);

        Job::create([
            'recruiter_id' => $recruiter->id,
            'title' => 'React Frontend Engineer',
            'description' => 'Build responsive interfaces with React and TypeScript.',
            'required_skills' => ['React', 'TypeScript'],
            'min_experience_years' => 2,
            'min_match_score' => 70,
            'status' => 'open',
        ]);

        Job::create([
            'recruiter_id' => $recruiter->id,
            'title' => 'Legacy PHP Maintainer',
            'description' => 'Maintain legacy systems.',
            'required_skills' => ['PHP'],
            'min_experience_years' => 3,
            'min_match_score' => 60,
            'status' => 'closed',
        ]);

        // Default shows open jobs only
        $this->get(route('jobs.index'))
            ->assertOk()
            ->assertSee('React Frontend Engineer')
            ->assertDontSee('Legacy PHP Maintainer');

        // Filter closed
        $this->get(route('jobs.index', ['status' => 'closed']))
            ->assertOk()
            ->assertSee('Legacy PHP Maintainer')
            ->assertDontSee('React Frontend Engineer');

        // Search keyword across all
        $this->get(route('jobs.index', ['status' => 'all', 'search' => 'TypeScript']))
            ->assertOk()
            ->assertSee('React Frontend Engineer')
            ->assertDontSee('Legacy PHP Maintainer');
    }

    public function test_candidate_can_apply_with_valid_pdf_and_download_cv_is_authorized(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create(['role' => 'admin']);
        $recruiter = User::factory()->create(['role' => 'recruiter']);
        $candidate = User::factory()->create(['role' => 'candidate']);
        $stranger = User::factory()->create(['role' => 'candidate']);

        $job = Job::create([
            'recruiter_id' => $recruiter->id,
            'title' => 'Backend Laravel Developer',
            'description' => 'Develop REST APIs and background jobs with Laravel and MySQL.',
            'required_skills' => ['PHP', 'Laravel', 'MySQL'],
            'min_experience_years' => 2,
            'min_match_score' => 70,
            'status' => 'open',
        ]);

        $pdf = UploadedFile::fake()->create('resume.pdf', 512, 'application/pdf');

        $this->actingAs($candidate)
            ->post(route('candidate.applications.store', $job), ['cv' => $pdf])
            ->assertRedirect(route('candidate.applications.index'));

        $application = Application::firstOrFail();
        $this->assertSame('applied', $application->stage);
        $this->assertStringStartsWith('cvs/', $application->cv_file_path);
        Storage::disk('public')->assertExists($application->cv_file_path);

        // My Applications page shows stage
        $this->actingAs($candidate)
            ->get(route('candidate.applications.index'))
            ->assertOk()
            ->assertSee('Backend Laravel Developer')
            ->assertSee('Applied');

        // Recruiter sees applicant on job detail page (React ATS mount or fallback table)
        $jobShowResponse = $this->actingAs($recruiter)
            ->get(route('recruiter.jobs.show', $job))
            ->assertOk();

        if (file_exists(public_path('build/manifest.json'))) {
            $jobShowResponse->assertSee('id="ats-board-root"', false);
            $this->actingAs($recruiter)
                ->getJson(route('recruiter.api.jobs.applications.index', $job))
                ->assertOk()
                ->assertSee($candidate->name);
        } else {
            $jobShowResponse->assertSee($candidate->name);
        }

        // Duplicate apply blocked
        $this->actingAs($candidate)
            ->post(route('candidate.applications.store', $job), ['cv' => $pdf])
            ->assertRedirect(route('jobs.show', $job))
            ->assertSessionHas('error');

        $this->assertSame(1, Application::count());

        // CV download authorization
        $this->actingAs($candidate)->get(route('applications.cv.download', $application))->assertOk();
        $this->actingAs($recruiter)->get(route('applications.cv.download', $application))->assertOk();
        $this->actingAs($admin)->get(route('applications.cv.download', $application))->assertOk();
        $this->actingAs($stranger)->get(route('applications.cv.download', $application))->assertForbidden();
    }

    public function test_cv_upload_rejects_non_pdf_oversized_files_and_closed_jobs(): void
    {
        Storage::fake('public');

        $recruiter = User::factory()->create(['role' => 'recruiter']);
        $candidate = User::factory()->create(['role' => 'candidate']);

        $openJob = Job::create([
            'recruiter_id' => $recruiter->id,
            'title' => 'Open Position',
            'description' => 'Accepting valid PDF resumes only under 5 MB.',
            'required_skills' => ['PHP'],
            'min_experience_years' => 1,
            'min_match_score' => 70,
            'status' => 'open',
        ]);

        $closedJob = Job::create([
            'recruiter_id' => $recruiter->id,
            'title' => 'Closed Position',
            'description' => 'No longer accepting any candidate applications.',
            'required_skills' => ['PHP'],
            'min_experience_years' => 1,
            'min_match_score' => 70,
            'status' => 'closed',
        ]);

        // Reject DOCX / non-PDF
        $txt = UploadedFile::fake()->create('resume.txt', 100, 'text/plain');
        $this->actingAs($candidate)
            ->post(route('candidate.applications.store', $openJob), ['cv' => $txt])
            ->assertSessionHasErrors('cv');

        // Reject PDF > 5MB (5120 KB)
        $bigPdf = UploadedFile::fake()->create('big.pdf', 6000, 'application/pdf');
        $this->actingAs($candidate)
            ->post(route('candidate.applications.store', $openJob), ['cv' => $bigPdf])
            ->assertSessionHasErrors('cv');

        // Reject apply to closed job
        $validPdf = UploadedFile::fake()->create('ok.pdf', 200, 'application/pdf');
        $this->actingAs($candidate)
            ->post(route('candidate.applications.store', $closedJob), ['cv' => $validPdf])
            ->assertRedirect(route('jobs.show', $closedJob))
            ->assertSessionHas('error');

        $this->assertSame(0, Application::count());
    }
}
