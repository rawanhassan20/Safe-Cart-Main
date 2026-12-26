@extends('layouts.app')

@section('title', 'Forgot Password')
@section('container_class', 'scb-container--auth')

@section('content')
<div class="scb-auth-card">
    <div class="scb-auth-visual">
        <div class="scb-auth-img-wrap">
            <img class="scb-auth-img" src="{{ asset('images/login-hero.jpg') }}" alt="Safe Cart account recovery illustration">
        </div>
        <h2 class="scb-auth-heading">Safe Cart</h2>
        <p class="scb-auth-subtitle">
            Account recovery protected with expiring single-use reset codes.
        </p>
        <div class="scb-auth-ornament" aria-hidden="true">
            <svg viewBox="0 0 28 28" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M14 2.5L23.5 6.3V13.2C23.5 19.3 19.4 23.9 14 25.8C8.6 23.9 4.5 19.3 4.5 13.2V6.3L14 2.5Z" fill="#245435"/>
                <path d="M10.2 14.3L12.9 17L18.2 11.4" stroke="#ffffff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </div>
    </div>

    <div class="scb-auth-form-panel">
        <h1 class="h3 mb-2">Forgot Your Password?</h1>
        <p class="text-muted small mb-4">
            Enter your registered email address and we'll help you reset your password.
        </p>

        <form method="POST" action="{{ route('password.email') }}">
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
                    placeholder="Registered Email Address"
                    autocomplete="email"
                    required
                    autofocus
                >
            </div>

            <button class="scb-btn-primary mt-2" type="submit">
                <span>Send Reset Code</span>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="5" y1="12" x2="19" y2="12"/>
                    <polyline points="12 5 19 12 12 19"/>
                </svg>
            </button>
        </form>

        <div class="scb-auth-footer-bar mt-4">
            <a href="{{ route('login') }}">
                <span>Back to Login</span>
            </a>
        </div>
    </div>
</div>
@endsection
