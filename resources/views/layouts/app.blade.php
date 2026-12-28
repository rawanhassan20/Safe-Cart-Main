<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Safe Cart') — Safe Cart</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lora:ital,wght@0,500;0,600;0,700;1,400&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="{{ asset('css/sc-botanical.css') }}" rel="stylesheet">
</head>
<body class="scb-body">

@php
    $user = auth()->user();
    $role = $user?->role;
    $isGuestNav = ! $user;
    $unreadCount = $user ? $user->appNotifications()->where('is_read', false)->count() : 0;

    $icons = [
        'dashboard' => '<path d="M12 3.2L3 10.6h2.2V20h5.2v-5.5h3.2V20h5.2v-9.4H21L12 3.2z"/>',
        'explore' => '<circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="2"/><polygon points="15.8 8.2 13.7 13.7 8.2 15.8 10.3 10.3 15.8 8.2" fill="currentColor"/>',
        'products' => '<path d="M12 2.8L3.5 7.2v9.6L12 21.2l8.5-4.4V7.2L12 2.8zm0 2.2l5.8 3-5.8 3-5.8-3 5.8-3zM5.5 9.6l5.5 2.8v6.2l-5.5-2.8V9.6zm13 6.2L13 18.6v-6.2l5.5-2.8v6.2z"/>',
        'plus' => '<circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="2"/><path d="M12 8v8M8 12h8" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>',
        'transactions' => '<path d="M17 4l4 4-4 4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><path d="M3 8h18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><path d="M7 20l-4-4 4-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><path d="M21 16H3" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>',
        'disputes' => '<path d="M12 2.5C6.75 2.5 2.5 6.75 2.5 12S6.75 21.5 12 21.5 21.5 17.25 21.5 12 17.25 2.5 12 2.5zm1 14.5h-2v-2h2v2zm0-4h-2V7h2v6z"/>',
        'verification' => '<path d="M12 2.5L4.5 5.6v5.7c0 4.9 3.2 9.4 7.5 10.7 4.3-1.3 7.5-5.8 7.5-10.7V5.6L12 2.5zm-1.1 13.4l-3.4-3.4 1.4-1.4 2 2 4.5-4.5 1.4 1.4-5.9 5.9z"/>',
        'users' => '<circle cx="9.5" cy="8.5" r="3.2"/><path d="M3.5 19.5c0-3 2.7-5 6-5s6 2 6 5v1h-12v-1z"/><circle cx="16.8" cy="9" r="2.3"/><path d="M15.8 14.5c2.6.2 4.7 1.8 4.7 4.5v1.5H17v-1.2c0-1.9-.5-3.5-1.2-4.8z"/>',
        'delivery' => '<rect x="2" y="6" width="13" height="10" rx="2" fill="none" stroke="currentColor" stroke-width="2"/><path d="M15 9h4l3 3v4h-7V9z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><circle cx="7" cy="18" r="2"/><circle cx="18" cy="18" r="2"/>',
        'reports' => '<path d="M4 20h16" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><rect x="6" y="11" width="3" height="7" rx="1"/><rect x="11" y="7" width="3" height="11" rx="1"/><rect x="16" y="4" width="3" height="14" rx="1"/>',
        'notifications' => '<path d="M12 22a2.2 2.2 0 002.2-2.2H9.8A2.2 2.2 0 0012 22zm6.4-6.2V11c0-3.1-1.7-5.7-4.7-6.4V4a1.7 1.7 0 00-3.4 0v.6C7.3 5.3 5.6 7.9 5.6 11v4.8L3.8 17.6v1h16.4v-1l-1.8-1.8z"/>',
    ];

    if ($user) {
        $homeRoute = match ($role) {
            'buyer' => route('buyer.dashboard'),
            'seller' => route('seller.dashboard'),
            'delivery' => route('delivery.dashboard'),
            default => route('admin.dashboard'),
        };

        $navLinks = match ($role) {
            'buyer' => [
                ['label' => 'Dashboard', 'route' => 'buyer.dashboard', 'active' => 'buyer.dashboard', 'icon' => 'dashboard'],
                ['label' => 'Explore Products', 'route' => 'catalog.index', 'active' => 'catalog.*', 'icon' => 'explore'],
                ['label' => 'Create Transaction', 'route' => 'transactions.external.create', 'active' => 'transactions.external.*', 'icon' => 'plus'],
                ['label' => 'Transactions', 'route' => 'transactions.index', 'active' => 'transactions.*', 'active_except' => 'transactions.external.*', 'icon' => 'transactions'],
                ['label' => 'Disputes', 'route' => 'disputes.index', 'active' => 'disputes.*', 'icon' => 'disputes'],
                ['label' => 'Notifications', 'route' => 'notifications.index', 'active' => 'notifications.*', 'icon' => 'notifications'],
            ],
            'seller' => [
                ['label' => 'Dashboard', 'route' => 'seller.dashboard', 'active' => 'seller.dashboard', 'icon' => 'dashboard'],
                ['label' => 'My Products', 'route' => 'products.index', 'active' => 'products.*', 'icon' => 'products'],
                ['label' => 'Transactions', 'route' => 'transactions.index', 'active' => 'transactions.*', 'icon' => 'transactions'],
                ['label' => 'Disputes', 'route' => 'disputes.index', 'active' => 'disputes.*', 'icon' => 'disputes'],
                ['label' => 'Seller Verification', 'route' => 'seller.verification', 'active' => 'seller.verification*', 'icon' => 'verification'],
                ['label' => 'Notifications', 'route' => 'notifications.index', 'active' => 'notifications.*', 'icon' => 'notifications'],
            ],
            'delivery' => [
                ['label' => 'Delivery Dashboard', 'route' => 'delivery.dashboard', 'active' => 'delivery.*', 'icon' => 'delivery'],
                ['label' => 'Notifications', 'route' => 'notifications.index', 'active' => 'notifications.*', 'icon' => 'notifications'],
            ],
            default => [
                ['label' => 'Admin Dashboard', 'route' => 'admin.dashboard', 'active' => 'admin.dashboard', 'icon' => 'dashboard'],
                ['label' => 'Users', 'route' => 'admin.users', 'active' => 'admin.users*', 'icon' => 'users'],
                ['label' => 'Delivery', 'route' => 'admin.deliveries', 'active' => 'admin.deliveries*', 'icon' => 'delivery'],
                ['label' => 'Transactions', 'route' => 'admin.transactions', 'active' => 'admin.transactions*', 'icon' => 'transactions'],
                ['label' => 'Reports', 'route' => 'admin.reports', 'active' => 'admin.reports*', 'icon' => 'reports'],
                ['label' => 'Verification', 'route' => 'admin.verifications', 'active' => 'admin.verifications*', 'icon' => 'verification'],
                ['label' => 'Disputes', 'route' => 'disputes.index', 'active' => 'disputes.*', 'icon' => 'disputes'],
                ['label' => 'Notifications', 'route' => 'notifications.index', 'active' => 'notifications.*', 'icon' => 'notifications'],
            ],
        };
    } else {
        $homeRoute = route('home');
        $navLinks = [
            ['label' => 'Home', 'route' => 'home', 'active' => 'home'],
            ['label' => 'How It Works', 'route' => 'howItWorks', 'active' => 'howItWorks'],
            ['label' => 'Explore Products', 'route' => 'catalog.index', 'active' => 'catalog.*'],
            ['label' => 'About', 'route' => 'about', 'active' => 'about'],
        ];
    }
@endphp

<header class="scb-topbar {{ $isGuestNav ? 'scb-topbar--guest' : '' }}">
    <div class="scb-topbar-inner">
        <a class="scb-brand" href="{{ $homeRoute }}">
            <svg class="scb-brand-logo" viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <path d="M20 3L34 8.2V18.2C34 27 28 33.8 20 37C12 33.8 6 27 6 18.2V8.2L20 3Z" fill="#245435"/>
                <path d="M12.2 14.2H15.2L17.4 23.2H26.4L28.2 16.5H16.2" stroke="#ffffff" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"/>
                <circle cx="18.2" cy="27.2" r="1.65" fill="#ffffff"/>
                <circle cx="25.3" cy="27.2" r="1.65" fill="#ffffff"/>
            </svg>
            <span>Safe Cart</span>
        </a>

        <nav aria-label="{{ $user ? ucfirst($role) . ' navigation' : 'Main navigation' }}">
            <ul class="scb-nav-links {{ $isGuestNav ? 'scb-nav-links--guest' : '' }}">
                @foreach ($navLinks as $link)
                    @php
                        $isActive = request()->routeIs($link['active'])
                            && (! isset($link['active_except']) || ! request()->routeIs($link['active_except']));
                    @endphp
                    <li>
                        <a class="scb-nav-link {{ $isGuestNav ? 'scb-nav-link--guest' : '' }} {{ $isActive ? 'is-active' : '' }}"
                           href="{{ route($link['route']) }}">
                            @if (! empty($link['icon']))
                                <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">{!! $icons[$link['icon']] !!}</svg>
                            @endif
                            <span>{{ $link['label'] }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>

        <div class="scb-top-actions">
            @if ($user)
                <a class="scb-bell-btn" href="{{ route('notifications.index') }}"
                   aria-label="Notifications{{ $unreadCount > 0 ? ' (' . $unreadCount . ' unread)' : '' }}">
                    <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">{!! $icons['notifications'] !!}</svg>
                    @if ($unreadCount > 0)
                        <span class="scb-bell-badge" id="scbUnreadBadge">{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span>
                    @endif
                </a>

                <div class="scb-user-menu" id="scbUserMenu">
                    <button type="button" class="scb-user-trigger" id="scbUserTrigger" aria-haspopup="true" aria-expanded="false">
                        <span class="scb-user-avatar" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 12a4.2 4.2 0 100-8.4 4.2 4.2 0 000 8.4zm0 2c-4.1 0-7.5 2.2-7.5 5v1h15v-1c0-2.8-3.4-5-7.5-5z"/></svg>
                        </span>
                        <span class="scb-user-name">{{ $user->name }}</span>
                        <svg class="scb-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
                    </button>
                    <div class="scb-dropdown" role="menu">
                        <div class="scb-dropdown-role">{{ ucfirst($role) }} account</div>
                        <a class="scb-dropdown-item" href="{{ route('profile.show') }}" role="menuitem">
                            <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 12a4.2 4.2 0 100-8.4 4.2 4.2 0 000 8.4zm0 2c-4.1 0-7.5 2.2-7.5 5v1h15v-1c0-2.8-3.4-5-7.5-5z"/></svg>
                            <span>My Profile</span>
                        </a>
                        <div class="scb-dropdown-divider"></div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="scb-dropdown-item scb-dropdown-item--danger" role="menuitem">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                                <span>Logout</span>
                            </button>
                        </form>
                    </div>
                </div>
            @else
                <a class="scb-nav-pill-btn" href="{{ route('login') }}">
                    <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 12a4.2 4.2 0 100-8.4 4.2 4.2 0 000 8.4zm0 2c-4.1 0-7.5 2.2-7.5 5v1h15v-1c0-2.8-3.4-5-7.5-5z"/></svg>
                    <span>Login</span>
                </a>
            @endif

            <button type="button" class="scb-mobile-toggle" id="scbMobileToggle" aria-label="Toggle navigation" aria-expanded="false">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><line x1="4" y1="7" x2="20" y2="7"/><line x1="4" y1="12" x2="20" y2="12"/><line x1="4" y1="17" x2="20" y2="17"/></svg>
            </button>
        </div>
    </div>

    <div class="scb-mobile-drawer" id="scbMobileDrawer">
        <ul>
            @foreach ($navLinks as $link)
                @php
                    $isActive = request()->routeIs($link['active'])
                        && (! isset($link['active_except']) || ! request()->routeIs($link['active_except']));
                @endphp
                <li>
                    <a class="scb-nav-link {{ $isActive ? 'is-active' : '' }}" href="{{ route($link['route']) }}">
                        <span>{{ $link['label'] }}</span>
                        @if ($link['route'] === 'notifications.index' && $unreadCount > 0)
                            <span class="badge bg-danger ms-auto">{{ $unreadCount }}</span>
                        @endif
                    </a>
                </li>
            @endforeach
            @if ($user)
                <li><a class="scb-nav-link {{ request()->routeIs('profile.*') ? 'is-active' : '' }}" href="{{ route('profile.show') }}">My Profile</a></li>
                <li>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="scb-nav-link text-danger fw-semibold">Logout</button>
                    </form>
                </li>
            @else
                <li><a class="scb-nav-link" href="{{ route('login') }}">Login</a></li>
                <li><a class="scb-nav-link" href="{{ route('register') }}">Create Account</a></li>
            @endif
        </ul>
    </div>
</header>

<main class="scb-main">
    @if ($isGuestNav)
        <svg class="scb-bg-wave scb-bg-wave--tl" viewBox="0 0 360 180" fill="none" aria-hidden="true">
            <path d="M0 0H320C270 50 180 42 120 90C70 130 35 160 0 175V0Z" fill="#dce9d4"/>
            <path d="M0 0H210C165 40 110 38 65 78C30 110 12 128 0 138V0Z" fill="#cde0c2" fill-opacity="0.7"/>
        </svg>
        <svg class="scb-bg-wave scb-bg-wave--tr" viewBox="0 0 360 180" fill="none" aria-hidden="true">
            <path d="M360 0H40C95 55 190 48 255 100C305 140 332 162 360 175V0Z" fill="#dce9d4"/>
            <path d="M360 0H155C205 42 260 40 302 82C334 112 348 128 360 140V0Z" fill="#cde0c2" fill-opacity="0.65"/>
        </svg>
    @endif

    <svg class="scb-bg-wave scb-bg-wave--bl" viewBox="0 0 280 220" fill="none" aria-hidden="true">
        <path d="M0 220V80C48 115 95 145 140 220H0Z" fill="#d9e7d1" fill-opacity="0.52"/>
        <path d="M36 212C28 175 26 142 32 108" stroke="#8db38a" stroke-width="2.4" stroke-linecap="round"/>
        <path d="M31 180C15 168 11 154 14 143C25 147 32 159 31 180Z" fill="#9bc096" fill-opacity="0.8"/>
        <path d="M32 165C47 151 54 137 52 126C40 131 33 145 32 165Z" fill="#8db38a" fill-opacity="0.76"/>
        <path d="M30 142C16 129 12 114 16 104C27 109 32 122 30 142Z" fill="#a7caa2" fill-opacity="0.8"/>
        <path d="M32 127C47 113 55 101 52 91C41 96 34 109 32 127Z" fill="#93b78f" fill-opacity="0.74"/>
    </svg>

    <svg class="scb-bg-wave scb-bg-wave--br" viewBox="0 0 280 220" fill="none" aria-hidden="true">
        <path d="M280 220V80C232 115 185 145 140 220H280Z" fill="#d9e7d1" fill-opacity="0.52"/>
        <path d="M244 212C252 175 254 142 248 108" stroke="#8db38a" stroke-width="2.4" stroke-linecap="round"/>
        <path d="M249 180C265 168 269 154 266 143C255 147 248 159 249 180Z" fill="#9bc096" fill-opacity="0.8"/>
        <path d="M248 165C233 151 226 137 228 126C240 131 247 145 248 165Z" fill="#8db38a" fill-opacity="0.76"/>
        <path d="M250 142C264 129 268 114 264 104C253 109 248 122 250 142Z" fill="#a7caa2" fill-opacity="0.8"/>
        <path d="M248 127C233 113 225 101 228 91C239 96 246 109 248 127Z" fill="#93b78f" fill-opacity="0.74"/>
    </svg>

    <div class="scb-container @yield('container_class')">
        @if (session('success'))
            <div class="scb-alert scb-alert--success" role="status">{{ session('success') }}</div>
        @endif
        @if (session('info'))
            <div class="scb-alert scb-alert--info" role="status">{{ session('info') }}</div>
        @endif
        @if (session('error'))
            <div class="scb-alert scb-alert--error" role="alert">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="scb-alert scb-alert--error" role="alert">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </div>
</main>

<footer class="scb-footer">
    <div class="scb-footer-inner">
        <div class="scb-footer-left">
            <a class="scb-brand scb-brand--light" href="{{ $homeRoute }}">
                <svg class="scb-brand-logo" viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                    <path d="M20 3L34 8.2V18.2C34 27 28 33.8 20 37C12 33.8 6 27 6 18.2V8.2L20 3Z" fill="rgba(255,255,255,0.14)" stroke="#ffffff" stroke-width="2" stroke-linejoin="round"/>
                    <path d="M12.2 14.2H15.2L17.4 23.2H26.4L28.2 16.5H16.2" stroke="#ffffff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    <circle cx="18.2" cy="27.2" r="1.5" fill="#ffffff"/>
                    <circle cx="25.3" cy="27.2" r="1.5" fill="#ffffff"/>
                </svg>
                <span>Safe Cart</span>
            </a>
            <span class="scb-footer-sep" aria-hidden="true"></span>
            <span class="scb-footer-tagline">Safe Cart — buy and sell with confidence.</span>
        </div>

        <div class="scb-footer-right">
            @unless (View::hasSection('hide_footer_socials'))
                <div class="scb-socials" aria-label="Social media">
                    <span class="scb-social-icon" title="Instagram" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/></svg>
                    </span>
                    <span class="scb-social-icon" title="Facebook" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="currentColor"><path d="M14 8.5V6.7c0-.9.5-1.2 1.3-1.2H17V2.2h-2.6C11.5 2.2 10.3 3.9 10.3 6.5v2H8v3.2h2.3V21h3.7v-9.3h2.6l.4-3.2H14z"/></svg>
                    </span>
                </div>
                <span class="scb-footer-sep" aria-hidden="true"></span>
            @endunless
            <span class="scb-location">
                <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2C7.8 2 4.5 5.3 4.5 9.4 4.5 14.9 12 22 12 22s7.5-7.1 7.5-12.6C19.5 5.3 16.2 2 12 2zm0 10.2a2.8 2.8 0 110-5.6 2.8 2.8 0 010 5.6z"/></svg>
                <span>Cairo, Egypt</span>
            </span>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('js/app.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var mobileToggle = document.getElementById('scbMobileToggle');
    var mobileDrawer = document.getElementById('scbMobileDrawer');
    if (mobileToggle && mobileDrawer) {
        mobileToggle.addEventListener('click', function () {
            var open = mobileDrawer.classList.toggle('is-open');
            mobileToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    }

    var userMenu = document.getElementById('scbUserMenu');
    var userTrigger = document.getElementById('scbUserTrigger');
    if (userMenu && userTrigger) {
        function setMenuOpen(open) {
            userMenu.classList.toggle('is-open', open);
            userTrigger.setAttribute('aria-expanded', open ? 'true' : 'false');
        }
        userTrigger.addEventListener('click', function (e) {
            e.stopPropagation();
            setMenuOpen(!userMenu.classList.contains('is-open'));
        });
        document.addEventListener('click', function (e) {
            if (!userMenu.contains(e.target)) setMenuOpen(false);
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') setMenuOpen(false);
        });
    }

    var pwdToggles = document.querySelectorAll('[data-toggle-password]');
    pwdToggles.forEach(function (btn) {
        btn.addEventListener('click', function () {
            var target = document.getElementById(btn.getAttribute('data-toggle-password'));
            if (!target) return;
            var isPassword = target.type === 'password';
            target.type = isPassword ? 'text' : 'password';
            btn.setAttribute('aria-label', isPassword ? 'Hide password' : 'Show password');
            var eyeOpen = btn.querySelector('.icon-eye-open');
            var eyeOff = btn.querySelector('.icon-eye-off');
            if (eyeOpen && eyeOff) {
                eyeOpen.style.display = isPassword ? 'block' : 'none';
                eyeOff.style.display = isPassword ? 'none' : 'block';
            }
        });
    });
});
</script>
@stack('scripts')
</body>
</html>
