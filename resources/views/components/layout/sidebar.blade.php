<aside :class="sidebarToggle ? 'translate-x-0 lg:w-[90px] hover:lg:w-[250px]' : '-translate-x-full'"
    class="group/sidebar fixed left-0 top-0 z-9999 flex h-screen w-[250px] flex-col overflow-y-hidden border-r border-gray-200 bg-white px-5 transition-all duration-300 ease-in-out dark:border-gray-800 dark:bg-black lg:static lg:translate-x-0">
    <!-- SIDEBAR HEADER -->
    <div :class="sidebarToggle ? 'justify-center group-hover/sidebar:lg:justify-between' : 'justify-between'"
        class="flex items-center gap-2 pb-7 pt-8 transition-all duration-300">
        <a href="{{ route('dashboard.index') }}">
            <span class="logo" :class="sidebarToggle ? 'hidden group-hover/sidebar:lg:block' : ''">
                <div class="flex justify-center items-center gap-2">
                    <div>
                        <img class="dark:hidden w-12" src={{ asset('assets/images/logo_polsri.png') }}       alt="Logo" />
                        <img class="hidden dark:block w-12" src={{ asset('assets/images/logo_polsri.png') }}
                            alt="Logo" />
                    </div>

                     <div>
                        <img class="dark:hidden w-15" src={{ asset('assets/images/logo_elektro.png') }}       alt="Logo" />
                        <img class="hidden dark:block w-15" src={{ asset('assets/images/logo_elektro.png') }}
                            alt="Logo" />
                    </div>
                </div>
            </span>

            <img class="logo-icon w-15" :class="sidebarToggle ? 'lg:block group-hover/sidebar:lg:hidden' : 'hidden'"
                src={{ asset('assets/images/logo_polsri.png') }} alt="Logo" />
        </a>
    </div>
    <!-- SIDEBAR HEADER -->

    <div class="no-scrollbar flex flex-col overflow-y-auto duration-300 ease-linear">
        <!-- Sidebar Menu -->
        <nav x-data="{ selected: '{{
            request()->routeIs(['trending.*', 'logs.*']) ? 'Monitoring' : (
            request()->routeIs(['areas.*', 'nodes.*', 'devices.*']) ? 'Infrastructure' : (
            request()->routeIs(['alarm-rules.*', 'alarm-logs.*']) ? 'Alarms' : (
            request()->routeIs(['users.*', 'roles.*', 'connection-logs.*', 'mqtt-brokers.*', 'activity-logs.*']) ? 'System' : ''
            )))
        }}' }">
            <!-- Menu Group -->
            <div>
                <h3 class="mb-4 text-xs uppercase leading-[20px] text-gray-400">
                    <span class="menu-group-title" :class="sidebarToggle ? 'lg:hidden group-hover/sidebar:lg:block' : ''">
                        MENU
                    </span>

                    <svg :class="sidebarToggle ? 'lg:block group-hover/sidebar:lg:hidden hidden' : 'hidden'"
                        class="mx-auto fill-current" width="24" height="24" viewBox="0 0 24 24"
                        fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path fill-rule="evenodd" clip-rule="evenodd"
                            d="M5.99915 10.2451C6.96564 10.2451 7.74915 11.0286 7.74915 11.9951V12.0051C7.74915 12.9716 6.96564 13.7551 5.99915 13.7551C5.03265 13.7551 4.24915 12.9716 4.24915 12.0051V11.9951C4.24915 11.0286 5.03265 10.2451 5.99915 10.2451ZM17.9991 10.2451C18.9656 10.2451 19.7491 11.0286 19.7491 11.9951V12.0051C19.7491 12.9716 18.9656 13.7551 17.9991 13.7551C17.0326 13.7551 16.2491 12.9716 16.2491 12.0051V11.9951C16.2491 11.0286 17.0326 10.2451 17.9991 10.2451ZM13.7491 11.9951C13.7491 11.0286 12.9656 10.2451 11.9991 10.2451C11.0326 10.2451 10.2491 11.0286 10.2491 11.9951V12.0051C10.2491 12.9716 11.0326 13.7551 11.9991 13.7551C12.9656 13.7551 13.7491 12.9716 13.7491 12.0051V11.9951Z"
                            fill="" />
                    </svg>
                </h3>

                <ul class="mb-6 flex flex-col gap-1.5">
                    <!-- ══════ Dashboard (Stand-alone) ══════ -->
                    @can('view-dashboard')
                    <li>
                        <a href="{{ route('dashboard.index') }}"
                            class="menu-item group {{ request()->routeIs('dashboard.index') ? 'menu-item-active' : 'menu-item-inactive' }}">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 640" width="24" height="24"
                                fill="currentColor">
                                <path
                                    d="M64 320C64 178.6 178.6 64 320 64C461.4 64 576 178.6 576 320C576 461.4 461.4 576 320 576C178.6 576 64 461.4 64 320zM384 416C384 389.1 367.5 366.1 344 356.7L344 184C344 170.7 333.3 160 320 160C306.7 160 296 170.7 296 184L296 356.7C272.5 366.2 256 389.2 256 416C256 451.3 284.7 480 320 480C355.3 480 384 451.3 384 416zM208 240C225.7 240 240 225.7 240 208C240 190.3 225.7 176 208 176C190.3 176 176 190.3 176 208C176 225.7 190.3 240 208 240zM192 320C192 302.3 177.7 288 160 288C142.3 288 128 302.3 128 320C128 337.7 142.3 352 160 352C177.7 352 192 337.7 192 320zM480 352C497.7 352 512 337.7 512 320C512 302.3 497.7 288 480 288C462.3 288 448 302.3 448 320C448 337.7 462.3 352 480 352zM464 208C464 190.3 449.7 176 432 176C414.3 176 400 190.3 400 208C400 225.7 414.3 240 432 240C449.7 240 464 225.7 464 208z" />
                            </svg>
                            <span class="menu-item-text" :class="sidebarToggle ? 'lg:hidden group-hover/sidebar:lg:inline' : 'inline'">
                                Dashboard
                            </span>
                        </a>
                    </li>
                    @endcan
                    <!-- Data Petani -->
<li>
    <a href="{{ route('farmer.index') }}"
       class="menu-item group {{ request()->routeIs('farmer.*') ? 'menu-item-active' : 'menu-item-inactive' }}">

        <svg xmlns="http://www.w3.org/2000/svg"
             viewBox="0 0 24 24"
             width="24"
             height="24"
             fill="none"
             stroke="currentColor"
             stroke-width="2"
             stroke-linecap="round"
             stroke-linejoin="round">
            <path d="M12 22V10"/>
            <path d="M12 10C12 6 15 3 19 3C19 7 16 10 12 10Z"/>
            <path d="M12 14C12 10 9 7 5 7C5 11 8 14 12 14Z"/>
            <path d="M5 22h14"/>
        </svg>

        <span class="menu-item-text"
              :class="sidebarToggle ? 'lg:hidden group-hover/sidebar:lg:inline' : 'inline'">
            Data Petani
        </span>
    </a>
</li>

                    <!-- ══════ Group: Engineering Knowledge ══════ -->
                    <li>
                        <a href="#" @click.prevent="selected = selected === 'EngineeringKnowledge' ? '' : 'EngineeringKnowledge'"
                            class="menu-item group {{ request()->routeIs(['engineering-knowledge.*', 'engineering-cases.*', 'adaptive-recommendation.*']) ? 'menu-item-active' : 'menu-item-inactive' }}">
                            <svg xmlns="http://www.w3.org/2000/svg"
                                 viewBox="0 0 24 24"
                                 width="24"
                                 height="24"
                                 fill="none"
                                 stroke="currentColor"
                                 stroke-width="2"
                                 stroke-linecap="round"
                                 stroke-linejoin="round">
                                <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/>
                                <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>
                                <path d="M8 7h8"/>
                                <path d="M8 11h8"/>
                            </svg>
                            <span class="menu-item-text" :class="sidebarToggle ? 'lg:hidden group-hover/sidebar:lg:inline' : 'inline'">
                                Engineering Knowledge
                            </span>
                            <svg :class="[selected === 'EngineeringKnowledge' ? 'rotate-180' : '', sidebarToggle ? 'lg:hidden group-hover/sidebar:lg:block' : 'block']"
                                class="ml-auto h-5 w-5 shrink-0 transition-transform duration-200"
                                xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                            </svg>
                        </a>
                        <ul x-show="selected === 'EngineeringKnowledge'" x-collapse
                            class="mt-1 ml-3 space-y-0.5 border-l-2 border-gray-200 pl-4 dark:border-gray-700"
                            :class="sidebarToggle ? 'lg:hidden group-hover/sidebar:lg:block' : 'block'">
                            <li>
                                <a href="{{ route('engineering-knowledge.index') }}"
                                    class="flex items-center gap-3 rounded-md px-3 py-2 text-sm transition-all duration-150
                                        {{ request()->routeIs('engineering-knowledge.*')
                                            ? 'text-primary-500 font-semibold bg-primary-50 dark:bg-primary-500/10 dark:text-primary-400'
                                            : 'text-gray-600 dark:text-gray-400 hover:text-primary-500 hover:bg-gray-50 dark:hover:bg-white/5 dark:hover:text-primary-400' }}">
                                    <span class="w-1.5 h-1.5 rounded-full shrink-0 {{ request()->routeIs('engineering-knowledge.*') ? 'bg-primary-500 dark:bg-primary-400' : 'bg-gray-300 dark:bg-gray-600' }}"></span>
                                    Reasoning
                                </a>
                            </li>
                        </ul>
                    </li>
                    <!-- ══════ Engineering Memory (Stand-alone) ══════ -->
                    <li>
                        <a href="{{ route('engineering-memory.index') }}"
                            class="menu-item group {{ request()->routeIs('engineering-memory.*') ? 'menu-item-active' : 'menu-item-inactive' }}">
                            <svg xmlns="http://www.w3.org/2000/svg"
                                 viewBox="0 0 24 24"
                                 width="24"
                                 height="24"
                                 fill="none"
                                 stroke="currentColor"
                                 stroke-width="2"
                                 stroke-linecap="round"
                                 stroke-linejoin="round">
                                <ellipse cx="12" cy="5" rx="9" ry="3"/>
                                <path d="M3 5v14c0 1.66 4.03 3 9 3s9-1.34 9-3V5"/>
                                <path d="M3 12c0 1.66 4.03 3 9 3s9-1.34 9-3"/>
                            </svg>
                            <span class="menu-item-text"
                                :class="sidebarToggle ? 'lg:hidden group-hover/sidebar:lg:inline' : 'inline'">
                                Engineering Memory
                            </span>
                        </a>
                    </li>
                    <!-- Rekomendasi Pemupukan -->
                    <li>
                        <a href="{{ route('rekomendasi-pemupukan.index') }}"
                            class="menu-item group {{ request()->routeIs('rekomendasi-pemupukan.*') ? 'menu-item-active' : 'menu-item-inactive' }}">

                            <svg xmlns="http://www.w3.org/2000/svg"
                                viewBox="0 0 24 24"
                                width="24"
                                height="24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                stroke-linecap="round"
                                stroke-linejoin="round">
                                <path d="M12 22V12"/>
                                <path d="M12 12C5 12 3 8 3 3C8 3 12 6 12 12Z"/>
                                <path d="M12 16C19 16 21 12 21 7C16 7 12 10 12 16Z"/>
                                <path d="M5 22h14"/>
                            </svg>

                            <span class="menu-item-text"
                                :class="sidebarToggle ? 'lg:hidden group-hover/sidebar:lg:inline' : 'inline'">
                                {{ __('fertilizer.title', [], session('fertilizer_lang', 'id')) }} (Fuzzy Mamdani)
                            </span>
                        </a>
                    </li>

                    <!-- Machine Learning - Random Forest & SVM -->
                    @can('view-sensors')
                    <li>
                        <a href="{{ route('machine-learning.index') }}"
                            class="menu-item group {{ request()->routeIs('machine-learning.*') ? 'menu-item-active' : 'menu-item-inactive' }}">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="24" height="24"
                                fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="3" width="6" height="6" rx="1"/>
                                <rect x="15" y="3" width="6" height="6" rx="1"/>
                                <rect x="9" y="15" width="6" height="6" rx="1"/>
                                <path d="M6 9v3h12V9M12 12v3"/>
                            </svg>
                            <span class="menu-item-text" :class="sidebarToggle ? 'lg:hidden group-hover/sidebar:lg:inline' : 'inline'">
                                Machine Learning (RF &amp; SVM)
                            </span>
                        </a>
                    </li>
                    @endcan

                    <!-- ══════ Group: Monitoring ══════ -->
                    @canany(['view-trending', 'view-logs'])
                    <li>
                        <a href="#" @click.prevent="selected = selected === 'Monitoring' ? '' : 'Monitoring'"
                            class="menu-item group {{ request()->routeIs(['trending.*', 'logs.*']) ? 'menu-item-active' : 'menu-item-inactive' }}">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="24" height="24" fill="currentColor">
                                <path d="M11 7h2v10h-2zm4-3h2v14h-2zm-8 6h2v8H7z"/>
                            </svg>
                            <span class="menu-item-text" :class="sidebarToggle ? 'lg:hidden group-hover/sidebar:lg:inline' : 'inline'">
                                Monitoring
                            </span>
                            <svg :class="[selected === 'Monitoring' ? 'rotate-180' : '', sidebarToggle ? 'lg:hidden group-hover/sidebar:lg:block' : 'block']"
                                class="ml-auto h-5 w-5 shrink-0 transition-transform duration-200"
                                xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                            </svg>
                        </a>
                        <ul x-show="selected === 'Monitoring'" x-collapse
                            class="mt-1 ml-3 space-y-0.5 border-l-2 border-gray-200 pl-4 dark:border-gray-700"
                            :class="sidebarToggle ? 'lg:hidden group-hover/sidebar:lg:block' : 'block'">
                            @can('view-trending')
                            <li>
                                <a href="{{ route('trending.index') }}"
                                    class="flex items-center gap-3 rounded-md px-3 py-2 text-sm transition-all duration-150
                                        {{ request()->routeIs('trending.index')
                                            ? 'text-primary-500 font-semibold bg-primary-50 dark:bg-primary-500/10 dark:text-primary-400'
                                            : 'text-gray-600 dark:text-gray-400 hover:text-primary-500 hover:bg-gray-50 dark:hover:bg-white/5 dark:hover:text-primary-400' }}">
                                    <span class="w-1.5 h-1.5 rounded-full shrink-0 {{ request()->routeIs('trending.index') ? 'bg-primary-500 dark:bg-primary-400' : 'bg-gray-300 dark:bg-gray-600' }}"></span>
                                    Trending
                                </a>
                            </li>
                            @endcan
                            @can('view-logs')
                            <li>
                                <a href="{{ route('logs.index') }}"
                                    class="flex items-center gap-3 rounded-md px-3 py-2 text-sm transition-all duration-150
                                        {{ request()->routeIs('logs.index')
                                            ? 'text-primary-500 font-semibold bg-primary-50 dark:bg-primary-500/10 dark:text-primary-400'
                                            : 'text-gray-600 dark:text-gray-400 hover:text-primary-500 hover:bg-gray-50 dark:hover:bg-white/5 dark:hover:text-primary-400' }}">
                                    <span class="w-1.5 h-1.5 rounded-full shrink-0 {{ request()->routeIs('logs.index') ? 'bg-primary-500 dark:bg-primary-400' : 'bg-gray-300 dark:bg-gray-600' }}"></span>
                                    Sensor Logs
                                </a>
                            </li>
                            @endcan
                        </ul>
                    </li>
                    @endcanany

                    <!-- ══════ Group: Infrastructure ══════ -->
                    @canany(['view-areas', 'view-sensors', 'view-parameters'])
                    <li>
                        <a href="#" @click.prevent="selected = selected === 'Infrastructure' ? '' : 'Infrastructure'"
                            class="menu-item group {{ request()->routeIs(['areas.*', 'nodes.*', 'devices.*']) ? 'menu-item-active' : 'menu-item-inactive' }}">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="24" height="24" fill="currentColor">
                                <path d="M12 2L4.5 20.29l.71.71L12 18l6.79 3 .71-.71L12 2z"/>
                            </svg>
                            <span class="menu-item-text" :class="sidebarToggle ? 'lg:hidden group-hover/sidebar:lg:inline' : 'inline'">
                                Sensors & Infra
                            </span>
                            <svg :class="[selected === 'Infrastructure' ? 'rotate-180' : '', sidebarToggle ? 'lg:hidden group-hover/sidebar:lg:block' : 'block']"
                                class="ml-auto h-5 w-5 shrink-0 transition-transform duration-200"
                                xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                            </svg>
                        </a>
                        <ul x-show="selected === 'Infrastructure'" x-collapse
                            class="mt-1 ml-3 space-y-0.5 border-l-2 border-gray-200 pl-4 dark:border-gray-700"
                            :class="sidebarToggle ? 'lg:hidden group-hover/sidebar:lg:block' : 'block'">
                            @can('view-areas')
                            <li>
                                <a href="{{ route('areas.index') }}"
                                    class="flex items-center gap-3 rounded-md px-3 py-2 text-sm transition-all duration-150
                                        {{ request()->routeIs('areas.*')
                                            ? 'text-primary-500 font-semibold bg-primary-50 dark:bg-primary-500/10 dark:text-primary-400'
                                            : 'text-gray-600 dark:text-gray-400 hover:text-primary-500 hover:bg-gray-50 dark:hover:bg-white/5 dark:hover:text-primary-400' }}">
                                    <span class="w-1.5 h-1.5 rounded-full shrink-0 {{ request()->routeIs('areas.*') ? 'bg-primary-500 dark:bg-primary-400' : 'bg-gray-300 dark:bg-gray-600' }}"></span>
                                    Areas
                                </a>
                            </li>
                            @endcan
                            @can('view-sensors')
                            <li>
                                <a href="{{ route('nodes.index') }}"
                                    class="flex items-center gap-3 rounded-md px-3 py-2 text-sm transition-all duration-150
                                        {{ request()->routeIs('nodes.*')
                                            ? 'text-primary-500 font-semibold bg-primary-50 dark:bg-primary-500/10 dark:text-primary-400'
                                            : 'text-gray-600 dark:text-gray-400 hover:text-primary-500 hover:bg-gray-50 dark:hover:bg-white/5 dark:hover:text-primary-400' }}">
                                    <span class="w-1.5 h-1.5 rounded-full shrink-0 {{ request()->routeIs('nodes.*') ? 'bg-primary-500 dark:bg-primary-400' : 'bg-gray-300 dark:bg-gray-600' }}"></span>
                                    Sensors
                                </a>
                            </li>
                            @endcan
                            @can('view-parameters')
                            <li>
                                <a href="{{ route('devices.index') }}"
                                    class="flex items-center gap-3 rounded-md px-3 py-2 text-sm transition-all duration-150
                                        {{ request()->routeIs('devices.*')
                                            ? 'text-primary-500 font-semibold bg-primary-50 dark:bg-primary-500/10 dark:text-primary-400'
                                            : 'text-gray-600 dark:text-gray-400 hover:text-primary-500 hover:bg-gray-50 dark:hover:bg-white/5 dark:hover:text-primary-400' }}">
                                    <span class="w-1.5 h-1.5 rounded-full shrink-0 {{ request()->routeIs('devices.*') ? 'bg-primary-500 dark:bg-primary-400' : 'bg-gray-300 dark:bg-gray-600' }}"></span>
                                    Parameters
                                </a>
                            </li>
                            @endcan
                        </ul>
                    </li>
                    @endcanany

                    <!-- ══════ Group: Alarms ══════ -->
                    @canany(['view-alarm-rules', 'view-alarm-logs'])
                    <li>
                        <a href="#" @click.prevent="selected = selected === 'Alarms' ? '' : 'Alarms'"
                            class="menu-item group {{ request()->routeIs(['alarm-rules.*', 'alarm-logs.*']) ? 'menu-item-active' : 'menu-item-inactive' }}">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="24" height="24" fill="currentColor">
                                <path d="M12 2a7 7 0 00-7 7v4.5l-2 3.5v1h18v-1l-2-3.5V9a7 7 0 00-7-7zm0 18a2 2 0 01-2-2h4a2 2 0 01-2 2z"/>
                            </svg>
                            <span class="menu-item-text" :class="sidebarToggle ? 'lg:hidden group-hover/sidebar:lg:inline' : 'inline'">
                                Alarms
                            </span>
                            <svg :class="[selected === 'Alarms' ? 'rotate-180' : '', sidebarToggle ? 'lg:hidden group-hover/sidebar:lg:block' : 'block']"
                                class="ml-auto h-5 w-5 shrink-0 transition-transform duration-200"
                                xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                            </svg>
                        </a>
                        <ul x-show="selected === 'Alarms'" x-collapse
                            class="mt-1 ml-3 space-y-0.5 border-l-2 border-gray-200 pl-4 dark:border-gray-700"
                            :class="sidebarToggle ? 'lg:hidden group-hover/sidebar:lg:block' : 'block'">
                            @can('view-alarm-rules')
                            <li>
                                <a href="{{ route('alarm-rules.index') }}"
                                    class="flex items-center gap-3 rounded-md px-3 py-2 text-sm transition-all duration-150
                                        {{ request()->routeIs('alarm-rules.*')
                                            ? 'text-primary-500 font-semibold bg-primary-50 dark:bg-primary-500/10 dark:text-primary-400'
                                            : 'text-gray-600 dark:text-gray-400 hover:text-primary-500 hover:bg-gray-50 dark:hover:bg-white/5 dark:hover:text-primary-400' }}">
                                    <span class="w-1.5 h-1.5 rounded-full shrink-0 {{ request()->routeIs('alarm-rules.*') ? 'bg-primary-500 dark:bg-primary-400' : 'bg-gray-300 dark:bg-gray-600' }}"></span>
                                    Rules Config
                                </a>
                            </li>
                            @endcan
                            @can('view-alarm-logs')
                            <li>
                                <a href="{{ route('alarm-logs.index') }}"
                                    class="flex items-center gap-3 rounded-md px-3 py-2 text-sm transition-all duration-150
                                        {{ request()->routeIs('alarm-logs.*')
                                            ? 'text-primary-500 font-semibold bg-primary-50 dark:bg-primary-500/10 dark:text-primary-400'
                                            : 'text-gray-600 dark:text-gray-400 hover:text-primary-500 hover:bg-gray-50 dark:hover:bg-white/5 dark:hover:text-primary-400' }}">
                                    <span class="w-1.5 h-1.5 rounded-full shrink-0 {{ request()->routeIs('alarm-logs.*') ? 'bg-primary-500 dark:bg-primary-400' : 'bg-gray-300 dark:bg-gray-600' }}"></span>
                                    Alarm History
                                </a>
                            </li>
                            @endcan
                        </ul>
                    </li>
                    @endcanany

                    <!-- ══════ Group: System ══════ -->
                    @canany(['manage-users', 'manage-roles', 'view-connection-logs', 'view-mqtt-brokers', 'view activity logs'])
                    <li>
                        <a href="#" @click.prevent="selected = selected === 'System' ? '' : 'System'"
                            class="menu-item group {{ request()->routeIs(['users.*', 'roles.*', 'connection-logs.*', 'mqtt-brokers.*', 'activity-logs.*']) ? 'menu-item-active' : 'menu-item-inactive' }}">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="24" height="24" fill="currentColor">
                                <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 3c1.66 0 3 1.34 3 3s-1.34 3-3 3-3-1.34-3-3 1.34-3 3-3zm0 14.2c-2.5 0-4.71-1.28-6-3.22.03-1.99 4-3.08 6-3.08 1.99 0 5.97 1.09 6 3.08-1.29 1.94-3.5 3.22-6 3.22z"/>
                            </svg>
                            <span class="menu-item-text" :class="sidebarToggle ? 'lg:hidden group-hover/sidebar:lg:inline' : 'inline'">
                                System
                            </span>
                            <svg :class="[selected === 'System' ? 'rotate-180' : '', sidebarToggle ? 'lg:hidden group-hover/sidebar:lg:block' : 'block']"
                                class="ml-auto h-5 w-5 shrink-0 transition-transform duration-200"
                                xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                            </svg>
                        </a>
                        <ul x-show="selected === 'System'" x-collapse
                            class="mt-1 ml-3 space-y-0.5 border-l-2 border-gray-200 pl-4 dark:border-gray-700"
                            :class="sidebarToggle ? 'lg:hidden group-hover/sidebar:lg:block' : 'block'">
                            @can('manage-users')
                            <li>
                                <a href="{{ route('users.index') }}"
                                    class="flex items-center gap-3 rounded-md px-3 py-2 text-sm transition-all duration-150
                                        {{ request()->routeIs('users.*')
                                            ? 'text-primary-500 font-semibold bg-primary-50 dark:bg-primary-500/10 dark:text-primary-400'
                                            : 'text-gray-600 dark:text-gray-400 hover:text-primary-500 hover:bg-gray-50 dark:hover:bg-white/5 dark:hover:text-primary-400' }}">
                                    <span class="w-1.5 h-1.5 rounded-full shrink-0 {{ request()->routeIs('users.*') ? 'bg-primary-500 dark:bg-primary-400' : 'bg-gray-300 dark:bg-gray-600' }}"></span>
                                    User Management
                                </a>
                            </li>
                            @endcan
                            @can('manage-roles')
                            <li>
                                <a href="{{ route('roles.index') }}"
                                    class="flex items-center gap-3 rounded-md px-3 py-2 text-sm transition-all duration-150
                                        {{ request()->routeIs('roles.*')
                                            ? 'text-primary-500 font-semibold bg-primary-50 dark:bg-primary-500/10 dark:text-primary-400'
                                            : 'text-gray-600 dark:text-gray-400 hover:text-primary-500 hover:bg-gray-50 dark:hover:bg-white/5 dark:hover:text-primary-400' }}">
                                    <span class="w-1.5 h-1.5 rounded-full shrink-0 {{ request()->routeIs('roles.*') ? 'bg-primary-500 dark:bg-primary-400' : 'bg-gray-300 dark:bg-gray-600' }}"></span>
                                    Role Management
                                </a>
                            </li>
                            @endcan
                            @can('view activity logs')
                            <li>
                                <a href="{{ route('activity-logs.index') }}"
                                    class="flex items-center gap-3 rounded-md px-3 py-2 text-sm transition-all duration-150
                                        {{ request()->routeIs('activity-logs.*')
                                            ? 'text-primary-500 font-semibold bg-primary-50 dark:bg-primary-500/10 dark:text-primary-400'
                                            : 'text-gray-600 dark:text-gray-400 hover:text-primary-500 hover:bg-gray-50 dark:hover:bg-white/5 dark:hover:text-primary-400' }}">
                                    <span class="w-1.5 h-1.5 rounded-full shrink-0 {{ request()->routeIs('activity-logs.*') ? 'bg-primary-500 dark:bg-primary-400' : 'bg-gray-300 dark:bg-gray-600' }}"></span>
                                    User Activity Logs
                                </a>
                            </li>
                            @endcan
                            @can('view-mqtt-brokers')
                            <li>
                                <a href="{{ route('mqtt-brokers.index') }}"
                                    class="flex items-center gap-3 rounded-md px-3 py-2 text-sm transition-all duration-150
                                        {{ request()->routeIs('mqtt-brokers.*')
                                            ? 'text-primary-500 font-semibold bg-primary-50 dark:bg-primary-500/10 dark:text-primary-400'
                                            : 'text-gray-600 dark:text-gray-400 hover:text-primary-500 hover:bg-gray-50 dark:hover:bg-white/5 dark:hover:text-primary-400' }}">
                                    <span class="w-1.5 h-1.5 rounded-full shrink-0 {{ request()->routeIs('mqtt-brokers.*') ? 'bg-primary-500 dark:bg-primary-400' : 'bg-gray-300 dark:bg-gray-600' }}"></span>
                                    MQTT Brokers
                                </a>
                            </li>
                            @endcan
                            @can('view-connection-logs')
                            <li>
                                <a href="{{ route('connection-logs.index') }}"
                                    class="flex items-center gap-3 rounded-md px-3 py-2 text-sm transition-all duration-150
                                        {{ request()->routeIs('connection-logs.*')
                                            ? 'text-primary-500 font-semibold bg-primary-50 dark:bg-primary-500/10 dark:text-primary-400'
                                            : 'text-gray-600 dark:text-gray-400 hover:text-primary-500 hover:bg-gray-50 dark:hover:bg-white/5 dark:hover:text-primary-400' }}">
                                    <span class="w-1.5 h-1.5 rounded-full shrink-0 {{ request()->routeIs('connection-logs.*') ? 'bg-primary-500 dark:bg-primary-400' : 'bg-gray-300 dark:bg-gray-600' }}"></span>
                                    Connection Logs
                                </a>
                            </li>
                            @endcan
                        </ul>
                    </li>
                    @endcanany
                </ul>
            </div>
        </nav>
        <!-- Sidebar Menu -->

    </div>

    <div class="mt-auto border-t border-gray-200 py-4 text-center text-xs text-gray-400 dark:border-gray-800 dark:text-gray-500"
        :class="sidebarToggle ? 'lg:hidden group-hover/sidebar:lg:block' : 'block'">
        <p class="mb-2">Powered by</p>
        <a href="https://kamikocs.com/" target="_blank" rel="noopener noreferrer" class="inline-block">
            <img src="{{ asset('assets/images/logo-grootech-long.png') }}" alt="Grootech" class="mx-auto h-7 w-auto">
        </a>
    </div>
</aside>
