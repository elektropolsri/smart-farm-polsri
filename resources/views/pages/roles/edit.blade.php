<x-app-layout>
    <div x-data="{ pageName: `Edit Role` }">
        <x-breadcrumb />
    </div>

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

    @error('error')
        <x-error-alert message="{{ $message }}" />
    @enderror

    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <form method="POST" action="{{ route('roles.update', $role->id) }}" class="p-8">
            @csrf
            @method('PUT')

            <div class="mb-8">
                <h3 class="text-lg font-bold text-slate-900 dark:text-white">Edit Role Details</h3>
                <p class="text-sm text-slate-500 dark:text-slate-400">Update the name and permissions for this role.</p>
            </div>

            <div class="space-y-6">
                <div>
                    <label for="name" class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-2">Role Name</label>
                    <input id="name" type="text" name="name" value="{{ old('name', $role->name) }}" required class="w-full max-w-md bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-3 text-sm focus:ring-2 focus:ring-primary-500 transition-all outline-none dark:text-white" placeholder="e.g. Auditor">
                    @error('name')
                        <p class="mt-2 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-3">Permissions</label>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        @foreach($permissions as $permission)
                        <label class="group relative flex items-start gap-3 p-4 rounded-xl border border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800/50 cursor-pointer transition-all">
                            <div class="flex items-center h-5">
                                <input type="checkbox" name="permissions[]" value="{{ $permission->name }}" class="w-4 h-4 text-primary-600 bg-slate-100 border-slate-300 rounded focus:ring-primary-500 dark:focus:ring-primary-600 dark:ring-offset-slate-800 focus:ring-2 dark:bg-slate-700 dark:border-slate-600"
                                {{ in_array($permission->name, old('permissions', $rolePermissions)) ? 'checked' : '' }}>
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

            <div class="mt-10 flex items-center justify-end gap-3 pt-6 border-t border-slate-100 dark:border-slate-800">
                <a href="{{ route('roles.index') }}" class="px-5 py-2.5 text-sm font-bold text-slate-700 bg-slate-100 rounded-xl hover:bg-slate-200 focus:outline-none focus:ring-2 focus:ring-slate-500 transition-all dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700">
                    Cancel
                </a>
                <button type="submit" class="px-5 py-2.5 text-sm font-bold text-white bg-primary-500 rounded-xl hover:bg-primary-600 focus:outline-none focus:ring-2 focus:ring-primary-500 transform hover:scale-105 transition-all shadow-lg shadow-primary-500/20">
                    Update Role
                </button>
            </div>
        </form>
    </div>
</x-app-layout>
