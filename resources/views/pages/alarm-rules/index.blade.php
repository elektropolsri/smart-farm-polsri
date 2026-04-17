<x-app-layout>
    @push('styles')
        <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
        <style>
            .modal-backdrop { backdrop-filter: blur(8px); }
            .modal-content { animation: modalSlideIn 0.3s ease-out; }
            @keyframes modalSlideIn {
                from { opacity: 0; transform: translateY(-20px) scale(0.95); }
                to { opacity: 1; transform: translateY(0) scale(1); }
            }
            .form-input:focus { box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1); }
            .threshold-pill {
                display: inline-flex; align-items: center; gap: 4px;
                padding: 2px 10px; border-radius: 9999px;
                font-size: 11px; font-weight: 600; border: 1px solid;
            }
        </style>
    @endpush

    <div x-data="{ pageName: `Alarm Rules` }">
        <x-breadcrumb />
    </div>

    @session('success')
        <x-success-alert message="{{ session('success') }}" />
    @endsession
    @error('error')
        <x-error-alert message="{{ $message }}" />
    @enderror

    <div x-data="alarmRulesPage()" class="mt-6 rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden shadow-md">
        <div class="px-6 py-4 mb-5">
            <div class="flex items-center justify-between">
                <h3 class="text-lg font-medium text-gray-900 dark:text-white">Alarm Rules</h3>
                <div class="flex items-center gap-2">
                    <button onclick="location.reload()"
                        class="inline-flex items-center px-3 py-2 border border-transparent shadow-sm text-sm leading-4 font-medium rounded-md text-white bg-yellow-500 hover:bg-yellow-600 transition-colors duration-200">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                        Refresh
                    </button>
                    <button @click="createModal = true"
                        class="inline-flex items-center px-3 py-2 border border-transparent rounded-lg shadow-sm leading-4 text-sm font-medium text-white bg-brand-500 hover:bg-brand-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                        <svg class="w-4 h-4 mr-2" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 3a1 1 0 011 1v5h5a1 1 0 110 2h-5v5a1 1 0 11-2 0v-5H4a1 1 0 110-2h5V4a1 1 0 011-1z" clip-rule="evenodd" />
                        </svg>
                        Create Rule
                    </button>
                </div>
            </div>
        </div>

        <div class="overflow-x-auto px-6 py-4">
            <table id="alarmRulesTable" class="min-w-full border dark:border-gray-600 rounded">
                <thead class="bg-gray-200 dark:bg-gray-800">
                    <tr>
                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase w-12">No</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">Rule Name</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">Sensor</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">Node</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">Thresholds</th>
                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">Status</th>
                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase w-24">Action</th>
                    </tr>
                </thead>
                <tbody class="bg-white dark:bg-transparent">
                    @foreach ($alarmRules as $index => $rule)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors">
                            <td class="px-4 py-4 text-sm text-gray-900 text-center dark:text-white">{{ $index + 1 }}</td>
                            <td class="px-4 py-4 text-sm font-medium text-gray-900 dark:text-white">
                                {{ $rule->name ?? '—' }}
                                @if($rule->cooldown_seconds > 0)
                                    <div class="text-[10px] text-gray-500 dark:text-gray-400 mt-1">
                                        ⏳ Cooldown: {{ $rule->cooldown_seconds }}s
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-4 text-sm font-medium text-gray-700 dark:text-gray-200">
                                {{ $rule->device->name ?? '—' }}
                            </td>
                            <td class="px-4 py-4 text-sm text-gray-600 dark:text-gray-300">
                                {{ $rule->device->node->name ?? '—' }}
                            </td>
                            <td class="px-4 py-4 text-sm">
                                <div class="flex flex-wrap gap-1">
                                    @foreach ($rule->thresholds as $threshold)
                                        <span class="threshold-pill" style="color: {{ $threshold['color'] }}; border-color: {{ $threshold['color'] }}; background: {{ $threshold['color'] }}15;">
                                            {{ $threshold['label'] }}: {{ $threshold['operator'] }} {{ $threshold['value'] }}
                                        </span>
                                    @endforeach
                                </div>
                            </td>
                            <td class="px-4 py-4 text-sm text-center">
                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium
                                    {{ $rule->is_enabled ? 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-200' : 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-400' }}">
                                    {{ $rule->is_enabled ? '✅ Active' : '⏸️ Disabled' }}
                                </span>
                            </td>
                            <td class="px-4 py-4 text-sm font-medium">
                                <div class="flex items-center justify-center space-x-2">
                                    <a href="{{ route('alarm-rules.edit', $rule->id) }}" class="text-yellow-600 hover:text-yellow-900" title="Edit">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                        </svg>
                                    </a>
                                    <button @click="deleteModal = true; ruleId = {{ $rule->id }}" class="text-red-600 hover:text-red-900" title="Delete">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                        </svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Create Modal --}}
        <div x-show="createModal" x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 modal-backdrop">

            <div @click.outside="createModal = false"
                x-transition:enter="transition ease-out duration-300"
                x-transition:enter-start="opacity-0 scale-95 translate-y-4"
                x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-2xl w-full max-w-2xl mx-4 shadow-2xl modal-content max-h-[85vh] overflow-auto scroll-thin">

                <form method="POST" action="{{ route('alarm-rules.store') }}" class="p-6 space-y-4">
                    @csrf
                    <h2 class="text-md font-semibold text-gray-800 dark:text-white">Create Alarm Rule</h2>

                    {{-- Device Selection --}}
                    <div>
                        <x-input-label for="device_id" :value="__('Sensor')" required class="text-xs" />
                        <select id="device_id" name="device_id" required
                            class="block mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800 dark:text-white shadow-sm focus:ring-blue-500 focus:border-blue-500 text-sm">
                            <option value="">-- Choose Sensor --</option>
                            @foreach ($availableDevices as $device)
                                <option value="{{ $device->id }}">{{ $device->name }} ({{ $device->node->name ?? 'No Node' }})</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Name & Cooldown --}}
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="name" :value="__('Rule Name')" class="text-xs" />
                            <input type="text" id="name" name="name" placeholder="e.g. River Level Alert"
                                class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800 dark:text-white text-sm px-3 py-2">
                        </div>
                        <div>
                            <x-input-label for="cooldown_seconds" :value="__('Cooldown (Seconds)')" required class="text-xs" />
                            <input type="number" id="cooldown_seconds" name="cooldown_seconds" min="0" value="0" required
                                class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800 dark:text-white text-sm px-3 py-2">
                            <p class="text-[10px] text-gray-500 dark:text-gray-400 mt-1">
                                Wait time before triggering another alarm. Prevents spam when value fluctuates. Escalations (more severe) always bypass cooldown.
                            </p>
                        </div>
                    </div>

                    {{-- Message Template --}}
                    <div>
                        <x-input-label for="message_template" :value="__('Message Template')" class="text-xs" />
                        <textarea id="message_template" name="message_template" rows="2"
                            placeholder="Warning! :device reached :value :unit, status: :level"
                            class="mt-1 block w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800 dark:text-white shadow-sm focus:ring-blue-500 focus:border-blue-500 text-sm"></textarea>
                        <p class="text-[10px] text-gray-500 dark:text-gray-400 mt-1">
                            Available variables: <code class="bg-gray-100 dark:bg-gray-800 px-1 rounded">:device</code> <code class="bg-gray-100 dark:bg-gray-800 px-1 rounded">:value</code> <code class="bg-gray-100 dark:bg-gray-800 px-1 rounded">:unit</code> <code class="bg-gray-100 dark:bg-gray-800 px-1 rounded">:level</code>. Leave empty for default message.
                        </p>
                    </div>

                    {{-- Dynamic Thresholds --}}
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <x-input-label :value="__('Threshold Levels')" required class="text-xs" />
                            <button type="button" @click="addThreshold()"
                                class="text-xs text-blue-600 hover:text-blue-800 font-medium flex items-center gap-1">
                                <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 3a1 1 0 011 1v5h5a1 1 0 110 2h-5v5a1 1 0 11-2 0v-5H4a1 1 0 110-2h5V4a1 1 0 011-1z" clip-rule="evenodd" />
                                </svg>
                                Add Level
                            </button>
                        </div>

                        <template x-for="(threshold, index) in thresholds" :key="index">
                            <div class="flex items-center gap-2 mb-2 p-3 bg-gray-50 dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700">
                                <input type="text" :name="`thresholds[${index}][label]`" x-model="threshold.label"
                                    placeholder="Label (e.g. Normal)" required
                                    class="flex-1 rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white text-sm px-3 py-2">
                                <select :name="`thresholds[${index}][operator]`" x-model="threshold.operator" required
                                    class="w-20 rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white text-sm px-2 py-2">
                                    <option value="<">&lt;</option>
                                    <option value="<=">&lt;=</option>
                                    <option value=">">&gt;</option>
                                    <option value=">=">&gt;=</option>
                                    <option value="==">==</option>
                                </select>
                                <input type="number" step="any" :name="`thresholds[${index}][value]`" x-model="threshold.value"
                                    placeholder="Value" required
                                    class="w-24 rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white text-sm px-3 py-2">
                                <input type="color" :name="`thresholds[${index}][color]`" x-model="threshold.color"
                                    class="w-10 h-9 rounded-lg border-gray-300 dark:border-gray-600 cursor-pointer">
                                <button type="button" @click="removeThreshold(index)" x-show="thresholds.length > 1"
                                    class="text-red-500 hover:text-red-700 p-1">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </button>
                            </div>
                        </template>
                        <p class="text-[10px] text-gray-500 dark:text-gray-400 mt-1">
                            Define threshold levels from lowest to highest. Example: Normal (&lt; 100), High (&gt;= 100), High-High (&gt;= 150)
                        </p>
                    </div>

                    <div class="flex justify-end space-x-3 pt-4">
                        <button type="button" @click="createModal = false"
                            class="px-4 py-2 text-xs font-medium text-gray-700 bg-gray-100 rounded-xl hover:bg-gray-200 transition-all duration-200">
                            Cancel
                        </button>
                        <button type="submit"
                            class="px-4 py-2 text-xs font-medium text-white bg-gradient-to-r from-blue-500 to-purple-600 rounded-xl hover:from-blue-600 hover:to-purple-700 shadow-lg transition-all duration-200">
                            Create Rule
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Delete Modal --}}
        <div x-show="deleteModal" x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 modal-backdrop">

            <div @click.outside="deleteModal = false"
                class="bg-white dark:bg-gray-800 rounded-xl shadow-lg p-6 w-full max-w-md mx-4">
                <h2 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Confirm Deletion</h2>
                <p class="text-gray-600 dark:text-gray-300">Are you sure you want to delete this alarm rule?</p>

                <div class="mt-6 flex justify-end gap-2">
                    <button @click="deleteModal = false"
                        class="px-4 py-2 text-gray-700 dark:text-white hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg">
                        Cancel
                    </button>
                    <form method="POST" :action="`/alarm-rules/${ruleId}`">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700">
                            Delete
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
        <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
        <script>
            function alarmRulesPage() {
                return {
                    createModal: {{ session('show_create_modal') ? 'true' : 'false' }},
                    deleteModal: false,
                    ruleId: null,
                    thresholds: [
                        { label: 'Normal', operator: '<', value: '', color: '#22c55e' },
                        { label: 'High', operator: '>=', value: '', color: '#eab308' },
                        { label: 'High-High', operator: '>=', value: '', color: '#ef4444' },
                    ],
                    addThreshold() {
                        this.thresholds.push({ label: '', operator: '>=', value: '', color: '#ef4444' });
                    },
                    removeThreshold(index) {
                        this.thresholds.splice(index, 1);
                    }
                };
            }

            $(document).ready(function() {
                $('#alarmRulesTable').DataTable({
                    processing: true,
                    pageLength: 10,
                    lengthMenu: [[10, 25, 50, -1], [10, 25, 50, "All"]],
                    columnDefs: [
                        { targets: [0, 6], orderable: false, searchable: false },
                    ],
                });
            });
        </script>
    @endpush
</x-app-layout>
