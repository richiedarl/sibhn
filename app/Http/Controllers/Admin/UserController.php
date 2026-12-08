<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);

        $search = trim((string) $request->query('q', ''));
        $roleFilter = (string) $request->query('role', 'all');

        $query = User::query();

        if (in_array($roleFilter, [User::ROLE_SUPER_ADMIN, User::ROLE_EDITOR], true)) {
            $query->where('role', $roleFilter);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $users = $query
            ->orderByDesc('role')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'search' => $search,
            'roleFilter' => $roleFilter,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', User::class);

        return view('admin.users.form', [
            'user' => new User([
                'role' => User::ROLE_EDITOR,
                'is_active' => true,
            ]),
            'isEdit' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', User::class);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'role' => ['required', Rule::in([User::ROLE_SUPER_ADMIN, User::ROLE_EDITOR])],
            'password' => ['required', 'confirmed', Password::min(10)->letters()->numbers()],
        ]);

        $user = User::query()->create([
            'name' => $validated['name'],
            'email' => strtolower(trim($validated['email'])),
            'role' => $validated['role'],
            'is_active' => $request->boolean('is_active', true),
            'password' => $validated['password'],
            'email_verified_at' => now(),
        ]);

        return redirect()
            ->route('admin.users.index')
            ->with('status', "Administrator account created for {$user->name}.");
    }

    public function edit(User $user): View
    {
        Gate::authorize('update', $user);

        return view('admin.users.form', [
            'user' => $user,
            'isEdit' => true,
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('update', $user);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::in([User::ROLE_SUPER_ADMIN, User::ROLE_EDITOR])],
            'password' => ['nullable', 'confirmed', Password::min(10)->letters()->numbers()],
        ]);

        $willBeActive = $request->boolean('is_active');
        $willBeSuperAdmin = $validated['role'] === User::ROLE_SUPER_ADMIN;

        if ($request->user()?->id === $user->id && ! $willBeActive) {
            return back()
                ->withInput()
                ->withErrors(['is_active' => 'You cannot deactivate your own currently signed-in account.']);
        }

        if ($user->role === User::ROLE_SUPER_ADMIN && $user->is_active && (! $willBeSuperAdmin || ! $willBeActive)) {
            if (User::activeSuperAdminCount($user->id) < 1) {
                return back()
                    ->withInput()
                    ->withErrors(['role' => 'At least one active Super Administrator must remain on the system.']);
            }
        }

        $payload = [
            'name' => $validated['name'],
            'email' => strtolower(trim($validated['email'])),
            'role' => $validated['role'],
            'is_active' => $willBeActive,
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = $validated['password'];
        }

        $user->update($payload);

        return redirect()
            ->route('admin.users.index')
            ->with('status', "Administrator \"{$user->name}\" updated.");
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('update', $user);

        if ($request->user()?->id === $user->id) {
            return back()->withErrors(['user' => 'You cannot deactivate your own active session.']);
        }

        if ($user->is_active && $user->role === User::ROLE_SUPER_ADMIN && User::activeSuperAdminCount($user->id) < 1) {
            return back()->withErrors(['user' => 'At least one active Super Administrator must remain active.']);
        }

        $user->update(['is_active' => ! $user->is_active]);
        $state = $user->is_active ? 'activated' : 'deactivated';

        return back()->with('status', "Administrator \"{$user->name}\" {$state}.");
    }

    public function updateRole(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('update', $user);

        $validated = $request->validate([
            'role' => ['required', Rule::in([User::ROLE_SUPER_ADMIN, User::ROLE_EDITOR])],
        ]);

        $newRole = $validated['role'];

        if ($user->role === User::ROLE_SUPER_ADMIN && $user->is_active && $newRole !== User::ROLE_SUPER_ADMIN) {
            if (User::activeSuperAdminCount($user->id) < 1) {
                return back()->withErrors([
                    'user' => 'At least one active Super Administrator must remain on the system.',
                ]);
            }
        }

        $user->update(['role' => $newRole]);

        return back()->with('status', "{$user->name} is now assigned the {$user->roleLabel()} role.");
    }

    public function destroy(User $user): RedirectResponse
    {
        Gate::authorize('delete', $user);

        $name = $user->name;
        $user->delete();

        return redirect()
            ->route('admin.users.index')
            ->with('status', "Administrator \"{$name}\" removed.");
    }
}
