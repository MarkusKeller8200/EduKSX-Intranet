<?php

namespace App\Http\Controllers\Admin;

use App\Access\Accounts;
use App\Content\Lists;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Organization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function __construct(private readonly Accounts $accounts) {}

    public function index(Request $request): Response
    {
        return Inertia::render('admin/users', [
            'users' => User::query()->where('organization_id', Organization::id())->orderBy('name')->get()->map(fn (User $u): array => [
                'id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'role' => $u->role, 'groups' => $u->groups, 'active' => $u->isActive(), 'two_factor' => $u->hasTwoFactor(), 'last_login_on' => $u->last_login_on, 'lock_version' => $u->lock_version, 'own' => $u->is($request->user()),
            ]),
            'roles' => User::ROLES,
            'groups' => Lists::groups(),
            'password' => $request->session()->get('one_time_password'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:254', Rule::unique('users')], ...$this->rules()], [], ['name' => 'Name']);
        $result = $this->accounts->create($data['name'], $data['email'], $data['role'], $data['groups']);

        return back()->with('status', 'Das Konto ist angelegt.')->with('one_time_password', ['email' => $result['user']->email, 'password' => $result['password']]);
    }

    public function update(Request $request, string $user): RedirectResponse
    {
        $account = $this->find($user);
        $data = $request->validate($this->rules(), [], ['name' => 'Name']);
        $account->assertLockVersion($request->input('lock_version'));
        $this->accounts->update($account, $data['name'], $data['role'], $data['groups']);

        return back()->with('status', 'Gespeichert.');
    }

    public function act(string $user, string $action): RedirectResponse
    {
        $account = $this->find($user);
        if ($action === 'reset') {
            return back()->with('status', 'Das Passwort ist zurückgesetzt.')->with('one_time_password', ['email' => $account->email, 'password' => $this->accounts->reset($account)]);
        }
        if ($action === 'delete') {
            $this->accounts->delete($account);

            return back()->with('status', 'Das Konto ist gelöscht.');
        }
        $action === 'lock' ? $this->accounts->lock($account) : $this->accounts->unlock($account);

        return back()->with('status', $action === 'lock' ? 'Das Konto ist gesperrt.' : 'Das Konto ist entsperrt.');
    }

    private function find(string $id): User
    {
        return User::query()->where('organization_id', Organization::id())->findOrFail($id);
    }

    /** @return array<string, mixed> */
    private function rules(): array
    {
        return ['name' => ['required', 'string', 'max:120'], 'role' => ['required', Rule::in(array_keys(User::ROLES))], ...Lists::audienceRules('groups')];
    }
}
