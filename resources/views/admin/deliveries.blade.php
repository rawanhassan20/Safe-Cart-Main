@extends('layouts.app')

@section('title', 'Delivery Management')

@section('content')
<section class="scb-hero scb-hero--plain">
    <div class="scb-hero-copy">
        <h1 class="scb-hero-title">Delivery Account Management</h1>
        <p class="scb-hero-subtitle">Create, activate, or deactivate delivery accounts and track assigned orders.</p>
        <div class="scb-hero-rule" aria-hidden="true"></div>
    </div>
</section>

<div class="row g-3">
    <div class="col-lg-4">
        <section class="scb-panel h-100 mb-0">
            <h2 class="scb-panel-title mb-3">Create Delivery Account</h2>
            <form method="POST" action="{{ route('admin.deliveries.store') }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label" for="name">Full Name</label>
                    <input id="name" type="text" name="name" class="form-control" value="{{ old('name') }}" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="email">Email Address</label>
                    <input id="email" type="email" name="email" class="form-control" value="{{ old('email') }}" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="phone">Phone Number</label>
                    <input id="phone" type="text" name="phone" class="form-control" value="{{ old('phone') }}" maxlength="30" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="password">Password (min. 8 characters)</label>
                    <input id="password" type="password" name="password" class="form-control" minlength="8" required>
                </div>
                <button type="submit" class="btn btn-sc-primary w-100">Create Delivery Account</button>
            </form>
        </section>
    </div>

    <div class="col-lg-8">
        <section class="scb-panel h-100 mb-0">
            <div class="scb-panel-header">
                <h2 class="scb-panel-title">Delivery Accounts ({{ $deliveryAccounts->count() }})</h2>
                <a class="scb-pill-action" href="{{ route('admin.transactions') }}">Assign to Transactions</a>
            </div>

            @if ($deliveryAccounts->isEmpty())
                <p class="text-muted mb-0">No delivery accounts yet. Create one using the form on the left.</p>
            @else
                <div class="scb-table-wrap">
                    <table class="scb-table" style="min-width: 560px;">
                        <thead>
                            <tr>
                                <th>Courier</th>
                                <th>Phone</th>
                                <th>Status</th>
                                <th>Assigned</th>
                                <th>Pending</th>
                                <th>Delivered</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($deliveryAccounts as $acc)
                                <tr>
                                    <td>
                                        <div class="fw-semibold">{{ $acc->name }}</div>
                                        <div class="scb-meta-sub">{{ $acc->email }}</div>
                                    </td>
                                    <td>{{ $acc->phone ?: '—' }}</td>
                                    <td>
                                        <span class="scb-status {{ $acc->is_active ? 'scb-status--approved' : 'scb-status--rejected' }}">
                                            {{ $acc->is_active ? 'Active' : 'Inactive' }}
                                        </span>
                                    </td>
                                    <td>{{ $acc->assigned_deliveries_count }}</td>
                                    <td>{{ $acc->pending_count }}</td>
                                    <td>{{ $acc->delivered_count }}</td>
                                    <td>
                                        <form method="POST" action="{{ route('admin.deliveries.toggle', $acc) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-sm {{ $acc->is_active ? 'btn-outline-danger' : 'btn-outline-primary' }}">
                                                {{ $acc->is_active ? 'Deactivate' : 'Activate' }}
                                            </button>
                                        </form>
                                    </td>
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
