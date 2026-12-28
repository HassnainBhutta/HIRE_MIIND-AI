<?php

namespace App\Http\Controllers;

use App\Models\Interview;
use App\Models\InterviewMessage;
use App\Services\AiService;
use App\Services\MailjetService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InterviewController extends Controller
{
    public const TOTAL_QUESTIONS = AiService::TOTAL_INTERVIEW_QUESTIONS;

    /**
     * Render the distraction-free AI Interview Room for a valid access token.
     */
    public function show(string $token): View
    {
        $interview = $this->findInterviewByToken($token);

        return view('interviews.room', [
            'interview' => $interview,
            'job' => $interview->application->job,
            'candidate' => $interview->application->candidate,
            'totalQuestions' => self::TOTAL_QUESTIONS,
            'messages' => $interview->messages,
        ]);
    }

    /**
     * JSON API: Fetch current interview state, progress, and message history.
     */
    public function state(string $token): JsonResponse
    {
        $interview = $this->findInterviewByToken($token);

        return response()->json($this->buildStatePayload($interview));
    }

    /**
     * JSON API: Start the interview session and generate Question 1 (idempotent).
     */
    public function start(string $token, AiService $aiService): JsonResponse
    {
        $interview = $this->findInterviewByToken($token);

        if ($interview->status === 'completed') {
            return response()->json([
                'message' => 'This interview has already been completed.',
                'status' => 'completed',
            ], 409);
        }

        if ($interview->status === 'pending') {
            $interview->update([
                'status' => 'in_progress',
                'started_at' => $interview->started_at ?? now(),
            ]);
        }

        if ($interview->messages()->count() === 0) {
            $job = $interview->application->job;
            $firstQuestion = $aiService->generateNextInterviewQuestion(
                $this->jobContext($job),
                (string) ($interview->application->cv_raw_text ?? ''),
                [],
                1,
                self::TOTAL_QUESTIONS
            );

            InterviewMessage::create([
                'interview_id' => $interview->id,
                'sender' => 'ai',
                'message' => $firstQuestion,
                'question_number' => 1,
            ]);
        }

        $interview->refresh()->load(['application.job.recruiter', 'application.candidate', 'messages']);

        return response()->json($this->buildStatePayload($interview));
    }

    /**
     * JSON API: Submit a candidate answer, ask the next AI question, or auto-complete & evaluate.
     */
    public function submitMessage(Request $request, string $token, AiService $aiService, MailjetService $mailjet): JsonResponse
    {
        $interview = $this->findInterviewByToken($token);

        if ($interview->status === 'completed') {
            return response()->json([
                'message' => 'This interview has already been completed and cannot accept further messages.',
                'status' => 'completed',
            ], 409);
        }

        if ($interview->status !== 'in_progress') {
            return response()->json([
                'message' => 'Please start the interview session before submitting answers.',
            ], 422);
        }

        $validated = $request->validate([
            'message' => ['required', 'string', 'min:2', 'max:4000'],
        ]);

        $answeredBefore = $interview->messages()->where('sender', 'candidate')->count();
        $currentQuestionNumber = min(self::TOTAL_QUESTIONS, $answeredBefore + 1);

        InterviewMessage::create([
            'interview_id' => $interview->id,
            'sender' => 'candidate',
            'message' => trim($validated['message']),
            'question_number' => $currentQuestionNumber,
        ]);

        $history = $interview->messages()
            ->get()
            ->map(fn (InterviewMessage $msg) => [
                'sender' => $msg->sender,
                'message' => $msg->message,
                'question_number' => $msg->question_number,
            ])
            ->all();

        $answeredCount = $answeredBefore + 1;
        $job = $interview->application->job;
        $cvText = (string) ($interview->application->cv_raw_text ?? '');

        if ($answeredCount >= self::TOTAL_QUESTIONS) {
            $evaluation = $aiService->evaluateInterview(
                $this->jobContext($job),
                $cvText,
                $history
            );

            $interview->update([
                'status' => 'completed',
                'ai_overall_score' => $evaluation['overall_score'],
                'ai_evaluation_report' => $evaluation['evaluation_report'],
                'completed_at' => now(),
            ]);

            $interview->application->update([
                'stage' => 'interviewed',
            ]);

            $interview->refresh()->load(['application.job.recruiter', 'application.candidate', 'messages']);

            $mailjet->sendInterviewCompletedToRecruiter($interview);

            return response()->json(array_merge(
                $this->buildStatePayload($interview),
                [
                    'completed' => true,
                    'completion_message' => 'Thank you for completing your automated AI interview! Your responses have been submitted to the hiring team for review.',
                ]
            ));
        }

        $nextQuestionNumber = $answeredCount + 1;
        $nextQuestion = $aiService->generateNextInterviewQuestion(
            $this->jobContext($job),
            $cvText,
            $history,
            $nextQuestionNumber,
            self::TOTAL_QUESTIONS
        );

        InterviewMessage::create([
            'interview_id' => $interview->id,
            'sender' => 'ai',
            'message' => $nextQuestion,
            'question_number' => $nextQuestionNumber,
        ]);

        $interview->refresh()->load(['application.job.recruiter', 'application.candidate', 'messages']);

        return response()->json($this->buildStatePayload($interview));
    }

    /**
     * JSON API: Record a tab-switch integrity event while an interview is in progress.
     */
    public function recordTabSwitch(string $token): JsonResponse
    {
        $interview = $this->findInterviewByToken($token);

        if ($interview->status === 'in_progress') {
            $interview->increment('tab_switches');
        }

        return response()->json([
            'tab_switches' => (int) ($interview->refresh()->tab_switches ?? 0),
        ]);
    }

    /**
     * Resolve an interview by its unique access token or abort 404.
     */
    protected function findInterviewByToken(string $token): Interview
    {
        return Interview::where('access_token', $token)
            ->with(['application.job.recruiter', 'application.candidate', 'messages'])
            ->firstOrFail();
    }

    /**
     * @return array<string, mixed>
     */
    protected function jobContext(mixed $job): array
    {
        return [
            'title' => $job->title,
            'description' => $job->description,
            'required_skills' => $job->required_skills ?? [],
            'min_experience_years' => (int) $job->min_experience_years,
        ];
    }

    /**
     * Build the candidate-safe JSON state payload (does not expose internal recruiter evaluation report).
     *
     * @return array<string, mixed>
     */
    protected function buildStatePayload(Interview $interview): array
    {
        $messages = $interview->messages->map(fn (InterviewMessage $msg) => [
            'id' => $msg->id,
            'sender' => $msg->sender,
            'message' => $msg->message,
            'question_number' => $msg->question_number,
            'created_at' => $msg->created_at?->toIso8601String(),
        ])->values()->all();

        $answeredCount = $interview->messages->where('sender', 'candidate')->count();
        $currentQuestion = $interview->status === 'completed'
            ? self::TOTAL_QUESTIONS
            : min(self::TOTAL_QUESTIONS, max(1, $answeredCount + 1));

        return [
            'status' => $interview->status,
            'completed' => $interview->status === 'completed',
            'total_questions' => self::TOTAL_QUESTIONS,
            'answered_count' => $answeredCount,
            'current_question_number' => $interview->status === 'pending' ? 0 : $currentQuestion,
            'started_at' => $interview->started_at?->toIso8601String(),
            'completed_at' => $interview->completed_at?->toIso8601String(),
            'job' => [
                'title' => $interview->application->job->title,
                'company' => $interview->application->job->recruiter->company_name
                    ?? $interview->application->job->recruiter->name,
            ],
            'candidate' => [
                'name' => $interview->application->candidate->name,
            ],
            'messages' => $messages,
        ];
    }
}
