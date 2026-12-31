<?php

namespace App\Http\Controllers\Erp;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\ErpPermission;
use App\Models\ErpRole;
use App\Models\ErpSetting;
use App\Models\Plant;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class FoundationController extends Controller
{
    private function authorizeAdmin(Request $request): void
    {
        abort_unless($request->user()?->role === 'Admin', 403);
    }

    public function dashboard(Request $request): View
    {
        $this->authorizeAdmin($request);

        $stats = [
            'plants' => Plant::query()->where('is_active', true)->count(),
            'departments' => Department::query()->where('is_active', true)->count(),
            'users' => User::query()->where('is_active', true)->count(),
            'roles' => ErpRole::query()->count(),
            'entries' => DB::table('entries')->whereNull('deleted_at')->count(),
            'audit_logs' => AuditLog::query()->count(),
        ];

        $recentLogs = AuditLog::query()->with('user:id,name')->latest('id')->limit(8)->get();
        $plants = Plant::query()->withCount('departments')->orderBy('code')->get();

        return view('modules.erp.dashboard', compact('stats', 'recentLogs', 'plants'));
    }

    public function search(Request $request): JsonResponse
    {
        $this->authorizeAdmin($request);
        $term = trim((string) $request->query('q', ''));
        if ($term === '') {
            return response()->json(['results' => []]);
        }

        $results = [];
        foreach (Plant::query()->where('name', 'like', "%$term%")->orWhere('code', 'like', "%$term%")->limit(5)->get(['id', 'code', 'name']) as $p) {
            $results[] = ['type' => 'Plant', 'label' => "{$p->code} — {$p->name}", 'url' => route('erp.plants.index')];
        }
        foreach (Department::query()->where('name', 'like', "%$term%")->orWhere('code', 'like', "%$term%")->limit(5)->get(['id', 'code', 'name']) as $d) {
            $results[] = ['type' => 'Department', 'label' => "{$d->code} — {$d->name}", 'url' => route('erp.departments.index')];
        }
        foreach (DB::table('entries')->whereNull('deleted_at')->where(fn ($q) => $q->where('ref', 'like', "%$term%")->orWhere('title', 'like', "%$term%"))->limit(5)->get(['id', 'area', 'ref', 'title']) as $e) {
            $results[] = ['type' => $e->area, 'label' => "{$e->ref} — {$e->title}", 'url' => '/?area='.urlencode($e->area).'&mode=view&id='.$e->id];
        }

        return response()->json(['results' => $results]);
    }

    public function plants(Request $request): View
    {
        $this->authorizeAdmin($request);
        $q = trim((string) $request->query('q', ''));
        $plants = Plant::query()
            ->withCount('departments')
            ->when($q !== '', fn ($query) => $query->where('name', 'like', "%$q%")->orWhere('code', 'like', "%$q%"))
            ->orderBy('code')
            ->paginate(15)
            ->withQueryString();

        return view('modules.erp.plants', compact('plants', 'q'));
    }

    public function storePlant(Request $request): RedirectResponse
    {
        $this->authorizeAdmin($request);
        $data = $request->validate([
            'code' => ['required', 'string', 'max:30', Rule::unique('plants', 'code')],
            'name' => ['required', 'string', 'max:120'],
            'location' => ['nullable', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:255'],
            'gstin' => ['nullable', 'string', 'max:30'],
            'pan' => ['nullable', 'string', 'max:20'],
            'is_external_jobworker' => ['nullable', 'boolean'],
        ]);

        $plant = Plant::query()->create($data + [
            'is_external_jobworker' => $request->boolean('is_external_jobworker'),
            'is_active' => true,
        ]);
        AuditLogger::log('Plants', $plant->id, 'Created', null, $plant->toArray());

        return back()->with('ok', 'Plant created: '.$plant->code);
    }

    public function togglePlant(Request $request, Plant $plant): RedirectResponse
    {
        $this->authorizeAdmin($request);
        $old = ['is_active' => $plant->is_active];
        $plant->update(['is_active' => ! $plant->is_active]);
        AuditLogger::log('Plants', $plant->id, 'Toggled', $old, ['is_active' => $plant->is_active]);

        return back()->with('ok', 'Plant status updated: '.$plant->code);
    }

    public function departments(Request $request): View
    {
        $this->authorizeAdmin($request);
        $plantId = $request->integer('plant_id');
        $plants = Plant::query()->orderBy('code')->get();
        $departments = Department::query()
            ->with('plant:id,code,name')
            ->when($plantId > 0, fn ($q) => $q->where('plant_id', $plantId))
            ->orderBy('code')
            ->paginate(20)
            ->withQueryString();

        return view('modules.erp.departments', compact('departments', 'plants', 'plantId'));
    }

    public function storeDepartment(Request $request): RedirectResponse
    {
        $this->authorizeAdmin($request);
        $data = $request->validate([
            'plant_id' => ['required', 'exists:plants,id'],
            'code' => ['required', 'string', 'max:30', Rule::unique('departments', 'code')],
            'name' => ['required', 'string', 'max:120'],
        ]);

        $dept = Department::query()->create($data + ['is_active' => true]);
        AuditLogger::log('Departments', $dept->id, 'Created', null, $dept->toArray());

        return back()->with('ok', 'Department created: '.$dept->code);
    }

    public function roles(Request $request): View
    {
        $this->authorizeAdmin($request);
        $roles = ErpRole::query()->with('permissions')->orderBy('name')->get();
        $permissions = ErpPermission::query()->orderBy('module')->orderBy('key')->get()->groupBy('module');

        return view('modules.erp.roles', compact('roles', 'permissions'));
    }

    public function storeRole(Request $request): RedirectResponse
    {
        $this->authorizeAdmin($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['integer', 'exists:erp_permissions,id'],
        ]);

        $slug = Str::slug($data['name']);
        $request->validate(['name' => [fn ($attr, $val, $fail) => ErpRole::query()->where('slug', $slug)->exists() ? $fail('Role already exists.') : null]]);

        $role = DB::transaction(function () use ($data, $slug) {
            $role = ErpRole::query()->create([
                'slug' => $slug,
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'is_system' => false,
            ]);
            $role->permissions()->sync($data['permissions'] ?? []);
            AuditLogger::log('Roles', $role->id, 'Created', null, ['name' => $role->name, 'permissions' => $data['permissions'] ?? []]);

            return $role;
        });

        return back()->with('ok', 'Role created: '.$role->name);
    }

    public function syncRolePermissions(Request $request, ErpRole $role): RedirectResponse
    {
        $this->authorizeAdmin($request);
        $data = $request->validate([
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['integer', 'exists:erp_permissions,id'],
        ]);

        $old = $role->permissions()->pluck('erp_permissions.id')->all();
        $new = array_map('intval', $data['permissions'] ?? []);
        $role->permissions()->sync($new);
        AuditLogger::log('Roles', $role->id, 'PermissionsUpdated', ['permissions' => $old], ['permissions' => $new]);

        return back()->with('ok', 'Permissions updated for '.$role->name);
    }

    public function settings(Request $request): View
    {
        $this->authorizeAdmin($request);
        $settings = ErpSetting::query()->orderBy('group')->orderBy('key')->get();

        return view('modules.erp.settings', compact('settings'));
    }

    public function saveSettings(Request $request): RedirectResponse
    {
        $this->authorizeAdmin($request);
        $data = $request->validate([
            'settings' => ['required', 'array'],
            'settings.*' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($data, $request): void {
            foreach ($data['settings'] as $key => $value) {
                $existing = ErpSetting::query()->where('key', $key)->first();
                if ($existing && $existing->value !== $value) {
                    $old = ['value' => $existing->value];
                    $existing->update(['value' => $value, 'updated_by' => $request->user()->id]);
                    AuditLogger::log('Settings', $existing->id, 'Updated', $old, ['key' => $key, 'value' => $value]);
                }
            }
        });

        return back()->with('ok', 'Enterprise settings saved.');
    }

    public function auditLogs(Request $request): View
    {
        $this->authorizeAdmin($request);
        $module = trim((string) $request->query('module', ''));
        $action = trim((string) $request->query('action', ''));

        $logs = AuditLog::query()
            ->with('user:id,name')
            ->when($module !== '', fn ($q) => $q->where('module', $module))
            ->when($action !== '', fn ($q) => $q->where('action', $action))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        $modules = AuditLog::query()->distinct()->pluck('module');

        return view('modules.erp.audit-logs', compact('logs', 'modules', 'module', 'action'));
    }
}
