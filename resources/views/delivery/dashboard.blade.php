@extends('layouts.app')

@section('title', 'Delivery Dashboard')

@section('content')
<section class="scb-hero scb-hero--plain">
    <div class="scb-hero-copy">
        <h1 class="scb-hero-title">Delivery Dashboard</h1>
        <p class="scb-hero-subtitle">Welcome, {{ auth()->user()->name }}. Manage your assigned deliveries and confirm handoff with buyer OTP.</p>
        <div class="scb-hero-rule" aria-hidden="true"></div>
    </div>
</section>

<section class="scb-stats-grid" style="grid-template-columns: repeat(2, minmax(0, 1fr));">
    <div class="scb-stat-card">
        <div class="scb-stat-body">
            <div class="scb-stat-label">Active / Pending Deliveries</div>
            <div class="scb-stat-value">{{ $pendingCount }}</div>
        </div>
    </div>
    <div class="scb-stat-card">
        <div class="scb-stat-body">
            <div class="scb-stat-label">Completed Deliveries</div>
            <div class="scb-stat-value">{{ $deliveredCount }}</div>
        </div>
    </div>
</section>

<section class="scb-panel">
    <div class="scb-panel-header">
        <h2 class="scb-panel-title">Assigned Transactions</h2>
    </div>

    @if ($assigned->isEmpty())
        <div class="scb-empty">
            <p>No transactions are assigned to your account yet.</p>
        </div>
    @else
        <div class="scb-table-wrap">
            <table class="scb-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Item</th>
                        <th>Recipient</th>
                        <th>Expected Date</th>
                        <th>Delivery Status</th>
                        <th>Order Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($assigned as $tx)
                        <tr>
                            <td>#{{ $tx->id }}</td>
                            <td class="fw-semibold">{{ $tx->title }}</td>
                            <td>
                                <div>{{ $tx->buyer?->name ?? '—' }}</div>
                                @if ($tx->buyer?->phone)
                                    <div class="scb-meta-sub">{{ $tx->buyer->phone }}</div>
                                @endif
                            </td>
                            <td>{{ $tx->expected_delivery_date->format('M d, Y') }}</td>
                            <td>
                                @if ($tx->delivery)
                                    @include('partials.status', ['status' => $tx->delivery->status])
                                @else
                                    <span class="text-muted small">Preparing</span>
                                @endif
                            </td>
                            <td>@include('partials.status', ['status' => $tx->status])</td>
                            <td>
                                <a class="scb-btn-view" href="{{ route('delivery.transactions.show', $tx) }}">Manage Delivery</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-3 d-flex justify-content-center">{{ $assigned->links() }}</div>
    @endif
</section>
@endsection
