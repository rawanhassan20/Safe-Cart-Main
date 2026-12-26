@extends('layouts.app')

@section('title', 'Transactions')

@section('content')
@php
    $role = auth()->user()->role;
    $currentStatus = (string) request('status', '');
    $heading = match ($role) {
        'seller' => 'Transactions',
        'buyer' => 'My Purchases',
        default => 'All Transactions',
    };
    $subtitle = match ($role) {
        'seller' => 'Track all your transactions, payments, and delivery status.',
        'buyer' => 'Review your protected purchases and delivery progress.',
        default => 'Monitor every transaction across Safe Cart.',
    };
    $filterPills = [
        '' => 'All',
        'pending' => 'Pending',
        'completed' => 'Completed',
        'on_hold' => 'On Hold',
        'disputed' => 'Disputed',
        'rejected' => 'Rejected',
        'cancelled' => 'Cancelled',
    ];
@endphp

<section class="scb-hero" style="background-image: url('{{ asset('images/transactions-hero.jpg') }}');">
    <div class="scb-hero-copy">
        <h1 class="scb-hero-title">{{ $heading }}</h1>
        <p class="scb-hero-subtitle">{{ $subtitle }}</p>
        <div class="scb-hero-rule" aria-hidden="true"></div>
    </div>
    <div class="scb-hero-cta">
        @if ($role === 'seller')
            <a class="scb-pill-action scb-pill-action--solid" href="{{ route('transactions.create') }}">
                <span>Create Transaction</span>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            </a>
        @elseif ($role === 'buyer')
            <a class="scb-pill-action scb-pill-action--solid" href="{{ route('transactions.external.create') }}">
                <span>Buy with Safe Cart</span>
            </a>
        @endif
    </div>
    <img class="scb-hero-mobile-art" src="{{ asset('images/transactions-hero.jpg') }}" alt="Transactions illustration">
</section>

<section class="scb-panel">
    <div class="scb-filter-bar">
        <div class="scb-filter-pills" role="navigation" aria-label="Filter transactions by status">
            @foreach ($filterPills as $value => $label)
                <a class="scb-filter-pill {{ $currentStatus === $value ? 'is-active' : '' }}"
                   href="{{ route('transactions.index', array_filter(['status' => $value, 'q' => request('q')])) }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('transactions.index') }}" class="scb-search-form">
            @if ($currentStatus !== '')
                <input type="hidden" name="status" value="{{ $currentStatus }}">
            @endif
            <label class="visually-hidden" for="txSearch">Search transactions</label>
            <input id="txSearch" type="search" name="q" class="scb-search-input"
                   placeholder="Search product, buyer, or #ID" value="{{ request('q') }}">
            <button class="scb-pill-action scb-pill-action--solid" type="submit">Search</button>
        </form>
    </div>

    @if ($transactions->isEmpty())
        <div class="scb-empty">
            <div class="scb-empty-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="5" width="18" height="14" rx="2"/>
                    <path d="M3 10h18"/>
                </svg>
            </div>
            <p>No transactions found{{ $currentStatus !== '' || request()->filled('q') ? ' matching your current filter.' : ' yet.' }}</p>
            @if ($currentStatus !== '' || request()->filled('q'))
                <a class="scb-pill-action" href="{{ route('transactions.index') }}">Clear filters</a>
            @elseif ($role === 'seller')
                <a class="scb-pill-action scb-pill-action--solid" href="{{ route('transactions.create') }}">Create Transaction</a>
            @endif
        </div>
    @else
        <div class="scb-table-wrap">
            <table class="scb-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Product</th>
                        <th>{{ $role === 'buyer' ? 'Seller' : 'Buyer' }}</th>
                        <th>Amount</th>
                        <th>Payment</th>
                        <th>Delivery</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($transactions as $transaction)
                        <tr>
                            <td>#{{ $transaction->id }}</td>
                            <td>
                                <div class="scb-product-cell">
                                    @if ($transaction->product && $transaction->product->image)
                                        <img class="scb-product-thumb" src="{{ asset('storage/' . $transaction->product->image) }}" alt="{{ $transaction->title }}">
                                    @else
                                        <span class="scb-product-placeholder" aria-hidden="true">
                                            <svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 2.8L3.5 7.2v9.6L12 21.2l8.5-4.4V7.2L12 2.8zm0 2.2l5.8 3-5.8 3-5.8-3 5.8-3zM5.5 9.6l5.5 2.8v6.2l-5.5-2.8V9.6zm13 6.2L13 18.6v-6.2l5.5-2.8v6.2z"/></svg>
                                        </span>
                                    @endif
                                    <div>
                                        <div class="scb-product-title">{{ $transaction->title }}</div>
                                        @if ($role === 'admin')
                                            <div class="scb-meta-sub">Seller: {{ $transaction->seller->displayName() }}</div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td>
                                @if ($role === 'buyer')
                                    {{ $transaction->seller->displayName() }}
                                @else
                                    {{ $transaction->buyer?->name ?? 'Waiting for buyer' }}
                                @endif
                            </td>
                            <td class="fw-semibold">EGP {{ number_format($transaction->amount, 2) }}</td>
                            <td>
                                @if ($transaction->payment)
                                    @include('partials.status', ['status' => $transaction->payment->status])
                                @else
                                    <span class="text-muted small">Unpaid</span>
                                @endif
                            </td>
                            <td>
                                @if ($transaction->delivery)
                                    @include('partials.status', ['status' => $transaction->delivery->status])
                                @else
                                    <span class="text-muted small">—</span>
                                @endif
                            </td>
                            <td>@include('partials.status', ['status' => $transaction->status])</td>
                            <td>
                                <div>{{ $transaction->created_at ? $transaction->created_at->format('M d, Y') : '—' }}</div>
                                <div class="scb-meta-sub">Due {{ $transaction->expected_delivery_date->format('M d') }}</div>
                            </td>
                            <td>
                                <a class="scb-btn-view" href="{{ route('transactions.show', $transaction) }}">
                                    <span>View</span>
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"/></svg>
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-3 d-flex justify-content-center">{{ $transactions->links() }}</div>
    @endif
</section>
@endsection
