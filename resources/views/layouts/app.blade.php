<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', config('app.name'))</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, sans-serif; background: #f4f5f7; color: #1f2937; }
        nav { display: flex; justify-content: space-between; align-items: center; padding: 12px 24px; background: #fff; border-bottom: 1px solid #e5e7eb; }
        nav a, nav button { margin-left: 16px; color: #374151; text-decoration: none; background: none; border: 0; font: inherit; cursor: pointer; }
        nav .brand { margin-left: 0; font-weight: 600; }
        main { max-width: 420px; margin: 48px auto; padding: 0 16px; }
        main.wide { max-width: 800px; }
        .card { background: #fff; padding: 24px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,.08); }
        h1 { margin-top: 0; font-size: 1.4rem; }
        label { display: block; margin: 14px 0 4px; font-size: .9rem; font-weight: 500; }
        input[type=text], input[type=email], input[type=password] { width: 100%; padding: 9px 10px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 1rem; }
        input.is-invalid { border-color: #dc2626; }
        .error { color: #dc2626; font-size: .85rem; margin-top: 4px; }
        .alert { padding: 10px 14px; border-radius: 6px; margin-bottom: 16px; background: #ecfdf5; color: #065f46; }
        .btn { margin-top: 20px; width: 100%; padding: 10px; border: 0; border-radius: 6px; background: #2563eb; color: #fff; font-size: 1rem; cursor: pointer; }
        .muted { color: #6b7280; font-size: .9rem; }
        .inline { display: inline; }
    </style>
    <link rel="stylesheet" href="{{ asset('css/custom.css') }}">
</head>
<body>
    <nav>
        <a class="brand" href="{{ route('home') }}">{{ config('app.name') }}</a>
        <div>
            {{-- @auth / @guest: kiểm tra trạng thái đăng nhập ngay trong Blade --}}
            @auth
                <span class="muted">{{ auth()->user()->name }}</span>
                <a href="{{ route('dashboard') }}">Dashboard</a>
                @if (auth()->user()->isAdmin())
                    <a href="{{ route('admin.dashboard') }}">Admin</a>
                @endif
                {{-- Logout phải dùng POST + CSRF, không dùng link GET --}}
                <form class="inline" method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit">Logout</button>
                </form>
            @endauth

            @guest
                <a href="{{ route('login') }}">Login</a>
                <a href="{{ route('register') }}">Register</a>
            @endguest
        </div>
    </nav>

    <main class="@yield('main_class')">
        @if (session('status'))
            <div class="alert">{{ session('status') }}</div>
        @endif

        @yield('content')
    </main>
</body>
</html>
