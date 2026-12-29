@extends('layouts.app', [
    'title' => __('Post a Sustainability Job').' | Sustainablejobs.be',
    'metaDescription' => __('Post your sustainability job on Sustainablejobs.be. Post up to 3 jobs for free, or get more reach with Standard and Spotlight via social media.'),
])

@section('main_mode', 'full')

@push('head')
    {{-- Dezelfde teksteditor als in het portaal; die pakt textareas binnen .portal-body. --}}
    @vite('resources/js/portal-editor.js')
@endpush

@php
    // Open de stap waarin een validatiefout zit.
    $stepFields = [
        2 => ['logo', 'title', 'location', 'employment_types', 'employment_types.*', 'specialism', 'skills', 'skills.*', 'description', 'salary_min', 'salary_max', 'hours_per_week', 'expires_at', 'apply_url'],
        3 => ['company_name', 'website_url', 'contact_first_name', 'contact_last_name', 'contact_email', 'contact_phone'],
    ];
    $startStep = 1;
    foreach ([3, 2] as $step) {
        if (collect($stepFields[$step])->contains(fn ($field) => $errors->has($field))) {
            $startStep = $step;
        }
    }
    if ($errors->has('package')) {
        $startStep = 1;
    }
@endphp

@section('content')
{{-- Het vacatureformulier uit het werkgeversportaal, in één blok en zonder account. --}}
<div class="portal-body placement-form-page">
    <section class="card placement-form" aria-labelledby="placement-title">
        <header class="placement-form__head">
            <h1 id="placement-title">{{ __('Post a job') }}</h1>
            <p>{{ __('Post your job on Sustainablejobs.be in three steps.') }}</p>
        </header>

        @include('partials.alerts')

        <form method="POST" action="{{ Taal::route('vacancies.place.store') }}" enctype="multipart/form-data" novalidate data-vacancy-wizard data-start-step="{{ $startStep }}">
            @csrf
            @include('partials.spam-guard')

            <ol class="vacancy-stepper">
                <li><button type="button" class="vacancy-stepper__item" data-step-indicator="1"><span class="vacancy-stepper__number">1</span><span>{{ __('Choose package') }}</span></button></li>
                <li><button type="button" class="vacancy-stepper__item" data-step-indicator="2"><span class="vacancy-stepper__number">2</span><span>{{ __('Job information') }}</span></button></li>
                <li><button type="button" class="vacancy-stepper__item" data-step-indicator="3"><span class="vacancy-stepper__number">3</span><span>{{ __('Contact person') }}</span></button></li>
            </ol>

            {{-- Stap 1 --}}
            <div class="vacancy-step" data-step="1">
                <div class="portal-section-head portal-section-head--first">
                    <h2 class="portal-section-head__title">{{ __('Step 1: Choose a package') }}</h2>
                    <p class="portal-section-head__text">{!! __('View the :link.', ['link' => '<a href="'.e(Taal::route('pricing')).'" target="_blank" rel="noopener">'.e(__('different packages and options')).'</a>']) !!}</p>
                </div>

                <div class="portal-field">
                    <label class="portal-label" for="package">{{ __('Package') }}</label>
                    <select id="package" name="package" class="portal-select-multiselect" data-placeholder="{{ __('Choose a package...') }}" required data-package-input>
                        <option value="" hidden @selected($package === '')></option>
                        @foreach (\App\Models\Vacancy::PACKAGES as $value => $option)
                            <option value="{{ $value }}" data-free="{{ $option['free'] ? '1' : '0' }}" @selected($package === $value)>{{ __($option['label']) }}: {{ __($option['price']) }}</option>
                        @endforeach
                    </select>
                    <p class="portal-field__error" data-error-for="package" @unless ($errors->has('package')) hidden @endunless>{{ __('Please choose a package.') }}</p>
                </div>

                <p class="portal-help vacancy-hint" data-package-hint="gratis" hidden>
                    {{ __('A free job is a regular job, free of charge. Every employer can have up to :count free jobs online at the same time.', ['count' => \App\Models\Vacancy::FREE_LIMIT]) }}
                </p>
                <p class="portal-help vacancy-hint" data-package-hint="paid" hidden>
                    {{ __('You chose a paid package. You will receive the invoice by email within a week.') }}
                </p>

                <div class="portal-actions">
                    <button type="button" class="btn btn-primary" data-step-next>{{ __('Next step') }}</button>
                </div>
            </div>

            {{-- Stap 2 --}}
            <div class="vacancy-step" data-step="2" hidden>
                <div class="portal-section-head portal-section-head--first">
                    <h2 class="portal-section-head__title">{{ __('Step 2: Job information') }}</h2>
                    <p class="portal-section-head__text">{{ __('A specific job title and location lead to the best matches.') }}</p>
                </div>

                @include('vacancies.form.fields-logo')
                @include('vacancies.form.fields-info')

                <div class="portal-actions">
                    <button type="button" class="btn btn-ghost" data-step-prev>{{ __('Previous step') }}</button>
                    <button type="button" class="btn btn-primary" data-step-next>{{ __('Next step') }}</button>
                </div>
            </div>

            {{-- Stap 3: zonder account zijn de contactgegevens verplicht; sollicitaties gaan naar dit adres. --}}
            <div class="vacancy-step" data-step="3" hidden>
                <div class="portal-section-head portal-section-head--first">
                    <h2 class="portal-section-head__title">{{ __('Step 3: Contact person') }}</h2>
                    <p class="portal-section-head__text">{{ __('Who can candidates and our team contact about this job?') }}</p>
                </div>

                <div class="portal-form__row">
                    <div class="portal-field">
                        <label class="portal-label" for="company_name">{{ __('Organisation name') }}</label>
                        <input class="portal-input" id="company_name" name="company_name" type="text" value="{{ old('company_name') }}" maxlength="255" autocomplete="organization" required>
                        @error('company_name')<p class="portal-field__error">{{ $message }}</p>@enderror
                    </div>
                    <div class="portal-field">
                        <label class="portal-label" for="website_url">{{ __('Website') }} <span class="portal-optional">{{ __('(optional)') }}</span></label>
                        <input class="portal-input" id="website_url" name="website_url" type="url" value="{{ old('website_url') }}" maxlength="2048" inputmode="url" placeholder="https://">
                        @error('website_url')<p class="portal-field__error">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="portal-form__row">
                    <div class="portal-field">
                        <label class="portal-label" for="contact_first_name">{{ __('First name') }}</label>
                        <input class="portal-input" id="contact_first_name" name="contact_first_name" type="text" value="{{ old('contact_first_name') }}" maxlength="80" autocomplete="given-name" required>
                        @error('contact_first_name')<p class="portal-field__error">{{ $message }}</p>@enderror
                    </div>
                    <div class="portal-field">
                        <label class="portal-label" for="contact_last_name">{{ __('Last name') }}</label>
                        <input class="portal-input" id="contact_last_name" name="contact_last_name" type="text" value="{{ old('contact_last_name') }}" maxlength="80" autocomplete="family-name" required>
                        @error('contact_last_name')<p class="portal-field__error">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="portal-form__row">
                    <div class="portal-field">
                        <label class="portal-label" for="contact_email">{{ __('Email address') }}</label>
                        <input class="portal-input" id="contact_email" name="contact_email" type="email" value="{{ old('contact_email') }}" maxlength="255" autocomplete="email" required>
                        @error('contact_email')<p class="portal-field__error">{{ $message }}</p>@enderror
                    </div>
                    <div class="portal-field">
                        <label class="portal-label" for="contact_phone">{{ __('Phone number') }} <span class="portal-optional">{{ __('(optional)') }}</span></label>
                        <input class="portal-input" id="contact_phone" name="contact_phone" type="tel" value="{{ old('contact_phone') }}" maxlength="40" autocomplete="tel">
                        @error('contact_phone')<p class="portal-field__error">{{ $message }}</p>@enderror
                    </div>
                </div>
                <p class="portal-help">{{ __('We send applications for this job to this email address. After a short review, we will publish your job.') }}</p>

                <div class="portal-actions">
                    <button type="button" class="btn btn-ghost" data-step-prev>{{ __('Previous step') }}</button>
                    <button type="submit" class="btn btn-primary">{{ __('Submit job') }}</button>
                </div>
            </div>
        </form>
    </section>
</div>

@include('partials.multiselect-script')
@include('partials.file-input-script')
@include('vacancies.form.form-script')
@endsection
