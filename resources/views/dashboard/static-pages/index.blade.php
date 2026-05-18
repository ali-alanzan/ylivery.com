@extends('layouts.dashboard')

@section('title', __('Static Pages'))

@section('content')
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-4 gap-3">
        <div>
            <h1 class="h3 mb-1">{{ __('Static Pages') }}</h1>
            <p class="text-muted mb-0">
                {{ __('Manage privacy policy and about page content shown in the mobile app.') }}
            </p>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success small">{{ session('success') }}</div>
    @endif

    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>{{ __('Page') }}</th>
                            <th>{{ __('Slug') }}</th>
                            <th>{{ __('Last Updated') }}</th>
                            <th class="text-end">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pages as $page)
                            <tr>
                                <td class="fw-semibold">{{ $page->getTranslation('title', app()->getLocale()) }}</td>
                                <td><code>{{ $page->slug }}</code></td>
                                <td class="text-muted extra-small">
                                    {{ $page->updated_at?->format('Y-m-d H:i') }}
                                </td>
                                <td class="text-end">
                                    <a href="{{ route('admin.static-pages.edit', $page) }}"
                                        class="btn btn-sm btn-outline-primary" title="{{ __('Edit') }}">
                                        <i class="bi bi-pencil"></i> {{ __('Edit') }}
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
