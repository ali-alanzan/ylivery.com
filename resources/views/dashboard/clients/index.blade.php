@extends('layouts.dashboard')

@section('title', __('Clients'))

@section('content')
    <div
        class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-4 gap-3">
        <div>
            <h1 class="h3 mb-1">{{ __('Clients') }}</h1>
            <p class="text-muted mb-0">
                {{ __('View all clients, their phones, addresses and order statistics.') }}
            </p>
        </div>
        <form class="w-100 w-md-auto" role="search">
            <div class="input-group">
                <span class="input-group-text bg-white border-end-0">
                    <i class="bi bi-search text-muted"></i>
                </span>
                <input type="search" class="form-control border-start-0"
                    placeholder="{{ __('Search by name or phone ') }}"
                    aria-label="{{ __('Search') }}" disabled>
            </div>
        </form>
    </div>

    @if ($clients->count())
        <div class="card border-0 shadow-sm">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>{{ __('Client') }}</th>
                                <th>{{ __('Phones') }}</th>
                                <th>{{ __('Addresses') }}</th>
                                <th>{{ __('Orders') }}</th>
                                <th class="text-end">{{ __('Created At') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($clients as $client)
                                <tr>
                                    <td>{{ $client->id }}</td>
                                    <td>
                                        <div class="fw-semibold">{{ $client->name }}</div>
                                        @if ($client->note)
                                            <div class="text-muted extra-small">
                                                <i class="bi bi-sticky me-1"></i>{{ $client->note }}
                                            </div>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="text-muted extra-small">
                                            <i class="bi bi-telephone me-1"></i>{{ $client->phone }}
                                        </div>
                                        @if ($client->secondary_phone)
                                            <div class="text-muted extra-small">
                                                <i class="bi bi-telephone-plus me-1"></i>{{ $client->secondary_phone }}
                                            </div>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge rounded-pill bg-secondary-subtle text-secondary">
                                            <i class="bi bi-geo-alt me-1"></i>
                                            {{ trans_choice('{0} No addresses|{1} :count address|[2,*] :count addresses', $client->addresses_count, ['count' => $client->addresses_count]) }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="d-flex flex-column gap-1">
                                            <span class="badge rounded-pill bg-primary-subtle text-primary">
                                                <i class="bi bi-basket2 me-1"></i>
                                                {{ trans_choice('{0} No orders|{1} :count order|[2,*] :count orders', $client->orders_count, ['count' => $client->orders_count]) }}
                                            </span>
                                        </div>
                                    </td>
                                    <td class="text-end text-muted extra-small">
                                        <div>
                                            <i class="bi bi-clock me-1"></i>{{ $client->created_at?->format('Y-m-d H:i') }}
                                        </div>
                                        @if ($client->updated_at)
                                            <div>{{ __('Updated') }} {{ $client->updated_at->diffForHumans() }}</div>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer bg-transparent border-0 pt-3">
                <div class="d-flex justify-content-between align-items-center flex-column flex-md-row gap-2">
                    <div class="text-muted extra-small">
                        {{ __('Showing :from-:to of :total clients', ['from' => $clients->firstItem(), 'to' => $clients->lastItem(), 'total' => $clients->total()]) }}
                    </div>
                    <div>
                        {{ $clients->links() }}
                    </div>
                </div>
            </div>
        </div>
    @else
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center py-5">
                <div class="mb-3">
                    <i class="bi bi-people fs-1 text-muted"></i>
                </div>
                <h5 class="mb-2">{{ __('No clients yet') }}</h5>
                <p class="text-muted mb-0">
                    {{ __('Clients will appear here as you create orders or add them manually.') }}
                </p>
            </div>
        </div>
    @endif
@endsection

