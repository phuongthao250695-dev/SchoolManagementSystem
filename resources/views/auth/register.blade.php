@extends('layouts.app')

@section('title', 'Register')

@section('content')
    <div class="card">
        <h1>Create an account</h1>

        <form method="POST" action="{{ route('register') }}" novalidate>
            @csrf

            <label for="name">Name</label>
            <input id="name" type="text" name="name" value="{{ old('name') }}"
                   class="@error('name') is-invalid @enderror" required autofocus autocomplete="name">
            @error('name')
                <div class="error">{{ $message }}</div>
            @enderror

            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}"
                   class="@error('email') is-invalid @enderror" required autocomplete="username">
            @error('email')
                <div class="error">{{ $message }}</div>
            @enderror

            {{-- Không dùng old() cho password: không bao giờ đổ lại password ra HTML --}}
            <label for="password">Password</label>
            <input id="password" type="password" name="password"
                   class="@error('password') is-invalid @enderror" required autocomplete="new-password">
            @error('password')
                <div class="error">{{ $message }}</div>
            @enderror

            <label for="password_confirmation">Confirm password</label>
            <input id="password_confirmation" type="password" name="password_confirmation"
                   required autocomplete="new-password">

            <button class="btn" type="submit">Register</button>
        </form>

        <p class="muted">Already have an account? <a href="{{ route('login') }}">Log in</a></p>
    </div>
@endsection
