<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\PermissionRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:role-list')->only('index');
        $this->middleware('permission:role-create')->only(['create', 'store']);
        $this->middleware('permission:role-edit')->only(['edit', 'update']);
        $this->middleware('permission:role-delete')->only('destroy');
    }

    public function index(Request $request): Response
    {
        $roles = Role::withCount(['permissions', 'users'])
            ->when($request->input('query'), fn ($q, $search) => $q->where('name', 'like', "%{$search}%"))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Role $role) => $role->only('id', 'name', 'permissions_count', 'users_count'));

        $totals = Role::withCount(['permissions', 'users'])->get();

        return Inertia::render('Roles/Index', [
            'roles' => $roles,
            'filters' => $request->only('query'),
            'stats' => [
                'total' => $totals->count(),
                'permissions' => Permission::count(),
                'assigned_permissions' => (int) $totals->sum('permissions_count'),
                'users' => (int) $totals->sum('users_count'),
            ],
        ]);
    }

    public function create(): Response
    {
        PermissionRegistry::syncToDatabase();

        return Inertia::render('Roles/Form', ['groups' => PermissionRegistry::groupsForForm()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        Role::create(['name' => $data['name']])->syncPermissions($data['permissions'] ?? []);

        return redirect()->route('admin.roles.index')->with('success', 'تم إضافة الدور بنجاح');
    }

    public function edit(Role $role): Response
    {
        PermissionRegistry::syncToDatabase();

        return Inertia::render('Roles/Form', [
            'groups' => PermissionRegistry::groupsForForm(),
            'role' => [
                'id' => $role->id,
                'name' => $role->name,
                'permissions' => $role->permissions()->pluck('name'),
            ],
        ]);
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        $data = $this->validated($request, $role);

        $role->update(['name' => $data['name']]);
        $role->syncPermissions($data['permissions'] ?? []);

        return redirect()->route('admin.roles.index')->with('success', 'تم تعديل الدور بنجاح');
    }

    public function destroy(Role $role): RedirectResponse
    {
        $role->delete();

        return back()->with('success', 'تم حذف الدور بنجاح');
    }

    private function validated(Request $request, ?Role $role = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('roles', 'name')->ignore($role)],
            'permissions' => 'array',
            'permissions.*' => 'string|exists:permissions,name',
        ]);
    }
}
