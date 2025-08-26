<?php

namespace App\Http\Controllers;

use App\Models\Role;
use Inertia\Inertia;
use Illuminate\Http\Request;
use App\Http\Requests\RoleRequest;
use App\Http\Resources\RoleResource;
use App\Http\Resources\RoleCollection;
use Illuminate\Support\Facades\Log;

class RoleController extends Controller
{
    public function create()
    {
        return Inertia::render('Role/Form');
    }

    public function destroy(Role $role)
    {
        if ($role->del()) {
            return redirect()->route('roles.index')->with('message', __choice('action_text', ['record' => 'Role', 'action' => 'deleted']));
        }

        return back()->with('error', __('The record can not be deleted.'));
    }

    public function destroyPermanently(Role $role)
    {
        if ($role->delP()) {
            return redirect()->route('roles.index')->with('message', __choice('action_text', ['record' => 'Role', 'action' => 'permanently deleted']));
        }

        return back()->with('error', __('The record can not be deleted.'));
    }

    public function edit(Role $role)
    {
        if ($role->name == 'Super Admin') {
            return redirect()->route('roles.index')->with('error', __('Super Admin role can not be modified.'));
        }

        // Get all available roles for parent role selection
        $availableRoles = Role::ofAccount()
            ->where('id', '!=', $role->id)
            ->orderBy('name')
            ->get(['id', 'name']);

        // Get existing approval configurations for this role
        $approvalConfigs = \App\Models\RoleApprovalConfig::ofAccount()
            ->forRole($role->id)
            ->active()
            ->get()
            ->keyBy('module_type')
            ->map(function ($config) {
                return [
                    'approver_role_id' => $config->approver_role_id,
                    'is_active' => $config->is_active
                ];
            })
            ->toArray();

        return Inertia::render('Role/Form', [
            'edit' => new RoleResource($role),
            'availableRoles' => $availableRoles,
            'approvalConfigs' => $approvalConfigs
        ]);
    }

    public function index(Request $request)
    {
        return Inertia::render('Role/Index', [
            'filters' => $request->all('search', 'trashed'),
            'roles'   => new RoleCollection(
                Role::ofAccount()->orderBy('name')->filter($request->only('search', 'trashed'))->paginate()
            ),
        ]);
    }

    public function permissions(Request $request, Role $role)
    {
        $permissions = collect($request->all());
        $role->syncPermissions($permissions->except('_method', 'approval_configs')->flatten()->all());

        // Handle approval configurations
        if ($request->has('approval_configs')) {
            $this->syncApprovalConfigs($role, $request->input('approval_configs'));
        }

        return back()->with('message', __('Role permissions has successfully saved.'));
    }

    /**
     * Sync approval configurations for a role
     */
    protected function syncApprovalConfigs(Role $role, array $configs)
    {
        // First, deactivate all existing configs for this role
        \App\Models\RoleApprovalConfig::ofAccount()
            ->forRole($role->id)
            ->update(['is_active' => false]);

        // Create or update new configs
        foreach ($configs as $moduleType => $config) {
            if (!empty($config['approver_role_id'])) {
                \App\Models\RoleApprovalConfig::updateOrCreate(
                    [
                        'role_id' => $role->id,
                        'module_type' => $moduleType,
                        'account_id' => getAccountId(),
                    ],
                    [
                        'approver_role_id' => $config['approver_role_id'],
                        'is_active' => true,
                    ]
                );
            }
        }
        
        // Log the sync operation for debugging
        Log::info('Role approval configs synced for role: ' . $role->name);
        Log::info('Configs received: ' . json_encode($configs));
        Log::info('Active configs after sync: ' . json_encode(
            \App\Models\RoleApprovalConfig::ofAccount()
                ->forRole($role->id)
                ->active()
                ->get()
                ->toArray()
        ));
    }

    public function restore(Role $role)
    {
        $role->restore();

        return back()->with('message', __choice('action_text', ['record' => 'Role', 'action' => 'restored']));
    }

    public function store(RoleRequest $request)
    {
        Role::create($request->validated());

        return redirect()->route('roles.index')->with('message', __choice('action_text', ['record' => 'Role', 'action' => 'created']));
    }

    public function update(RoleRequest $request, Role $role)
    {
        if ($role->name == 'Super Admin') {
            return redirect()->route('roles.index')->with('error', __('Super Admin role can not be modified.'));
        }

        $role->update($request->validated());

        return back()->with('message', __choice('action_text', ['record' => 'Role', 'action' => 'updated']));
    }
}
