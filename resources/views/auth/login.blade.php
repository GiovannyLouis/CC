@extends('layouts.app')

@section('title', 'Login - Smart Face Blur')

@section('content')
<div style="max-width: 440px; margin: 2rem auto;">
    <div class="card">
        <h1 style="margin: 0 0 0.35rem; font-size: 1.5rem;">Login</h1>
        <p style="margin: 0 0 1.25rem; color: var(--muted); font-size: 0.9rem;">
            Sign in to use your saved face profile for Smart Auto-Blur.
        </p>

        @if ($errors->any())
            <div class="alert alert-danger">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('login.submit') }}">
            @csrf

            <div class="form-group">
                <label for="email">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control" required autofocus>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input id="password" type="password" name="password" class="form-control" required>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 0.5rem;">Login</button>
        </form>

        <p style="margin: 1.15rem 0 0; text-align: center; font-size: 0.88rem; color: var(--muted);">
            Don't have an account? <a href="{{ route('register') }}" style="color: #60a5fa;">Register</a>
        </p>
    </div>
</div>
@endsection