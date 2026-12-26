@extends('layouts.app')

@section('title', 'Admin Reports')

@section('content')
<section class="scb-hero scb-hero--plain">
    <div class="scb-hero-copy">
        <h1 class="scb-hero-title">Admin Reports</h1>
        <p class="scb-hero-subtitle">Live transaction, payment, dispute, and delivery metrics from the database.</p>
        <div class="scb-hero-rule" aria-hidden="true"></div>
    </div>
    <div class="scb-hero-cta">
        <a class="scb-pill-action scb-pill-action--solid"
           href="{{ route('admin.reports.export', array_filter($filters)) }}">
            <span>Export CSV</span>
        </a>
    </div>
</section>

{{-- Filters --}}
<section class="scb-panel">
    <form method="GET" action="{{ route('admin.reports') }}" class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label" for="from">From date</label>
            <input id="from" type="date" name="from" class="form-control" value="{{ $filters['from'] ?? '' }}">
        </div>
        <div class="col-md-3">
            <label class="form-label" for="to">To date</label>
            <input id="to" type="date" name="to" class="form-control" value="{{ $filters['to'] ?? '' }}">
        </div>
        <div class="col-md-2">
            <label class="form-label" for="status">Transaction status</label>
            <select id="status" name="status" class="form-select">
                <option value="">All</option>
                @foreach (['pending_agreement','awaiting_payment','paid','shipped','disputed','completed','rejected','cancelled'] as $s)
                    <option value="{{ $s }}" {{ ($filters['status'] ?? '') === $s ? 'selected' : '' }}>
                        {{ ucfirst(str_replace('_', ' ', $s)) }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label" for="delivery_status">Delivery status</label>
            <select id="delivery_status" name="delivery_status" class="form-select">
                <option value="">All</option>
                @foreach (['preparing','shipped','in_transit','out_for_delivery','delivered'] as $ds)
                    <option value="{{ $ds }}" {{ ($filters['delivery_status'] ?? '') === $ds ? 'selected' : '' }}>
                        {{ ucfirst(str_replace('_', ' ', $ds)) }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-sc-primary w-100">Apply</button>
            <a href="{{ route('admin.reports') }}" class="btn btn-outline-secondary">Reset</a>
        </div>
    </form>
</section>

{{-- Overview Cards --}}
<section class="row g-3 mb-4" aria-label="Overview metrics">
    <div class="col-6 col-md-4 col-lg-2">
        <div class="card sc-card p-3 h-100">
            <div class="text-muted small">Total transactions</div>
            <div class="fs-4 fw-bold scb-serif">{{ $overview['total_transactions'] }}</div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-lg-2">
        <div class="card sc-card p-3 h-100">
            <div class="text-muted small">Completed</div>
            <div class="fs-4 fw-bold scb-serif">{{ $overview['completed_transactions'] }}</div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-lg-2">
        <div class="card sc-card p-3 h-100">
            <div class="text-muted small">Pending / in progress</div>
            <div class="fs-4 fw-bold scb-serif">{{ $overview['in_progress_transactions'] }}</div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-lg-2">
        <div class="card sc-card p-3 h-100">
            <div class="text-muted small">Held payments</div>
            <div class="fs-4 fw-bold scb-serif">{{ $overview['held_payments'] }}</div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-lg-2">
        <div class="card sc-card p-3 h-100">
            <div class="text-muted small">Released payments</div>
            <div class="fs-4 fw-bold scb-serif">{{ $overview['released_payments'] }}</div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-lg-2">
        <div class="card sc-card p-3 h-100">
            <div class="text-muted small">Refunded payments</div>
            <div class="fs-4 fw-bold scb-serif">{{ $overview['refunded_payments'] }}</div>
        </div>
    </div>
</section>

{{-- Transactions Report --}}
<section class="scb-panel">
    <div class="scb-panel-header">
        <h2 class="scb-panel-title">Transactions Report</h2>
        <span class="text-muted small">{{ $transactions->total() }} matching record(s)</span>
    </div>

    @if ($transactions->isEmpty())
        <p class="text-muted mb-0">No transactions match the selected filters.</p>
    @else
        <div class="scb-table-wrap">
            <table class="scb-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Buyer</th>
                        <th>Seller</th>
                        <th>Amount</th>
                        <th>Transaction Status</th>
                        <th>Delivery Status</th>
                        <th>Created</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($transactions as $tx)
                        <tr>
                            <td>#{{ $tx->id }}</td>
                            <td>{{ $tx->buyer?->name ?? '—' }}</td>
                            <td>{{ $tx->seller?->displayName() ?? '—' }}</td>
                            <td class="fw-semibold">EGP {{ number_format($tx->amount, 2) }}</td>
                            <td>@include('partials.status', ['status' => $tx->status])</td>
                            <td>
                                @if ($tx->delivery)
                                    @include('partials.status', ['status' => $tx->delivery->status])
                                @else
                                    <span class="text-muted small">—</span>
                                @endif
                            </td>
                            <td>{{ $tx->created_at?->format('M d, Y') ?? '—' }}</td>
                            <td><a class="scb-btn-view" href="{{ route('transactions.show', $tx) }}">View</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-3 d-flex justify-content-center">{{ $transactions->links() }}</div>
    @endif
</section>

{{-- Disputes Report & Delivery Report --}}
<div class="row g-3">
    <div class="col-lg-5">
        <section class="scb-panel h-100 mb-0">
            <h2 class="scb-panel-title mb-3">Disputes Report</h2>
            <div class="scb-doc-list">
                <div class="scb-doc-item"><span>Total disputes</span><strong>{{ $disputesReport['total'] }}</strong></div>
                <div class="scb-doc-item"><span>Open / Under review</span><strong>{{ $disputesReport['open'] }}</strong></div>
                <div class="scb-doc-item"><span>Resolved</span><strong>{{ $disputesReport['resolved'] }}</strong></div>
                <div class="scb-doc-item"><span>Outcome: Release to seller</span><strong>{{ $disputesReport['release_seller'] }}</strong></div>
                <div class="scb-doc-item"><span>Outcome: Refund buyer</span><strong>{{ $disputesReport['refund_buyer'] }}</strong></div>
                <div class="scb-doc-item"><span>Outcome: No action</span><strong>{{ $disputesReport['no_action'] }}</strong></div>
            </div>
        </section>
    </div>

    <div class="col-lg-7">
        <section class="scb-panel h-100 mb-0">
            <div class="scb-panel-header">
                <h2 class="scb-panel-title">Delivery Report</h2>
                <a class="scb-pill-action" href="{{ route('admin.deliveries') }}">Manage Delivery Accounts</a>
            </div>
            @if ($deliveryAccounts->isEmpty())
                <p class="text-muted mb-0">No delivery accounts created yet.</p>
            @else
                <div class="scb-table-wrap">
                    <table class="scb-table" style="min-width: 480px;">
                        <thead>
                            <tr>
                                <th>Delivery Account</th>
                                <th>Status</th>
                                <th>Assigned</th>
                                <th>Delivered</th>
                                <th>Pending</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($deliveryAccounts as $acc)
                                <tr>
                                    <td>
                                        <div class="fw-semibold">{{ $acc->name }}</div>
                                        <div class="scb-meta-sub">{{ $acc->email }}</div>
                                    </td>
                                    <td>
                                        <span class="scb-status {{ $acc->is_active ? 'scb-status--approved' : 'scb-status--rejected' }}">
                                            {{ $acc->is_active ? 'Active' : 'Inactive' }}
                                        </span>
                                    </td>
                                    <td>{{ $acc->assigned_count }}</td>
                                    <td>{{ $acc->delivered_count }}</td>
                                    <td>{{ $acc->pending_count }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
</div>
@endsection
