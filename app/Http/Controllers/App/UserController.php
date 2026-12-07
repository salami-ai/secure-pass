<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Jobs\SendUserInvitationEmail;
use App\Models\Estate;
use App\Models\User;
use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user->isPlatformAdmin() || $user->isEstateAdmin(), 403);

        $filters = $this->indexFilters($request, $user);
        $roles = $this->filterableRoles($user);

        $users = User::query()
            ->with('estate')
            ->withSum([
                'securityFeeCharges as outstanding_levy_amount' => fn ($query) => $query->whereIn('status', ['due', 'pending_review']),
            ], 'amount')
            ->when(! $user->isPlatformAdmin(), fn ($query) => $query->where('estate_id', $user->estate_id))
            ->when(
                $user->isPlatformAdmin() && $filters['estate_id'] !== '',
                fn ($query) => $query->where('estate_id', (int) $filters['estate_id'])
            )
            ->when($filters['role'] !== '', fn ($query) => $query->where('role', $filters['role']))
            ->when($filters['status'] === 'active', fn ($query) => $query->whereNotNull('password_set_at'))
            ->when($filters['status'] === 'pending', fn ($query) => $query->whereNull('password_set_at'))
            ->when($filters['q'] !== '', function ($query) use ($filters) {
                $term = $filters['q'];
                $query->where(function ($query) use ($term) {
                    $query->where('name', 'like', '%'.$term.'%')
                        ->orWhere('email', 'like', '%'.$term.'%')
                        ->orWhere('phone', 'like', '%'.$term.'%')
                        ->orWhere('unit_number', 'like', '%'.$term.'%');
                });
            })
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('app.users.index', [
            'users' => $users,
            'filters' => $filters,
            'roles' => $roles,
            'estates' => $this->availableEstates($user),
        ]);
    }

    public function create(Request $request): View
    {
        $user = $request->user();
        abort_unless($user->isPlatformAdmin() || $user->isEstateAdmin(), 403);

        return view('app.users.create', [
            'estates' => $this->availableEstates($user),
            'roles' => $this->availableRoles($user),
        ]);
    }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->isPlatformAdmin() || $actor->isEstateAdmin(), 403);

        $validated = $this->validated($request, $actor);

        $user = User::create([
            ...$validated,
            'password' => Str::password(32),
            'password_set_at' => null,
        ]);

        SendUserInvitationEmail::dispatch($user);

        $audit->record(
            $actor,
            'user.invited',
            'Invited '.$user->name.' ('.$user->email.') as '.str($user->role)->replace('_', ' '),
            $user->estate_id,
            $user,
            [
                'name' => ['from' => null, 'to' => $user->name],
                'email' => ['from' => null, 'to' => $user->email],
                'role' => ['from' => null, 'to' => $user->role],
            ],
        );

        return redirect()
            ->route('app.users.show', $user)
            ->with('status', 'User invited. A password setup email has been queued for '.$user->email.'.');
    }

    public function show(Request $request, User $user): View
    {
        $this->authorizeManage($request, $user);

        $user->load('estate');

        return view('app.users.show', ['managedUser' => $user]);
    }

    public function edit(Request $request, User $user): View
    {
        $actor = $request->user();
        $this->authorizeManage($request, $user);

        return view('app.users.edit', [
            'managedUser' => $user,
            'estates' => $this->availableEstates($actor),
            'roles' => $this->availableRoles($actor, $user),
        ]);
    }

    public function update(Request $request, User $user, AuditLogger $audit): RedirectResponse
    {
        $actor = $request->user();
        $this->authorizeManage($request, $user);

        $validated = $this->validated($request, $actor, $user);
        $changes = $audit->diff($user, $validated);
        $user->update($validated);

        if ($changes !== []) {
            $audit->record(
                $actor,
                'user.updated',
                'Updated '.$user->name,
                $user->estate_id,
                $user,
                $changes,
            );
        }

        return redirect()->route('app.users.show', $user)->with('status', 'User updated.');
    }

    public function destroy(Request $request, User $user, AuditLogger $audit): RedirectResponse
    {
        $this->authorizeManage($request, $user);
        abort_if($request->user()->is($user), 403, 'You cannot delete your own account.');

        $audit->record(
            $request->user(),
            'user.deleted',
            'Deleted '.$user->name.' ('.$user->email.')',
            $user->estate_id,
            $user,
            [
                'email' => ['from' => $user->email, 'to' => null],
                'role' => ['from' => $user->role, 'to' => null],
            ],
        );

        $user->delete();

        return redirect()->route('app.users.index')->with('status', 'User deleted.');
    }

    public function resendInvitation(Request $request, User $user, AuditLogger $audit): RedirectResponse
    {
        $this->authorizeManage($request, $user);
        abort_if($user->hasSetPassword(), 403, 'This user has already completed registration.');

        SendUserInvitationEmail::dispatch($user);

        $audit->record(
            $request->user(),
            'user.invitation_resent',
            'Resent invitation to '.$user->email,
            $user->estate_id,
            $user,
        );

        return back()->with('status', 'Password setup email has been queued for '.$user->email.'.');
    }

    private function validated(Request $request, User $actor, ?User $managed = null): array
    {
        $roles = $this->availableRoles($actor, $managed);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => [
                'required',
                'email',
                'max:180',
                Rule::unique('users', 'email')->ignore($managed?->id),
            ],
            'phone' => ['nullable', 'string', 'max:40'],
            'unit_number' => ['nullable', 'string', 'max:40'],
            'role' => ['required', Rule::in($roles)],
            'occupies_unit' => ['sometimes', 'boolean'],
            'estate_id' => [
                Rule::requiredIf(fn () => $actor->isPlatformAdmin() && $request->string('role')->toString() !== 'platform_admin'),
                'nullable',
                'exists:estates,id',
            ],
            'preferred_otp_channel' => ['required', 'in:whatsapp,whatsapp_share,sms'],
            'whatsapp_number' => ['nullable', 'string', 'max:40'],
        ]);

        if (! $actor->isPlatformAdmin()) {
            $data['estate_id'] = $actor->estate_id;
        }

        if (($data['role'] ?? null) === 'platform_admin') {
            $data['estate_id'] = null;
            $data['occupies_unit'] = false;
        } elseif (($data['role'] ?? null) === 'resident') {
            $data['occupies_unit'] = true;
        } else {
            $data['occupies_unit'] = $request->boolean('occupies_unit');
        }

        return $data;
    }

    private function availableEstates(User $actor)
    {
        return Estate::query()
            ->when(! $actor->isPlatformAdmin(), fn ($query) => $query->whereKey($actor->estate_id))
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    private function availableRoles(User $actor, ?User $managed = null): array
    {
        if ($actor->isPlatformAdmin()) {
            return ['platform_admin', 'estate_admin', 'guard', 'resident'];
        }

        $roles = ['guard', 'resident'];

        if (
            $managed?->isEstateAdmin()
            && $managed->estate_id !== null
            && (int) $managed->estate_id === (int) $actor->estate_id
        ) {
            array_unshift($roles, 'estate_admin');
        }

        return $roles;
    }

    private function filterableRoles(User $actor): array
    {
        return $actor->isPlatformAdmin()
            ? ['platform_admin', 'estate_admin', 'guard', 'resident']
            : ['estate_admin', 'guard', 'resident'];
    }

    private function indexFilters(Request $request, User $actor): array
    {
        $role = trim((string) $request->query('role', ''));
        $status = trim((string) $request->query('status', ''));
        $estateId = (string) $request->query('estate_id', '');

        return [
            'q' => trim((string) $request->query('q', '')),
            'role' => in_array($role, $this->filterableRoles($actor), true) ? $role : '',
            'status' => in_array($status, ['active', 'pending'], true) ? $status : '',
            'estate_id' => $actor->isPlatformAdmin() && ctype_digit($estateId) ? $estateId : '',
        ];
    }

    private function authorizeManage(Request $request, User $managed): void
    {
        $actor = $request->user();

        abort_unless($actor, 403);

        if ($actor->isPlatformAdmin()) {
            return;
        }

        abort_unless(
            $actor->isEstateAdmin()
                && $managed->estate_id !== null
                && (int) $actor->estate_id === (int) $managed->estate_id,
            403
        );
    }
}
