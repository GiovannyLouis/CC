@extends('layouts.app')

@section('title', 'Register - Smart Face Blur')

@section('content')
<div style="max-width: 440px; margin: 2rem auto;">
    <div class="card">
        <h1 style="margin: 0 0 0.35rem; font-size: 1.5rem;">Create Account</h1>
        <p style="margin: 0 0 1.25rem; color: var(--muted); font-size: 0.9rem;">
            Register to save your reference face in Supabase.
        </p>

        @if ($errors->any())
            <div class="alert alert-danger">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('register.submit') }}">
            @csrf

            <div class="form-group">
                <label for="username">Username</label>
                <input id="username" type="text" name="username" value="{{ old('username') }}" class="form-control" required autofocus>
            </div>

            <div class="form-group">
                <label for="email">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control" required>
            </div>

            <div class="form-group">
                <label for="password">Password (min 6 characters)</label>
                <input id="password" type="password" name="password" class="form-control" required>
            </div>

            <div class="form-group">
                <label for="password_confirmation">Confirm Password</label>
                <input id="password_confirmation" type="password" name="password_confirmation" class="form-control" required>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 0.5rem;">Register</button>
        </form>

        <p style="margin: 1.15rem 0 0; text-align: center; font-size: 0.88rem; color: var(--muted);">
            Already have an account? <a href="{{ route('login') }}" style="color: #60a5fa;">Login</a>
        </p>
    </div>
</div>
@endsection