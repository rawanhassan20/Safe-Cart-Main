@extends('layouts.app')

@section('title', 'Reset Password')
@section('container_class', 'scb-container--auth')

@section('content')
@php
    $demoCode = null;
    if (session('demo_reset_payload')) {
        try {
            $demoCode = \Illuminate\Support\Facades\Crypt::decryptString(session('demo_reset_payload'));
        } catch (\Throwable $e) {
            $demoCode = null;
        }
    }
@endphp

<div class="scb-auth-card">
    <div class="scb-auth-visual">
        <div class="scb-auth-img-wrap">
            <img class="scb-auth-img" src="{{ asset('images/login-hero.jpg') }}" alt="Safe Cart password reset illustration">
        </div>
        <h2 class="scb-auth-heading">Reset Password</h2>
        <p class="scb-auth-subtitle">
            Enter your 6-digit reset code and choose a strong new password.
        </p>
        <div class="scb-auth-ornament" aria-hidden="true">
            <svg viewBox="0 0 28 28" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M14 2.5L23.5 6.3V13.2C23.5 19.3 19.4 23.9 14 25.8C8.6 23.9 4.5 19.3 4.5 13.2V6.3L14 2.5Z" fill="#245435"/>
                <path d="M10.2 14.3L12.9 17L18.2 11.4" stroke="#ffffff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </div>
    </div>

    <div class="scb-auth-form-panel">
        <h1 class="h3 mb-2">Enter Reset Code</h1>
        <p class="text-muted small mb-3">
            Use the 6-digit code generated for your account to set a new password.
        </p>

        @if ($demoCode)
            <div class="scb-alert scb-alert--success mb-3">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <strong>Simulated Reset Notification</strong>
                    <span class="scb-status scb-status--shipped">Demo Mode</span>
                </div>
                <div class="fs-4 fw-bold scb-serif" style="letter-spacing: 0.18em; color: var(--scb-forest);">
                    {{ $demoCode }}
                </div>
                <div class="small text-muted mt-1">
                    Expires in 10 minutes. Single-use only.
                </div>
            </div>
        @endif

        <form method="POST" action="{{ route('password.update') }}">
            @csrf
            <div class="mb-2">
                <label class="form-label" for="email">Email Address</label>
                <input id="email" type="email" name="email" class="form-control"
                       value="{{ old('email', session('reset_email')) }}" required>
            </div>
            <div class="mb-2">
                <label class="form-label" for="code">6-Digit Reset Code</label>
                <input id="code" type="text" name="code" inputmode="numeric" maxlength="6"
                       class="form-control" value="{{ old('code') }}" placeholder="000000" required autofocus>
            </div>
            <div class="mb-2">
                <label class="form-label" for="password">New Password (min. 8 characters)</label>
                <input id="password" type="password" name="password" class="form-control" minlength="8" required>
            </div>
            <div class="mb-3">
                <label class="form-label" for="password_confirmation">Confirm New Password</label>
                <input id="password_confirmation" type="password" name="password_confirmation" class="form-control" minlength="8" required>
            </div>

            <button class="scb-btn-primary" type="submit">Reset Password</button>
        </form>

        <div class="scb-auth-footer-bar mt-3">
            <a href="{{ route('password.request') }}">Request new code</a>
            <span aria-hidden="true">·</span>
            <a href="{{ route('login') }}">Back to Login</a>
        </div>
    </div>
</div>
@endsection
