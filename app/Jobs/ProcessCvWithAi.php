<?php

namespace App\Jobs;

use App\Models\Application;
use App\Models\Interview;
use App\Services\AiService;
use App\Services\CvParserService;
use App\Services\MailjetService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class ProcessCvWithAi implements ShouldQueue
{
    use Queueable;

    /**
     * Number of times the job may be attempted.
     */
    public int $tries = 3;

    /**
     * Seconds to wait before retrying the job.
     *
     * @var array<int, int>
     */
    public array $backoff = [10, 30, 60];

    public function __construct(
        public Application $application
    ) {}

    /**
     * Execute the job: parse PDF, evaluate CV via AI, and auto-create an interview if qualified.
     */
    public function handle(CvParserService $cvParser, AiService $aiService, ?MailjetService $mailjet = null): void
    {
        $application = $this->application->fresh(['job', 'interview']);

        if (! $application || ! $application->job) {
            Log::warning('ProcessCvWithAi: Application or related job no longer exists.', [
                'application_id' => $this->application->id,
            ]);

            return;
        }

        $job = $application->job;

        Log::info('ProcessCvWithAi: Starting CV processing.', [
            'application_id' => $application->id,
            'job_id' => $job->id,
            'cv_file_path' => $application->cv_file_path,
        ]);

        // Step 1: Extract clean raw text from the uploaded PDF CV
        $cvText = $cvParser->extractText($application->cv_file_path, 'public');

        if ($cvText === '') {
            $application->update([
                'cv_raw_text' => null,
                'ai_match_score' => 0,
                'ai_matched_skills' => [],
                'ai_missing_skills' => $job->required_skills ?? [],
                'ai_summary' => 'The uploaded PDF could not be parsed (file may be image-only, encrypted, or unreadable). Manual recruiter review is recommended.',
            ]);

            Log::warning('ProcessCvWithAi: CV text extraction returned empty content.', [
                'application_id' => $application->id,
            ]);

            return;
        }

        // Step 2: Evaluate CV text against job requirements via AI service
        $evaluation = $aiService->evaluateCv($cvText, [
            'title' => $job->title,
            'description' => $job->description,
            'required_skills' => $job->required_skills ?? [],
            'min_experience_years' => (int) $job->min_experience_years,
            'min_match_score' => (int) $job->min_match_score,
        ]);

        $score = (int) $evaluation['match_score'];

        // Step 3: Persist parsed text and AI evaluation results
        $attributes = [
            'cv_raw_text' => $cvText,
            'ai_match_score' => $score,
            'ai_matched_skills' => $evaluation['matched_skills'],
            'ai_missing_skills' => $evaluation['missing_skills'],
            'ai_summary' => $evaluation['summary'],
        ];

        $qualified = $score >= (int) $job->min_match_score;

        if ($qualified) {
            $attributes['stage'] = 'interview_pending';
        }

        $application->update($attributes);

        // Step 4: Automatically invite qualified candidates by creating a unique interview record
        if ($qualified) {
            $interview = Interview::firstOrCreate(
                ['application_id' => $application->id],
                [
                    'access_token' => $this->generateUniqueToken(),
                    'status' => 'pending',
                ]
            );

            if ($interview->wasRecentlyCreated) {
                $application->setRelation('interview', $interview);
                ($mailjet ?? app(MailjetService::class))->sendInterviewInvite($application);
            }

            Log::info('ProcessCvWithAi: Candidate qualified; interview ready.', [
                'application_id' => $application->id,
                'interview_id' => $interview->id,
                'match_score' => $score,
                'min_match_score' => $job->min_match_score,
            ]);
        } else {
            Log::info('ProcessCvWithAi: Candidate evaluated below threshold.', [
                'application_id' => $application->id,
                'match_score' => $score,
                'min_match_score' => $job->min_match_score,
            ]);
        }
    }

    /**
     * Handle a job failure after all retries are exhausted.
     */
    public function failed(Throwable $exception): void
    {
        Log::error('ProcessCvWithAi: Job permanently failed.', [
            'application_id' => $this->application->id,
            'error' => $exception->getMessage(),
        ]);
    }

    /**
     * Generate a unique cryptographically random access token for the interview.
     */
    protected function generateUniqueToken(): string
    {
        do {
            $token = Str::random(48);
        } while (Interview::where('access_token', $token)->exists());

        return $token;
    }
}
