<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport"
        content="width=device-width, user-scalable=no, initial-scale=1.0, maximum-scale=1.0, minimum-scale=1.0" />
    <meta http-equiv="X-UA-Compatible" content="ie=edge" />
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <link rel="icon" type="image/png" href="{{ asset('assets/images/logo-grootech.png') }}" />

    <title>{{ config('app.name', 'Laravel') }}</title>

    @stack('styles')
    <script src="https://cdn.socket.io/4.7.4/socket.io.min.js"></script>
    <style>
        /* Global Alarm Toast Styles */
        .alarm-toast-container {
            position: fixed;
            top: 16px;
            right: 16px;
            left: 16px;
            margin-left: auto;
            z-index: 99999;
            display: flex;
            flex-direction: column;
            gap: 12px;
            width: auto;
            max-width: 380px;
            pointer-events: none;
        }

        .alarm-toast {
            position: relative;
            overflow: hidden;
            display: flex;
            align-items: flex-start;
            gap: 14px;
            padding: 16px 20px;
            border-radius: 16px;
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.4);
            box-shadow: 0 10px 40px -10px rgba(0, 0, 0, 0.15), 0 1px 3px rgba(0, 0, 0, 0.05);
            animation: toastSlideIn 0.5s cubic-bezier(0.2, 0.8, 0.2, 1);
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.2, 0.8, 0.2, 1);
            pointer-events: auto;
        }

        .dark .alarm-toast {
            background: rgba(31, 41, 55, 0.85);
            border: 1px solid rgba(255, 255, 255, 0.08);
            box-shadow: 0 10px 40px -10px rgba(0, 0, 0, 0.5);
        }

        .alarm-toast:hover {
            transform: translateY(-2px) scale(1.02);
            box-shadow: 0 15px 45px -10px rgba(0, 0, 0, 0.2);
        }

        .alarm-toast.dismissing {
            opacity: 0;
            transform: translateX(120%) scale(0.9);
        }

        .toast-color-bar {
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 6px;
        }

        .alarm-toast-icon {
            font-size: 24px;
            line-height: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 44px;
            height: 44px;
            border-radius: 50%;
            background: rgba(0, 0, 0, 0.04);
        }

        .dark .alarm-toast-icon {
            background: rgba(255, 255, 255, 0.05);
        }

        .alarm-toast-body {
            flex: 1;
            min-width: 0;
            padding-top: 2px;
        }

        .alarm-toast-title {
            font-size: 14px;
            font-weight: 800;
            margin-bottom: 4px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .alarm-toast-message {
            font-size: 13px;
            line-height: 1.5;
        }

        .alarm-toast-time {
            font-size: 11px;
            font-weight: 500;
            margin-top: 6px;
        }

        .toast-progress-bar {
            position: absolute;
            bottom: 0;
            left: 0;
            height: 4px;
            background: rgba(0, 0, 0, 0.1);
            width: 100%;
            transform-origin: left;
            animation: toastProgress 10s linear forwards;
        }

        .dark .toast-progress-bar {
            background: rgba(255, 255, 255, 0.15);
        }

        @keyframes toastProgress {
            from {
                transform: scaleX(1);
            }

            to {
                transform: scaleX(0);
            }
        }

        @keyframes toastSlideIn {
            from {
                opacity: 0;
                transform: translateX(100%) scale(0.95);
            }

            to {
                opacity: 1;
                transform: translateX(0) scale(1);
            }
        }
    </style>

    <!-- Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body x-data="{ page: 'ecommerce', 'loaded': true, 'darkMode': false, 'stickyMenu': false, 'sidebarToggle': false, 'scrollTop': false }" x-init="
    darkMode = JSON.parse(localStorage.getItem('darkMode'));
    sidebarToggle = JSON.parse(localStorage.getItem('sidebarToggle'));
    $watch('darkMode', value => localStorage.setItem('darkMode', JSON.stringify(value)));
    $watch('sidebarToggle', value => localStorage.setItem('sidebarToggle', JSON.stringify(value)))
" :class="{ 'dark bg-gray-900': darkMode === true }"
    class="antialiased">

    <x-preloader />

    <!-- ===== Page Wrapper Start ===== -->
    <div class="flex h-screen overflow-hidden">

        <!-- ===== Sidebar Start ===== -->
        <x-layout.sidebar />
        <!-- ===== Sidebar End ===== -->

        <!-- ===== Content Area Start ===== -->
        <div id="app-content-area" class="relative flex min-h-0 flex-col flex-1 overflow-x-hidden overflow-y-auto">

            <!-- Small Device Overlay Start -->
            <x-overlay />
            <!-- Small Device Overlay End -->

            <!-- ===== Header Start ===== -->
            <x-layout.header />
            <!-- ===== Header End ===== -->

            <div class="w-full p-4 md:p-6">
                {{ $slot }}
            </div>
        </div>
        <div id="page-modal-root" class="pointer-events-none fixed inset-0 z-[100000]"></div>
        <!-- ===== Content Area End ===== -->
    </div>
    <!-- ===== Page Wrapper End ===== -->

    @stack('scripts')

    <script>
        // Global Socket.IO Initialization
        const wsHost = window.location.hostname;
        const wsProtocol = window.location.protocol;
        let wsUrl = `{{ env('WEBSOCKET_SERVER_URL', '') }}` || `${wsProtocol}//${wsHost}:3002`;
        
        // Auto-replace localhost if accessing via network IP
        if (wsUrl.includes('localhost') && wsHost !== 'localhost') {
            wsUrl = wsUrl.replace('localhost', wsHost);
        }
        
        window.socket = io(wsUrl, {
            transports: ['websocket', 'polling'],
            reconnectionAttempts: Infinity,
            reconnectionDelay: 1000,
            reconnectionDelayMax: 5000,
            timeout: 20000,
            withCredentials: true,
        });

        window.socket.on('connect', () => console.log('Global Socket connected'));

        // Global Alarm Listener — only show toast for actual alarms (not safe/fallback)
        window.socket.on('alarm_triggered', function(data) {
            const isSafe = data.isFallback === true;
            if (!isSafe) {
                showAlarmToast(data);
            }
        });

        function showAlarmToast(data) {
            let container = document.querySelector('.alarm-toast-container');
            if (!container) {
                container = document.createElement('div');
                container.className = 'alarm-toast-container';
                document.body.appendChild(container);
            }

            const isSafe = data.isFallback === true;
            const icon = isSafe ? '✅' : '⚠️';
            const color = data.color || (isSafe ? '#22c55e' : '#ef4444');

            const toast = document.createElement('div');
            toast.className = 'alarm-toast';

            toast.innerHTML = `
                <div class="toast-color-bar" style="background-color: ${color}"></div>
                <div class="toast-progress-bar">
                    <div class="toast-progress" style="background-color: ${color}"></div>
                </div>
                <span class="alarm-toast-icon text-2xl">${icon}</span>
                <div class="alarm-toast-body">
                    <div class="alarm-toast-title" style="color: ${color}">
                        ${data.alarmLevel || 'Alarm Triggered'}
                    </div>
                    <div class="alarm-toast-message text-gray-700 dark:text-gray-300">
                        ${data.message ? data.message : `Sensor <span class="font-semibold text-gray-900 dark:text-white">${data.deviceName}</span> crossed threshold:<br/>
                            <span class="font-mono mt-1 inline-block bg-gray-100 dark:bg-gray-800 px-1.5 py-0.5 rounded text-sm">${data.displayDecimals != null ? parseFloat(data.value).toFixed(data.displayDecimals) : parseFloat(data.value)} ${data.unit}</span>`}
                    </div>
                    <div class="alarm-toast-time text-gray-400 dark:text-gray-500 flex items-center gap-1">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        ${new Date().toLocaleTimeString()}
                    </div>
                </div>
            `;

            toast.addEventListener('click', () => dismissToast(toast));
            container.prepend(toast);

            setTimeout(() => dismissToast(toast), 10000);

            const toasts = container.querySelectorAll('.alarm-toast');
            if (toasts.length > 5) {
                dismissToast(toasts[toasts.length - 1]);
            }
        }

        function dismissToast(toast) {
            if (!toast || toast.classList.contains('dismissing')) return;
            toast.classList.add('dismissing');
            setTimeout(() => toast.remove(), 300);
        }

        window.setModalPageScrollLock = function(isLocked) {
            const contentArea = document.getElementById('app-content-area');
            document.body.classList.toggle('overflow-hidden', Boolean(isLocked));

            if (!contentArea) return;

            contentArea.classList.toggle('overflow-y-hidden', Boolean(isLocked));
            contentArea.classList.toggle('overflow-y-auto', !Boolean(isLocked));
        };
    </script>
</body>

</html>
