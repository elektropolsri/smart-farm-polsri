<x-app-layout>
    @push('styles')
        <style>
            .form-input:focus { box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1); }
        </style>
    @endpush

    <div x-data="{ pageName: `Edit Alarm Rule` }">
        <x-breadcrumb />
    </div>

    @error('error')
        <x-error-alert message="{{ $message }}" />
    @enderror

    <div x-data="editAlarmRule()" class="mt-6 max-w-2xl">
        <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden shadow-md">
            <form method="POST" action="{{ route('alarm-rules.update', $alarmRule->id) }}" class="p-6 space-y-5">
                @csrf
                @method('PUT')

                {{-- Sensor Info (Read-only) --}}
                <div>
                    <x-input-label :value="__('Sensor')" class="text-xs" />
                    <div class="mt-1 px-4 py-2.5 bg-gray-50 dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 text-sm text-gray-700 dark:text-gray-300">
                        <span class="font-semibold text-gray-900 dark:text-white">{{ $alarmRule->device->name }}</span>
                        <span class="text-gray-400 mx-1">•</span>
                        <span>{{ $alarmRule->device->node->name ?? 'No Node' }}</span>
                    </div>
                </div>

                {{-- Enabled Toggle --}}
                <div class="flex items-center gap-3">
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="hidden" name="is_enabled" value="0">
                        <input type="checkbox" name="is_enabled" value="1" x-model="isEnabled" class="sr-only peer">
                        <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-blue-300 dark:peer-focus:ring-blue-800 rounded-full peer dark:bg-gray-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-gray-600 peer-checked:bg-blue-600"></div>
                    </label>
                    <x-input-label :value="__('Alarm Enabled')" class="text-xs" />
                </div>

                {{-- Name & Cooldown --}}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="name" :value="__('Rule Name')" class="text-xs" />
                        <input type="text" id="name" name="name" value="{{ old('name', $alarmRule->name) }}" placeholder="e.g. River Level Alert"
                            class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800 dark:text-white text-sm px-3 py-2">
                    </div>
                    <div>
                        <x-input-label for="cooldown_seconds" :value="__('Cooldown (Seconds)')" required class="text-xs" />
                        <input type="number" id="cooldown_seconds" name="cooldown_seconds" min="0" value="{{ old('cooldown_seconds', $alarmRule->cooldown_seconds ?? 0) }}" required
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
                        class="mt-1 block w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800 dark:text-white shadow-sm focus:ring-blue-500 focus:border-blue-500 text-sm">{{ old('message_template', $alarmRule->message_template) }}</textarea>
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
                                placeholder="Label" required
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
                        Define threshold levels from lowest to highest. The system evaluates from the highest value downward.
                    </p>
                </div>

                <div class="flex items-center justify-between pt-4 border-t border-gray-200 dark:border-gray-700">
                    <a href="{{ route('alarm-rules.index') }}"
                        class="px-4 py-2 text-xs font-medium text-gray-700 bg-gray-100 rounded-xl hover:bg-gray-200 transition-all duration-200">
                        ← Back
                    </a>
                    <button type="submit"
                        class="px-6 py-2 text-xs font-medium text-white bg-gradient-to-r from-blue-500 to-purple-600 rounded-xl hover:from-blue-600 hover:to-purple-700 shadow-lg transition-all duration-200">
                        Update Rule
                    </button>
                </div>
            </form>
        </div>
    </div>

    @push('scripts')
        <script>
            function editAlarmRule() {
                return {
                    isEnabled: @json($alarmRule->is_enabled),
                    thresholds: @json($alarmRule->thresholds),
                    addThreshold() {
                        this.thresholds.push({ label: '', operator: '>=', value: '', color: '#ef4444' });
                    },
                    removeThreshold(index) {
                        this.thresholds.splice(index, 1);
                    }
                };
            }
        </script>
    @endpush
</x-app-layout>
