    <!-- Immediate Theme Preloader (Prevents Theme Flash) -->
<script>
    (function(){
        var color = localStorage.getItem('crm_theme_color') || 'maroon';
        if (color === 'red') color = 'maroon';
        var mode = localStorage.getItem('crm_theme_mode') || 'light';
        document.documentElement.setAttribute('data-theme-color', color);
        document.documentElement.setAttribute('data-theme-mode', mode);
        if (localStorage.getItem('crm_sidebar_collapsed') === '1') {
            document.documentElement.classList.add('sidebar-is-collapsed');
        }
    })();
</script>

<!-- Phone layout (loaded here so every CRM page gets it after its own styles) -->
<link rel="stylesheet" href="{{ asset('css/mobile.css') }}?v={{ filemtime(public_path('css/mobile.css')) }}">
<script src="{{ asset('js/mobile.js') }}?v={{ filemtime(public_path('js/mobile.js')) }}" defer></script>

<!-- EXACT LMS/CRM PORTAL DARK SIDEBAR (MATCHING USER SCREENSHOT) -->
<aside class="app-sidebar" id="appSidebar">
    <!-- 1. Top Brand Header -->
    <div class="sidebar-header">
        <a href="{{ route('dashboard') }}" class="brand-wrapper">
            <div class="brand-emblem">
                <img src="/images/vignan-shield-logo.png" alt="Vignan Emblem" class="brand-logo-img">
            </div>
            <span class="brand-title">CRM PORTAL</span>
        </a>

        <!-- Hamburger Icon (Matching Screenshot Right Corner) -->
        <button type="button" class="sidebar-toggle-btn" onclick="toggleSidebarMenu()" title="Toggle Sidebar">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <line x1="4" y1="6" x2="20" y2="6"/>
                <line x1="4" y1="12" x2="20" y2="12"/>
                <line x1="4" y1="18" x2="20" y2="18"/>
            </svg>
        </button>
    </div>

    <!-- 2. Active User Status Bar -->
    <div class="sidebar-user-strip">
        <div class="user-strip-info">
            <span class="user-status-dot"></span>
            <span class="user-strip-name" title="{{ $user->name ?? 'User' }}">{{ $user->name ?? 'User' }}</span>
        </div>
        <span class="user-strip-role-badge">
            {{ \App\Common\Services\RoleService::getRoleBadgeLabel($roleId ?? (auth()->user() ? auth()->user()->getActiveRoleId() : 2)) }}
        </span>
    </div>

    <!-- 3. Navigation Menu List -->
    <div class="sidebar-menu-container">
        @php
            $currentTab = $activeTab ?? request()->query('tab', '');
            $currentPath = trim(request()->path(), '/');

            // Dynamic menu tree computed via MenuService (matching CDOE architecture)
            $menuGroups = \Modules\Auth\Services\MenuService::getMenusForUser($user ?? auth()->user());
        @endphp

        <!-- DYNAMIC ROLE-BASED MENUS (Strictly from database master.menus & master.menu_access_roles) -->
        @foreach($menuGroups as $mainId => $group)
            @php
                $main = $group['main'];
                $hasSubmenus = !empty($group['submenus']);
                $isGroupOpen = false;
                if ($hasSubmenus) {
                    foreach ($group['submenus'] as $subItem) {
                        if (\Modules\Auth\Services\MenuService::isSubActive($subItem['menu']->controller_ref, $currentPath, $currentTab)) {
                            $isGroupOpen = true;
                            break;
                        }
                    }
                } else {
                    $isGroupOpen = ($currentPath === trim($main->controller_ref, '/'));
                }
                $mainUrl = \Modules\Auth\Services\MenuService::resolveMenuUrl($main->controller_ref);
            @endphp

            @if($hasSubmenus)
                <!-- ACCORDION MAIN MENU (mposition = 1 with submenus mposition = 2) -->
                <div class="accordion-group {{ $isGroupOpen ? 'open' : '' }}" id="group-{{ strtolower($main->menu_code) }}">
                    <button type="button" class="accordion-header {{ $isGroupOpen ? 'active' : '' }}" onclick="toggleAccordion('group-{{ strtolower($main->menu_code) }}')">
                        <div class="header-left">
                            {!! \Modules\Auth\Services\MenuService::getMenuSvgIcon($main->icon_name, $main->menu_code) !!}
                            <span>{{ $main->menu_name }}</span>
                        </div>
                        <svg class="chevron-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="6 9 12 15 18 9"/>
                        </svg>
                    </button>
                    <div class="accordion-body">
                        @foreach($group['submenus'] as $subItem)
                            @php
                                $sub = $subItem['menu'];
                                $subUrl = \Modules\Auth\Services\MenuService::resolveMenuUrl($sub->controller_ref);
                                $isSubActive = \Modules\Auth\Services\MenuService::isSubActive($sub->controller_ref, $currentPath, $currentTab);
                                $subName = trim($sub->menu_name);
                            @endphp
                            <a href="{{ $subUrl }}" class="submenu-link {{ $isSubActive ? 'active' : '' }}">
                                {{ $subName }}
                            </a>
                        @endforeach
                    </div>
                </div>
            @else
                <!-- DIRECT MAIN MENU LINK (mposition = 1 without submenus) -->
                @php
                    $isMainActive = ($currentPath === trim($main->controller_ref, '/'));
                @endphp
                <div class="accordion-group {{ $isMainActive ? 'open' : '' }}" id="group-{{ strtolower($main->menu_code) }}">
                    <a href="{{ $mainUrl }}" class="accordion-header {{ $isMainActive ? 'active' : '' }}" style="text-decoration: none;">
                        <div class="header-left">
                            {!! \Modules\Auth\Services\MenuService::getMenuSvgIcon($main->icon_name, $main->menu_code) !!}
                            <span>{{ $main->menu_name }}</span>
                        </div>
                    </a>
                </div>
            @endif

            <div class="sidebar-divider"></div>
        @endforeach
    </div>

    <!-- 4. Sidebar Footer (Appearance & Theme Controls - Matching Reference Image) -->
    <div class="sidebar-footer">
        <div class="theme-section-title">APPEARANCE &amp; THEME</div>
        <div class="theme-controls-capsule">
            <!-- 4 Color Dots (Dark Maroon replaced Red) -->
            <div class="theme-color-palette" role="radiogroup" aria-label="Color Palette">
                <button type="button" class="theme-color-dot dot-maroon" data-color="maroon" onclick="setAppThemeColor('maroon')" title="Dark Maroon Theme" aria-label="Dark Maroon Theme">
                    <span class="theme-dot-check">✓</span>
                </button>
                <button type="button" class="theme-color-dot dot-blue" data-color="blue" onclick="setAppThemeColor('blue')" title="Blue Theme" aria-label="Blue Theme">
                    <span class="theme-dot-check">✓</span>
                </button>
                <button type="button" class="theme-color-dot dot-green" data-color="green" onclick="setAppThemeColor('green')" title="Green Theme" aria-label="Green Theme">
                    <span class="theme-dot-check">✓</span>
                </button>
                <button type="button" class="theme-color-dot dot-purple" data-color="purple" onclick="setAppThemeColor('purple')" title="Purple Theme" aria-label="Purple Theme">
                    <span class="theme-dot-check">✓</span>
                </button>
            </div>
            <script>
                (function(){
                    var c = localStorage.getItem('crm_theme_color') || 'maroon';
                    if (c === 'red') c = 'maroon';
                    var d = document.querySelector('.theme-color-palette .theme-color-dot[data-color="' + c + '"]');
                    if (d) d.classList.add('is-active');
                })();
            </script>

            <!-- Divider Line -->
            <div class="theme-capsule-divider"></div>

            <!-- Light / Dark Mode Toggle -->
            <button type="button" class="theme-mode-toggle" id="themeModeToggleBtn" onclick="toggleAppThemeMode()" title="Toggle Light / Dark Mode" aria-label="Toggle Light / Dark Mode">
                <div class="theme-mode-knob">
                    <svg class="mode-icon-sun" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="#f59e0b" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="4" fill="#f59e0b"></circle>
                        <path d="M12 2v2"></path>
                        <path d="M12 20v2"></path>
                        <path d="m4.93 4.93 1.41 1.41"></path>
                        <path d="m17.66 17.66 1.41 1.41"></path>
                        <path d="M2 12h2"></path>
                        <path d="M20 12h2"></path>
                        <path d="m6.34 17.66-1.41 1.41"></path>
                        <path d="m19.07 4.93-1.41 1.41"></path>
                    </svg>
                    <svg class="mode-icon-moon" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="#93c5fd" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z" fill="#93c5fd"></path>
                    </svg>
                </div>
            </button>
        </div>
    </div>
</aside>

<!-- Mobile Drawer Backdrop Overlay -->
<div class="sidebar-backdrop" id="sidebarBackdrop" onclick="closeMobileSidebar()"></div>

<!-- Interactive Accordion, Sidebar Toggle & Theme Management Scripts -->
<script>
    function toggleAccordion(groupId) {
        const targetGroup = document.getElementById(groupId);
        if (!targetGroup) return;

        const isAlreadyOpen = targetGroup.classList.contains('open');

        // 1. Clear active from all headers and dashboard button
        document.querySelectorAll('.app-sidebar .accordion-header').forEach(h => {
            h.classList.remove('active');
        });
        const dashboardBtn = document.getElementById('nav-btn-dashboard');
        if (dashboardBtn) {
            dashboardBtn.classList.remove('active');
        }

        // 2. Clear active from all submenu links
        document.querySelectorAll('.app-sidebar .submenu-link').forEach(link => {
            link.classList.remove('active');
        });

        // 3. Close all groups
        document.querySelectorAll('.app-sidebar .accordion-group').forEach(group => {
            group.classList.remove('open');
        });

        // 4. Open ONLY targeted group & make ONLY its header active & glow
        if (!isAlreadyOpen) {
            targetGroup.classList.add('open');
            const header = targetGroup.querySelector('.accordion-header');
            if (header) {
                header.classList.add('active');
            }
        }
    }

    function selectDashboardNav(event) {
        // Clear active from all accordion headers & close all accordion groups
        document.querySelectorAll('.app-sidebar .accordion-header').forEach(h => {
            h.classList.remove('active');
        });
        document.querySelectorAll('.app-sidebar .submenu-link').forEach(link => {
            link.classList.remove('active');
        });
        document.querySelectorAll('.app-sidebar .accordion-group').forEach(group => {
            group.classList.remove('open');
        });

        // ONLY dashboard glows
        const dashboardBtn = document.getElementById('nav-btn-dashboard');
        if (dashboardBtn) {
            dashboardBtn.classList.add('active');
        }
    }

    // Top 3 lines hamburger toggle: smoothly closes/opens sidebar (Desktop collapse / Mobile off-canvas drawer)
    window.toggleSidebarMenu = function() {
        const sidebar = document.getElementById('appSidebar') || document.querySelector('.app-sidebar');
        if (!sidebar) return;

        if (window.innerWidth <= 991) {
            const isMobileOpen = document.body.classList.toggle('sidebar-mobile-open');
            document.documentElement.classList.toggle('sidebar-mobile-open', isMobileOpen);
            sidebar.classList.toggle('mobile-open', isMobileOpen);
            sidebar.classList.toggle('active', isMobileOpen);
            return;
        }

        const isCollapsed = sidebar.classList.toggle('collapsed');
        document.documentElement.classList.toggle('sidebar-is-collapsed', isCollapsed);
        document.body.classList.toggle('sidebar-is-collapsed', isCollapsed);
        localStorage.setItem('crm_sidebar_collapsed', isCollapsed ? '1' : '0');
    };

    window.closeMobileSidebar = function() {
        const sidebar = document.getElementById('appSidebar') || document.querySelector('.app-sidebar');
        if (sidebar) {
            sidebar.classList.remove('mobile-open');
            sidebar.classList.remove('active');
        }
        document.body.classList.remove('sidebar-mobile-open');
        document.documentElement.classList.remove('sidebar-mobile-open');
    };

    // Submenu click listener: only clicked submenu link glows, rest do not
    document.addEventListener('click', function(e) {
        const link = e.target.closest('.app-sidebar .submenu-link');
        if (link) {
            document.querySelectorAll('.app-sidebar .submenu-link').forEach(l => l.classList.remove('active'));
            document.querySelectorAll('.app-sidebar .accordion-header').forEach(h => h.classList.remove('active'));
            const dashboardBtn = document.getElementById('nav-btn-dashboard');
            if (dashboardBtn) dashboardBtn.classList.remove('active');

            link.classList.add('active');
            // Keep parent accordion open
            const parentGroup = link.closest('.accordion-group');
            if (parentGroup) {
                parentGroup.classList.add('open');
            }

            if (window.innerWidth <= 991) {
                closeMobileSidebar();
            }
        }
    });

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeMobileSidebar();
        }
    });

    window.addEventListener('resize', function() {
        if (window.innerWidth > 991) {
            closeMobileSidebar();
        }
    });

    // Appearance & Theme Management
    (function() {
        const DEFAULT_COLOR = 'maroon';
        const DEFAULT_MODE = 'light';

        function applyThemePreferences() {
            let color = localStorage.getItem('crm_theme_color') || DEFAULT_COLOR;
            if (color === 'red') {
                color = 'maroon';
                localStorage.setItem('crm_theme_color', 'maroon');
            }
            const mode = localStorage.getItem('crm_theme_mode') || DEFAULT_MODE;
            
            document.documentElement.setAttribute('data-theme-color', color);
            document.documentElement.setAttribute('data-theme-mode', mode);

            // Update color dots UI
            document.querySelectorAll('.theme-color-dot').forEach(dot => {
                const dotColor = dot.getAttribute('data-color');
                if (dotColor === color || (color === 'maroon' && dotColor === 'red')) {
                    dot.classList.add('is-active');
                } else {
                    dot.classList.remove('is-active');
                }
            });

            // Update mode toggle UI
            const toggleBtn = document.getElementById('themeModeToggleBtn');
            if (toggleBtn) {
                if (mode === 'dark') {
                    toggleBtn.classList.add('is-dark');
                } else {
                    toggleBtn.classList.remove('is-dark');
                }
            }
        }

        window.setAppThemeColor = function(color) {
            localStorage.setItem('crm_theme_color', color);
            applyThemePreferences();
        };

        window.setAppThemeMode = function(mode) {
            localStorage.setItem('crm_theme_mode', mode);
            applyThemePreferences();
        };

        window.toggleAppThemeMode = function() {
            const currentMode = document.documentElement.getAttribute('data-theme-mode') || DEFAULT_MODE;
            const newMode = currentMode === 'dark' ? 'light' : 'dark';
            window.setAppThemeMode(newMode);
        };

        // Apply sidebar collapsed preference if saved
        if (localStorage.getItem('crm_sidebar_collapsed') === '1') {
            const sidebar = document.getElementById('appSidebar');
            if (sidebar) sidebar.classList.add('collapsed');
            document.documentElement.classList.add('sidebar-is-collapsed');
            document.body.classList.add('sidebar-is-collapsed');
        }

        // Run immediately
        applyThemePreferences();
        
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', applyThemePreferences);
        }
    })();
</script>
