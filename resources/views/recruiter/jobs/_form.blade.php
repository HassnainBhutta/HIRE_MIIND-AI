<div class="mb-3">
    <label for="title" class="form-label fw-medium">Job Title <span class="text-danger">*</span></label>
    <input type="text" id="title" name="title" value="{{ old('title', $job->title) }}" required
           class="form-control @error('title') is-invalid @enderror"
           placeholder="e.g. Senior Laravel & React Developer">
    @error('title')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="mb-3">
    <label for="description" class="form-label fw-medium">Job Description <span class="text-danger">*</span></label>
    <textarea id="description" name="description" rows="6" required
              class="form-control @error('description') is-invalid @enderror"
              placeholder="Outline responsibilities, qualifications, and team context...">{{ old('description', $job->description) }}</textarea>
    @error('description')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="mb-3">
    <label for="required_skills" class="form-label fw-medium">
        Required Skills <span class="text-danger">*</span>
    </label>
    @php
        $skillsValue = old('required_skills', is_array($job->required_skills) ? implode(', ', $job->required_skills) : '');
    @endphp
    <input type="text" id="required_skills" name="required_skills" value="{{ $skillsValue }}" required
           class="form-control @error('required_skills') is-invalid @enderror"
           placeholder="PHP, Laravel, MySQL, REST APIs, Git">
    <div class="form-text">Enter skills separated by commas. They will be stored as a structured JSON list.</div>
    @error('required_skills')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <label for="min_experience_years" class="form-label fw-medium">Min Experience (Years) <span class="text-danger">*</span></label>
        <input type="number" id="min_experience_years" name="min_experience_years" min="0" max="50" required
               value="{{ old('min_experience_years', $job->min_experience_years) }}"
               class="form-control @error('min_experience_years') is-invalid @enderror">
        @error('min_experience_years')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-4">
        <label for="min_match_score" class="form-label fw-medium">Min Match Score (%) <span class="text-danger">*</span></label>
        <input type="number" id="min_match_score" name="min_match_score" min="0" max="100" required
               value="{{ old('min_match_score', $job->min_match_score ?? 70) }}"
               class="form-control @error('min_match_score') is-invalid @enderror">
        @error('min_match_score')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-4">
        <label for="status" class="form-label fw-medium">Status <span class="text-danger">*</span></label>
        <select id="status" name="status" required class="form-select @error('status') is-invalid @enderror">
            <option value="open" @selected(old('status', $job->status ?? 'open') === 'open')>Open (Accepting Applications)</option>
            <option value="closed" @selected(old('status', $job->status) === 'closed')>Closed</option>
        </select>
        @error('status')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>
