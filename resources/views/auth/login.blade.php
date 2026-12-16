@extends('layouts.app')

@section('title', 'Login')

@section('content')
    <div class="card">
        <h1>Log in</h1>

        <form method="POST" action="{{ route('login') }}" novalidate>
            @csrf

            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}"
                   class="@error('email') is-invalid @enderror" required autofocus autocomplete="username">
            {{-- @error('email') → lấy lỗi của email. Vì $message → nội dung lỗi tương ứng với field được chỉ định --}}
            @error('email')
                <div class="error">{{ $message }}</div>
            @enderror

            <label for="password">Password</label>
            <input id="password" type="password" name="password"
                   class="@error('password') is-invalid @enderror" required autocomplete="current-password">
            @error('password')
                <div class="error">{{ $message }}</div>
            @enderror

            <label>
                <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                Remember me
            </label>

            <button class="btn" type="submit">Log in</button>
        </form>

        <p class="muted">No account yet? <a href="{{ route('register') }}">Register</a></p>
    </div>
@endsection
