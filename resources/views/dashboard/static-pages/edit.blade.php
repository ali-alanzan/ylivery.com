@extends('layouts.dashboard')

@section('title', __('Edit Page'))

@section('content')
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-4 gap-3">
        <div>
            <h1 class="h3 mb-1">{{ __('Edit Page') }}</h1>
            <p class="text-muted mb-0">
                {{ __('Update content for') }} <code>{{ $page->slug }}</code>
            </p>
        </div>
        <a href="{{ route('admin.static-pages.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-right"></i> {{ __('Back') }}
        </a>
    </div>

    <form action="{{ route('admin.static-pages.update', $page) }}" method="POST">
        @csrf
        @method('PUT')

        @if ($errors->any())
            <div class="alert alert-danger small mb-3">
                <div class="fw-semibold mb-1">{{ __('Please fix the following fields:') }}</div>
                <ul class="mb-0 ps-3">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="row g-3">
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-transparent border-0 pb-0">
                        <h5 class="card-title mb-1">{{ __('Page Titles') }}</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">{{ __('Title (Arabic)') }}</label>
                                <input type="text" name="title[ar]" class="form-control" required
                                    value="{{ old('title.ar', $page->getTranslation('title', 'ar')) }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">{{ __('Title (English)') }}</label>
                                <input type="text" name="title[en]" class="form-control" required
                                    value="{{ old('title.en', $page->getTranslation('title', 'en')) }}">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-transparent border-0 pb-0">
                        <h5 class="card-title mb-1">{{ __('Page Content') }}</h5>
                        <p class="text-muted small mb-0">{{ __('HTML is supported.') }}</p>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">{{ __('Content (Arabic)') }}</label>
                            <textarea name="content[ar]" class="form-control" rows="12" required>{{ old('content.ar', $page->getTranslation('content', 'ar')) }}</textarea>
                        </div>
                        <div class="mb-0">
                            <label class="form-label">{{ __('Content (English)') }}</label>
                            <textarea name="content[en]" class="form-control" rows="12" required>{{ old('content.en', $page->getTranslation('content', 'en')) }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check-lg me-1"></i>{{ __('Save Changes') }}
                </button>
            </div>
        </div>
    </form>
@endsection
