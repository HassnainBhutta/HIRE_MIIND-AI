<?php

namespace App\Http\Controllers\Recruiter;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\Job;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JobController extends Controller
{
    /**
     * Recruiter dashboard with hiring stats and recent jobs.
     */
    public function dashboard(Request $request): View
    {
        $user = $request->user();

        $jobsQuery = Job::query();
        $applicationsQuery = Application::query();

        if (! $user->isAdmin()) {
            $jobsQuery->where('recruiter_id', $user->id);
            $applicationsQuery->whereHas('job', fn ($q) => $q->where('recruiter_id', $user->id));
        }

        $totalJobs = (clone $jobsQuery)->count();
        $openJobs = (clone $jobsQuery)->where('status', 'open')->count();
        $closedJobs = (clone $jobsQuery)->where('status', 'closed')->count();
        $totalApplications = $applicationsQuery->count();

        $recentJobs = (clone $jobsQuery)
            ->with('recruiter')
            ->withCount('applications')
            ->latest()
            ->take(5)
            ->get();

        return view('recruiter.dashboard', compact(
            'totalJobs',
            'openJobs',
            'closedJobs',
            'totalApplications',
            'recentJobs'
        ));
    }

    /**
     * Display a listing of the recruiter's jobs.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $query = Job::query()->with('recruiter')->withCount('applications');

        if (! $user->isAdmin()) {
            $query->where('recruiter_id', $user->id);
        }

        if ($search = trim((string) $request->input('search'))) {
            $query->where('title', 'like', "%{$search}%");
        }

        if (in_array($request->input('status'), ['open', 'closed'], true)) {
            $query->where('status', $request->input('status'));
        }

        $jobs = $query->latest()->paginate(10)->withQueryString();

        return view('recruiter.jobs.index', compact('jobs'));
    }

    /**
     * Show the form for creating a new job.
     */
    public function create(): View
    {
        return view('recruiter.jobs.create', [
            'job' => new Job([
                'min_experience_years' => 1,
                'min_match_score' => 70,
                'status' => 'open',
            ]),
        ]);
    }

    /**
     * Store a newly created job in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateJob($request);
        $data['recruiter_id'] = $request->user()->id;
        $data['required_skills'] = $this->parseSkills($data['required_skills']);

        if (empty($data['required_skills'])) {
            return back()
                ->withInput()
                ->withErrors(['required_skills' => 'Please enter at least one required skill.']);
        }

        $job = Job::create($data);

        return redirect()
            ->route('recruiter.jobs.show', $job)
            ->with('success', 'Job posting created successfully.');
    }

    /**
     * Display the specified job and its submitted applications.
     */
    public function show(Request $request, Job $job): View
    {
        $this->authorizeJobAccess($request, $job);

        $job->load('recruiter');
        $applications = $job->applications()
            ->with('candidate')
            ->latest()
            ->paginate(15);

        return view('recruiter.jobs.show', compact('job', 'applications'));
    }

    /**
     * Show the form for editing the specified job.
     */
    public function edit(Request $request, Job $job): View
    {
        $this->authorizeJobAccess($request, $job);

        return view('recruiter.jobs.edit', compact('job'));
    }

    /**
     * Update the specified job in storage.
     */
    public function update(Request $request, Job $job): RedirectResponse
    {
        $this->authorizeJobAccess($request, $job);

        $data = $this->validateJob($request);
        $data['required_skills'] = $this->parseSkills($data['required_skills']);

        if (empty($data['required_skills'])) {
            return back()
                ->withInput()
                ->withErrors(['required_skills' => 'Please enter at least one required skill.']);
        }

        $job->update($data);

        return redirect()
            ->route('recruiter.jobs.show', $job)
            ->with('success', 'Job posting updated successfully.');
    }

    /**
     * Toggle a job's status between open and closed.
     */
    public function toggleStatus(Request $request, Job $job): RedirectResponse
    {
        $this->authorizeJobAccess($request, $job);

        $newStatus = $job->status === 'open' ? 'closed' : 'open';
        $job->update(['status' => $newStatus]);

        return back()->with('success', "Job status changed to {$newStatus}.");
    }

    /**
     * Remove the specified job from storage.
     */
    public function destroy(Request $request, Job $job): RedirectResponse
    {
        $this->authorizeJobAccess($request, $job);

        $job->delete();

        return redirect()
            ->route('recruiter.jobs.index')
            ->with('success', 'Job posting deleted successfully.');
    }

    /**
     * Validate job request fields.
     *
     * @return array<string, mixed>
     */
    protected function validateJob(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'min:20'],
            'required_skills' => ['required', 'string', 'max:1000'],
            'min_experience_years' => ['required', 'integer', 'min:0', 'max:50'],
            'min_match_score' => ['required', 'integer', 'min:0', 'max:100'],
            'status' => ['required', 'in:open,closed'],
        ]);
    }

    /**
     * Convert comma-separated skills string into a clean unique array.
     *
     * @return list<string>
     */
    protected function parseSkills(string $skillsInput): array
    {
        $skills = array_map('trim', explode(',', $skillsInput));
        $skills = array_filter($skills, fn (string $skill) => $skill !== '');

        return array_values(array_unique($skills));
    }

    /**
     * Ensure recruiters can only manage their own jobs; admins can access all.
     */
    protected function authorizeJobAccess(Request $request, Job $job): void
    {
        $user = $request->user();

        if (! $user->isAdmin() && (int) $job->recruiter_id !== (int) $user->id) {
            abort(403, 'You are not authorized to access this job posting.');
        }
    }
}
