<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Audit\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        return view('admin.users.index', ['users' => User::orderByDesc('is_active')->orderBy('name')->get()]);
    }

    public function create(): View
    {
        return view('admin.users.form', ['user' => new User(['role' => Role::Editor, 'is_active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request, null);
        User::create($data);

        return redirect()->route('admin.users.index')
            ->with('success', "Account created for {$data['email']}. Share the password securely; they will be asked to set up two-factor sign-in.");
    }

    public function edit(User $user): View
    {
        return view('admin.users.form', ['user' => $user]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $this->validated($request, $user);

        if (empty($data['password'])) {
            unset($data['password']);
        }

        $this->guardLastOwner($request, $user, $data);
        $user->update($data);

        return redirect()->route('admin.users.index')->with('success', 'User saved.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        abort_if($user->is($request->user()), 422, 'You cannot delete your own account.');
        $this->guardLastOwner($request, $user, ['is_active' => false]);

        $user->delete();

        return redirect()->route('admin.users.index')->with('success', 'User deleted.');
    }

    /** Lets an owner reset a colleague's lost authenticator; they must set it up again at next sign-in. */
    public function resetTwoFactor(User $user): RedirectResponse
    {
        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        ActivityLogger::log('two_factor_reset', $user);

        return back()->with('success', "Two-factor sign-in reset for {$user->name}.");
    }

    private function validated(Request $request, ?User $user): array
    {
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);

        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email:rfc', 'max:190', Rule::unique('users', 'email')->ignore($user)],
            'role' => ['required', Rule::enum(Role::class)],
            'password' => [$user ? 'nullable' : 'required', 'confirmed', Password::min(12)->mixedCase()->numbers()->uncompromised()],
        ]) + ['is_active' => $request->boolean('is_active')];
    }

    /** The store must always keep at least one active owner (and you can't demote or disable yourself). */
    private function guardLastOwner(Request $request, User $user, array $data): void
    {
        $losesOwner = $user->isOwner() && (
            (isset($data['role']) && $data['role'] !== Role::Owner->value) || ($data['is_active'] ?? true) === false
        );

        if ($user->is($request->user()) && $losesOwner) {
            abort(back()->withErrors(['role' => 'You can’t remove your own owner access or deactivate yourself.']));
        }

        if ($losesOwner && User::where('role', Role::Owner->value)->where('is_active', true)->count() <= 1) {
            abort(back()->withErrors(['role' => 'At least one active owner is required.']));
        }
    }
}
