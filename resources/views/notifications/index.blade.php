@extends('layouts.app')

@section('title', 'Notifications')

@section('content')
@php
    $unreadTotal = $unreadCount ?? auth()->user()->appNotifications()->where('is_read', false)->count();
@endphp

<section class="scb-hero" style="background-image: url('{{ asset('images/notifications-hero.jpg') }}');">
    <div class="scb-hero-copy">
        <h1 class="scb-hero-title">Notifications</h1>
        <p class="scb-hero-subtitle">Stay updated with the latest activities and updates.</p>
        <div class="scb-hero-rule" aria-hidden="true"></div>
    </div>
    @if ($unreadTotal > 0)
        <div class="scb-hero-cta">
            <form method="POST" action="{{ route('notifications.markAllRead') }}">
                @csrf
                <button class="scb-pill-action scb-pill-action--solid" type="submit">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                    <span>Mark all as read ({{ $unreadTotal }})</span>
                </button>
            </form>
        </div>
    @endif
    <img class="scb-hero-mobile-art" src="{{ asset('images/notifications-hero.jpg') }}" alt="Notifications illustration">
</section>

<section class="scb-panel">
    <div class="scb-panel-header">
        <h2 class="scb-panel-title">Activity Feed</h2>
        <span class="scb-status {{ $unreadTotal > 0 ? 'scb-status--pending' : 'scb-status--completed' }}">
            {{ $unreadTotal }} unread
        </span>
    </div>

    @if ($notifications->isEmpty())
        <div class="scb-empty">
            <div class="scb-empty-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 22a2.2 2.2 0 002.2-2.2H9.8A2.2 2.2 0 0012 22zm6.4-6.2V11c0-3.1-1.7-5.7-4.7-6.4V4a1.7 1.7 0 00-3.4 0v.6C7.3 5.3 5.6 7.9 5.6 11v4.8L3.8 17.6v1h16.4v-1l-1.8-1.8z"/></svg>
            </div>
            <p>You have no notifications yet.</p>
        </div>
    @else
        <div class="scb-notif-list">
            @foreach ($notifications as $notification)
                @php
                    $isDispute = str_contains(strtolower($notification->title), 'dispute');
                    $isSuccess = str_contains(strtolower($notification->title), 'approved')
                        || str_contains(strtolower($notification->title), 'completed')
                        || str_contains(strtolower($notification->title), 'confirmed')
                        || str_contains(strtolower($notification->title), 'accepted');
                @endphp
                <form method="POST" action="{{ route('notifications.markRead', $notification) }}">
                    @csrf
                    <button type="submit" class="scb-notif-row {{ $notification->is_read ? '' : 'is-unread' }}">
                        <span class="scb-notif-icon" aria-hidden="true">
                            @if ($isDispute)
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                            @elseif ($isSuccess)
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                            @else
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><line x1="12" y1="11" x2="12" y2="16"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                            @endif
                        </span>
                        <div class="scb-notif-body">
                            <div class="scb-notif-title">
                                @unless ($notification->is_read)
                                    <span class="scb-unread-dot" aria-label="Unread"></span>
                                @endunless
                                <span>{{ $notification->title }}</span>
                            </div>
                            <div class="scb-notif-msg">{{ $notification->message }}</div>
                        </div>
                        <div class="scb-notif-meta">
                            <div>{{ $notification->created_at->format('M d, Y') }}</div>
                            <div class="scb-meta-sub">{{ $notification->is_read ? 'Read' : 'Unread' }} · {{ $notification->created_at->diffForHumans() }}</div>
                        </div>
                    </button>
                </form>
            @endforeach
        </div>

        <div class="mt-4 d-flex justify-content-center">{{ $notifications->links() }}</div>
    @endif
</section>
@endsection
