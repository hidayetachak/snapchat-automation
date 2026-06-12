<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'SnapBot')</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: { DEFAULT: '#00d4ff', dark: '#0096ff', light: '#72f7ff' },
                        acid: '#b8ff5c',
                        ember: '#ffb454'
                    },
                    boxShadow: {
                        glow: '0 0 34px rgba(0, 212, 255, .28)'
                    }
                }
            }
        }
    </script>
    <style>
        [x-cloak] { display: none !important; }
        :root {
            --bg: #070a12;
            --panel: rgba(12, 18, 31, .78);
            --panel-strong: rgba(16, 25, 43, .92);
            --line: rgba(147, 197, 253, .17);
            --line-bright: rgba(0, 212, 255, .38);
            --text: #eef7ff;
            --muted: #91a4ba;
            --brand: #00d4ff;
            --acid: #b8ff5c;
            --ember: #ffb454;
            --danger: #ff5d73;
        }
        html { background: var(--bg); }
        body {
            min-height: 100%;
            color: var(--text);
            background:
                linear-gradient(120deg, rgba(0, 212, 255, .13), transparent 28%),
                linear-gradient(240deg, rgba(255, 180, 84, .11), transparent 30%),
                var(--bg) !important;
            font-feature-settings: "cv02", "cv03", "cv04", "cv11";
        }
        body::before,
        body::after {
            content: "";
            position: fixed;
            inset: 0;
            pointer-events: none;
            z-index: 0;
        }
        body::before {
            background-image:
                linear-gradient(rgba(114, 247, 255, .08) 1px, transparent 1px),
                linear-gradient(90deg, rgba(114, 247, 255, .08) 1px, transparent 1px);
            background-size: 42px 42px;
            mask-image: linear-gradient(to bottom, rgba(0,0,0,.9), rgba(0,0,0,.22));
            animation: gridDrift 22s linear infinite;
        }
        body::after {
            background: repeating-linear-gradient(180deg, rgba(255,255,255,.035) 0 1px, transparent 1px 5px);
            opacity: .28;
            mix-blend-mode: screen;
        }
        a { color: inherit; }
        .app-shell { position: relative; z-index: 1; }
        .brand-mark {
            position: relative;
            overflow: hidden;
            background: linear-gradient(135deg, var(--brand), var(--acid));
            box-shadow: 0 0 28px rgba(0, 212, 255, .28), inset 0 0 18px rgba(255,255,255,.28);
        }
        .brand-mark svg { color: #03111a !important; }
        .brand-mark::after {
            content: "";
            position: absolute;
            inset: -60%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,.65), transparent);
            transform: rotate(35deg) translateX(-80%);
            animation: sheen 4.8s ease-in-out infinite;
        }
        .glass-sidebar {
            background: linear-gradient(180deg, rgba(8, 13, 24, .95), rgba(8, 12, 22, .82)) !important;
            border-color: var(--line) !important;
            box-shadow: 14px 0 42px rgba(0,0,0,.34);
            backdrop-filter: blur(18px);
        }
        .glass-topbar {
            background: rgba(7, 10, 18, .7) !important;
            border-color: var(--line) !important;
            backdrop-filter: blur(18px);
        }
        .card {
            position: relative;
            overflow: hidden;
            background: linear-gradient(145deg, rgba(18, 28, 48, .84), rgba(9, 14, 26, .78)) !important;
            border: 1px solid var(--line) !important;
            border-radius: 18px !important;
            box-shadow: 0 18px 55px rgba(0, 0, 0, .28), inset 0 1px 0 rgba(255,255,255,.08);
            padding: 1.5rem;
            backdrop-filter: blur(18px);
            transform: translateY(0);
            transition: transform .28s ease, border-color .28s ease, box-shadow .28s ease;
        }
        .card::before {
            content: "";
            position: absolute;
            inset: 0;
            border-radius: inherit;
            pointer-events: none;
            background: linear-gradient(120deg, rgba(0, 212, 255, .16), transparent 38%, rgba(184, 255, 92, .08));
            opacity: .55;
        }
        .card > * { position: relative; z-index: 1; }
        .card:hover {
            transform: translateY(-3px);
            border-color: var(--line-bright) !important;
            box-shadow: 0 22px 70px rgba(0,0,0,.36), 0 0 30px rgba(0, 212, 255, .12);
        }
        .btn-primary,
        .btn-secondary,
        .btn-danger {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: .5rem;
            border-radius: 12px;
            padding: .68rem 1rem;
            font-weight: 800;
            letter-spacing: .01em;
            transition: transform .22s ease, box-shadow .22s ease, background .22s ease, border-color .22s ease;
        }
        .btn-primary {
            color: #03111a !important;
            background: linear-gradient(135deg, var(--brand), var(--acid)) !important;
            box-shadow: 0 12px 30px rgba(0, 212, 255, .22);
        }
        .btn-secondary {
            color: var(--text) !important;
            background: rgba(255,255,255,.07) !important;
            border: 1px solid var(--line) !important;
        }
        .btn-danger {
            color: #fff !important;
            background: linear-gradient(135deg, #ff4d6d, #ff8a4d) !important;
        }
        .btn-primary:hover,
        .btn-secondary:hover,
        .btn-danger:hover { transform: translateY(-2px); box-shadow: 0 16px 36px rgba(0, 212, 255, .2); }
        .form-input {
            width: 100%;
            border: 1px solid rgba(147,197,253,.2) !important;
            border-radius: 12px;
            padding: .72rem .95rem;
            background: rgba(3, 8, 17, .58) !important;
            color: var(--text) !important;
            outline: none;
            transition: border-color .22s ease, box-shadow .22s ease, background .22s ease;
        }
        .form-input::placeholder { color: #62748b; }
        .form-input:focus {
            border-color: rgba(0, 212, 255, .7) !important;
            box-shadow: 0 0 0 4px rgba(0, 212, 255, .12);
            background: rgba(5, 12, 24, .85) !important;
        }
        .badge-green,
        .badge-red,
        .badge-yellow,
        .badge-gray {
            display: inline-flex;
            align-items: center;
            gap: .35rem;
            border-radius: 999px;
            padding: .28rem .65rem;
            font-size: .72rem;
            line-height: 1;
            font-weight: 800;
            border: 1px solid transparent;
        }
        .badge-green { color: #d9ffb0 !important; background: rgba(99, 255, 140, .12) !important; border-color: rgba(184, 255, 92, .28); }
        .badge-red { color: #ffd7df !important; background: rgba(255, 93, 115, .13) !important; border-color: rgba(255, 93, 115, .32); }
        .badge-yellow { color: #ffe6b9 !important; background: rgba(255, 180, 84, .13) !important; border-color: rgba(255, 180, 84, .33); }
        .badge-gray { color: #c8d3df !important; background: rgba(148, 163, 184, .13) !important; border-color: rgba(148, 163, 184, .24); }
        .text-gray-900, .text-gray-800, .text-gray-700 { color: var(--text) !important; }
        .text-gray-600, .text-gray-500 { color: var(--muted) !important; }
        .text-gray-400 { color: #6f8298 !important; }
        .bg-white, .bg-gray-50, .bg-gray-100 { background-color: rgba(255,255,255,.055) !important; }
        .border-gray-100, .border-gray-200, .divide-gray-50 > :not([hidden]) ~ :not([hidden]) { border-color: var(--line) !important; }
        .text-brand { color: var(--brand) !important; }
        .bg-brand { background: linear-gradient(135deg, var(--brand), var(--acid)) !important; color: #03111a !important; }
        .bg-acid { background-color: var(--acid) !important; }
        .nav-link {
            position: relative;
            color: #95a7bb !important;
            border: 1px solid transparent;
        }
        .nav-link:hover {
            color: var(--text) !important;
            background: rgba(255,255,255,.065) !important;
            border-color: var(--line);
        }
        .nav-link-active {
            color: #041018 !important;
            background: linear-gradient(135deg, var(--brand), var(--acid)) !important;
            box-shadow: 0 10px 26px rgba(0, 212, 255, .2);
        }
        .auth-stage {
            position: relative;
            overflow: hidden;
            background:
                linear-gradient(115deg, rgba(0, 212, 255, .16), transparent 34%),
                linear-gradient(245deg, rgba(184, 255, 92, .12), transparent 36%),
                var(--bg) !important;
        }
        .auth-card {
            background: linear-gradient(145deg, rgba(18,28,48,.9), rgba(8,13,24,.86)) !important;
            border: 1px solid var(--line) !important;
            box-shadow: 0 24px 80px rgba(0,0,0,.38), inset 0 1px 0 rgba(255,255,255,.08);
            backdrop-filter: blur(20px);
        }
        .hero-console {
            overflow: hidden;
            border-radius: 24px;
            padding: 1.6rem;
            background:
                linear-gradient(135deg, rgba(0, 212, 255, .18), transparent 42%),
                linear-gradient(245deg, rgba(255, 180, 84, .12), transparent 45%),
                rgba(13, 20, 36, .84);
            border: 1px solid var(--line-bright);
            box-shadow: 0 22px 70px rgba(0,0,0,.34), inset 0 1px 0 rgba(255,255,255,.09);
        }
        .metric-card {
            min-height: 166px;
            animation: liftIn .58s ease both;
        }
        .reveal-up { animation: liftIn .65s ease both; }
        .pulse-line {
            height: 2px;
            background: linear-gradient(90deg, transparent, var(--brand), var(--acid), transparent);
            animation: pulseLine 2.8s ease-in-out infinite;
        }
        @keyframes gridDrift { from { background-position: 0 0; } to { background-position: 42px 42px; } }
        @keyframes sheen { 0%, 55% { transform: rotate(35deg) translateX(-90%); } 75%, 100% { transform: rotate(35deg) translateX(90%); } }
        @keyframes liftIn {
            from { opacity: 0; transform: translateY(14px) scale(.985); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
        @keyframes pulseLine {
            0%, 100% { opacity: .35; transform: scaleX(.72); }
            50% { opacity: 1; transform: scaleX(1); }
        }
        @media (max-width: 900px) {
            .glass-sidebar { position: static !important; width: 100% !important; min-height: auto; }
            .app-shell { flex-direction: column; }
            .main-panel { margin-left: 0 !important; }
        }
    </style>
    @stack('styles')
</head>
<body class="h-full bg-gray-50 text-gray-900">

@auth
<div class="min-h-full flex app-shell">
    {{-- Sidebar --}}
    <aside class="w-64 bg-white border-r border-gray-100 flex flex-col fixed inset-y-0 z-10 glass-sidebar">
        {{-- Logo --}}
        <div class="h-16 flex items-center px-6 border-b border-gray-100">
            <div class="flex items-center gap-2">
                <div class="w-8 h-8 rounded-lg flex items-center justify-center brand-mark">
                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M13 10V3L4 14h7v7l9-11h-7z"/>
                    </svg>
                </div>
                <span class="font-bold text-lg tracking-tight">SnapBot</span>
            </div>
        </div>

        {{-- Nav --}}
        <nav class="flex-1 px-4 py-6 space-y-1 overflow-y-auto">
            @if(auth()->user()->is_admin)
                @include('layouts.nav-admin')
            @else
                @include('layouts.nav-user')
            @endif
        </nav>

        {{-- User footer --}}
        <div class="p-4 border-t border-gray-100">
            <div class="flex items-center gap-3 mb-3">
                <div class="w-8 h-8 bg-brand/10 rounded-full flex items-center justify-center text-brand font-semibold text-sm">
                    {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-medium truncate">{{ auth()->user()->name }}</p>
                    <p class="text-xs text-gray-500 truncate">{{ auth()->user()->email }}</p>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                        class="w-full text-left text-sm text-gray-500 hover:text-gray-700 flex items-center gap-2 px-2 py-1.5 rounded-lg hover:bg-gray-50 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h6a2 2 0 012 2v1"/>
                    </svg>
                    Logout
                </button>
            </form>
        </div>
    </aside>

    {{-- Main content --}}
    <div class="flex-1 ml-64 flex flex-col min-h-screen main-panel">
        {{-- Top bar --}}
        <header class="h-16 bg-white border-b border-gray-100 flex items-center justify-between px-8 sticky top-0 z-10 glass-topbar">
            <h1 class="text-lg font-semibold text-gray-800">@yield('page-title', 'Dashboard')</h1>
            <div class="flex items-center gap-3">
                @if(!auth()->user()->is_admin)
                    @php $sub = auth()->user()->activeSubscription(); @endphp
                    @if($sub)
                        <div class="flex items-center gap-2 bg-green-50 border border-green-200 rounded-xl px-3 py-1.5">
                            <div class="w-2 h-2 bg-green-500 rounded-full animate-pulse"></div>
                            <span class="text-xs font-medium text-green-700">
                                {{ $sub->lensesRemaining() }} lenses left
                            </span>
                        </div>
                    @else
                        <a href="{{ route('user.packages') }}"
                           class="flex items-center gap-1.5 bg-amber-50 border border-amber-200 rounded-xl px-3 py-1.5 text-xs font-medium text-amber-700 hover:bg-amber-100 transition">
                            ⚠️ No active plan
                        </a>
                    @endif
                @endif
            </div>
        </header>

        {{-- Alerts --}}
        <div class="px-8 pt-4">
            @if(session('success'))
                <div class="mb-4 flex items-center gap-3 bg-green-50 border border-green-200 text-green-800 rounded-xl px-4 py-3 text-sm">
                    <svg class="w-5 h-5 shrink-0 text-green-500" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                    </svg>
                    {{ session('success') }}
                </div>
            @endif
            @if(session('error'))
                <div class="mb-4 flex items-center gap-3 bg-red-50 border border-red-200 text-red-800 rounded-xl px-4 py-3 text-sm">
                    <svg class="w-5 h-5 shrink-0 text-red-500" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm-1-5a1 1 0 102 0V9a1 1 0 10-2 0v4zm1-8a1 1 0 100 2 1 1 0 000-2z" clip-rule="evenodd"/>
                    </svg>
                    {{ session('error') }}
                </div>
            @endif
        </div>

        {{-- Page content --}}
        <main class="flex-1 px-8 py-6">
            @yield('content')
        </main>

        <footer class="text-center text-xs text-gray-400 py-4 border-t border-gray-100">
            © {{ date('Y') }} SnapBot. All rights reserved.
        </footer>
    </div>
</div>
@else
    {{-- Auth pages (no sidebar) --}}
    <div class="min-h-full">
        @yield('content')
    </div>
@endauth

@stack('scripts')
<script>
    document.querySelectorAll('.card').forEach((card, index) => {
        card.style.animationDelay = `${Math.min(index * 70, 420)}ms`;
        card.classList.add('reveal-up');
    });
</script>
</body>
</html>
