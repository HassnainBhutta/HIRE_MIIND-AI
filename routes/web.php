<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Candidate\ApplicationController;
use App\Http\Controllers\InterviewController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Recruiter\JobController;
use App\Models\Job;
use Illuminate\Support\Facades\Route;

// Public landing & job board
Route::get('/', function () {
    $openJobsQuery = Job::where('status', 'open');

    return view('welcome', [
        'openJobsCount' => (clone $openJobsQuery)->count(),
        'companiesCount' => (clone $openJobsQuery)->distinct('recruiter_id')->count('recruiter_id'),
        'latestJobs' => (clone $openJobsQuery)->with('recruiter')->latest()->take(4)->get(),
    ]);
})->name('home');

Route::get('/jobs', [ApplicationController::class, 'index'])->name('jobs.index');
Route::get('/jobs/{job}', [ApplicationController::class, 'show'])->name('jobs.show');

// Token-secured automated AI Interview Room
Route::prefix('interview')->name('interview.')->group(function () {
    Route::get('/{token}', [InterviewController::class, 'show'])->name('show');
    Route::get('/{token}/state', [InterviewController::class, 'state'])->name('api.state');
    Route::post('/{token}/start', [InterviewController::class, 'start'])->name('api.start');
    Route::post('/{token}/message', [InterviewController::class, 'submitMessage'])->name('api.message');
    Route::post('/{token}/tab-switch', [InterviewController::class, 'recordTabSwitch'])->name('api.tab-switch');
});

// Role-based dashboard redirect
Route::get('/dashboard', function () {
    return redirect()->route(auth()->user()->homeRouteName());
})->middleware(['auth', 'verified'])->name('dashboard');

// Admin routes
Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
    });

// Recruiter portal routes (admins may also manage/view jobs)
Route::middleware(['auth', 'role:recruiter,admin'])
    ->prefix('recruiter')
    ->name('recruiter.')
    ->group(function () {
        Route::get('/dashboard', [JobController::class, 'dashboard'])->name('dashboard');
        Route::patch('/jobs/{job}/toggle-status', [JobController::class, 'toggleStatus'])->name('jobs.toggle-status');
        Route::get('/jobs/{job}/export', [ApplicationController::class, 'exportCsv'])->name('jobs.export');
        Route::resource('jobs', JobController::class);

        // JSON API endpoints powering the React ATS Board
        Route::prefix('api')->name('api.')->group(function () {
            Route::get('/jobs/{job}/applications', [ApplicationController::class, 'apiIndex'])
                ->name('jobs.applications.index');
            Route::patch('/applications/{application}/stage', [ApplicationController::class, 'apiUpdateStage'])
                ->name('applications.stage.update');
            Route::patch('/applications/{application}/notes', [ApplicationController::class, 'apiUpdateNotes'])
                ->name('applications.notes.update');
            Route::get('/applications/{application}/analysis', [ApplicationController::class, 'apiAnalysis'])
                ->name('applications.analysis');
            Route::post('/applications/{application}/reanalyze', [ApplicationController::class, 'apiReanalyze'])
                ->name('applications.reanalyze');
        });
    });

// Candidate portal routes
Route::middleware(['auth', 'role:candidate'])->group(function () {
    Route::post('/jobs/{job}/apply', [ApplicationController::class, 'store'])->name('candidate.applications.store');
    Route::get('/my-applications', [ApplicationController::class, 'myApplications'])->name('candidate.applications.index');
});

// Authenticated secure CV download (authorized in controller)
Route::middleware('auth')->group(function () {
    Route::get('/applications/{application}/cv', [ApplicationController::class, 'downloadCv'])
        ->name('applications.cv.download');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
