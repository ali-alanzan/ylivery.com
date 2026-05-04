@extends('layouts.dashboard')

@section('title', __('Support tickets'))

@section('content')
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-4 gap-3">
        <div>
            <h1 class="h3 mb-1">{{ __('Support tickets') }}</h1>
            <p class="text-muted mb-0">{{ __('Live conversations with customers and delivery drivers.') }}</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.support-tickets.index') }}"
                class="btn btn-sm {{ empty($statusFilter) ? 'btn-dark' : 'btn-outline-secondary' }}">{{ __('All') }}</a>
            <a href="{{ route('admin.support-tickets.index', ['status' => 'open']) }}"
                class="btn btn-sm {{ ($statusFilter ?? '') === 'open' ? 'btn-warning' : 'btn-outline-warning' }}">{{ __('Open') }}</a>
            <a href="{{ route('admin.support-tickets.index', ['status' => 'in_progress']) }}"
                class="btn btn-sm {{ ($statusFilter ?? '') === 'in_progress' ? 'btn-primary' : 'btn-outline-primary' }}">{{ __('In progress') }}</a>
            <a href="{{ route('admin.support-tickets.index', ['status' => 'resolved']) }}"
                class="btn btn-sm {{ ($statusFilter ?? '') === 'resolved' ? 'btn-success' : 'btn-outline-success' }}">{{ __('Resolved') }}</a>
            <a href="{{ route('admin.support-tickets.index', ['status' => 'closed']) }}"
                class="btn btn-sm {{ ($statusFilter ?? '') === 'closed' ? 'btn-secondary' : 'btn-outline-secondary' }}">{{ __('Closed') }}</a>
        </div>
    </div>

    @if ($tickets->count())
        <div class="card border-0 shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>{{ __('ID') }}</th>
                            <th>{{ __('Subject') }}</th>
                            <th>{{ __('Requester') }}</th>
                            <th>{{ __('Status') }}</th>
                            <th>{{ __('Last message') }}</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($tickets as $ticket)
                            <tr>
                                <td class="text-muted">#{{ $ticket->id }}</td>
                                <td class="fw-medium">{{ $ticket->subject }}</td>
                                <td>
                                    <div>{{ $ticket->user?->name }}</div>
                                    <small class="text-muted">{{ $ticket->user?->phone }} · {{ $ticket->user?->role }}</small>
                                </td>
                                <td>
                                    <span class="badge rounded-pill bg-secondary-subtle text-secondary-emphasis text-capitalize">
                                        {{ str_replace('_', ' ', $ticket->status) }}
                                    </span>
                                </td>
                                <td>
                                    <small class="text-muted">
                                        {{ $ticket->last_message_at?->diffForHumans() ?? '—' }}
                                    </small>
                                </td>
                                <td class="text-end">
                                    <a href="{{ route('admin.support-tickets.show', $ticket) }}" class="btn btn-sm btn-outline-primary">
                                        {{ __('Open') }}
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="card-footer bg-transparent border-0">
                {{ $tickets->withQueryString()->links() }}
            </div>
        </div>
    @else
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center text-muted py-5">
                <i class="bi bi-inbox display-6 d-block mb-2"></i>
                {{ __('No support tickets yet.') }}
            </div>
        </div>
    @endif
@endsection
