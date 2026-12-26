@extends('layouts.app')

@section('title', 'My Profile')

@section('content')
<section class="scb-hero" style="background-image: url('{{ asset('images/profile-hero.jpg') }}');">
    <div class="scb-hero-copy">
        <h1 class="scb-hero-title">My Profile</h1>
        <p class="scb-hero-subtitle">Manage your personal information and account settings.</p>
        <div class="scb-hero-rule" aria-hidden="true"></div>
    </div>
    <img class="scb-hero-mobile-art" src="{{ asset('images/profile-hero.jpg') }}" alt="Profile illustration">
</section>

<section class="scb-profile-panel">
    <div class="scb-panel-header mb-2">
        <h2 class="scb-panel-title">
            @if ($user->role === 'buyer')
                Buyer profile
            @elseif ($user->role === 'seller' && $profile)
                {{ $profile->seller_type === 'business' ? 'Business seller profile' : 'Individual seller profile' }}
            @elseif ($user->role === 'seller')
                Seller profile
            @else
                Admin details
            @endif
        </h2>
        <span class="scb-status scb-status--approved">{{ ucfirst($user->role) }} account</span>
    </div>
    <p class="text-muted small mb-3">Account type cannot be changed here. Password information is never displayed.</p>

    {{-- Read-only Account Summary --}}
    <div class="mb-4">
        <div class="scb-profile-row">
            <div class="scb-profile-label">Account name</div>
            <div class="scb-profile-readonly">{{ $user->name }}</div>
        </div>
        <div class="scb-profile-row">
            <div class="scb-profile-label">Email address</div>
            <div class="scb-profile-readonly">{{ $user->email }}</div>
        </div>
        <div class="scb-profile-row">
            <div class="scb-profile-label">Phone</div>
            <div class="scb-profile-readonly">{{ $user->phone ?: '—' }}</div>
        </div>

        @if ($user->role === 'seller' && $profile)
            <div class="scb-profile-row">
                <div class="scb-profile-label">{{ $profile->seller_type === 'business' ? 'Business / legal name' : 'Legal name' }}</div>
                <div class="scb-profile-readonly">{{ $profile->legal_name }}</div>
            </div>
            <div class="scb-profile-row">
                <div class="scb-profile-label">Display name</div>
                <div class="scb-profile-readonly">{{ $profile->display_name }}</div>
            </div>
            <div class="scb-profile-row">
                <div class="scb-profile-label">Seller type</div>
                <div class="scb-profile-readonly">{{ ucfirst($profile->seller_type) }}</div>
            </div>
            <div class="scb-profile-row">
                <div class="scb-profile-label">Contact email</div>
                <div class="scb-profile-readonly">{{ $profile->contact_email }}</div>
            </div>
            <div class="scb-profile-row">
                <div class="scb-profile-label">Contact phone</div>
                <div class="scb-profile-readonly">{{ $profile->contact_phone ?: '—' }}</div>
            </div>
            <div class="scb-profile-row">
                <div class="scb-profile-label">Verification status</div>
                <div>@include('partials.status', ['status' => $profile->status])</div>
            </div>
        @elseif ($user->role === 'seller')
            <p class="text-muted small mt-2 mb-0">No seller profile is linked to this account yet.</p>
        @endif
    </div>

    <hr class="my-4" style="border-color: var(--scb-border);">

    {{-- Editable Form --}}
    <h2 class="scb-panel-title mb-3">Update Profile</h2>
    <form method="POST" action="{{ route('profile.update') }}">
        @csrf

        <div class="scb-profile-row">
            <label class="scb-profile-label mb-0" for="name">Full Name</label>
            <input id="name" type="text" name="name" class="form-control" value="{{ old('name', $user->name) }}" maxlength="255" required>
        </div>

        <div class="scb-profile-row">
            <label class="scb-profile-label mb-0" for="phone">Phone Number</label>
            <input id="phone" type="text" name="phone" class="form-control" value="{{ old('phone', $user->phone) }}" maxlength="30" placeholder="+2010...">
        </div>

        @if ($user->role === 'seller' && $profile)
            <div class="scb-profile-row">
                <label class="scb-profile-label mb-0" for="display_name">Display Name</label>
                <input id="display_name" type="text" name="display_name" class="form-control" value="{{ old('display_name', $profile->display_name) }}" maxlength="255" required>
            </div>
            <div class="scb-profile-row">
                <label class="scb-profile-label mb-0" for="contact_phone">Contact Phone</label>
                <input id="contact_phone" type="text" name="contact_phone" class="form-control" value="{{ old('contact_phone', $profile->contact_phone) }}" maxlength="30" placeholder="+2010...">
            </div>
        @endif

        <div class="mt-4 d-flex justify-content-center">
            <button class="btn btn-sc-primary btn-lg px-5" type="submit">Update Profile</button>
        </div>
    </form>
</section>
@endsection
