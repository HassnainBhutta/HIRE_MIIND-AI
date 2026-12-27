<?php

namespace Tests\Feature;

use App\Jobs\ProcessCvWithAi;
use App\Models\Application;
use App\Models\Interview;
use App\Models\Job;
use App\Models\User;
use App\Services\AiService;
use App\Services\CvParserService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Phase3AiPipelineTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Build a minimal valid PDF byte string containing real extractable text.
     */
    protected function makeSamplePdfBytes(string $text): string
    {
        $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
        $stream = "BT /F1 12 Tf 72 720 Td ({$escaped}) Tj ET";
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

        $xrefOffset = strlen($pdf);
        $count = count($objects) + 1;
        $pdf .= "xref\n0 {$count}\n0000000000 65535 f \n";
        for ($i = 1; $i < $count; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= "trailer\n<< /Size {$count} /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF\n";

        return $pdf;
    }

    public function test_cv_parser_extracts_text_and_handles_unreadable_pdfs_gracefully(): void
    {
        Storage::fake('public');

        $parser = new CvParserService();

        // Real minimal PDF
        Storage::disk('public')->put('cvs/valid.pdf', $this->makeSamplePdfBytes('Experienced PHP Laravel MySQL Developer'));
        $text = $parser->extractText('cvs/valid.pdf', 'public');
        $this->assertStringContainsString('PHP', $text);
        $this->assertStringContainsString('Laravel', $text);

        // Missing file
        $this->assertSame('', $parser->extractText('cvs/does-not-exist.pdf', 'public'));

        // Corrupted PDF
        Storage::disk('public')->put('cvs/corrupt.pdf', 'not a real pdf binary');
        $this->assertSame('', $parser->extractText('cvs/corrupt.pdf', 'public'));
    }

    public function test_ai_service_uses_demo_fallback_when_api_key_is_missing(): void
    {
        Config::set('services.ai.api_key', '');

        $service = new AiService();
        $result = $service->evaluateCv(
            'Senior developer with 5 years experience in PHP, Laravel, and MySQL.',
            [
                'title' => 'Backend Engineer',
                'required_skills' => ['PHP', 'Laravel', 'MySQL', 'Docker'],
                'min_experience_years' => 3,
            ]
        );

        $this->assertSame(75, $result['match_score']);
        $this->assertSame(['PHP', 'Laravel', 'MySQL'], $result['matched_skills']);
        $this->assertSame(['Docker'], $result['missing_skills']);
        $this->assertStringContainsString('Demo Mode', $result['summary']);
    }

    public function test_ai_service_parses_gemini_markdown_fenced_json_and_handles_errors(): void
    {
        Config::set('services.ai.provider', 'gemini');
        Config::set('services.ai.api_key', 'test-gemini-key');
        Config::set('services.ai.model', 'gemini-2.0-flash');

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => "```json\n{\"match_score\": 92, \"matched_skills\": [\"PHP\", \"Laravel\"], \"missing_skills\": [\"Redis\"], \"summary\": \"Strong backend fit.\\nMinor gap in caching.\"}\n```",
                        ]],
                    ],
                ]],
            ], 200),
        ]);

        $service = new AiService();
        $result = $service->evaluateCv('PHP and Laravel engineer', [
            'title' => 'Laravel Developer',
            'required_skills' => ['PHP', 'Laravel', 'Redis'],
        ]);

        $this->assertSame(92, $result['match_score']);
        $this->assertSame(['PHP', 'Laravel'], $result['matched_skills']);
        $this->assertSame(['Redis'], $result['missing_skills']);
        $this->assertStringContainsString('Strong backend fit', $result['summary']);
    }

    public function test_ai_service_falls_back_gracefully_on_http_error(): void
    {
        Config::set('services.ai.provider', 'gemini');
        Config::set('services.ai.api_key', 'test-gemini-key');
        Config::set('services.ai.model', 'gemini-2.0-flash');

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response(['error' => 'Server Error'], 500),
        ]);

        $service = new AiService();
        $fallback = $service->evaluateCv('PHP engineer', [
            'title' => 'Laravel Developer',
            'required_skills' => ['PHP', 'Laravel'],
        ]);

        $this->assertSame(50, $fallback['match_score']);
        $this->assertSame(['PHP'], $fallback['matched_skills']);
        $this->assertSame(['Laravel'], $fallback['missing_skills']);
    }

    public function test_ai_service_falls_back_gracefully_on_invalid_json(): void
    {
        Config::set('services.ai.provider', 'gemini');
        Config::set('services.ai.api_key', 'test-gemini-key');
        Config::set('services.ai.model', 'gemini-2.0-flash');

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => 'Sorry, I cannot evaluate this right now without JSON.',
                        ]],
                    ],
                ]],
            ], 200),
        ]);

        $service = new AiService();
        $fallback = $service->evaluateCv('PHP engineer', [
            'title' => 'Laravel Developer',
            'required_skills' => ['PHP', 'Laravel'],
        ]);

        $this->assertSame(50, $fallback['match_score']);
        $this->assertStringContainsString('not valid JSON', $fallback['summary']);
    }

    public function test_ai_service_supports_openai_provider(): void
    {
        Config::set('services.ai.provider', 'openai');
        Config::set('services.ai.api_key', 'test-openai-key');
        Config::set('services.ai.model', 'gpt-4o-mini');

        Http::fake([
            'api.openai.com/*' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'match_score' => 115, // should clamp to 100
                            'matched_skills' => ['PHP', 'Laravel'],
                            'missing_skills' => [],
                            'summary' => 'Excellent candidate.',
                        ]),
                    ],
                ]],
            ], 200),
        ]);

        $service = new AiService();
        $result = $service->evaluateCv('Expert PHP Laravel developer', [
            'title' => 'Senior Laravel Engineer',
            'required_skills' => ['PHP', 'Laravel'],
        ]);

        $this->assertSame(100, $result['match_score']);
        $this->assertSame(['PHP', 'Laravel'], $result['matched_skills']);
        $this->assertSame([], $result['missing_skills']);
    }

    public function test_applying_dispatches_process_cv_with_ai_job(): void
    {
        Storage::fake('public');
        Queue::fake();

        $recruiter = User::factory()->create(['role' => 'recruiter']);
        $candidate = User::factory()->create(['role' => 'candidate']);
        $job = Job::create([
            'recruiter_id' => $recruiter->id,
            'title' => 'Laravel Developer',
            'description' => 'Build clean APIs using Laravel and MySQL.',
            'required_skills' => ['PHP', 'Laravel'],
            'min_experience_years' => 2,
            'min_match_score' => 70,
            'status' => 'open',
        ]);

        $pdf = UploadedFile::fake()->create('cv.pdf', 300, 'application/pdf');

        $this->actingAs($candidate)
            ->post(route('candidate.applications.store', $job), ['cv' => $pdf])
            ->assertRedirect(route('candidate.applications.index'));

        $application = Application::firstOrFail();

        Queue::assertPushed(ProcessCvWithAi::class, function (ProcessCvWithAi $queuedJob) use ($application) {
            return $queuedJob->application->id === $application->id;
        });
    }

    public function test_process_cv_job_creates_interview_when_qualified_and_skips_when_below_threshold(): void
    {
        Storage::fake('public');
        Config::set('services.ai.api_key', '');

        $recruiter = User::factory()->create(['role' => 'recruiter']);
        $candidate1 = User::factory()->create(['role' => 'candidate']);
        $candidate2 = User::factory()->create(['role' => 'candidate']);

        $job = Job::create([
            'recruiter_id' => $recruiter->id,
            'title' => 'Full-Stack Laravel Developer',
            'description' => 'Build SaaS apps with PHP, Laravel, MySQL, and React.',
            'required_skills' => ['PHP', 'Laravel', 'MySQL', 'React'],
            'min_experience_years' => 2,
            'min_match_score' => 70,
            'status' => 'open',
        ]);

        // Qualified candidate (3/4 = 75% >= 70%)
        Storage::disk('public')->put('cvs/qualified.pdf', $this->makeSamplePdfBytes('Skills: PHP, Laravel, MySQL developer'));
        $qualifiedApp = Application::create([
            'job_id' => $job->id,
            'candidate_id' => $candidate1->id,
            'cv_file_path' => 'cvs/qualified.pdf',
            'stage' => 'applied',
        ]);

        (new ProcessCvWithAi($qualifiedApp))->handle(new CvParserService(), new AiService());
        // Run a second time to verify idempotency (no duplicate interview created)
        (new ProcessCvWithAi($qualifiedApp))->handle(new CvParserService(), new AiService());

        $qualifiedApp->refresh();
        $this->assertNotNull($qualifiedApp->cv_raw_text);
        $this->assertSame(75, $qualifiedApp->ai_match_score);
        $this->assertSame(['PHP', 'Laravel', 'MySQL'], $qualifiedApp->ai_matched_skills);
        $this->assertSame(['React'], $qualifiedApp->ai_missing_skills);
        $this->assertSame('interview_pending', $qualifiedApp->stage);
        $this->assertSame(1, Interview::where('application_id', $qualifiedApp->id)->count());
        $this->assertNotEmpty($qualifiedApp->interview->access_token);
        $this->assertSame('pending', $qualifiedApp->interview->status);

        // Unqualified candidate (1/4 = 25% < 70%)
        Storage::disk('public')->put('cvs/junior.pdf', $this->makeSamplePdfBytes('Skills: HTML, CSS, PHP basics'));
        $unqualifiedApp = Application::create([
            'job_id' => $job->id,
            'candidate_id' => $candidate2->id,
            'cv_file_path' => 'cvs/junior.pdf',
            'stage' => 'applied',
        ]);

        (new ProcessCvWithAi($unqualifiedApp))->handle(new CvParserService(), new AiService());

        $unqualifiedApp->refresh();
        $this->assertSame(25, $unqualifiedApp->ai_match_score);
        $this->assertSame('applied', $unqualifiedApp->stage);
        $this->assertNull($unqualifiedApp->interview);
    }

    public function test_process_cv_job_handles_unreadable_pdf_without_crashing(): void
    {
        Storage::fake('public');

        $recruiter = User::factory()->create(['role' => 'recruiter']);
        $candidate = User::factory()->create(['role' => 'candidate']);
        $job = Job::create([
            'recruiter_id' => $recruiter->id,
            'title' => 'PHP Developer',
            'description' => 'Backend development role.',
            'required_skills' => ['PHP', 'Laravel'],
            'min_experience_years' => 1,
            'min_match_score' => 70,
            'status' => 'open',
        ]);

        Storage::disk('public')->put('cvs/broken.pdf', 'corrupted-bytes');
        $app = Application::create([
            'job_id' => $job->id,
            'candidate_id' => $candidate->id,
            'cv_file_path' => 'cvs/broken.pdf',
            'stage' => 'applied',
        ]);

        (new ProcessCvWithAi($app))->handle(new CvParserService(), new AiService());

        $app->refresh();
        $this->assertNull($app->cv_raw_text);
        $this->assertSame(0, $app->ai_match_score);
        $this->assertSame('applied', $app->stage);
        $this->assertStringContainsString('could not be parsed', $app->ai_summary);
        $this->assertNull($app->interview);
    }
}
