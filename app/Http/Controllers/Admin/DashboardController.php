<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\Job;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Show high-level platform overview for administrators.
     */
    public function index(): View
    {
        $stats = [
            'totalUsers' => User::count(),
            'recruiters' => User::where('role', 'recruiter')->count(),
            'candidates' => User::where('role', 'candidate')->count(),
            'totalJobs' => Job::count(),
            'openJobs' => Job::where('status', 'open')->count(),
            'totalApplications' => Application::count(),
        ];

        $recentJobs = Job::with('recruiter')
            ->withCount('applications')
            ->latest()
            ->take(5)
            ->get();

        $recentUsers = User::latest()->take(5)->get();

        return view('admin.dashboard', compact('stats', 'recentJobs', 'recentUsers'));
    }
}
