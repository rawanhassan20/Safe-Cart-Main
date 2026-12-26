@extends('layouts.app')

@section('title', 'Admin Dashboard')

@section('content')
<h1 class="h3 mb-3">Admin dashboard</h1>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-3"><div class="card sc-card p-3"><div class="text-muted small">Users</div><div class="fs-2 fw-bold">{{ $usersCount }}</div></div></div>
    <div class="col-6 col-md-3"><div class="card sc-card p-3"><div class="text-muted small">Transactions</div><div class="fs-2 fw-bold">{{ $transactionsCount }}</div></div></div>
    <div class="col-6 col-md-3"><div class="card sc-card p-3"><div class="text-muted small">Open disputes</div><div class="fs-2 fw-bold text-danger">{{ $openDisputesCount }}</div></div></div>
    <div class="col-6 col-md-3"><div class="card sc-card p-3"><div class="text-muted small">Delivery accounts</div><div class="fs-2 fw-bold">{{ $deliveryUsersCount }}</div></div></div>
</div>

<div class="d-flex gap-2 mb-4 flex-wrap">
    <a class="btn btn-sc-primary" href="{{ route('admin.reports') }}">Admin Reports</a>
    <a class="btn btn-outline-primary" href="{{ route('admin.deliveries') }}">Delivery Management</a>
    <a class="btn btn-outline-primary" href="{{ route('admin.transactions') }}">All transactions</a>
    <a class="btn btn-outline-primary" href="{{ route('admin.users') }}">Manage users</a>
    <a class="btn btn-outline-primary" href="{{ route('admin.verifications') }}">Seller verifications</a>
    <a class="btn btn-outline-danger" href="{{ route('disputes.index') }}">Disputes</a>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-6">
        <div class="card sc-card p-3 h-100">
            <h2 class="h5 mb-3">Recent transactions</h2>
            @forelse ($recentTransactions as $transaction)
                <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                    <div>
                        <a href="{{ route('transactions.show', $transaction) }}">#{{ $transaction->id }} {{ $transaction->title }}</a>
                        @if ($transaction->deliveryUser)
                            <div class="small text-muted">Courier: {{ $transaction->deliveryUser->name }}</div>
                        @endif
                    </div>
                    <span>@include('partials.status', ['status' => $transaction->status])</span>
                </div>
            @empty
                <p class="text-muted mb-0">None yet.</p>
            @endforelse
        </div>
    </div>
    <div class="col-md-6">
        <div class="card sc-card p-3 h-100">
            <h2 class="h5 mb-3">Recent disputes</h2>
            @forelse ($recentDisputes as $dispute)
                <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                    <a href="{{ route('disputes.show', $dispute) }}">#{{ $dispute->id }} {{ $dispute->title }}</a>
                    <span>@include('partials.status', ['status' => $dispute->status])</span>
                </div>
            @empty
                <p class="text-muted mb-0">None yet.</p>
            @endforelse
        </div>
    </div>
</div>

<div class="card sc-card p-3">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <h2 class="h5 mb-0">Delivery Management</h2>
        <a class="btn btn-sm btn-sc-primary" href="{{ route('admin.deliveries') }}">Create / Manage Delivery Accounts</a>
    </div>
    @if ($deliveryAccounts->isEmpty())
        <p class="text-muted mb-0">No delivery accounts created yet.</p>
    @else
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Status</th>
                        <th>Assigned Transactions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($deliveryAccounts as $acc)
                        <tr>
                            <td class="fw-semibold">{{ $acc->name }}</td>
                            <td>{{ $acc->email }}</td>
                            <td>{{ $acc->phone ?: '—' }}</td>
                            <td>
                                <span class="scb-status {{ $acc->is_active ? 'scb-status--approved' : 'scb-status--rejected' }}">
                                    {{ $acc->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td>{{ $acc->assigned_deliveries_count }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
