<x-app-layout>
    @push('styles')
        <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
        <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.dataTables.min.css">
    @endpush

    <div x-data="{ pageName: `Role Management`, createModal: {{ session('show_create_modal') ? 'true' : 'false' }}, deleteModal: false, roleId: null }">
        <x-breadcrumb />

        @session('success')
            <x-success-alert message="{{ session('success') }}" />
        @endsession

        @error('error')
            <x-error-alert message="{{ $message }}" />
        @enderror

        @php
            $permissionDescriptions = [
                'view-dashboard' => 'Melihat ringkasan data di dashboard',
                'view-areas' => 'Melihat daftar Area / Gedung / Pabrik',
                'manage-areas' => 'Menambah, mengubah, dan menghapus Area',
                'view-sensors' => 'Melihat daftar Sensor',
                'manage-sensors' => 'Menambah, mengubah, dan menghapus Sensor',
                'view-parameters' => 'Melihat daftar Parameter Pembacaan',
                'manage-parameters' => 'Mendaftarkan dan menghapus Parameter',
                'view-alarm-rules' => 'Melihat daftar aturan ambang batas (Threshold)',
                'manage-alarm-rules' => 'Membuat aturan ambang batas (Threshold)',
                'view-alarm-logs' => 'Melihat riwayat alarm/peringatan dari sensor',
                'acknowledge-alarms' => 'Menandai alarm telah ditangani (ACK)',
                'receive-alarm-push' => 'Menerima notifikasi darurat (Push Notification)',
                'view-logs' => 'Melihat riwayat pembacaan sensor lengkap',
                'export-logs' => 'Mengunduh data log dalam format Excel/CSV',
                'view-trending' => 'Melihat grafik kurva (Trending) data historis',
                'view-connection-logs' => 'Melihat riwayat status koneksi hardware',
                'manage-users' => 'Mengelola akun pengguna (Create/Edit/Delete)',
                'manage-roles' => 'Mengelola peran dan izin sistem (RBAC)',
                'view-mqtt-brokers' => 'Melihat daftar konfigurasi MQTT Broker',
                'manage-mqtt-brokers' => 'Menambah, mengubah, dan menghapus MQTT Broker',
                'view activity logs' => 'Melihat riwayat jejak audit (Audit Trail/Activity Logs) dari pengguna',
            ];
        @endphp

        <div class="mb-8 mt-6">
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-lg font-bold text-slate-900 dark:text-white">System Roles</h2>
                        <p class="text-sm text-slate-500 dark:text-slate-400">Manage access roles and their permissions</p>
                    </div>

                    <div class="flex items-center gap-3">
                        <button @click="createModal = true" class="group flex items-center gap-2 rounded-xl bg-primary-500 px-4 py-2.5 text-sm font-bold text-white shadow-lg shadow-primary-500/20 transition-all hover:bg-primary-600 hover:shadow-primary-500/40">
                            <svg class="h-5 w-5 transition-transform group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                            </svg>
                            Create Role
                        </button>
                    </div>
                </div>

                <div class="overflow-hidden rounded-xl border border-slate-200 dark:border-slate-700">
                    <table id="rolesTable" class="w-full text-left text-sm text-slate-600 dark:text-slate-400" style="width:100%">
                        <thead class="bg-slate-50 text-xs uppercase text-slate-500 dark:bg-slate-800/50 dark:text-slate-400">
                            <tr>
                                <th class="!px-6 !py-4 font-bold">Role Name</th>
                                <th class="!px-6 !py-4 font-bold">Permissions</th>
                                <th class="!px-6 !py-4 font-bold">Users Attached</th>
                                <th class="!px-6 !py-4 font-bold text-center">Action</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>

        <!-- Create Role Modal -->
        <div x-show="createModal" style="display: none;" class="fixed inset-0 z-[99999] flex items-center justify-center overflow-y-auto overflow-x-hidden bg-slate-900/50 backdrop-blur-sm transition-opacity" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0">
            <div class="relative w-full max-w-2xl p-4" @click.outside="createModal = false">
                <div class="relative overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900 border border-slate-200 dark:border-slate-800 transform transition-all" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100">
                    <div class="flex items-center justify-between border-b border-slate-100 p-6 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/50">
                        <div class="flex items-center gap-3">
                            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-primary-100 text-primary-600 dark:bg-primary-500/20 dark:text-primary-400">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                            </div>
                            <div>
                                <h3 class="text-lg font-bold text-slate-900 dark:text-white">Create New Role</h3>
                                <p class="text-sm text-slate-500 dark:text-slate-400">Define a new system role and assign permissions.</p>
                            </div>
                        </div>
                        <button @click="createModal = false" class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-slate-600 transition-all dark:hover:bg-slate-800 dark:hover:text-slate-300">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>

                    <form action="{{ route('roles.store') }}" method="POST">
                        @csrf
                        <div class="max-h-[60vh] overflow-y-auto p-8 space-y-6">
                            <div>
                                <label for="name" class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1">Role Name</label>
                                <input id="name" type="text" name="name" value="{{ old('name') }}" required class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-3 text-sm focus:ring-2 focus:ring-primary-500 transition-all outline-none dark:text-white" placeholder="e.g. Auditor">
                                @error('name')
                                    <p class="mt-2 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-3">Permissions</label>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                    @foreach($permissions as $permission)
                                    <label class="group relative flex items-start gap-3 p-3 rounded-xl border border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800/50 cursor-pointer transition-all">
                                        <div class="flex items-center h-5">
                                            <input type="checkbox" name="permissions[]" value="{{ $permission->name }}" class="w-4 h-4 text-primary-600 bg-slate-100 border-slate-300 rounded focus:ring-primary-500 dark:focus:ring-primary-600 dark:ring-offset-slate-800 focus:ring-2 dark:bg-slate-700 dark:border-slate-600" {{ is_array(old('permissions')) && in_array($permission->name, old('permissions')) ? 'checked' : '' }}>
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <span class="block text-sm font-medium text-slate-900 dark:text-white">{{ $permission->name }}</span>
                                        </div>

                                        {{-- Tooltip --}}
                                        <div class="absolute bottom-full left-1/2 -translate-x-1/2 mb-2 w-max max-w-[200px] whitespace-normal px-3 py-2 bg-slate-900 dark:bg-slate-700 text-white text-xs font-semibold rounded-lg opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all z-10 text-center shadow-xl pointer-events-none">
                                            {{ $permissionDescriptions[$permission->name] ?? 'Izin akses ke modul ini' }}
                                            <div class="absolute top-full left-1/2 -translate-x-1/2 border-4 border-transparent border-t-slate-900 dark:border-t-slate-700"></div>
                                        </div>
                                    </label>
                                    @endforeach
                                </div>
                                @error('permissions')
                                    <p class="mt-2 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="sticky bottom-0 z-10 flex gap-3 border-t border-slate-100 bg-white px-8 py-6 dark:border-slate-800 dark:bg-slate-900">
                            <button type="button" @click="createModal = false" class="flex-1 px-4 py-3 bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 rounded-xl text-sm font-bold hover:bg-slate-200 dark:hover:bg-slate-700 transition-all">Cancel</button>
                            <button type="submit" class="flex-1 px-4 py-3 bg-primary-500 hover:bg-primary-600 text-white rounded-xl text-sm font-bold shadow-lg shadow-primary-500/20 transition-all">Create Role</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Delete Modal -->
        <div x-show="deleteModal" style="display: none;" class="fixed inset-0 z-[99999] flex items-center justify-center overflow-y-auto overflow-x-hidden bg-slate-900/50 backdrop-blur-sm transition-opacity" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0">
            <div class="relative w-full max-w-md p-4" @click.outside="deleteModal = false">
                <div class="relative overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900 border border-slate-200 dark:border-slate-800" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100">
                    <div class="p-8 text-center">
                        <div class="mx-auto mb-6 flex h-16 w-16 items-center justify-center rounded-full bg-red-100 dark:bg-red-500/20">
                            <svg class="h-8 w-8 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        </div>
                        <h3 class="mb-2 text-xl font-bold text-slate-900 dark:text-white">Delete Role?</h3>
                        <p class="mb-8 text-slate-500 dark:text-slate-400">Are you sure you want to delete this role? This action cannot be undone and will affect all users with this role.</p>

                        <div class="flex gap-3">
                            <button type="button" @click="deleteModal = false" class="flex-1 rounded-xl bg-slate-100 px-4 py-3 text-sm font-bold text-slate-700 transition-all hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700">Cancel</button>
                            <form :action="`/roles/${roleId}`" method="POST" class="flex-1">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="w-full rounded-xl bg-red-500 px-4 py-3 text-sm font-bold text-white shadow-lg shadow-red-500/20 transition-all hover:bg-red-600 hover:shadow-red-500/40">Yes, Delete</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>

    @push('scripts')
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script>
        $(document).ready(function() {
            var table = $('#rolesTable').DataTable({
                processing: true,
                serverSide: true,
                ajax: "{{ route('roles.index') }}",
                columns: [
                    { data: 'name_html', name: 'name' },
                    { data: 'permissions_html', name: 'permissions_count', searchable: false },
                    { data: 'users_count_html', name: 'users_count', searchable: false },
                    { data: 'action_html', name: 'action', orderable: false, searchable: false, className: 'text-center' }
                ],
                order: [[0, 'asc']],
                dom: '<"flex flex-col sm:flex-row justify-between items-center gap-4 p-6 border-b border-slate-200 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-800/50"<"flex items-center gap-2"l><"flex items-center gap-2"f>>rt<"flex flex-col sm:flex-row justify-between items-center gap-4 p-6 bg-slate-50/50 dark:bg-slate-800/50"ip>',
                language: {
                    search: "",
                    searchPlaceholder: "Search roles...",
                    lengthMenu: "Show _MENU_",
                    info: "Showing _START_ to _END_ of _TOTAL_ roles",
                    infoEmpty: "No roles found",
                    infoFiltered: "(filtered from _MAX_ total roles)",
                    paginate: {
                        first: "First",
                        last: "Last",
                        next: "Next",
                        previous: "Prev"
                    }
                },
                initComplete: function() {
                    $('.dataTables_filter input').addClass('!w-64 !bg-white dark:!bg-slate-900 !border-slate-200 dark:!border-slate-700 !rounded-xl !px-4 !py-2 !text-sm focus:!ring-2 focus:!ring-primary-500 !transition-all !outline-none dark:!text-white placeholder:text-slate-400');
                    $('.dataTables_length select').addClass('!bg-white dark:!bg-slate-900 !border-slate-200 dark:!border-slate-700 !rounded-xl !px-4 !py-2 !text-sm focus:!ring-2 focus:!ring-primary-500 !transition-all !outline-none dark:!text-white');
                }
            });
        });
    </script>
    @endpush
</x-app-layout>
