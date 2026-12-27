<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate(
            [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
                'role' => ['sometimes', 'required', 'in:candidate,recruiter'],
                'company_name' => ['nullable', 'required_if:role,recruiter', 'string', 'max:255'],
                'password' => ['required', 'confirmed', Rules\Password::defaults()],
            ],
            [
                'role.in' => 'Please select a valid account type (Candidate or Recruiter).',
                'company_name.required_if' => 'Company name is required when registering as a Recruiter.',
            ]
        );

        $role = $validated['role'] ?? 'candidate';
        $companyName = $role === 'recruiter' ? trim((string) ($validated['company_name'] ?? '')) : null;

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $role,
            'company_name' => $companyName !== '' ? $companyName : null,
            'password' => Hash::make($validated['password']),
        ]);

        event(new Registered($user));

        Auth::login($user);

        return redirect(route($user->homeRouteName(), absolute: false));
    }
}
