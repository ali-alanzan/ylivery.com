@extends('layouts.dashboard')

@section('title', __('Notifications'))

@section('content')
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-4 gap-3">
        <div>
            <h1 class="h3 mb-1">{{ __('Notifications') }}</h1>
            <p class="text-muted mb-0">
                {{ __('Latest updates about orders and assignments.') }}
            </p>
        </div>
        <div class="d-flex gap-2">

            @if (auth()->user()->unreadNotifications()->count() > 0)
                <form method="POST" action="{{ route('dashboard.notifications.read-all') }}">
                    @csrf
                    <button type="submit" class="btn btn-outline-primary">
                        <i class="bi bi-check2-all me-1"></i>{{ __('Mark all as read') }}
                    </button>
                </form>
            @endif
        </div>
    </div>

    {{-- Hidden forms for test notifications --}}
    <form id="testNewOrderForm" method="POST" action="{{ route('dashboard.notifications.test') }}" style="display: none;">
        @csrf
        <input type="hidden" name="type" value="new_order">
    </form>
    <form id="testStatusUpdatedForm" method="POST" action="{{ route('dashboard.notifications.test') }}" style="display: none;">
        @csrf
        <input type="hidden" name="type" value="order_status_updated">
    </form>
    <form id="testBulkNotificationsForm" method="POST" action="{{ route('dashboard.notifications.test') }}" style="display: none;">
        @csrf
        <input type="hidden" name="type" value="bulk">
    </form>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            @if ($notifications->count())
                <div class="list-group list-group-flush">
                    @foreach ($notifications as $notification)
                        @php
                            $data = $notification->data ?? [];
                            $isUnread = is_null($notification->read_at);
                        @endphp
                        <div
                            class="list-group-item border-0 border-bottom d-flex justify-content-between align-items-start gap-2 {{ $isUnread ? 'bg-light' : '' }}">
                            <div>
                                <div class="fw-semibold">
                                    {{ $data['message'] ?? __('New notification') }}
                                </div>
                                @if (!empty($data['order_id']))
                                    <div class="text-muted small">
                                        {{ __('Order') }} #{{ $data['order_id'] }}
                                        @if (!empty($data['status']))
                                            - {{ ucfirst($data['status']) }}
                                        @endif
                                    </div>
                                @endif
                            </div>
                            <div class="text-muted small text-end" style="white-space: nowrap;">
                                {{ $notification->created_at?->diffForHumans() }}
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="p-3">
                    {{ $notifications->links() }}
                </div>
            @else
                <div class="p-4 text-center text-muted">
                    <i class="bi bi-bell-slash mb-2 d-block fs-3"></i>
                    {{ __('No notifications found') }}
                </div>
            @endif
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Handle test notification dropdown item clicks
            document.querySelectorAll('[data-test-type]').forEach(function(item) {
                item.addEventListener('click', function(e) {
                    e.preventDefault();
                    const type = this.getAttribute('data-test-type');
                    let formId;
                    if (type === 'new_order') {
                        formId = 'testNewOrderForm';
                    } else if (type === 'order_status_updated') {
                        formId = 'testStatusUpdatedForm';
                    } else if (type === 'bulk') {
                        formId = 'testBulkNotificationsForm';
                    }
                    const form = document.getElementById(formId);
                    if (form) {
                        form.submit();
                    }
                });
            });
        });
    </script>
@endpush
