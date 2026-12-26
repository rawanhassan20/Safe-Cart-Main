@extends('layouts.app')

@section('title', 'Register')
@section('container_class', 'scb-container--auth')

@section('content')
<div class="scb-auth-card">
    <div class="scb-auth-visual">
        <div class="scb-auth-img-wrap">
            <img class="scb-auth-img" src="{{ asset('images/login-hero.jpg') }}" alt="Safe Cart protected online shopping illustration">
        </div>
        <h1 class="scb-auth-heading">Join Safe Cart</h1>
        <p class="scb-auth-subtitle">
            Create your free account to buy and sell with documented agreements and held payments.
        </p>
        <div class="scb-auth-ornament" aria-hidden="true">
            <svg viewBox="0 0 28 28" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M14 2.5L23.5 6.3V13.2C23.5 19.3 19.4 23.9 14 25.8C8.6 23.9 4.5 19.3 4.5 13.2V6.3L14 2.5Z" fill="#245435"/>
                <path d="M10.2 14.3L12.9 17L18.2 11.4" stroke="#ffffff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </div>
    </div>

    <div class="scb-auth-form-panel">
        <div class="scb-auth-tabs" role="tablist" aria-label="Authentication mode">
            <a class="scb-auth-tab" href="{{ route('login') }}" role="tab" aria-selected="false">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M15 3h4a2 2 0 012 2v14a2 2 0 01-2 2h-4"/>
                    <polyline points="10 17 15 12 10 7"/>
                    <line x1="15" y1="12" x2="3" y2="12"/>
                </svg>
                <span>Login</span>
            </a>
            <a class="scb-auth-tab is-active" href="{{ route('register') }}" role="tab" aria-selected="true">
                <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M12 12a4 4 0 100-8 4 4 0 000 8zm0 2c-3.9 0-7 2.1-7 4.8V20h10.2v-1.8H17V16h-1.8c-.9-1.2-2-2-3.2-2zm7 0v2.2h-2.2v1.6H19V20h1.6v-2.2h2.2v-1.6h-2.2V14H19z"/>
                </svg>
                <span>Create Account</span>
            </a>
        </div>

        <form method="POST" action="{{ route('register') }}">
            @csrf
            <div class="mb-2">
                <label class="form-label" for="name">Full name</label>
                <input id="name" type="text" name="name" value="{{ old('name') }}" class="form-control" required autofocus>
            </div>
            <div class="mb-2">
                <label class="form-label" for="email">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control" required>
            </div>
            <div class="mb-2">
                <label class="form-label" for="phone">Phone (optional)</label>
                <input id="phone" type="text" name="phone" value="{{ old('phone') }}" class="form-control">
            </div>
            <div class="row g-2 mb-2">
                <div class="col-sm-6">
                    <label class="form-label" for="role">I am a…</label>
                    <select id="role" name="role" class="form-select" required>
                        <option value="buyer" {{ old('role') === 'buyer' ? 'selected' : '' }}>Buyer</option>
                        <option value="seller" {{ old('role') === 'seller' ? 'selected' : '' }}>Seller</option>
                    </select>
                </div>
                <div class="col-sm-6" id="sellerTypeGroup" style="display:none">
                    <label class="form-label" for="seller_type">Seller type</label>
                    <select id="seller_type" name="seller_type" class="form-select">
                        <option value="individual" {{ old('seller_type') === 'individual' ? 'selected' : '' }}>Individual seller</option>
                        <option value="business" {{ old('seller_type') === 'business' ? 'selected' : '' }}>Business seller</option>
                    </select>
                </div>
            </div>
            <div class="form-text mb-2" id="sellerTypeHint" style="display:none">
                Sellers must complete verification before publishing products or creating transactions.
            </div>
            <div class="row g-2 mb-3">
                <div class="col-sm-6">
                    <label class="form-label" for="password">Password (min. 8)</label>
                    <input id="password" type="password" name="password" class="form-control" required>
                </div>
                <div class="col-sm-6">
                    <label class="form-label" for="password_confirmation">Confirm password</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" class="form-control" required>
                </div>
            </div>
            <button class="scb-btn-primary" type="submit">Create Account</button>
        </form>

        <div class="scb-auth-footer-bar">
            <span>Already have an account?</span>
            <a href="{{ route('login') }}"><span>Login</span></a>
        </div>
    </div>
</div>

<script>
    var roleSelect = document.getElementById('role');
    var sellerTypeGroup = document.getElementById('sellerTypeGroup');
    var sellerTypeHint = document.getElementById('sellerTypeHint');
    var sellerTypeSelect = document.getElementById('seller_type');
    function toggleSellerType() {
        var isSeller = roleSelect.value === 'seller';
        sellerTypeGroup.style.display = isSeller ? 'block' : 'none';
        sellerTypeHint.style.display = isSeller ? 'block' : 'none';
        sellerTypeSelect.required = isSeller;
        sellerTypeSelect.disabled = !isSeller;
    }
    roleSelect.addEventListener('change', toggleSellerType);
    toggleSellerType();
</script>
@endsection
