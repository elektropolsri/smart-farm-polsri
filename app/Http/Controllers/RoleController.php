<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    /**
     * The name of the immutable system role.
     * This role cannot be edited or deleted from the UI to prevent privilege lockout.
     */
    private const SYSTEM_ROLE = 'Super Admin';

    /**
     * Display a listing of roles.
     */
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = Role::withCount('permissions')->orderBy('name');

            return \Yajra\DataTables\Facades\DataTables::of($query)
                ->addIndexColumn()
                ->setRowId('id')
                ->setRowClass('group bg-white dark:bg-slate-800/50 hover:bg-slate-50 dark:hover:bg-slate-800 transition-all border border-slate-200 dark:border-slate-700')
                ->addColumn('name_html', function ($role) {
                    $isSystem = $role->name === self::SYSTEM_ROLE;
                    $badge = $isSystem
                        ? '<span class="ml-2 inline-flex items-center px-2 py-0.5 rounded text-[9px] font-bold uppercase tracking-wider bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300 border border-amber-200/50">System</span>'
                        : '';
                    return '<span class="text-sm font-bold text-slate-900 dark:text-white">' . htmlspecialchars($role->name) . '</span>' . $badge;
                })
                ->addColumn('permissions_html', function ($role) {
                    $count = $role->permissions_count;
                    return '<span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-widest bg-primary-100 text-primary-800 dark:bg-primary-900/40 dark:text-primary-200 border border-primary-200/50">' . $count . ' permissions</span>';
                })
                ->addColumn('users_count_html', function ($role) {
                    $count = $role->users()->count();
                    return '<span class="text-sm text-slate-600 dark:text-slate-300 font-medium">' . $count . ' user(s)</span>';
                })
                ->addColumn('action_html', function ($role) {
                    $isSystem = $role->name === self::SYSTEM_ROLE;
                    $editUrl = route('roles.edit', $role->id);

                    if ($isSystem) {
                        return '<div class="flex items-center justify-center"><span class="text-[10px] text-slate-400 italic">Protected</span></div>';
                    }

                    return '<div class="flex items-center justify-center space-x-2">
                        <a href="' . $editUrl . '" class="p-2 text-slate-400 hover:text-primary-500 hover:bg-primary-50 dark:hover:bg-primary-500/10 rounded-lg transition-all" title="Edit Role">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                        </a>
                        <button @click="deleteModal = true; roleId = ' . $role->id . '" class="p-2 text-slate-400 hover:text-red-500 hover:bg-red-50 dark:hover:bg-red-500/10 rounded-lg transition-all" title="Delete Role">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                        </button>
                    </div>';
                })
                ->rawColumns(['name_html', 'permissions_html', 'users_count_html', 'action_html'])
                ->make(true);
        }

        $permissions = Permission::orderBy('name')->get();
        return view('pages.roles.index', compact('permissions'));
    }

    /**
     * Store a newly created role in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:roles,name',
            'permissions' => 'required|array|min:1',
            'permissions.*' => 'exists:permissions,name',
        ]);

        DB::beginTransaction();
        try {
            $role = Role::create(['name' => $request->name]);
            $role->syncPermissions($request->permissions);

            DB::commit();
            return redirect()->back()->with('success', 'Role "' . $role->name . '" created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to create role: ' . $e->getMessage());
            return redirect()->back()
                ->withErrors(['error' => 'Failed to create role. Please try again.'])
                ->withInput()
                ->with('show_create_modal', true);
        }
    }

    /**
     * Show the form for editing the specified role.
     */
    public function edit(Role $role)
    {
        // Anti-Lockout: Prevent editing the Super Admin system role
        if ($role->name === self::SYSTEM_ROLE) {
            return redirect()->route('roles.index')
                ->withErrors(['error' => 'System role "' . self::SYSTEM_ROLE . '" cannot be modified.']);
        }

        $permissions = Permission::orderBy('name')->get();
        $rolePermissions = $role->permissions->pluck('name')->toArray();

        return view('pages.roles.edit', compact('role', 'permissions', 'rolePermissions'));
    }

    /**
     * Update the specified role in storage.
     */
    public function update(Request $request, Role $role)
    {
        // Anti-Lockout: Prevent updating the Super Admin system role
        if ($role->name === self::SYSTEM_ROLE) {
            return redirect()->route('roles.index')
                ->withErrors(['error' => 'System role "' . self::SYSTEM_ROLE . '" cannot be modified.']);
        }

        $request->validate([
            'name' => 'required|string|max:255|unique:roles,name,' . $role->id,
            'permissions' => 'required|array|min:1',
            'permissions.*' => 'exists:permissions,name',
        ]);

        DB::beginTransaction();
        try {
            $role->update(['name' => $request->name]);
            $role->syncPermissions($request->permissions);

            DB::commit();
            return redirect()->route('roles.index')->with('success', 'Role "' . $role->name . '" updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to update role: ' . $e->getMessage());
            return redirect()->back()
                ->withErrors(['error' => 'Failed to update role. Please try again.'])
                ->withInput();
        }
    }

    /**
     * Remove the specified role from storage.
     */
    public function destroy($id)
    {
        $role = Role::findOrFail($id);

        // Anti-Lockout: Prevent deleting the Super Admin system role
        if ($role->name === self::SYSTEM_ROLE) {
            return redirect()->route('roles.index')
                ->withErrors(['error' => 'System role "' . self::SYSTEM_ROLE . '" cannot be deleted.']);
        }

        DB::beginTransaction();
        try {
            $role->delete();

            DB::commit();
            return redirect()->back()->with('success', 'Role deleted successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to delete role: ' . $e->getMessage());
            return redirect()->back()->withErrors(['error' => 'Failed to delete role. Please try again.']);
        }
    }
}
