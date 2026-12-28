<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'company_name',
        'avatar_path',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'registration_otp',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'registration_otp_expires_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Jobs posted by this user (when acting as a recruiter).
     */
    public function jobs(): HasMany
    {
        return $this->hasMany(Job::class, 'recruiter_id');
    }

    /**
     * Applications submitted by this user (when acting as a candidate).
     */
    public function applications(): HasMany
    {
        return $this->hasMany(Application::class, 'candidate_id');
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isRecruiter(): bool
    {
        return $this->role === 'recruiter';
    }

    public function isCandidate(): bool
    {
        return $this->role === 'candidate';
    }

    /**
     * Resolve the default landing route name for this user's role.
     */
    public function homeRouteName(): string
    {
        return match ($this->role) {
            'admin' => 'admin.dashboard',
            'recruiter' => 'recruiter.dashboard',
            default => 'jobs.index',
        };
    }

    /**
     * Public URL for the user's uploaded profile picture, or null if not set.
     */
    public function avatarUrl(): ?string
    {
        if (! $this->avatar_path) {
            return null;
        }

        return asset('storage/' . ltrim($this->avatar_path, '/'));
    }

    /**
     * First character of the user's name for the default initials avatar.
     */
    public function initial(): string
    {
        $trimmed = trim((string) $this->name);

        return $trimmed !== '' ? mb_strtoupper(mb_substr($trimmed, 0, 1)) : 'U';
    }
}
