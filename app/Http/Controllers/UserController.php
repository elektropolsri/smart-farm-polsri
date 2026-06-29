<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(\Illuminate\Http\Request $request)
    {
        if ($request->ajax()) {
            $query = User::orderBy('created_at', 'desc');

            return \Yajra\DataTables\Facades\DataTables::of($query)
                ->addIndexColumn()
                ->setRowId('id')
                ->setRowClass('group bg-white dark:bg-slate-800/50 hover:bg-slate-50 dark:hover:bg-slate-800 transition-all border border-slate-200 dark:border-slate-700')
                ->addColumn('identity_html', function($user) {
                    $initials = strtoupper(substr($user->name, 0, 2));
                    return '<div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-full bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 flex items-center justify-center text-slate-500 font-bold text-xs">
                            ' . $initials . '
                        </div>
                        <div class="flex flex-col">
                            <span class="text-sm font-bold text-slate-900 dark:text-white">' . htmlspecialchars($user->name) . '</span>
                            <span class="text-[10px] text-slate-400 font-mono">@ ' . htmlspecialchars($user->username) . '</span>
                        </div>
                    </div>';
                })
                ->addColumn('contact_info_html', function($user) {
                    return '<span class="text-sm text-slate-600 dark:text-slate-300 font-medium">' . htmlspecialchars($user->email) . '</span>';
                })
                ->addColumn('role_html', function($user) {
                    $roleName = $user->getRoleNames()->first() ?? 'No Role';
                    $colorMap = [
                        'Super Admin' => 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-200 border border-amber-200/50',
                        'Engineer'    => 'bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-200 border border-blue-200/50',
                        'Operator'    => 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-200 border border-green-200/50',
                        'Viewer'      => 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300 border border-slate-200/50',
                    ];
                    $class = $colorMap[$roleName] ?? 'bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-200 border border-purple-200/50';
                    return '<span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-widest ' . $class . '">' . htmlspecialchars($roleName) . '</span>';
                })
                ->addColumn('action_html', function($user) {
                    $editUrl = route('users.edit', $user->id);
                    $html = '<div class="flex items-center justify-center space-x-2">
                        <a href="'.$editUrl.'" class="p-2 text-slate-400 hover:text-primary-500 hover:bg-primary-50 dark:hover:bg-primary-500/10 rounded-lg transition-all" title="Edit User">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                        </a>';
                    if (auth()->user() && auth()->user()->id !== $user->id) {
                        $html .= '
                        <button @click="deleteModal = true; userId = '.$user->id.'" class="p-2 text-slate-400 hover:text-red-500 hover:bg-red-50 dark:hover:bg-red-500/10 rounded-lg transition-all" title="Delete User">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                        </button>';
                    }
                    $html .= '</div>';
                    return $html;
                })
                ->rawColumns(['identity_html', 'contact_info_html', 'role_html', 'action_html'])
                ->make(true);
        }
        $roles = Role::orderBy('name')->pluck('name', 'id');
        return view('pages.users.index', compact('roles'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreUserRequest $request)
    {
        DB::beginTransaction();
        try {
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'username' => $request->username,
                'password' => Hash::make($request->password),
            ]);

            $user->syncRoles([$request->role]);

            DB::commit();

            return redirect()->back()->with('success', 'User created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to create user: ' . $e->getMessage());

            return redirect()->back()->withErrors(['error' => 'Failed to create user. Please try again.'])->withInput()
                ->with('show_create_modal', true);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(User $user)
    {
        $roles = Role::orderBy('name')->pluck('name', 'id');
        $userRole = $user->getRoleNames()->first();
        return view('pages.users.edit', compact('user', 'roles', 'userRole'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateUserRequest $request, User $user)
    {
        DB::beginTransaction();
        try {
            $data = [
                'name' => $request->name,
                'email' => $request->email,
                'username' => $request->username,
            ];

            // Hanya update password jika ada input baru
            if (!empty($request->password)) {
                $data['password'] = Hash::make($request->password);
            }

            $user->update($data);
            $user->syncRoles([$request->role]);

            DB::commit();
            return redirect()->route('users.index')->with('success', 'User updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to update user: ' . $e->getMessage());
            return redirect()->back()->withErrors(['error' => 'Failed to update user. Please try again.'])
                ->withInput();
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        DB::beginTransaction();
        try {
            $user = User::findOrFail($id);

            $user->delete();

            DB::commit();

            return redirect()->back()->with('success', 'User deleted successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to delete user: ' . $e->getMessage());

            return redirect()->back()->withErrors(['error' => 'Failed to delete user. Please try again.']);
        }
    }
}
