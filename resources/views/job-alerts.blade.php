@extends('layouts.app', [
    'title' => __('Set up a job alert').' | Sustainablejobs.be',
    'metaDescription' => __('Set up a free job alert and receive new sustainability jobs that match you straight in your inbox. Choose your field and stay up to date.'),
])

@section('content')
<section class="form-page" aria-labelledby="job-alert-title">
    <form class="form-card" method="POST" action="{{ Taal::route('job-alerts.store') }}">
        @csrf
        @include('partials.spam-guard')
        <h1 id="job-alert-title" class="form-card__title">{{ __('Set up a job alert') }}</h1>
        <p class="form-card__intro">{{ __('Receive new sustainability jobs that match you in your inbox.') }}</p>

        @if (session('job_alert_status'))
            <div class="form-alert" role="status">{{ session('job_alert_status') }}</div>
        @endif

        <div class="form-grid">
            <div class="form-field">
                <label for="first_name">{{ __('First name') }}</label>
                <input class="form-input" id="first_name" name="first_name" type="text" value="{{ old('first_name') }}" autocomplete="given-name" required>
                @error('first_name')<p class="form-error">{{ $message }}</p>@enderror
            </div>
            <div class="form-field">
                <label for="last_name">{{ __('Last name') }}</label>
                <input class="form-input" id="last_name" name="last_name" type="text" value="{{ old('last_name') }}" autocomplete="family-name" required>
                @error('last_name')<p class="form-error">{{ $message }}</p>@enderror
            </div>
        </div>

        <div class="form-field">
            <label for="email">{{ __('Email address') }}</label>
            <input class="form-input" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required>
            @error('email')<p class="form-error">{{ $message }}</p>@enderror
        </div>

        <div class="form-field">
            <label for="specialisms">{{ __('Categories') }}</label>
            <select id="specialisms" class="portal-select-multiselect" name="specialisms[]" multiple data-placeholder="{{ __('Select one or more categories') }}" data-search-placeholder="{{ __('Search...') }}" data-empty-label="{{ __('No results') }}">
                @foreach ($specialisms as $specialism)
                    <option value="{{ $specialism }}" @selected(in_array($specialism, old('specialisms', []), true))>{{ __($specialism) }}</option>
                @endforeach
            </select>
            @error('specialisms')<p class="form-error">{{ $message }}</p>@enderror
            @error('specialisms.*')<p class="form-error">{{ $message }}</p>@enderror
        </div>

        <button class="btn-main btn-main-primary" type="submit">{{ __('Set up job alert') }}</button>
    </form>
</section>

@include('partials.multiselect-script')
@endsection
