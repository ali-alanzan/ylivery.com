@if ($reports->isNotEmpty())
    <div class="card border-0 shadow-sm mt-4">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h5 class="card-title mb-0">{{ __('Reported order problems') }}</h5>
            <span class="badge bg-warning-subtle text-warning rounded-pill">{{ __('From customers') }}</span>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>{{ __('Order') }}</th>
                            <th>{{ __('Customer') }}</th>
                            <th>{{ __('Problem') }}</th>
                            <th class="text-end">{{ __('Reported at') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($reports as $report)
                            <tr>
                                <td class="small">
                                    <a href="{{ route($orderRouteName, $report->order_id) }}" class="fw-semibold text-decoration-none">
                                        #{{ $report->order_id }}
                                    </a>
                                    @if ($report->order?->order_serial_number)
                                        <div class="text-muted extra-small">{{ $report->order->order_serial_number }}</div>
                                    @endif
                                </td>
                                <td class="small">
                                    <div class="fw-semibold">{{ $report->user?->name ?? '—' }}</div>
                                    @if ($report->user?->phone)
                                        <div class="text-muted extra-small">
                                            <i class="bi bi-telephone me-1"></i>{{ $report->user->phone }}
                                        </div>
                                    @endif
                                </td>
                                <td class="small">
                                    <div class="text-break" style="max-width: 28rem;">{{ \Illuminate\Support\Str::limit($report->description, 200) }}</div>
                                </td>
                                <td class="text-end text-muted extra-small text-nowrap">
                                    {{ $report->created_at?->format('Y-m-d H:i') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endif
