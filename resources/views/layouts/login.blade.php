<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', config('app.name'))</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" crossorigin="anonymous">
    <link rel="stylesheet" href="{{ asset('css/login.css') }}">
</head>
<body class="login-body">
    <main class="login-main">
        <header class="login-brand">
            <span class="login-brand-icon">
                <i class="bi bi-mortarboard-fill"></i>
            </span>
            <p class="login-brand-text">School Management System</p>
        </header>

        @if (session('status'))
            <div class="login-alert">{{ session('status') }}</div>
        @endif

        @yield('content')

        <footer class="login-footer">&copy; {{ date('Y') }} School Management System</footer>
    </main>
</body>
</html>
