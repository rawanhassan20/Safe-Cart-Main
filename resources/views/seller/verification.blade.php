@extends('layouts.app')

@section('title', 'Seller Verification')

@section('content')
@php
    $docLabels = [
        'government_id' => 'Government ID',
        'proof_of_address' => 'Proof of Address',
        'business_license' => 'Business License',
        'tax_document' => 'Tax Document',
        'representative_authority' => 'Representative Authority',
    ];
    $sourceLabels = [
        'none' => 'Not verified yet',
        'demo_simulated' => 'Demo simulated verification',
        'manual_review' => 'Real manual admin review',
        'provider' => 'External provider verification',
    ];
    $isVerified = $profile && $profile->status === 'verified';
    $isPending = $profile && in_array($profile->status, ['pending', 'under_review'], true);
    $badgeMod = $isVerified ? '' : ($isPending ? 'scb-verify-badge-lg--warning' : 'scb-verify-badge-lg--danger');
    $hasActiveRequest = $latestVerification && in_array($latestVerification->status, ['submitted', 'under_review'], true);
@endphp

<section class="scb-hero scb-hero--plain">
    <div class="scb-hero-copy">
        <h1 class="scb-hero-title">Seller Verification</h1>
        <p class="scb-hero-subtitle">Get verified to build more trust and unlock selling features.</p>
        <div class="scb-hero-rule" aria-hidden="true"></div>
    </div>
    <div class="scb-hero-svg-art" aria-hidden="true">
        <svg viewBox="0 0 260 175" width="240" height="162" fill="none" xmlns="http://www.w3.org/2000/svg">
            <ellipse cx="132" cy="94" rx="76" ry="64" fill="#dcead6"/>
            <path d="M72 135C52 118 46 95 50 74" stroke="#8db38a" stroke-width="2.5" stroke-linecap="round"/>
            <path d="M60 118C42 113 33 102 33 91C46 94 56 104 60 118Z" fill="#9cc097"/>
            <path d="M56 101C72 91 79 78 78 67C65 72 57 85 56 101Z" fill="#88af85"/>
            <path d="M52 84C36 74 30 62 32 52C44 57 51 69 52 84Z" fill="#a8cca3"/>
            <path d="M196 135C216 118 222 95 218 74" stroke="#8db38a" stroke-width="2.5" stroke-linecap="round"/>
            <path d="M208 118C226 113 235 102 235 91C222 94 212 104 208 118Z" fill="#9cc097"/>
            <path d="M212 101C196 91 189 78 190 67C203 72 211 85 212 101Z" fill="#88af85"/>
            <path d="M216 84C232 74 238 62 236 52C224 57 217 69 216 84Z" fill="#a8cca3"/>
            <path d="M132 22L186 42V88C186 124 162 150 132 162C102 150 78 124 78 88V42L132 22Z" fill="#245435"/>
            <path d="M132 32L177 49V87C177 118 157 140 132 151C107 140 87 118 87 87V49L132 32Z" fill="#2e6742"/>
            <path d="M111 91L126 106L156 74" stroke="#ffffff" stroke-width="9" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
    </div>
</section>

@if (! $profile)
    <div class="scb-alert scb-alert--warning">No seller profile found for your account.</div>
@else
    <section class="scb-verify-grid">
        <div class="scb-verify-summary">
            <span class="scb-verify-badge-lg {{ $badgeMod }}" aria-hidden="true">
                @if ($isVerified)
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                @elseif ($isPending)
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><polyline points="12 7 12 12 15 14"/></svg>
                @else
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                @endif
            </span>
            <div>
                <div class="text-muted small fw-semibold">Verification Status</div>
                <div class="fs-4 fw-bold scb-serif" style="color: var(--scb-forest);">{{ ucfirst(str_replace('_', ' ', $profile->status)) }}</div>
                <span class="scb-source-chip {{ $profile->verification_source === 'demo_simulated' ? 'scb-source-chip--demo' : '' }}">
                    {{ $sourceLabels[$profile->verification_source] ?? $profile->verification_source }}
                </span>
            </div>
        </div>

        <div class="scb-verify-summary">
            <span class="scb-verify-badge-lg" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="3"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
            </span>
            <div>
                <div class="text-muted small fw-semibold">{{ $profile->verified_at ? 'Verification Date' : 'Latest Submission' }}</div>
                <div class="fs-4 fw-bold scb-serif" style="color: var(--scb-forest);">
                    @if ($profile->verified_at)
                        {{ $profile->verified_at->format('M d, Y') }}
                    @elseif ($latestVerification && $latestVerification->submitted_at)
                        {{ $latestVerification->submitted_at->format('M d, Y') }}
                    @else
                        Not submitted
                    @endif
                </div>
                <div class="small text-muted">Seller type: <strong>{{ ucfirst($profile->seller_type) }}</strong></div>
            </div>
        </div>
    </section>

    <div class="row g-3">
        <div class="col-lg-6">
            <div class="scb-panel h-100 mb-0">
                <h2 class="scb-panel-title mb-3">Required Documents</h2>
                @if (count($requiredTypes) > 0)
                    <ul class="scb-doc-list mb-3">
                        @foreach ($requiredTypes as $type)
                            <li class="scb-doc-item">
                                <div class="scb-doc-item-main">
                                    <span class="scb-doc-item-icon" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                                    </span>
                                    <span class="fw-semibold">{{ $docLabels[$type] ?? ucfirst(str_replace('_', ' ', $type)) }}</span>
                                </div>
                                <span class="scb-status">Required</span>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="text-muted mb-0">No required documents.</p>
                @endif

                <div class="scb-alert scb-alert--info mb-0 small">
                    <strong>Note:</strong> Submitting documents does not automatically approve your account. Every request is reviewed by an administrator.
                    @if ($profile->isDemoVerified())
                        This profile currently uses <strong>demo_simulated</strong> verification (not real manual or provider verification).
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="scb-panel h-100 mb-0">
                <h2 class="scb-panel-title mb-3">Latest Verification Request</h2>
                @if ($latestVerification)
                    <div class="mb-3">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <span class="text-muted small fw-semibold">Status:</span>
                            @include('partials.status', ['status' => $latestVerification->status])
                        </div>
                        @if ($latestVerification->submitted_at)
                            <p class="small text-muted mb-2">Submitted {{ $latestVerification->submitted_at->format('M d, Y H:i') }}</p>
                        @endif
                        @if ($latestVerification->seller_notes)
                            <p class="mb-2 small"><strong>Your notes:</strong> {{ $latestVerification->seller_notes }}</p>
                        @endif
                        @if ($latestVerification->seller_visible_notes)
                            <div class="scb-alert scb-alert--info small mb-0">
                                <strong>Reviewer feedback:</strong> {{ $latestVerification->seller_visible_notes }}
                            </div>
                        @endif
                    </div>
                @else
                    <p class="text-muted mb-3">You have not submitted a verification request yet.</p>
                @endif

                @if (! $hasActiveRequest && ! $profile->isReallyVerified())
                    <hr>
                    <h3 class="h6 mb-2">Submit a verification request</h3>
                    <form method="POST" action="{{ route('seller.verification.store') }}">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label" for="seller_notes">Notes for reviewer (optional)</label>
                            <textarea id="seller_notes" name="seller_notes" class="form-control" rows="3" maxlength="2000"
                                      placeholder="Share any relevant details about your store or identity documents.">{{ old('seller_notes') }}</textarea>
                        </div>
                        <button type="submit" class="btn btn-sc-primary">Submit Verification Request</button>
                    </form>
                @endif
            </div>
        </div>
    </div>

    @if ($latestVerification)
        <div class="row g-3 mt-1">
            @if ($hasActiveRequest)
                <div class="col-lg-6">
                    <div class="scb-panel h-100 mb-0">
                        <h2 class="scb-panel-title mb-3">Upload a Document</h2>
                        <form method="POST" action="{{ route('seller.verification.documents.store') }}" enctype="multipart/form-data">
                            @csrf
                            <input type="hidden" name="seller_verification_id" value="{{ $latestVerification->id }}">
                            <div class="mb-3">
                                <label class="form-label" for="document_type">Document type</label>
                                <select id="document_type" name="type" class="form-select">
                                    @foreach ($docLabels as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="document">File (PDF, JPG, PNG, WebP — max 5 MB)</label>
                                <input id="document" type="file" name="document" class="form-control" accept=".pdf,.jpg,.jpeg,.png,.webp" required>
                            </div>
                            <button type="submit" class="btn btn-sc-primary">Upload Document</button>
                        </form>
                    </div>
                </div>
            @endif

            <div class="{{ $hasActiveRequest ? 'col-lg-6' : 'col-12' }}">
                <div class="scb-panel h-100 mb-0">
                    <h2 class="scb-panel-title mb-3">Uploaded Documents</h2>
                    @php
                        $documents = $latestVerification->documents()->get();
                    @endphp
                    @if ($documents->isEmpty())
                        <p class="mb-0 text-muted">No documents uploaded yet.</p>
                    @else
                        <ul class="scb-doc-list">
                            @foreach ($documents as $document)
                                <li class="scb-doc-item">
                                    <div class="scb-doc-item-main">
                                        <span class="scb-doc-item-icon" aria-hidden="true">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                                        </span>
                                        <div class="text-truncate">
                                            <div class="fw-semibold text-truncate">{{ $document->original_name }}</div>
                                            <div class="scb-meta-sub">{{ number_format($document->file_size / 1024, 1) }} KB</div>
                                        </div>
                                    </div>
                                    <span class="scb-status scb-status--approved">{{ $docLabels[$document->type] ?? $document->type }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        </div>
    @endif
@endif
@endsection
