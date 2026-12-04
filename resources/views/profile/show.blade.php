@extends('layouts.app')

@section('title', 'Profile & Reference Face')

@section('content')
<div class="header">
    <h1>Profile &amp; Reference Face</h1>
    <p>Upload a clear photo of your face so Gemini keeps you unblurred automatically.</p>
</div>

@if (session('status'))
    <div class="alert alert-success">{{ session('status') }}</div>
@endif

@if ($errors->any())
    <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif

<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1.25rem;">
    <div class="card">
        <h2 style="margin: 0 0 1rem; font-size: 1.15rem;">Account Info</h2>
        <div style="margin-bottom: 0.75rem;">
            <div style="font-size: 0.8rem; color: var(--muted);">Username</div>
            <div style="font-weight: 600;">{{ $user->username }}</div>
        </div>
        <div>
            <div style="font-size: 0.8rem; color: var(--muted);">Email</div>
            <div style="font-weight: 600;">{{ $user->email }}</div>
        </div>
    </div>

    <div class="card">
        <h2 style="margin: 0 0 0.5rem; font-size: 1.15rem;">Your Reference Face</h2>

        @if ($user->hasFace())
            <p style="margin: 0 0 1rem; color: #86efac; font-size: 0.88rem;">
                Active: Gemini will automatically match and leave this face unblurred.
            </p>
            <div style="margin-bottom: 1rem;">
                <img
                    src="{{ route('profile.face.image') }}?v={{ md5($user->user_face) }}"
                    alt="Saved reference face"
                    style="width: 180px; height: 180px; object-fit: cover; border-radius: 12px; border: 2px solid #22c55e; display: block;"
                >
            </div>
        @else
            <p style="margin: 0 0 1rem; color: var(--muted); font-size: 0.9rem;">
                No face uploaded yet. Upload a clear, front-facing photo (JPG, PNG, or WebP, max 5MB).
            </p>
        @endif

        <form method="POST" action="{{ route('profile.face.upload') }}" enctype="multipart/form-data">
            @csrf
            <div class="form-group">
                <label for="face_image">{{ $user->hasFace() ? 'Replace Face Photo' : 'Upload Face Photo' }}</label>
                <input id="face_image" type="file" name="face_image" accept="image/jpeg,image/png,image/webp" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-primary">
                {{ $user->hasFace() ? 'Update Face' : 'Save Face' }}
            </button>
        </form>

        @if ($user->hasFace())
            <form method="POST" action="{{ route('profile.face.delete') }}" style="margin-top: 0.75rem;">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-danger">Remove Saved Face</button>
            </form>
        @endif

        <div style="margin-top: 1.25rem; border-top: 1px solid var(--border); padding-top: 1rem;">
            <a href="{{ route('face-blur.index') }}" class="btn btn-secondary">Go to Blur Editor &rarr;</a>
        </div>
    </div>
</div>
@endsection