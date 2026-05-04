@extends('layouts.dashboard')

@section('title', __('Ticket').' #'.$ticket->id)

@section('content')
    <div class="mb-4">
        <a href="{{ route('admin.support-tickets.index') }}" class="text-decoration-none small">
            <i class="bi bi-arrow-left me-1"></i>{{ __('Back to tickets') }}
        </a>
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-start gap-3 mt-2">
            <div>
                <h1 class="h3 mb-1">{{ $ticket->subject }}</h1>
                <p class="text-muted mb-0">
                    #{{ $ticket->id }}
                    @if ($ticket->order_id)
                        · {{ __('Order') }} {{ $ticket->order?->order_serial_number ?? $ticket->order_id }}
                    @endif
                </p>
            </div>
            <div class="d-flex flex-column gap-2 w-100 w-lg-auto">
                <form action="{{ route('admin.support-tickets.status', $ticket) }}" method="post" class="d-flex flex-wrap gap-2 align-items-center">
                    @csrf
                    @method('PATCH')
                    <label class="form-label mb-0 small text-muted" for="ticket-status">{{ __('Status') }}</label>
                    <select name="status" id="ticket-status" class="form-select form-select-sm" style="max-width: 12rem;">
                        @foreach (['open', 'in_progress', 'resolved', 'closed'] as $st)
                            <option value="{{ $st }}" @selected($ticket->status === $st)>
                                {{ str_replace('_', ' ', ucfirst($st)) }}
                            </option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn btn-sm btn-outline-primary">{{ __('Update') }}</button>
                </form>
            </div>
        </div>
        <div class="mt-3 small">
            <strong>{{ __('Requester') }}:</strong> {{ $ticket->user?->name }}
            · {{ $ticket->user?->phone }}
            · <span class="text-capitalize">{{ $ticket->user?->role }}</span>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-transparent border-0">
                    <h2 class="h6 mb-0">{{ __('Conversation') }}</h2>
                </div>
                <div class="card-body">
                    <div id="support-ticket-messages" class="d-flex flex-column gap-3 mb-4" style="max-height: 28rem; overflow-y: auto;">
                        @foreach ($messages as $msg)
                            <div class="support-ticket-message border rounded p-3 bg-body-secondary bg-opacity-25" data-message-id="{{ $msg->id }}">
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <div class="fw-medium">{{ $msg->user?->name }}</div>
                                    <small class="text-muted text-nowrap">{{ $msg->created_at?->format('Y-m-d H:i') }}</small>
                                </div>
                                <div class="small text-muted mb-1 text-capitalize">{{ $msg->user?->role }}</div>
                                <div class="mb-0" style="white-space: pre-wrap;">{{ $msg->body }}</div>
                            </div>
                        @endforeach
                    </div>

                    <form action="{{ route('admin.support-tickets.messages.store', $ticket) }}" method="post">
                        @csrf
                        <label class="form-label" for="reply-body">{{ __('Reply') }}</label>
                        <textarea name="body" id="reply-body" rows="3" class="form-control @error('body') is-invalid @enderror" required>{{ old('body') }}</textarea>
                        @error('body')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="mt-2">
                            <button type="submit" class="btn btn-primary">{{ __('Send reply') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body small">
                    <h3 class="h6">{{ __('Realtime') }}</h3>
                    <p class="text-muted mb-0">
                        {{ __('New messages from the mobile app appear here without refreshing when Reverb is running and assets are built.') }}
                    </p>
                </div>
            </div>
        </div>
    </div>

    @if ($realtime)
        <div
            id="support-ticket-realtime"
            class="d-none"
            data-ticket-id="{{ $ticket->id }}"
            data-broadcast-key="{{ $realtime['key'] }}"
            data-ws-host="{{ $realtime['ws_host'] }}"
            data-ws-port="{{ $realtime['ws_port'] }}"
            data-ws-scheme="{{ $realtime['ws_scheme'] }}"
        ></div>
        @vite(['resources/js/support-tickets-echo.js'])
    @endif
@endsection
