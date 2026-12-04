<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Smart Face Blur')</title>
    <style>
        :root {
            --bg: #0f172a;
            --surface: #1e293b;
            --surface-soft: #334155;
            --text: #f8fafc;
            --muted: #94a3b8;
            --primary: #3b82f6;
            --primary-hover: #2563eb;
            --danger: #ef4444;
            --success: #22c55e;
            --border: #334155;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
            line-height: 1.5;
        }

        .navbar {
            background: var(--surface);
            border-bottom: 1px solid var(--border);
        }

        .navbar-inner {
            max-width: 1120px;
            margin: 0 auto;
            padding: 0.85rem 1.25rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .brand {
            color: var(--text);
            text-decoration: none;
            font-weight: 700;
            font-size: 1.1rem;
        }

        .nav-links {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            flex-wrap: wrap;
        }

        .nav-link {
            color: var(--muted);
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 600;
            padding: 0.4rem 0.7rem;
            border-radius: 6px;
        }

        .nav-link:hover,
        .nav-link.active {
            color: var(--text);
            background: rgba(255, 255, 255, 0.06);
        }

        .nav-user {
            font-size: 0.85rem;
            color: #cbd5e1;
            padding: 0 0.25rem;
        }

        .btn-nav-logout {
            background: transparent;
            border: 1px solid #475569;
            color: #cbd5e1;
            padding: 0.38rem 0.75rem;
            border-radius: 6px;
            font-size: 0.85rem;
            font-weight: 600;
            cursor: pointer;
        }

        .btn-nav-logout:hover {
            background: #334155;
            color: #fff;
        }

        .container {
            max-width: 1120px;
            margin: 0 auto;
            padding: 2rem 1.25rem;
        }

        .header { margin-bottom: 1.5rem; }
        .header h1 { margin: 0 0 0.35rem; font-size: 1.75rem; font-weight: 700; }
        .header p { margin: 0; color: var(--muted); font-size: 0.95rem; }

        .card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 1.5rem;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            padding: 0.55rem 1rem;
            border-radius: 8px;
            border: 1px solid transparent;
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            transition: background-color 0.15s, opacity 0.15s;
        }

        .btn:disabled { opacity: 0.5; cursor: not-allowed; }
        .btn-primary { background: var(--primary); color: #fff; }
        .btn-primary:hover:not(:disabled) { background: var(--primary-hover); }
        .btn-secondary { background: var(--surface-soft); color: var(--text); border-color: #475569; }
        .btn-secondary:hover:not(:disabled) { background: #475569; }
        .btn-danger { background: rgba(239, 68, 68, 0.18); color: #fecaca; border-color: rgba(239, 68, 68, 0.45); }
        .btn-danger:hover:not(:disabled) { background: rgba(239, 68, 68, 0.3); }

        .alert {
            padding: 0.85rem 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            font-size: 0.9rem;
        }
        .alert-success {
            background: rgba(34, 197, 94, 0.15);
            border: 1px solid rgba(34, 197, 94, 0.45);
            color: #bbf7d0;
        }
        .alert-danger {
            background: rgba(239, 68, 68, 0.15);
            border: 1px solid rgba(239, 68, 68, 0.45);
            color: #fecaca;
        }

        .form-group { margin-bottom: 1rem; }
        .form-group label { display: block; font-size: 0.88rem; font-weight: 600; margin-bottom: 0.35rem; color: #cbd5e1; }
        .form-control {
            width: 100%;
            padding: 0.65rem 0.8rem;
            border-radius: 8px;
            border: 1px solid #475569;
            background: #0f172a;
            color: var(--text);
            font-size: 0.95rem;
        }
        .form-control:focus { outline: 2px solid var(--primary); border-color: transparent; }
    </style>
    @stack('styles')
</head>
<body>
    <nav class="navbar">
        <div class="navbar-inner">
            <a href="{{ auth()->check() ? route('face-blur.index') : route('login') }}" class="brand">
                Smart Face Blur
            </a>

            <div class="nav-links">
                @auth
                    <a href="{{ route('face-blur.index') }}" class="nav-link {{ request()->routeIs('face-blur.index') ? 'active' : '' }}">
                        Blur Editor
                    </a>
                    <a href="{{ route('profile.show') }}" class="nav-link {{ request()->routeIs('profile.show') ? 'active' : '' }}">
                        Profile &amp; Face
                    </a>
                    <span class="nav-user">Hi, {{ Auth::user()->username }}</span>
                    <form method="POST" action="{{ route('logout') }}" style="margin: 0;">
                        @csrf
                        <button type="submit" class="btn-nav-logout">Logout</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="nav-link {{ request()->routeIs('login') ? 'active' : '' }}">Login</a>
                    <a href="{{ route('register') }}" class="nav-link {{ request()->routeIs('register') ? 'active' : '' }}">Register</a>
                @endauth
            </div>
        </div>
    </nav>

    <main class="container">
        @yield('content')
    </main>
    @stack('scripts')
</body>
</html>