@extends('layouts.botanical')

@section('title', 'Seller Dashboard')
@section('nav_variant', 'dashboard')

@section('content')
@php
    $statusLabels = [
        'pending_agreement' => 'Pending agreement',
        'rejected' => 'Rejected',
        'awaiting_payment' => 'Awaiting payment',
        'paid' => 'Paid',
        'shipped' => 'Shipped',
        'disputed' => 'Disputed',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
    ];
    $verificationStatus = $sellerProfile?->status ?? 'pending';
@endphp

{{-- Welcome Hero Banner --}}
<section class="scb-hero" style="background-image: url('{{ asset('images/seller-dashboard-hero.jpg') }}');">
    <div class="scb-hero-copy">
        <h1 class="scb-hero-title">Welcome, {{ auth()->user()->name }}!</h1>
        <p class="scb-hero-subtitle">
            Manage your products and protected transactions from your seller dashboard.
        </p>
        <div class="mt-3 d-flex align-items-center gap-2 flex-wrap">
            <a class="scb-pill-action scb-pill-action--solid" href="{{ route('products.create') }}">
                <span>Add Product</span>
            </a>
            <a class="scb-pill-action" href="{{ route('transactions.create') }}">
                <span>Create Transaction</span>
            </a>
            <a class="scb-pill-action" href="{{ route('seller.verification') }}">
                <span>Verification: {{ ucfirst(str_replace('_', ' ', $verificationStatus)) }}</span>
            </a>
        </div>
        <div class="scb-hero-rule" aria-hidden="true"></div>
    </div>
    <img
        class="scb-hero-mobile-art"
        src="{{ asset('images/seller-dashboard-hero.jpg') }}"
        alt="Seller storefront illustration"
    >
</section>

{{-- 3 KPI Stat Cards --}}
<section class="scb-stats-grid" aria-label="Seller summary metrics">
    <a class="scb-stat-card" href="{{ route('transactions.index', ['status' => 'pending_agreement']) }}">
        <span class="scb-stat-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="9"/>
                <polyline points="12 7.5 12 12 15.2 14"/>
            </svg>
        </span>
        <div class="scb-stat-body">
            <div class="scb-stat-label">Pending Transactions</div>
            <div class="scb-stat-value">{{ $pendingCount }}</div>
        </div>
        <span class="scb-stat-arrow" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="5" y1="12" x2="19" y2="12"/>
                <polyline points="12 5 19 12 12 19"/>
            </svg>
        </span>
    </a>

    <a class="scb-stat-card" href="{{ route('transactions.index', ['status' => 'completed']) }}">
        <span class="scb-stat-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="currentColor">
                <path d="M12 2.5C6.75 2.5 2.5 6.75 2.5 12S6.75 21.5 12 21.5 21.5 17.25 21.5 12 17.25 2.5 12 2.5zm-1.2 13.8l-3.9-3.9 1.5-1.5 2.4 2.4 5.3-5.3 1.5 1.5-6.8 6.8z"/>
            </svg>
        </span>
        <div class="scb-stat-body">
            <div class="scb-stat-label">Completed Transactions</div>
            <div class="scb-stat-value">{{ $completedCount }}</div>
        </div>
        <span class="scb-stat-arrow" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="5" y1="12" x2="19" y2="12"/>
                <polyline points="12 5 19 12 12 19"/>
            </svg>
        </span>
    </a>

    <a class="scb-stat-card" href="{{ route('disputes.index', ['status' => 'open']) }}">
        <span class="scb-stat-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="currentColor">
                <path d="M12 2.5C6.75 2.5 2.5 6.75 2.5 12S6.75 21.5 12 21.5 21.5 17.25 21.5 12 17.25 2.5 12 2.5zm1 14.5h-2v-2h2v2zm0-4h-2V7h2v6z"/>
            </svg>
        </span>
        <div class="scb-stat-body">
            <div class="scb-stat-label">Open Disputes</div>
            <div class="scb-stat-value">{{ $openDisputesCount }}</div>
        </div>
        <span class="scb-stat-arrow" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="5" y1="12" x2="19" y2="12"/>
                <polyline points="12 5 19 12 12 19"/>
            </svg>
        </span>
    </a>
</section>

{{-- Recent Transactions Panel --}}
<section class="scb-panel" aria-labelledby="recent-tx-heading">
    <div class="scb-panel-header">
        <h2 class="scb-panel-title" id="recent-tx-heading">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="4" y="3" width="16" height="18" rx="3"/>
                <line x1="8" y1="8.5" x2="16" y2="8.5"/>
                <line x1="8" y1="12.5" x2="16" y2="12.5"/>
                <line x1="8" y1="16.5" x2="12.5" y2="16.5"/>
            </svg>
            <span>Recent Transactions</span>
        </h2>

        <div class="scb-panel-actions">
            <a class="scb-pill-action scb-pill-action--solid" href="{{ route('products.create') }}">
                <span>Add Product</span>
            </a>
            <a class="scb-pill-action" href="{{ route('transactions.index') }}">
                <span>View All</span>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <polyline points="9 18 15 12 9 6"/>
                </svg>
            </a>
        </div>
    </div>

    @if ($transactions->isEmpty())
        <div class="scb-empty">
            <div class="scb-empty-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="5" width="18" height="14" rx="2"/>
                    <path d="M3 10h18"/>
                </svg>
            </div>
            <p>No transactions yet. Add a product, then create a transaction and share its link.</p>
            <a class="scb-pill-action scb-pill-action--solid" href="{{ route('transactions.create') }}">
                <span>Create Transaction</span>
            </a>
        </div>
    @else
        <div class="scb-table-wrap">
            <table class="scb-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Product</th>
                        <th>Buyer</th>
                        <th>Amount</th>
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
                                        <img
                                            class="scb-product-thumb"
                                            src="{{ asset('storage/' . $transaction->product->image) }}"
                                            alt="{{ $transaction->title }}"
                                        >
                                    @else
                                        <span class="scb-product-placeholder" aria-hidden="true">
                                            <svg viewBox="0 0 24 24" fill="currentColor">
                                                <path d="M12 2.8L3.5 7.2v9.6L12 21.2l8.5-4.4V7.2L12 2.8zm0 2.2l5.8 3-5.8 3-5.8-3 5.8-3zM5.5 9.6l5.5 2.8v6.2l-5.5-2.8V9.6zm13 6.2L13 18.6v-6.2l5.5-2.8v6.2z"/>
                                            </svg>
                                        </span>
                                    @endif
                                    <span class="scb-product-title">{{ $transaction->title }}</span>
                                </div>
                            </td>
                            <td>{{ $transaction->buyer ? $transaction->buyer->name : 'Waiting for buyer' }}</td>
                            <td>EGP {{ number_format($transaction->amount, 2) }}</td>
                            <td>
                                <span class="scb-status scb-status--{{ $transaction->status }}">
                                    {{ $statusLabels[$transaction->status] ?? ucfirst(str_replace('_', ' ', $transaction->status)) }}
                                </span>
                            </td>
                            <td>{{ $transaction->created_at ? $transaction->created_at->format('M d, Y') : '—' }}</td>
                            <td>
                                <a class="scb-btn-view" href="{{ route('transactions.show', $transaction) }}">
                                    <span>View Details</span>
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <polyline points="9 18 15 12 9 6"/>
                                    </svg>
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
@endsection
