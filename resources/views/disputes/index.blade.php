@extends('layouts.app')

@section('title', 'Disputes')

@section('content')
@php
    $currentStatus = $currentStatus ?? (string) request('status', '');
    $currentType = $currentType ?? (string) request('type', '');
    $user = auth()->user();
    $role = $user->role;
    $subtitle = match ($role) {
        'seller' => 'Review disputes you created and disputes filed against you.',
        'buyer' => 'Track your open and resolved disputes and review admin decisions.',
        default => 'Review and resolve disputes escalated across Safe Cart.',
    };
    $statusQuery = $role === 'seller' && $currentType !== '' ? ['type' => $currentType] : [];
    $typeQuery = $currentStatus !== '' ? ['status' => $currentStatus] : [];
@endphp

<section class="scb-hero" style="background-image: url('{{ asset('images/disputes-hero.jpg') }}');">
    <div class="scb-hero-copy">
        <h1 class="scb-hero-title">Disputes</h1>
        <p class="scb-hero-subtitle">{{ $subtitle }}</p>
        <div class="scb-hero-rule" aria-hidden="true"></div>
    </div>
    <img class="scb-hero-mobile-art" src="{{ asset('images/disputes-hero.jpg') }}" alt="Disputes illustration">
</section>

<section class="scb-panel">
    <div class="scb-filter-bar">
        <div class="scb-filter-pills" role="navigation" aria-label="Filter disputes by status">
            <a class="scb-filter-pill {{ $currentStatus === '' ? 'is-active' : '' }}"
               href="{{ route('disputes.index', $statusQuery) }}">All</a>
            <a class="scb-filter-pill {{ $currentStatus === 'open' ? 'is-active' : '' }}"
               href="{{ route('disputes.index', array_merge($statusQuery, ['status' => 'open'])) }}">Open</a>
            <a class="scb-filter-pill {{ $currentStatus === 'resolved' ? 'is-active' : '' }}"
               href="{{ route('disputes.index', array_merge($statusQuery, ['status' => 'resolved'])) }}">Resolved</a>
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap">
            @if ($role === 'seller')
                <div class="scb-filter-pills" role="navigation" aria-label="Filter seller disputes by type">
                    <a class="scb-filter-pill {{ $currentType === '' ? 'is-active' : '' }}"
                       href="{{ route('disputes.index', $typeQuery) }}">All Types</a>
                    <a class="scb-filter-pill {{ $currentType === 'created' ? 'is-active' : '' }}"
                       href="{{ route('disputes.index', array_merge($typeQuery, ['type' => 'created'])) }}">Created by Me</a>
                    <a class="scb-filter-pill {{ $currentType === 'against' ? 'is-active' : '' }}"
                       href="{{ route('disputes.index', array_merge($typeQuery, ['type' => 'against'])) }}">Filed Against Me</a>
                </div>
            @endif
            @if (in_array($role, ['buyer', 'seller'], true))
                <a class="scb-pill-action scb-pill-action--solid"
                   href="{{ route('disputes.index', array_filter(['type' => $currentType ?: null, 'status' => $currentStatus ?: null, 'open' => 1])) }}#open-dispute">
                    <span>Open Dispute</span>
                </a>
            @endif
        </div>
    </div>

    @if ($disputes->isEmpty())
        <div class="scb-empty">
            <div class="scb-empty-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 3v18M5 7h14M6 7l-2.5 6h5L6 7zM18 7l-2.5 6h5L18 7z"/>
                </svg>
            </div>
            @if ($currentStatus !== '' || $currentType !== '')
                <p>No disputes match your selected filters.</p>
                <a class="scb-pill-action" href="{{ route('disputes.index') }}">Clear filters</a>
            @elseif ($role === 'seller')
                <p>You have no disputes yet—neither submitted by you nor filed against you.</p>
            @else
                <p>No disputes found yet.</p>
            @endif
        </div>
    @else
        <div class="scb-table-wrap">
            <table class="scb-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Subject / Reference</th>
                        @if ($role === 'seller')
                            <th>Type</th>
                        @endif
                        <th>{{ $role === 'seller' ? 'Other Party' : 'Involved Party' }}</th>
                        <th>Issue / Reason</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($disputes as $dispute)
                        @php
                            $tx = $dispute->transaction;
                            $isCreatedByMe = $dispute->opened_by === $user->id;
                            if ($tx) {
                                $otherParty = $isCreatedByMe
                                    ? ($tx->buyer?->name ?? 'Buyer')
                                    : ($dispute->opener?->name ?? $tx->buyer?->name ?? '—');
                            } else {
                                $otherParty = $isCreatedByMe
                                    ? ($dispute->againstUser?->displayName() ?? '—')
                                    : ($dispute->opener?->displayName() ?? '—');
                            }
                            $evidenceCount = $dispute->evidence_count ?? $dispute->evidence()->count();
                        @endphp
                        <tr>
                            <td>#{{ $dispute->id }}</td>
                            <td>
                                <div class="scb-product-cell">
                                    @if ($tx && $tx->product && $tx->product->image)
                                        <img class="scb-product-thumb" src="{{ asset('storage/' . $tx->product->image) }}" alt="{{ $tx->title }}">
                                    @else
                                        <span class="scb-product-placeholder" aria-hidden="true">
                                            <svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 2.5C6.75 2.5 2.5 6.75 2.5 12S6.75 21.5 12 21.5 21.5 17.25 21.5 12 17.25 2.5 12 2.5zm1 14.5h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                                        </span>
                                    @endif
                                    <div>
                                        @if ($tx)
                                            <div class="scb-product-title">{{ $tx->title }}</div>
                                            <div class="scb-meta-sub">Tx #{{ $tx->id }} · EGP {{ number_format($tx->amount, 2) }}</div>
                                        @else
                                            <div class="scb-product-title">Direct Complaint</div>
                                            <div class="scb-meta-sub">User-to-user report</div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            @if ($role === 'seller')
                                <td>
                                    @if ($isCreatedByMe)
                                        <span class="scb-status scb-status--shipped">Created by Me</span>
                                    @else
                                        <span class="scb-status scb-status--pending_agreement">Filed Against Me</span>
                                    @endif
                                </td>
                            @endif
                            <td>{{ $otherParty }}</td>
                            <td>
                                <div class="fw-medium">{{ $dispute->title }}</div>
                                <div class="scb-meta-sub">
                                    @if ($evidenceCount > 0)
                                        {{ $evidenceCount }} attachment{{ $evidenceCount === 1 ? '' : 's' }}
                                    @else
                                        No attachments
                                    @endif
                                    @if ($dispute->status === 'resolved' && $dispute->decision)
                                        · Decision: {{ ucfirst(str_replace('_', ' ', $dispute->decision)) }}
                                    @endif
                                </div>
                            </td>
                            <td>@include('partials.status', ['status' => $dispute->status])</td>
                            <td>{{ $dispute->created_at ? $dispute->created_at->format('M d, Y') : '—' }}</td>
                            <td>
                                <a class="scb-btn-view" href="{{ route('disputes.show', $dispute) }}">
                                    <span>View</span>
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"/></svg>
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-3 d-flex justify-content-center">{{ $disputes->links() }}</div>
    @endif
</section>

@if (in_array($role, ['buyer', 'seller'], true) && (($showOpenForm ?? false) || ($role === 'seller' && $currentType === 'created') || $errors->any()))
    <section class="scb-panel" id="open-dispute" aria-labelledby="open-dispute-heading">
        <div class="scb-panel-header">
            <h2 class="scb-panel-title" id="open-dispute-heading">Open a Dispute / Submit Complaint</h2>
            <span class="scb-status scb-status--shipped">{{ ucfirst($role) }} Report</span>
        </div>

        <form method="POST" action="{{ route('disputes.open.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="disp_transaction_id">Related Transaction (optional)</label>
                    <select id="disp_transaction_id" name="transaction_id" class="form-select">
                        <option value="">— Direct complaint (no transaction) —</option>
                        @foreach ($eligibleTransactions ?? [] as $et)
                            @php
                                $other = $et->seller_id === $user->id ? $et->buyer : $et->seller;
                            @endphp
                            <option value="{{ $et->id }}"
                                    data-against="{{ $other?->id ?? '' }}"
                                    {{ (string) old('transaction_id') === (string) $et->id ? 'selected' : '' }}>
                                #{{ $et->id }} — {{ $et->title }} ({{ $other ? $other->displayName() : 'No other party' }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="against_user_id">Complaint Against (required for direct complaints)</label>
                    <select id="against_user_id" name="against_user_id" class="form-select">
                        <option value="">— Select registered user —</option>
                        @foreach ($complaintTargets ?? [] as $target)
                            <option value="{{ $target->id }}" {{ (string) old('against_user_id') === (string) $target->id ? 'selected' : '' }}>
                                {{ $target->displayName() }} ({{ ucfirst($target->role) }} — {{ $target->email }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label" for="complaint_title">Complaint Subject</label>
                    <input id="complaint_title" type="text" name="title" class="form-control"
                           value="{{ old('title') }}" maxlength="255" placeholder="e.g. Product not as described or policy violation" required>
                </div>
                <div class="col-12">
                    <label class="form-label" for="complaint_description">Issue Details</label>
                    <textarea id="complaint_description" name="description" class="form-control" rows="3"
                              placeholder="Describe the issue in detail..." required>{{ old('description') }}</textarea>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="complaint_evidence">Supporting Evidence (optional, JPG/PNG/WebP/PDF, max 5 MB)</label>
                    <input id="complaint_evidence" type="file" name="evidence" class="form-control"
                           accept=".jpg,.jpeg,.png,.webp,.pdf">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="complaint_evidence_note">Evidence Note (optional)</label>
                    <input id="complaint_evidence_note" type="text" name="evidence_note" class="form-control"
                           value="{{ old('evidence_note') }}" maxlength="255" placeholder="Short note about the attachment">
                </div>
                <div class="col-12 d-flex justify-content-end">
                    <button type="submit" class="btn btn-sc-primary">Submit Dispute</button>
                </div>
            </div>
        </form>
    </section>

    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var txSelect = document.getElementById('disp_transaction_id');
            var againstSelect = document.getElementById('against_user_id');
            if (!txSelect || !againstSelect) return;

            function syncAgainst() {
                var opt = txSelect.options[txSelect.selectedIndex];
                if (opt && opt.value && opt.dataset.against) {
                    againstSelect.value = opt.dataset.against;
                }
            }
            txSelect.addEventListener('change', syncAgainst);
        });
    </script>
    @endpush
@endif
@endsection
