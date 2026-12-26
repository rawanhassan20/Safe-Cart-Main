@extends('layouts.botanical')

@section('title', 'Login')
@section('nav_variant', 'guest')
@section('container_class', 'scb-container--auth')

@section('content')
<div class="scb-auth-card">
    {{-- Left Botanical Illustration Panel --}}
    <div class="scb-auth-visual">
        <div class="scb-auth-img-wrap">
            <img
                class="scb-auth-img"
                src="{{ asset('images/login-hero.jpg') }}"
                alt="Safe Cart protected online shopping illustration"
            >
        </div>

        <h1 class="scb-auth-heading">Welcome Back!</h1>
        <p class="scb-auth-subtitle">
            Sign in to your Safe Cart account and continue shopping with confidence.
        </p>

        <div class="scb-auth-ornament" aria-hidden="true">
            <svg viewBox="0 0 28 28" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M14 2.5L23.5 6.3V13.2C23.5 19.3 19.4 23.9 14 25.8C8.6 23.9 4.5 19.3 4.5 13.2V6.3L14 2.5Z" fill="#245435"/>
                <path d="M10.2 14.3L12.9 17L18.2 11.4" stroke="#ffffff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </div>
    </div>

    {{-- Right Login Form Panel --}}
    <div class="scb-auth-form-panel">
        <div class="scb-auth-tabs" role="tablist" aria-label="Authentication mode">
            <a class="scb-auth-tab is-active" href="{{ route('login') }}" role="tab" aria-selected="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M15 3h4a2 2 0 012 2v14a2 2 0 01-2 2h-4"/>
                    <polyline points="10 17 15 12 10 7"/>
                    <line x1="15" y1="12" x2="3" y2="12"/>
                </svg>
                <span>Login</span>
            </a>
            <a class="scb-auth-tab" href="{{ route('register') }}" role="tab" aria-selected="false">
                <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M12 12a4 4 0 100-8 4 4 0 000 8zm0 2c-3.9 0-7 2.1-7 4.8V20h10.2v-1.8H17V16h-1.8c-.9-1.2-2-2-3.2-2zm7 0v2.2h-2.2v1.6H19V20h1.6v-2.2h2.2v-1.6h-2.2V14H19z"/>
                </svg>
                <span>Create Account</span>
            </a>
        </div>

        <form method="POST" action="{{ route('login') }}">
            @csrf

            <div class="scb-input-group">
                <svg class="scb-input-icon" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M3 6.5A2.5 2.5 0 015.5 4h13A2.5 2.5 0 0121 6.5v11a2.5 2.5 0 01-2.5 2.5h-13A2.5 2.5 0 013 17.5v-11zm2.2.7l6.8 5 6.8-5a.6.6 0 00-.3-.1H5.5c-.1 0-.2 0-.3.1zm13.8 1.6l-6.4 4.7a1 1 0 01-1.2 0L5 8.8v8.7c0 .3.2.5.5.5h13c.3 0 .5-.2.5-.5V8.8z"/>
                </svg>
                <input
                    id="email"
                    type="email"
                    name="email"
                    value="{{ old('email') }}"
                    class="scb-input"
                    placeholder="Email Address"
                    autocomplete="email"
                    required
                    autofocus
                >
            </div>

            <div class="scb-input-group">
                <svg class="scb-input-icon" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M17 10h-1V7a4 4 0 00-8 0v3H7a2 2 0 00-2 2v8a2 2 0 002 2h10a2 2 0 002-2v-8a2 2 0 00-2-2zm-7-3a2 2 0 114 0v3h-4V7zm3 9.7V18h-2v-1.3a1.5 1.5 0 112 0z"/>
                </svg>
                <input
                    id="password"
                    type="password"
                    name="password"
                    class="scb-input"
                    placeholder="Password"
                    autocomplete="current-password"
                    required
                >
                <button
                    type="button"
                    class="scb-pwd-toggle"
                    data-toggle-password="password"
                    aria-label="Show password"
                >
                    <svg class="icon-eye-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M17.94 17.94A10.94 10.94 0 0112 20c-6.5 0-10-8-10-8a18.5 18.5 0 014.6-5.94"/>
                        <path d="M9.9 4.24A10.94 10.94 0 0112 4c6.5 0 10 8 10 8a18.5 18.5 0 01-2.16 3.19"/>
                        <path d="M14.12 14.12a3 3 0 01-4.24-4.24"/>
                        <line x1="2" y1="2" x2="22" y2="22"/>
                    </svg>
                    <svg class="icon-eye-open" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" style="display:none" aria-hidden="true">
                        <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/>
                        <circle cx="12" cy="12" r="3"/>
                    </svg>
                </button>
            </div>

            <div class="scb-auth-meta">
                <label class="scb-check" for="remember">
                    <input type="checkbox" name="remember" id="remember" value="1">
                    <span>Remember Me</span>
                </label>

                <a href="{{ route('password.request') }}" class="fw-semibold">Forgot Password?</a>
            </div>

            <button class="scb-btn-primary" type="submit">
                <span>Login</span>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="5" y1="12" x2="19" y2="12"/>
                    <polyline points="12 5 19 12 12 19"/>
                </svg>
            </button>
        </form>

        <div class="scb-or-divider" aria-hidden="true">OR</div>

        <button type="button" class="scb-btn-google" disabled aria-disabled="true" title="Google sign-in is not configured yet">
            <svg width="19" height="19" viewBox="0 0 48 48" aria-hidden="true">
                <path fill="#FFC107" d="M43.6 20.1H42V20H24v8h11.3C33.6 32.7 29.2 36 24 36c-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.8 1.2 8 3l5.7-5.7C34 6.1 29.3 4 24 4 12.9 4 4 12.9 4 24s8.9 20 20 20 20-8.9 20-20c0-1.3-.1-2.6-.4-3.9z"/>
                <path fill="#FF3D00" d="M6.3 14.7l6.6 4.8C14.7 15.1 19 12 24 12c3.1 0 5.8 1.2 8 3l5.7-5.7C34 6.1 29.3 4 24 4 16.3 4 9.7 8.3 6.3 14.7z"/>
                <path fill="#4CAF50" d="M24 44c5.2 0 9.9-2 13.4-5.2l-6.2-5.2C29.2 35.1 26.7 36 24 36c-5.2 0-9.6-3.3-11.3-7.9l-6.5 5C9.5 39.6 16.2 44 24 44z"/>
                <path fill="#1976D2" d="M43.6 20.1H42V20H24v8h11.3c-.8 2.2-2.2 4.1-4.1 5.5l6.2 5.2C36.9 39.1 44 34 44 24c0-1.3-.1-2.6-.4-3.9z"/>
            </svg>
            <span>Continue with Google</span>
        </button>
        <p class="scb-placeholder-note">Google sign-in is not enabled yet.</p>

        <div class="scb-auth-footer-bar">
            <span>Don't have an account?</span>
            <a href="{{ route('register') }}">
                <span>Create Account</span>
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <polyline points="9 18 15 12 9 6"/>
                </svg>
            </a>
        </div>
    </div>
</div>
@endsection
