@php
    $labels = [
        'pending_agreement' => 'Pending agreement',
        'rejected' => 'Rejected',
        'awaiting_payment' => 'Awaiting payment',
        'paid' => 'Paid (held)',
        'shipped' => 'Shipped',
        'disputed' => 'Disputed',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
        'open' => 'Open',
        'under_review' => 'Under review',
        'resolved' => 'Resolved',
        'pending' => 'Pending',
        'submitted' => 'Submitted',
        'approved' => 'Approved',
        'verified' => 'Verified',
        'suspended' => 'Suspended',
        'held' => 'Held',
        'released' => 'Released',
        'refunded' => 'Refunded',
        'failed' => 'Failed',
        'preparing' => 'Preparing',
        'in_transit' => 'In transit',
        'out_for_delivery' => 'Out for delivery',
        'delivered' => 'Delivered',
    ];
    $label = $labels[$status] ?? ucfirst(str_replace('_', ' ', (string) $status));
@endphp
<span class="scb-status scb-status--{{ $status }}">{{ $label }}</span>
