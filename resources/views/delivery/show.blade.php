@extends('layouts.app')

@section('title', 'Delivery #' . $transaction->id)

@section('content')
@php
    $openDispute = $transaction->hasOpenDispute();
    $deliveryStatus = $transaction->delivery->status ?? 'preparing';
@endphp

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <div>
        <h1 class="h3 mb-0">Delivery #{{ $transaction->id }} — {{ $transaction->title }}</h1>
        <p class="text-muted small mb-0">Assigned {{ $transaction->delivery_assigned_at?->format('M d, Y H:i') ?? '' }}</p>
    </div>
    <div class="d-flex gap-2 align-items-center">
        @include('partials.status', ['status' => $transaction->status])
        <a class="btn btn-outline-secondary btn-sm" href="{{ route('delivery.dashboard') }}">Back to Dashboard</a>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card sc-card p-3 h-100">
            <h2 class="h5 mb-3">Delivery Details</h2>
            <dl class="row mb-0">
                <dt class="col-sm-5">Order</dt><dd class="col-sm-7">#{{ $transaction->id }} — {{ $transaction->title }}</dd>
                <dt class="col-sm-5">Recipient</dt><dd class="col-sm-7">{{ $transaction->buyer?->name ?? '—' }}</dd>
                <dt class="col-sm-5">Recipient phone</dt><dd class="col-sm-7">{{ $transaction->buyer?->phone ?? '—' }}</dd>
                <dt class="col-sm-5">Seller</dt><dd class="col-sm-7">{{ $transaction->seller?->displayName() ?? '—' }}</dd>
                <dt class="col-sm-5">Expected delivery</dt><dd class="col-sm-7">{{ $transaction->expected_delivery_date->format('d M Y') }}</dd>
                <dt class="col-sm-5">Delivery status</dt><dd class="col-sm-7">@include('partials.status', ['status' => $deliveryStatus])</dd>
                <dt class="col-sm-5">Tracking info</dt><dd class="col-sm-7">{{ $transaction->delivery->tracking_info ?? '—' }}</dd>
            </dl>
        </div>
    </div>

    <div class="col-lg-6">
        @if ($openDispute)
            <div class="alert alert-danger">An open dispute pauses delivery updates and OTP confirmation.</div>
        @elseif (in_array($transaction->status, ['paid', 'shipped'], true))
            <div class="card sc-card p-3 mb-3">
                <h2 class="h5 mb-3">Update Delivery Status</h2>
                <form method="POST" action="{{ route('delivery.transactions.updateDelivery', $transaction) }}">
                    @csrf
                    <div class="mb-3">
                        @foreach (['preparing' => 'Preparing', 'shipped' => 'Shipped', 'in_transit' => 'In transit', 'out_for_delivery' => 'Out for Delivery', 'delivered' => 'Delivered (sends in-app OTP to buyer)'] as $value => $label)
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="delivery_status"
                                       id="del_{{ $value }}" value="{{ $value }}"
                                       {{ $deliveryStatus === $value ? 'checked' : '' }}>
                                <label class="form-check-label" for="del_{{ $value }}">{{ $label }}</label>
                            </div>
                        @endforeach
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="tracking_info">Tracking note</label>
                        <input id="tracking_info" type="text" name="tracking_info" class="form-control"
                               value="{{ $transaction->delivery->tracking_info ?? '' }}" placeholder="e.g. Courier out for delivery">
                    </div>
                    <button class="btn btn-sc-primary" type="submit">Save Delivery Update</button>
                </form>
            </div>

            @if ($deliveryStatus === 'delivered')
                <div class="card sc-card p-3 border-primary">
                    <h2 class="h5 mb-2">Complete Delivery with Buyer OTP</h2>
                    <p class="small text-muted mb-3">Enter the 6-digit confirmation code provided by the buyer upon handoff.</p>
                    <form method="POST" action="{{ route('delivery.transactions.confirmDelivery', $transaction) }}" class="row g-2 align-items-end">
                        @csrf
                        <div class="col-sm-7">
                            <label class="form-label" for="otp">6-digit OTP</label>
                            <input id="otp" type="text" name="otp" inputmode="numeric" maxlength="6" class="form-control" required>
                        </div>
                        <div class="col-sm-5">
                            <button class="btn btn-success w-100" type="submit">Complete Delivery</button>
                        </div>
                    </form>
                </div>
            @endif
        @else
            <div class="card sc-card p-3">
                <p class="mb-0 text-muted">This delivery is <strong>{{ ucfirst($transaction->status) }}</strong> and no further updates are needed.</p>
            </div>
        @endif
    </div>
</div>
@endsection
