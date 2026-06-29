<x-app-layout>
    @push('styles')
        <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
    @endpush

    <div x-data="{ pageName: `MQTT Brokers` }">
        <x-breadcrumb />
    </div>

    @if (session('success'))
        <x-success-alert :message="session('success')" />
    @endif
    @error('error')
        <x-error-alert message="{{ $message }}" />
    @enderror

    <div x-data="{ createModal: false, editModal: false, deleteModal: false, brokerId: null, editData: {} }"
        x-init="$watch('createModal', value => window.setModalPageScrollLock && window.setModalPageScrollLock(value || editModal || deleteModal));
                 $watch('editModal', value => window.setModalPageScrollLock && window.setModalPageScrollLock(createModal || value || deleteModal));
                 $watch('deleteModal', value => window.setModalPageScrollLock && window.setModalPageScrollLock(createModal || editModal || value))">

        <!-- Table Section -->
        <div class="rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900 shadow-xl overflow-hidden">
            <div class="px-6 py-6 border-b border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/20">
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                    <div>
                        <h2 class="text-xl font-bold text-slate-900 dark:text-white flex items-center gap-2">
                            <svg class="w-6 h-6 text-primary-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2m-2-4h.01M17 16h.01"/></svg>
                            MQTT Brokers
                        </h2>
                        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Manage external MQTT broker connections for your sensor devices</p>
                    </div>
                    <div class="flex items-center gap-2">
                        @can('manage-mqtt-brokers')
                        <button @click="createModal = true" class="group flex items-center gap-2 rounded-xl bg-primary-500 px-4 py-2.5 text-sm font-bold text-white shadow-lg shadow-primary-500/20 transition-all hover:bg-primary-600 hover:shadow-primary-500/40">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                            </svg>
                            Add Broker
                        </button>
                        @endcan
                    </div>
                </div>
            </div>

            <div class="p-6">
                <div class="overflow-x-auto">
                    <table id="brokersTable" class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-slate-100 dark:border-slate-800">
                                <th class="px-6 py-4 text-left text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Broker Name</th>
                                <th class="px-6 py-4 text-left text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Host</th>
                                <th class="px-6 py-4 text-left text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Port</th>
                                <th class="px-6 py-4 text-left text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Auth</th>
                                <th class="px-6 py-4 text-left text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Sensors</th>
                                <th class="px-6 py-4 text-left text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Status</th>
                                <th class="px-6 py-4 text-right text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Actions</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>

        <!-- Create Modal -->
        <div x-show="createModal" x-transition class="fixed inset-0 z-[99999] pointer-events-none">
            <template x-if="createModal">
                <div class="pointer-events-auto absolute inset-0 flex items-center justify-center p-4 sm:p-6">
                    <div @click="createModal = false" class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity"></div>

                    <div class="relative w-full max-w-lg overflow-hidden rounded-2xl bg-white dark:bg-slate-900 shadow-2xl transition-all">
                        <div class="flex items-center justify-between border-b border-slate-100 bg-white px-8 py-6 dark:border-slate-800 dark:bg-slate-900">
                            <h3 class="text-lg font-bold text-slate-900 dark:text-white">Add MQTT Broker</h3>
                            <button @click="createModal = false" class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>

                        <form method="POST" action="{{ route('mqtt-brokers.store') }}" class="px-8 py-6 space-y-4">
                            @csrf
                            <div>
                                <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1">Broker Name <span class="text-red-500">*</span></label>
                                <input type="text" name="name" required class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-3 text-sm focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all outline-none dark:text-white" placeholder="e.g. Client A Broker">
                            </div>
                            <div class="grid grid-cols-3 gap-4">
                                <div class="col-span-2">
                                    <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1">Host / IP <span class="text-red-500">*</span></label>
                                    <input type="text" name="host" required class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-3 text-[13px] font-mono focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all outline-none dark:text-white" placeholder="broker.example.com">
                                </div>
                                <div>
                                    <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1">Port <span class="text-red-500">*</span></label>
                                    <input type="number" name="port" value="1883" required min="1" max="65535" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-3 text-[13px] font-mono focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all outline-none dark:text-white">
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1">Username</label>
                                    <input type="text" name="username" autocomplete="off" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-3 text-[13px] font-mono focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all outline-none dark:text-white" placeholder="Optional">
                                </div>
                                <div>
                                    <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1">Password</label>
                                    <input type="password" name="password" autocomplete="new-password" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-3 text-[13px] font-mono focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all outline-none dark:text-white" placeholder="Optional">
                                </div>
                            </div>
                            <div class="flex justify-end gap-3 pt-4 border-t border-slate-100 dark:border-slate-800">
                                <button type="button" @click="createModal = false" class="px-5 py-2.5 rounded-xl text-sm font-semibold text-slate-700 dark:text-slate-300 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 transition-all">Cancel</button>
                                <button type="submit" class="px-5 py-2.5 rounded-xl text-sm font-bold text-white bg-primary-500 shadow-lg shadow-primary-500/20 hover:bg-primary-600 transition-all">Create Broker</button>
                            </div>
                        </form>
                    </div>
                </div>
            </template>
        </div>

        <!-- Edit Modal -->
        <div x-show="editModal" x-transition class="fixed inset-0 z-[99999] pointer-events-none">
            <template x-if="editModal">
                <div class="pointer-events-auto absolute inset-0 flex items-center justify-center p-4 sm:p-6">
                    <div @click="editModal = false" class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity"></div>

                    <div class="relative w-full max-w-lg overflow-hidden rounded-2xl bg-white dark:bg-slate-900 shadow-2xl transition-all">
                        <div class="flex items-center justify-between border-b border-slate-100 bg-white px-8 py-6 dark:border-slate-800 dark:bg-slate-900">
                            <h3 class="text-lg font-bold text-slate-900 dark:text-white">Edit MQTT Broker</h3>
                            <button @click="editModal = false" class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>

                        <form method="POST" :action="`{{ url('mqtt-brokers') }}/${editData.id}`" class="px-8 py-6 space-y-4">
                            @csrf
                            @method('PUT')
                            <div>
                                <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1">Broker Name <span class="text-red-500">*</span></label>
                                <input type="text" name="name" required x-model="editData.name" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-3 text-sm focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all outline-none dark:text-white">
                            </div>
                            <div class="grid grid-cols-3 gap-4">
                                <div class="col-span-2">
                                    <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1">Host / IP <span class="text-red-500">*</span></label>
                                    <input type="text" name="host" required x-model="editData.host" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-3 text-[13px] font-mono focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all outline-none dark:text-white">
                                </div>
                                <div>
                                    <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1">Port <span class="text-red-500">*</span></label>
                                    <input type="number" name="port" required x-model="editData.port" min="1" max="65535" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-3 text-[13px] font-mono focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all outline-none dark:text-white">
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1">Username</label>
                                    <input type="text" name="username" autocomplete="off" x-model="editData.username" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-3 text-[13px] font-mono focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all outline-none dark:text-white" placeholder="Optional">
                                </div>
                                <div>
                                    <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1">Password</label>
                                    <input type="password" name="password" autocomplete="new-password" x-model="editData.password" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-3 text-[13px] font-mono focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all outline-none dark:text-white" placeholder="Leave empty to keep current">
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1">Status</label>
                                <select name="is_active" x-model="editData.is_active" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-3 text-sm focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all outline-none dark:text-white">
                                    <option value="1">Active</option>
                                    <option value="0">Inactive</option>
                                </select>
                            </div>
                            <div class="flex justify-end gap-3 pt-4 border-t border-slate-100 dark:border-slate-800">
                                <button type="button" @click="editModal = false" class="px-5 py-2.5 rounded-xl text-sm font-semibold text-slate-700 dark:text-slate-300 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 transition-all">Cancel</button>
                                <button type="submit" class="px-5 py-2.5 rounded-xl text-sm font-bold text-white bg-primary-500 shadow-lg shadow-primary-500/20 hover:bg-primary-600 transition-all">Update Broker</button>
                            </div>
                        </form>
                    </div>
                </div>
            </template>
        </div>

        <!-- Delete Confirmation Modal -->
        <div x-show="deleteModal" x-transition class="fixed inset-0 z-[99999] pointer-events-none">
            <template x-if="deleteModal">
                <div class="pointer-events-auto absolute inset-0 flex items-center justify-center p-4">
                    <div @click="deleteModal = false" class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity"></div>

                    <div class="relative w-full max-w-sm transform overflow-hidden rounded-2xl bg-white dark:bg-slate-900 p-8 shadow-2xl transition-all">
                        <div class="w-16 h-16 bg-red-100 dark:bg-red-900/30 rounded-full flex items-center justify-center mx-auto mb-6 text-red-600 dark:text-red-400">
                            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        </div>

                        <h2 class="text-xl font-bold text-slate-900 dark:text-white text-center mb-2">Delete MQTT Broker?</h2>
                        <p class="text-slate-500 dark:text-slate-400 text-center text-sm mb-8">Sensors linked to this broker will fall back to the default system broker.</p>

                        <form method="POST" :action="`{{ url('mqtt-brokers') }}/${brokerId}`">
                            @csrf
                            @method('DELETE')
                            <div class="flex gap-3">
                                <button type="button" @click="deleteModal = false" class="flex-1 px-4 py-3 rounded-xl text-sm font-semibold text-slate-700 dark:text-slate-300 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 transition-all">Cancel</button>
                                <button type="submit" class="flex-1 px-4 py-3 rounded-xl text-sm font-bold text-white bg-red-500 hover:bg-red-600 shadow-lg shadow-red-500/20 transition-all">Delete</button>
                            </div>
                        </form>
                    </div>
                </div>
            </template>
        </div>
    </div>

    @push('scripts')
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#brokersTable').DataTable({
                processing: true,
                serverSide: true,
                ajax: "{{ route('mqtt-brokers.index') }}",
                columns: [
                    { data: 'name_html', name: 'name' },
                    { data: 'host', name: 'host' },
                    { data: 'port', name: 'port' },
                    { data: 'auth_html', name: 'username', searchable: false },
                    { data: 'sensors_html', name: 'nodes_count', searchable: false },
                    { data: 'status_html', name: 'is_active', searchable: false },
                    { data: 'action_html', name: 'action', orderable: false, searchable: false, className: 'text-right' }
                ],
                order: [[0, 'asc']],
                dom: '<"flex flex-col sm:flex-row justify-between items-center gap-4 px-6 py-4 border-b border-slate-100 dark:border-slate-800 bg-white dark:bg-slate-900"<"flex items-center gap-2"l><"flex items-center gap-2"f>>rt<"flex flex-col sm:flex-row justify-between items-center gap-4 px-6 py-4 bg-white dark:bg-slate-900"ip>',
                language: {
                    search: "",
                    searchPlaceholder: "Search brokers...",
                    lengthMenu: "Show _MENU_",
                    info: "Showing _START_ to _END_ of _TOTAL_ brokers",
                    infoEmpty: "No brokers found",
                    infoFiltered: "(filtered from _MAX_ total brokers)",
                    paginate: {
                        first: "First",
                        last: "Last",
                        next: "Next",
                        previous: "Prev"
                    }
                },
                initComplete: function() {
                    $('.dataTables_filter input').addClass('!w-64 !bg-slate-50 dark:!bg-slate-800 !border-slate-200 dark:!border-slate-700 !rounded-xl !px-4 !py-2 !text-sm focus:!ring-2 focus:!ring-primary-500 !transition-all !outline-none dark:!text-white placeholder:text-slate-400');
                    $('.dataTables_length select').addClass('!bg-slate-50 dark:!bg-slate-800 !border-slate-200 dark:!border-slate-700 !rounded-xl !px-4 !py-2 !text-sm focus:!ring-2 focus:!ring-primary-500 !transition-all !outline-none dark:!text-white');
                }
            });
        });
    </script>
    @endpush

</x-app-layout>
