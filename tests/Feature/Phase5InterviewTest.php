<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Interview;
use App\Models\InterviewMessage;
use App\Models\Job;
use App\Models\User;
use App\Services\AiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class Phase5InterviewTest extends TestCase
{
    use RefreshDatabase;

    protected function createPendingInterview(): array
    {
        $recruiter = User::factory()->create(['role' => 'recruiter', 'company_name' => 'TechCorp AI']);
        $candidate = User::factory()->create(['name' => 'Sara Tariq', 'role' => 'candidate']);

        $job = Job::create([
            'recruiter_id' => $recruiter->id,
            'title' => 'Senior Laravel Engineer',
            'description' => 'Architect reliable HR automation services using Laravel, MySQL, and React.',
            'required_skills' => ['PHP', 'Laravel', 'MySQL', 'React'],
            'min_experience_years' => 4,
            'min_match_score' => 70,
            'status' => 'open',
        ]);

        $application = Application::create([
            'job_id' => $job->id,
            'candidate_id' => $candidate->id,
            'cv_file_path' => 'cvs/sara.pdf',
            'cv_raw_text' => 'Senior PHP Laravel MySQL React developer with 5 years of production SaaS experience.',
            'ai_match_score' => 88,
            'ai_matched_skills' => ['PHP', 'Laravel', 'MySQL', 'React'],
            'ai_missing_skills' => [],
            'ai_summary' => 'Strong full-stack candidate.',
            'stage' => 'interview_pending',
        ]);

        $interview = Interview::create([
            'application_id' => $application->id,
            'access_token' => 'tok_valid_interview_123456',
            'status' => 'pending',
        ]);

        return compact('recruiter', 'candidate', 'job', 'application', 'interview');
    }

    public function test_ai_service_generates_interview_question_via_gemini_and_demo_fallback(): void
    {
        Config::set('services.ai.api_key', '');
        $service = new AiService();

        $demoQuestion = $service->generateNextInterviewQuestion(
            ['title' => 'Laravel Engineer', 'required_skills' => ['PHP', 'Laravel']],
            '5 years PHP experience',
            [],
            1
        );
        $this->assertStringContainsString('Laravel Engineer', $demoQuestion);

        Config::set('services.ai.provider', 'gemini');
        Config::set('services.ai.api_key', 'test-key');
        Config::set('services.ai.model', 'gemini-2.0-flash');

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => 'Question 2 of 6: How do you prevent N+1 query issues in Eloquent?',
                        ]],
                    ],
                ]],
            ], 200),
        ]);

        $q = $service->generateNextInterviewQuestion(
            ['title' => 'Laravel Engineer', 'required_skills' => ['PHP', 'Laravel']],
            '5 years PHP experience',
            [['sender' => 'ai', 'message' => 'Intro question'], ['sender' => 'candidate', 'message' => 'I built SaaS apps.']],
            2
        );

        $this->assertSame('How do you prevent N+1 query issues in Eloquent?', $q);
    }

    public function test_ai_service_evaluates_interview_with_strict_json_and_fallback(): void
    {
        Config::set('services.ai.provider', 'openai');
        Config::set('services.ai.api_key', 'test-openai-key');
        Config::set('services.ai.model', 'gpt-4o-mini');

        Http::fake([
            'api.openai.com/*' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'overall_score' => 91,
                            'evaluation_report' => "Strengths:\n- Deep Laravel knowledge\n\nWeaknesses:\n- Limited Kubernetes exposure\n\nHiring Recommendation:\nStrong Hire",
                        ]),
                    ],
                ]],
            ], 200),
        ]);

        $service = new AiService();
        $result = $service->evaluateInterview(
            ['title' => 'Laravel Engineer', 'required_skills' => ['PHP', 'Laravel']],
            'CV text',
            [['sender' => 'candidate', 'message' => 'I use eager loading, queues, and indexes.']]
        );

        $this->assertSame(91, $result['overall_score']);
        $this->assertStringContainsString('Strong Hire', $result['evaluation_report']);

        // Demo fallback
        Config::set('services.ai.api_key', '');
        $demo = $service->evaluateInterview(
            ['title' => 'Laravel Engineer', 'required_skills' => ['PHP', 'Laravel', 'MySQL']],
            'CV text',
            [
                ['sender' => 'candidate', 'message' => 'I build APIs using PHP, Laravel, and MySQL with proper indexing and PHPUnit tests.'],
            ]
        );
        $this->assertGreaterThanOrEqual(25, $demo['overall_score']);
        $this->assertLessThanOrEqual(95, $demo['overall_score']);
        $this->assertStringContainsString('Hiring Recommendation', $demo['evaluation_report']);
    }

    public function test_invalid_interview_token_returns_404(): void
    {
        $this->get('/interview/non-existent-token')->assertNotFound();
        $this->getJson('/interview/non-existent-token/state')->assertNotFound();
        $this->postJson('/interview/non-existent-token/start')->assertNotFound();
        $this->postJson('/interview/non-existent-token/message', ['message' => 'Hello'])->assertNotFound();
    }

    public function test_full_six_question_interview_completes_updates_stage_and_shows_in_ats_modal(): void
    {
        Config::set('services.ai.api_key', '');
        $data = $this->createPendingInterview();
        $token = $data['interview']->access_token;

        // Room page renders gracefully
        $this->get(route('interview.show', $token))
            ->assertOk()
            ->assertSee($data['job']->title);

        // Cannot submit before starting
        $this->postJson(route('interview.api.message', $token), [
            'message' => 'Trying to answer early.',
        ])->assertStatus(422);

        // Start interview (creates Q1) and verify idempotency on repeat start
        $start = $this->postJson(route('interview.api.start', $token))
            ->assertOk()
            ->assertJsonPath('status', 'in_progress')
            ->assertJsonPath('current_question_number', 1)
            ->assertJsonPath('total_questions', AiService::TOTAL_INTERVIEW_QUESTIONS)
            ->assertJsonCount(1, 'messages');

        $this->assertNotNull($data['interview']->refresh()->started_at);

        $this->postJson(route('interview.api.start', $token))
            ->assertOk()
            ->assertJsonCount(1, 'messages');

        // Validation rejects 1-char answer
        $this->postJson(route('interview.api.message', $token), ['message' => 'a'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('message');

        // Submit answers 1..5 -> each asks next AI question
        for ($i = 1; $i < AiService::TOTAL_INTERVIEW_QUESTIONS; $i++) {
            $resp = $this->postJson(route('interview.api.message', $token), [
                'message' => "Answer {$i}: I have strong production experience with PHP, Laravel, MySQL indexing, and React components.",
            ])
                ->assertOk()
                ->assertJsonPath('status', 'in_progress')
                ->assertJsonPath('answered_count', $i)
                ->assertJsonPath('current_question_number', $i + 1)
                ->assertJsonPath('completed', false);

            $this->assertCount(($i * 2) + 1, $resp->json('messages'));
        }

        // Submit final answer (6 of 6) -> auto-completes & evaluates
        $finalResp = $this->postJson(route('interview.api.message', $token), [
            'message' => 'Answer 6: I align technical decisions with measurable trade-offs and clear team communication.',
        ])
            ->assertOk()
            ->assertJsonPath('status', 'completed')
            ->assertJsonPath('completed', true)
            ->assertJsonPath('answered_count', AiService::TOTAL_INTERVIEW_QUESTIONS)
            ->assertJsonMissingPath('ai_evaluation_report')
            ->assertJsonMissingPath('ai_overall_score');

        $this->assertNotEmpty($finalResp->json('completion_message'));

        // Verify database state
        $data['interview']->refresh();
        $data['application']->refresh();

        $this->assertSame('completed', $data['interview']->status);
        $this->assertNotNull($data['interview']->completed_at);
        $this->assertNotNull($data['interview']->ai_overall_score);
        $this->assertNotEmpty($data['interview']->ai_evaluation_report);
        $this->assertSame('interviewed', $data['application']->stage);
        $this->assertSame(
            AiService::TOTAL_INTERVIEW_QUESTIONS * 2,
            InterviewMessage::where('interview_id', $data['interview']->id)->count()
        );

        // Completed interview rejects restart and new messages with 409
        $this->postJson(route('interview.api.start', $token))->assertStatus(409);
        $this->postJson(route('interview.api.message', $token), ['message' => 'Extra answer'])->assertStatus(409);

        // Recruiter's ATS analysis endpoint exposes completed score & evaluation report
        $this->actingAs($data['recruiter'])
            ->getJson(route('recruiter.api.applications.analysis', $data['application']))
            ->assertOk()
            ->assertJsonPath('stage', 'interviewed')
            ->assertJsonPath('interview.status', 'completed')
            ->assertJsonPath('interview.ai_overall_score', $data['interview']->ai_overall_score)
            ->assertJsonPath('interview.ai_evaluation_report', $data['interview']->ai_evaluation_report);
    }

    public function test_candidate_my_applications_shows_start_interview_button(): void
    {
        $data = $this->createPendingInterview();

        $this->actingAs($data['candidate'])
            ->get(route('candidate.applications.index'))
            ->assertOk()
            ->assertSee('Start Interview')
            ->assertSee(route('interview.show', $data['interview']->access_token));
    }
}
