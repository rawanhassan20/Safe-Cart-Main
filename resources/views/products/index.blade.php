@extends('layouts.app')

@section('title', 'My Products')

@section('content')
<section class="scb-hero" style="background-image: url('{{ asset('images/products-hero.jpg') }}');">
    <div class="scb-hero-copy">
        <h1 class="scb-hero-title">My Products</h1>
        <p class="scb-hero-subtitle">Manage your products and keep your store up to date.</p>
        <div class="scb-hero-rule" aria-hidden="true"></div>
    </div>
    <div class="scb-hero-cta">
        <a class="scb-pill-action scb-pill-action--solid" href="{{ route('products.create') }}">
            <span>Add New Product</span>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        </a>
    </div>
    <img class="scb-hero-mobile-art" src="{{ asset('images/products-hero.jpg') }}" alt="My Products illustration">
</section>

@php
    $sellerProfile = auth()->user()->sellerProfile;
    $canPublishProducts = $sellerProfile && ($sellerProfile->isReallyVerified()
        || (in_array(app()->environment(), ['local', 'testing'], true) && $sellerProfile->isDemoVerified()));
@endphp

@unless ($canPublishProducts)
    <div class="scb-alert scb-alert--warning d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span>Your seller account is currently <strong>{{ $sellerProfile ? ucfirst(str_replace('_', ' ', $sellerProfile->status)) : 'unverified' }}</strong>. Complete verification before adding or editing products.</span>
        <a class="scb-pill-action scb-pill-action--solid" href="{{ route('seller.verification') }}">Go to Seller Verification</a>
    </div>
@endunless

@if ($products->isEmpty())
    <section class="scb-panel">
        <div class="scb-empty">
            <div class="scb-empty-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 2.5L3 7.1v9.8l9 4.6 9-4.6V7.1l-9-4.6zm0 2.3l6.2 3.2-6.2 3.1-6.2-3.1L12 4.8zM5.2 9.7L11 12.6v6.5l-5.8-3V9.7zm13.6 6.4l-5.8 3v-6.5l5.8-2.9v6.4z"/></svg>
            </div>
            <p>You have no products yet. Add your first product to start creating protected transactions.</p>
            <a class="scb-pill-action scb-pill-action--solid" href="{{ route('products.create') }}">
                <span>Add New Product</span>
            </a>
        </div>
    </section>
@else
    <section class="scb-products-grid" aria-label="Seller product listings">
        @foreach ($products as $product)
            <article class="scb-product-card">
                <div class="scb-product-media">
                    @if ($product->image)
                        <img src="{{ asset('storage/' . $product->image) }}" alt="{{ $product->title }}">
                    @else
                        <div class="scb-product-media-empty" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 2.8L3.5 7.2v9.6L12 21.2l8.5-4.4V7.2L12 2.8zm0 2.2l5.8 3-5.8 3-5.8-3 5.8-3zM5.5 9.6l5.5 2.8v6.2l-5.5-2.8V9.6zm13 6.2L13 18.6v-6.2l5.5-2.8v6.2z"/></svg>
                            <span>No image</span>
                        </div>
                    @endif
                    <span class="scb-condition-tag">{{ $product->condition }}</span>
                </div>
                <div class="scb-product-body">
                    <h2 class="scb-product-name">{{ $product->title }}</h2>
                    <p class="scb-product-desc">{{ Str::limit($product->description, 95) }}</p>
                    <div class="scb-product-price">EGP {{ number_format($product->price, 2) }}</div>
                    @if ($product->category)
                        <p class="scb-product-desc">{{ $product->category }}</p>
                    @endif
                    @if (!is_null($product->quantity))
                        <p class="scb-product-desc">Quantity: {{ $product->quantity }}</p>
                    @endif
                    <div class="scb-product-actions">
                        <a class="scb-edit-btn" href="{{ route('products.edit', $product) }}">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 013 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                            <span>Edit</span>
                        </a>
                        <form method="POST" action="{{ route('products.destroy', $product) }}" data-confirm="Delete &quot;{{ $product->title }}&quot;? Products linked to existing transactions cannot be deleted.">
                            @csrf
                            @method('DELETE')
                            <button class="scb-icon-delete-btn" type="submit" title="Delete {{ $product->title }}" aria-label="Delete {{ $product->title }}">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <polyline points="3 6 5 6 21 6"/>
                                    <path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/>
                                    <path d="M10 11v6M14 11v6"/>
                                    <path d="M9 6V4a1 1 0 011-1h4a1 1 0 011 1v2"/>
                                </svg>
                            </button>
                        </form>
                    </div>
                </div>
            </article>
        @endforeach
    </section>

    <div class="mt-4 d-flex justify-content-center">{{ $products->links() }}</div>
@endif
@endsection
