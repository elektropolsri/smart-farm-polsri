<x-app-layout>

<div id="ek-reasoning-live">
    @include('pages.engineering-knowledge.partials.reasoning-content')
</div>

@push('scripts')
<script>
    (function () {
        const container = document.getElementById('ek-reasoning-live');
        if (!container) return;

        const refreshUrl = @json(route('engineering-knowledge.index', ['partial' => 1]));
        let lastHtml = container.innerHTML;
        let inFlight = false;
        let wsRefreshTimer = null;
        let wsBound = false;

        function getMonitoredDeviceIds() {
            const root = container.querySelector('[data-ek-device-ids]');
            if (!root) return [];
            try {
                const parsed = JSON.parse(root.getAttribute('data-ek-device-ids') || '[]');
                return Array.isArray(parsed) ? parsed.map(String) : [];
            } catch (e) {
                return [];
            }
        }

        async function refreshReasoning() {
            if (inFlight || document.visibilityState !== 'visible') {
                return;
            }

            inFlight = true;
            try {
                const response = await fetch(refreshUrl, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'text/html',
                    },
                    cache: 'no-store',
                });

                if (!response.ok) return;

                const html = await response.text();
                if (html && html.trim() !== '' && html !== lastHtml) {
                    container.innerHTML = html;
                    lastHtml = html;
                }
            } catch (e) {
                // Abaikan gangguan jaringan sementara agar polling berikutnya tetap berjalan
            } finally {
                inFlight = false;
            }
        }

        function bindWebSocket() {
            if (wsBound || !window.socket) {
                return;
            }
            wsBound = true;

            window.socket.on('sensor_data', function (data) {
                const deviceId = data && data.deviceId != null ? String(data.deviceId) : null;
                const monitoredIds = getMonitoredDeviceIds();
                if (deviceId && monitoredIds.length > 0 && !monitoredIds.includes(deviceId)) {
                    return;
                }

                clearTimeout(wsRefreshTimer);
                wsRefreshTimer = setTimeout(refreshReasoning, 500);
            });
        }

        bindWebSocket();
        window.addEventListener('load', bindWebSocket);
        setInterval(refreshReasoning, 10 * 1000);
    })();
</script>
@endpush

</x-app-layout>
