@extends('layouts.app')

@section('title', 'Edit Job — ' . config('app.name'))

@section('header')
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h1 class="h4 fw-bold mb-1">Edit Job Posting</h1>
            <p class="text-muted small mb-0">{{ $job->title }}</p>
        </div>
        <a href="{{ route('recruiter.jobs.show', $job) }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Back to Job
        </a>
    </div>
@endsection

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <div class="card p-4">
                <form method="POST" action="{{ route('recruiter.jobs.update', $job) }}">
                    @csrf
                    @method('PUT')
                    @include('recruiter.jobs._form')

                    <div class="d-flex justify-content-end gap-2 pt-2 border-top">
                        <a href="{{ route('recruiter.jobs.show', $job) }}" class="btn btn-outline-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="bi bi-save me-1"></i>Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
