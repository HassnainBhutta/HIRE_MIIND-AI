<?php

namespace App\Http\Controllers\Candidate;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessCvWithAi;
use App\Models\Application;
use App\Models\Interview;
use App\Models\Job;
use App\Services\AiService;
use App\Services\CvParserService;
use App\Services\MailjetService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ApplicationController extends Controller
{
    /**
     * Valid ATS pipeline stages.
     *
     * @var list<string>
     */
    public const STAGES = [
        'applied',
        'shortlisted',
        'interview_pending',
        'interviewed',
        'rejected',
        'hired',
    ];

    /**
     * Public & candidate job board with keyword search and status filter.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->input('search'));
        $status = (string) $request->input('status', 'open');

        if (! in_array($status, ['open', 'closed', 'all'], true)) {
            $status = 'open';
        }

        $query = Job::query()
            ->with('recruiter')
            ->withCount('applications');

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('required_skills', 'like', "%{$search}%");
            });
        }

        $jobs = $query->latest()->paginate(9)->withQueryString();

        $appliedJobIds = [];
        if ($request->user() && $request->user()->isCandidate()) {
            $appliedJobIds = $request->user()
                ->applications()
                ->pluck('job_id')
                ->all();
        }

        return view('jobs.index', compact('jobs', 'search', 'status', 'appliedJobIds'));
    }

    /**
     * Display a job's full details and the candidate "Apply Now" section.
     */
    public function show(Request $request, Job $job): View
    {
        $job->load('recruiter')->loadCount('applications');

        $existingApplication = null;
        if ($request->user() && $request->user()->isCandidate()) {
            $existingApplication = Application::where('job_id', $job->id)
                ->where('candidate_id', $request->user()->id)
                ->first();
        }

        return view('jobs.show', compact('job', 'existingApplication'));
    }

    /**
     * Submit an application with a strictly validated PDF CV upload.
     */
    public function store(Request $request, Job $job): RedirectResponse
    {
        $user = $request->user();

        if ($job->status !== 'open') {
            return redirect()
                ->route('jobs.show', $job)
                ->with('error', 'This job posting is closed and no longer accepting applications.');
        }

        $alreadyApplied = Application::where('job_id', $job->id)
            ->where('candidate_id', $user->id)
            ->exists();

        if ($alreadyApplied) {
            return redirect()
                ->route('jobs.show', $job)
                ->with('error', 'You have already applied for this position.');
        }

        $request->validate(
            [
                'cv' => ['required', 'file', 'mimes:pdf', 'mimetypes:application/pdf', 'max:5120'],
            ],
            [
                'cv.required' => 'Please attach your resume as a PDF file.',
                'cv.mimes' => 'Only PDF files are accepted for resume uploads.',
                'cv.mimetypes' => 'The uploaded file must be a valid PDF document.',
                'cv.max' => 'Your PDF resume must not exceed 5 MB.',
            ]
        );

        $filePath = $request->file('cv')->store('cvs', 'public');

        $application = Application::create([
            'job_id' => $job->id,
            'candidate_id' => $user->id,
            'cv_file_path' => $filePath,
            'stage' => 'applied',
        ]);

        ProcessCvWithAi::dispatch($application);

        $application->refresh()->load('interview');

        if ($application->ai_match_score !== null) {
            if ($application->interview && $application->stage === 'interview_pending') {
                $flashMessage = "Application submitted and analyzed instantly (Match Score: {$application->ai_match_score}%). Your AI Interview is ready — click 'Start Interview' below to begin now!";
            } else {
                $flashMessage = "Application submitted and analyzed instantly (Match Score: {$application->ai_match_score}%, minimum for auto-interview: {$job->min_match_score}%).";
            }
        } else {
            $flashMessage = "Your application for \"{$job->title}\" has been submitted and queued for automated CV screening.";
        }

        return redirect()
            ->route('candidate.applications.index')
            ->with('success', $flashMessage);
    }

    /**
     * Show the authenticated candidate's applications and current stages.
     */
    public function myApplications(Request $request): View
    {
        $user = $request->user();

        $applications = $user->applications()
            ->with(['job.recruiter', 'interview'])
            ->latest()
            ->paginate(10);

        $stageCounts = $user->applications()
            ->selectRaw('stage, COUNT(*) as total')
            ->groupBy('stage')
            ->pluck('total', 'stage')
            ->all();

        $totalApplications = array_sum($stageCounts);

        return view('candidate.applications.index', compact(
            'applications',
            'stageCounts',
            'totalApplications'
        ));
    }

    /**
     * Securely download/serve an application's CV PDF to authorized users only.
     */
    public function downloadCv(Request $request, Application $application): StreamedResponse
    {
        $user = $request->user();
        $application->loadMissing(['job', 'candidate']);

        $isOwnerCandidate = (int) $application->candidate_id === (int) $user->id;
        $isOwnerRecruiter = $user->isRecruiter() && (int) $application->job->recruiter_id === (int) $user->id;

        if (! $user->isAdmin() && ! $isOwnerCandidate && ! $isOwnerRecruiter) {
            abort(403, 'You are not authorized to access this resume.');
        }

        if (! Storage::disk('public')->exists($application->cv_file_path)) {
            abort(404, 'Resume file not found.');
        }

        $downloadName = Str::slug($application->candidate->name . '-' . $application->job->title . '-cv') . '.pdf';

        return Storage::disk('public')->download($application->cv_file_path, $downloadName, [
            'Content-Type' => 'application/pdf',
        ]);
    }

    /**
     * JSON API: Fetch applications for a job sorted by ai_match_score DESC with filters.
     */
    public function apiIndex(Request $request, Job $job): JsonResponse
    {
        $this->authorizeRecruiterJob($request, $job);

        $search = trim((string) $request->input('search', ''));
        $stage = trim((string) $request->input('stage', ''));
        $scoreStatus = trim((string) $request->input('score_status', ''));

        $query = $job->applications()
            ->with(['candidate:id,name,email,avatar_path', 'interview']);

        if ($stage !== '' && $stage !== 'all' && in_array($stage, self::STAGES, true)) {
            $query->where('stage', $stage);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->whereHas('candidate', function ($cq) use ($search) {
                    $cq->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                })
                    ->orWhere('ai_matched_skills', 'like', "%{$search}%")
                    ->orWhere('ai_missing_skills', 'like', "%{$search}%");
            });
        }

        if ($scoreStatus === 'pending') {
            $query->whereNull('ai_match_score');
        } else {
            if ($request->filled('min_score') && is_numeric($request->input('min_score'))) {
                $query->whereNotNull('ai_match_score')
                    ->where('ai_match_score', '>=', max(0, min(100, (int) $request->input('min_score'))));
            }

            if ($request->filled('max_score') && is_numeric($request->input('max_score'))) {
                $query->whereNotNull('ai_match_score')
                    ->where('ai_match_score', '<=', max(0, min(100, (int) $request->input('max_score'))));
            }
        }

        $applications = $query
            ->orderByRaw('ai_match_score IS NULL ASC')
            ->orderByDesc('ai_match_score')
            ->latest('id')
            ->get()
            ->map(fn (Application $application) => $this->formatApplicationForAts($application))
            ->values();

        return response()->json([
            'job' => [
                'id' => $job->id,
                'title' => $job->title,
                'min_match_score' => (int) $job->min_match_score,
                'status' => $job->status,
            ],
            'stage_counts' => $this->stageCountsForJob($job),
            'applications' => $applications,
        ]);
    }

    /**
     * JSON API: Update an application's ATS stage.
     */
    public function apiUpdateStage(Request $request, Application $application, MailjetService $mailjet): JsonResponse
    {
        $application->loadMissing(['job', 'candidate:id,name,email,avatar_path', 'interview']);
        $this->authorizeRecruiterJob($request, $application->job);

        $validated = $request->validate([
            'stage' => ['required', 'string', 'in:' . implode(',', self::STAGES)],
        ]);

        $previousStage = $application->stage;
        $newStage = $validated['stage'];
        $application->update(['stage' => $newStage]);

        if ($newStage === 'interview_pending' && ! $application->interview) {
            do {
                $token = Str::random(48);
            } while (Interview::where('access_token', $token)->exists());

            $interview = Interview::firstOrCreate(
                ['application_id' => $application->id],
                [
                    'access_token' => $token,
                    'status' => 'pending',
                ]
            );

            if ($interview->wasRecentlyCreated) {
                $application->setRelation('interview', $interview);
                $mailjet->sendInterviewInvite($application);
            }
        } elseif ($previousStage !== $newStage && in_array($newStage, ['hired', 'rejected'], true)) {
            $mailjet->sendStageDecisionEmail($application);
        }

        $application->refresh()->load(['candidate:id,name,email,avatar_path', 'interview']);

        return response()->json([
            'message' => 'Application stage updated to ' . ucwords(str_replace('_', ' ', $newStage)) . '.',
            'application' => $this->formatApplicationForAts($application),
            'stage_counts' => $this->stageCountsForJob($application->job),
        ]);
    }

    /**
     * JSON API: Save private recruiter notes for an application.
     */
    public function apiUpdateNotes(Request $request, Application $application): JsonResponse
    {
        $application->loadMissing('job');
        $this->authorizeRecruiterJob($request, $application->job);

        $validated = $request->validate([
            'recruiter_notes' => ['nullable', 'string', 'max:3000'],
        ]);

        $notes = trim((string) ($validated['recruiter_notes'] ?? ''));
        $application->update([
            'recruiter_notes' => $notes !== '' ? $notes : null,
        ]);

        return response()->json([
            'message' => 'Recruiter notes saved.',
            'recruiter_notes' => $application->recruiter_notes,
        ]);
    }

    /**
     * Export all applicants for a job as an Excel-friendly CSV file.
     */
    public function exportCsv(Request $request, Job $job): StreamedResponse
    {
        $this->authorizeRecruiterJob($request, $job);

        $applications = $job->applications()
            ->with(['candidate:id,name,email', 'interview'])
            ->orderByRaw('ai_match_score IS NULL ASC')
            ->orderByDesc('ai_match_score')
            ->latest('id')
            ->get();

        $filename = Str::slug($job->title) . '-applicants-' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($applications) {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM for clean Excel compatibility
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Candidate Name',
                'Email',
                'Stage',
                'AI Match Score (%)',
                'Matched Skills',
                'Missing Skills',
                'Interview Status',
                'Interview Score (%)',
                'Applied At',
            ]);

            foreach ($applications as $app) {
                fputcsv($handle, [
                    $app->candidate->name,
                    $app->candidate->email,
                    ucwords(str_replace('_', ' ', $app->stage)),
                    $app->ai_match_score ?? 'Pending',
                    implode(', ', $app->ai_matched_skills ?? []),
                    implode(', ', $app->ai_missing_skills ?? []),
                    $app->interview ? ucwords(str_replace('_', ' ', $app->interview->status)) : 'Not Scheduled',
                    $app->interview?->ai_overall_score ?? '-',
                    $app->created_at?->format('Y-m-d H:i') ?? '',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * JSON API: Re-run CV parsing & AI evaluation on demand for an application.
     */
    public function apiReanalyze(
        Request $request,
        Application $application,
        CvParserService $cvParser,
        AiService $aiService,
        MailjetService $mailjet
    ): JsonResponse {
        $application->loadMissing(['job', 'candidate:id,name,email,avatar_path', 'interview']);
        $this->authorizeRecruiterJob($request, $application->job);

        (new ProcessCvWithAi($application))->handle($cvParser, $aiService, $mailjet);

        $application->refresh()->load(['job', 'candidate:id,name,email,avatar_path', 'interview.messages']);

        return response()->json([
            'message' => "CV re-analyzed (Match Score: {$application->ai_match_score}%).",
            'application' => $this->formatApplicationForAts($application),
            'stage_counts' => $this->stageCountsForJob($application->job),
            'analysis' => $this->buildAnalysisPayload($application),
        ]);
    }

    /**
     * JSON API: Fetch full AI analysis and interview details for an application.
     */
    public function apiAnalysis(Request $request, Application $application): JsonResponse
    {
        $application->loadMissing(['job', 'candidate:id,name,email,avatar_path', 'interview.messages']);
        $this->authorizeRecruiterJob($request, $application->job);

        return response()->json($this->buildAnalysisPayload($application));
    }

    /**
     * Build the full AI analysis & transcript payload for the Recruiter ATS modal.
     *
     * @return array<string, mixed>
     */
    protected function buildAnalysisPayload(Application $application): array
    {
        $interview = $application->interview;

        return [
            'id' => $application->id,
            'stage' => $application->stage,
            'created_at' => $application->created_at?->toIso8601String(),
            'updated_at' => $application->updated_at?->toIso8601String(),
            'candidate' => [
                'id' => $application->candidate->id,
                'name' => $application->candidate->name,
                'email' => $application->candidate->email,
                'avatar_url' => $application->candidate->avatarUrl(),
                'initial' => $application->candidate->initial(),
            ],
            'job' => [
                'id' => $application->job->id,
                'title' => $application->job->title,
                'min_match_score' => (int) $application->job->min_match_score,
                'required_skills' => $application->job->required_skills ?? [],
            ],
            'match_score' => $application->ai_match_score,
            'matched_skills' => $application->ai_matched_skills ?? [],
            'missing_skills' => $application->ai_missing_skills ?? [],
            'summary' => $application->ai_summary,
            'recruiter_notes' => $application->recruiter_notes,
            'has_raw_text' => ! empty($application->cv_raw_text),
            'cv_download_url' => route('applications.cv.download', $application),
            'interview' => $interview ? [
                'id' => $interview->id,
                'access_token' => $interview->access_token,
                'interview_url' => url("/interview/{$interview->access_token}"),
                'status' => $interview->status,
                'ai_overall_score' => $interview->ai_overall_score,
                'ai_evaluation_report' => $interview->ai_evaluation_report,
                'tab_switches' => (int) ($interview->tab_switches ?? 0),
                'hiring_recommendation' => $interview->status === 'completed'
                    ? $this->extractHiringRecommendation($interview->ai_evaluation_report, $interview->ai_overall_score)
                    : null,
                'started_at' => $interview->started_at?->toIso8601String(),
                'completed_at' => $interview->completed_at?->toIso8601String(),
                'messages' => $interview->messages->map(fn ($msg) => [
                    'id' => $msg->id,
                    'sender' => $msg->sender,
                    'message' => $msg->message,
                    'question_number' => $msg->question_number,
                ])->values()->all(),
            ] : null,
        ];
    }

    /**
     * Authorize that the authenticated user is an admin or owns the given job.
     */
    protected function authorizeRecruiterJob(Request $request, Job $job): void
    {
        $user = $request->user();

        if (! $user || (! $user->isAdmin() && (int) $job->recruiter_id !== (int) $user->id)) {
            abort(403, 'You are not authorized to access applications for this job.');
        }
    }

    /**
     * Build a normalized JSON representation of an application card for the ATS board.
     *
     * @return array<string, mixed>
     */
    protected function formatApplicationForAts(Application $application): array
    {
        $interview = $application->interview;

        return [
            'id' => $application->id,
            'job_id' => $application->job_id,
            'candidate' => [
                'id' => $application->candidate->id,
                'name' => $application->candidate->name,
                'email' => $application->candidate->email,
                'avatar_url' => $application->candidate->avatarUrl(),
                'initial' => $application->candidate->initial(),
            ],
            'ai_match_score' => $application->ai_match_score,
            'ai_matched_skills' => $application->ai_matched_skills ?? [],
            'ai_missing_skills' => $application->ai_missing_skills ?? [],
            'ai_summary' => $application->ai_summary,
            'stage' => $application->stage,
            'cv_download_url' => route('applications.cv.download', $application),
            'created_at' => $application->created_at?->toIso8601String(),
            'created_at_human' => $application->created_at?->diffForHumans(),
            'interview' => $interview ? [
                'id' => $interview->id,
                'status' => $interview->status,
                'access_token' => $interview->access_token,
                'interview_url' => url("/interview/{$interview->access_token}"),
                'ai_overall_score' => $interview->ai_overall_score,
                'hiring_recommendation' => $interview->status === 'completed'
                    ? $this->extractHiringRecommendation($interview->ai_evaluation_report, $interview->ai_overall_score)
                    : null,
            ] : null,
        ];
    }

    /**
     * Compute application counts per ATS stage across the entire job.
     *
     * @return array<string, int>
     */
    protected function stageCountsForJob(Job $job): array
    {
        $raw = $job->applications()
            ->selectRaw('stage, COUNT(*) as total')
            ->groupBy('stage')
            ->pluck('total', 'stage')
            ->all();

        $counts = ['all' => 0];
        foreach (self::STAGES as $stage) {
            $value = (int) ($raw[$stage] ?? 0);
            $counts[$stage] = $value;
            $counts['all'] += $value;
        }

        return $counts;
    }

    /**
     * Derive a structured Hire / Hold / No Hire decision from the AI evaluation report & score.
     *
     * @return array{label: string, should_hire: bool, variant: string}|null
     */
    protected function extractHiringRecommendation(?string $report, ?int $score): ?array
    {
        if ($report === null && $score === null) {
            return null;
        }

        $text = mb_strtolower((string) $report);

        $label = match (true) {
            str_contains($text, 'strong hire') => 'Strong Hire',
            str_contains($text, 'no hire') || str_contains($text, 'not recommended') || str_contains($text, 'do not hire') => 'No Hire',
            str_contains($text, 'hold') => 'Hold',
            str_contains($text, 'hire') => 'Hire',
            ($score ?? 0) >= 80 => 'Strong Hire',
            ($score ?? 0) >= 65 => 'Hire',
            ($score ?? 0) >= 50 => 'Hold',
            default => 'No Hire',
        };

        return [
            'label' => $label,
            'should_hire' => in_array($label, ['Strong Hire', 'Hire'], true),
            'variant' => match ($label) {
                'Strong Hire', 'Hire' => 'success',
                'Hold' => 'warning',
                default => 'danger',
            },
        ];
    }
}
