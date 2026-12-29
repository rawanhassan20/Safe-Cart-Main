@extends('layouts.app')

@section('title', 'Explore Products')

@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
    <h1 class="h3 mb-0">Explore Products</h1>
    @if (auth()->check() && auth()->user()->role === 'buyer')
        <a class="btn btn-outline-primary" href="{{ route('transactions.external.create') }}">Create a Transaction Using a Product Link</a>
    @endif
</div>
<p class="text-muted mb-3">
    Browse beauty products from well-known global brands.
</p>

<form method="GET" action="{{ route('catalog.index') }}" class="row g-2 mb-4">
    <div class="col-md-9">
        <label class="visually-hidden" for="catalogSearch">Search products</label>
        <input id="catalogSearch" type="search" name="q" class="form-control"
               placeholder="Search products (e.g. CeraVe, L'Oréal, Maybelline)"
               value="{{ $query }}">
    </div>
    <div class="col-md-3">
        <button class="btn btn-sc-primary w-100" type="submit">Search</button>
    </div>
</form>

@if ($sampleProducts->isEmpty())
    <div class="card sc-card p-5 text-center text-muted">
        @if ($query !== '')
            <p class="mb-1 fw-semibold">No sample products found for "{{ $query }}".</p>
            <p class="mb-0 small">Try a different product name or brand.</p>
        @else
            <p class="mb-1 fw-semibold">No sample products available yet.</p>
            <p class="mb-0 small">Please check back later.</p>
        @endif
    </div>
@else
    <p class="text-muted">{{ $sampleProducts->count() }} product(s) available</p>

    <div class="row g-3">
        @foreach ($sampleProducts as $product)
            <div class="col-sm-6 col-lg-4">
                <div class="card sc-card h-100">
                    @php
                        $hasImage = $product->image
                            && \Illuminate\Support\Facades\Storage::disk('public')->exists($product->image);
                        // Explore Products display only: this existing sample product is
                        // presented as Chocolate Gift (its image file was replaced in the
                        // project files). The database record keeps its original name.
                        $isChocolateGift = $product->image === 'products/cerave-hydrating-cleanser-sample.webp';
                        $displayTitle = $isChocolateGift ? 'Chocolate Gift' : $product->title;
                        $displayDescription = $isChocolateGift
                            ? 'A sweet little gift made to express love, spread happiness, and make every moment more special.'
                            : $product->description;
                    @endphp
                    @if ($hasImage)
                        <img class="card-img-top" style="height:200px;object-fit:contain;background:#fff"
                             src="{{ asset('storage/' . ltrim($product->image, '/')) }}" alt="{{ $displayTitle }}">
                    @else
                        <div class="card-img-top d-flex flex-column align-items-center justify-content-center text-muted gap-1"
                             style="height:200px;background:var(--scb-sage-tint)">
                            <svg width="40" height="40" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" style="color:var(--scb-sage-mid)">
                                <path d="M12 2.8L3.5 7.2v9.6L12 21.2l8.5-4.4V7.2L12 2.8zm0 2.2l5.8 3-5.8 3-5.8-3 5.8-3zM5.5 9.6l5.5 2.8v6.2l-5.5-2.8V9.6zm13 6.2L13 18.6v-6.2l5.5-2.8v6.2z"/>
                            </svg>
                            <span class="small">No product image</span>
                        </div>
                    @endif
                    <div class="card-body d-flex flex-column">
                        <h5 class="card-title">{{ $displayTitle }}</h5>
                        <p class="card-text text-muted">{{ Str::limit($displayDescription, 120) }}</p>
                        <p class="fw-bold mb-1">EGP {{ number_format($product->price, 2) }}</p>
                        <p class="small text-muted mb-3">Condition: {{ ucfirst($product->condition) }}</p>

                        <div class="mt-auto">
                            @auth
                                @if (auth()->user()->role === 'buyer')
                                    <form method="POST" action="{{ route('transactions.buySample', $product) }}" class="d-grid gap-2">
                                        @csrf
                                        <label class="form-label small mb-1" for="edd-{{ $product->id }}">Expected delivery date</label>
                                        <input id="edd-{{ $product->id }}" type="date" name="expected_delivery_date"
                                               class="form-control form-control-sm"
                                               min="{{ now()->toDateString() }}" required>
                                        <button type="submit" class="btn btn-sc-primary btn-sm">Buy</button>
                                    </form>
                                @else
                                    <div class="alert alert-light border small mb-0">Only buyers can purchase products.</div>
                                @endif
                            @else
                                <a class="btn btn-sm btn-outline-primary" href="{{ route('login') }}">Log in as buyer to purchase</a>
                            @endauth
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endif
@endsection
