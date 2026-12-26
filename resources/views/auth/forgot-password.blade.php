@extends('layouts.guest')

@section('title', 'Forgot Password')

@section('content')
  <div class="auth">
    @include('auth.partials.scene')

    <main class="auth-panel">
      <div class="auth-form">
        <img src="{{ asset('assets/image/logo.png') }}" alt="Axcel Group" class="auth-logo" width="196" height="194">
        <h2>Reset password</h2>
        <p class="auth-lead">Enter your registered email address.</p>

      <form method="POST" action="{{ route('password.email') }}" class="login-form">
        @csrf

        <div class="form-floating mb-3">
          <input
            type="email"
            class="form-control @error('email') is-invalid @enderror"
            id="resetEmail"
            name="email"
            placeholder="name@company.co.uk"
            value="{{ old('email') }}"
            required
            autofocus
          >
          <label for="resetEmail"><i class="bi bi-envelope me-1"></i> Email Address</label>
          @error('email')
            <div class="invalid-feedback d-block">{{ $message }}</div>
          @enderror
        </div>

        <button type="submit" class="btn btn-brand w-100 mb-3">
          <i class="bi bi-send me-2"></i>Send Reset Link
        </button>

        <div class="text-center">
          <a href="{{ route('login') }}" class="small">Back to Sign In</a>
        </div>
      </form>
      </div>
    </main>
  </div>
@endsection
