<section>
    <h2 class="h5 fw-bold mb-1">Profile Information</h2>
    <p class="text-muted small mb-4">Update your account's profile information and email address.</p>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" enctype="multipart/form-data">
        @csrf
        @method('patch')

        {{-- Profile Picture / Initials Avatar --}}
        <div class="mb-4 d-flex flex-column flex-sm-row align-items-sm-center gap-3">
            @if ($user->avatarUrl())
                <img src="{{ $user->avatarUrl() }}" alt="{{ $user->name }}"
                     class="rounded-circle border object-fit-cover flex-shrink-0"
                     style="width: 68px; height: 68px;">
            @else
                <div class="rounded-circle bg-primary d-flex align-items-center justify-content-center fw-bold fs-4 flex-shrink-0"
                     style="width: 68px; height: 68px; color: #1c120c;">
                    {{ $user->initial() }}
                </div>
            @endif
            <div class="flex-grow-1">
                <label for="avatar" class="form-label fw-medium small mb-1">Profile Picture (Optional)</label>
                <input id="avatar" name="avatar" type="file" accept="image/png,image/jpeg,image/webp"
                       class="form-control form-control-sm @error('avatar') is-invalid @enderror">
                <div class="form-text">JPG, PNG, or WebP (max 5 MB). Leave empty to keep your initials avatar.</div>
                @error('avatar')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                @if ($user->avatarUrl())
                    <div class="form-check mt-2">
                        <input class="form-check-input" type="checkbox" name="remove_avatar" value="1" id="remove_avatar">
                        <label class="form-check-label small text-danger" for="remove_avatar">
                            Remove current picture (use initials avatar)
                        </label>
                    </div>
                @endif
            </div>
        </div>

        <div class="mb-3">
            <label for="name" class="form-label fw-medium small">Name</label>
            <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required autofocus autocomplete="name"
                   class="form-control @error('name') is-invalid @enderror">
            @error('name')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="email" class="form-label fw-medium small">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required autocomplete="username"
                   class="form-control @error('email') is-invalid @enderror">
            @error('email')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <div class="alert alert-warning small mt-2 py-2">
                    Your email address is unverified.
                    <button form="send-verification" class="btn btn-link btn-sm p-0 align-baseline">
                        Click here to re-send the verification email.
                    </button>
                    @if (session('status') === 'verification-link-sent')
                        <div class="text-success fw-medium mt-1">
                            A new verification link has been sent to your email address.
                        </div>
                    @endif
                </div>
            @endif
        </div>

        <div class="d-flex align-items-center gap-3">
            <button type="submit" class="btn btn-primary px-4">Save Changes</button>
            @if (session('status') === 'profile-updated')
                <span class="small text-success fw-medium"><i class="bi bi-check-circle me-1"></i>Saved.</span>
            @endif
        </div>
    </form>
</section>
