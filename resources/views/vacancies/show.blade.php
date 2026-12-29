@extends('layouts.app')

@section('content')
@php
    $companyName = $vacancy->company_name;
    $logoUrl = $vacancy->logoUrl();
    $websiteUrl = $vacancy->website_url;
    $initials = collect(preg_split('/\s+/', trim($companyName)))->filter()->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('');
    $postedAt = $vacancy->published_at ?? $vacancy->created_at;
    $isOldInput = (int) old('vacancy_id') === $vacancy->id;
    $employmentTypes = array_values(array_filter((array) $vacancy->employment_types));
    $specialismUrl = $vacancy->specialism && in_array($vacancy->specialism, \App\Support\PortalOptions::SPECIALISMS, true)
        ? \App\Support\LocalizedSlug::landingUrl(\Illuminate\Support\Str::slug($vacancy->specialism))
        : null;
    $dateFormat = fn ($date) => $date->timezone('Europe/Brussels')->locale(app()->getLocale())->translatedFormat('j F Y');

    $breadcrumbs = collect([
        ['name' => __('Jobs'), 'url' => Taal::route('home')],
        $specialismUrl ? ['name' => __(':title jobs', ['title' => __($vacancy->specialism)]), 'url' => $specialismUrl] : null,
        ['name' => (string) $vacancy->title, 'url' => $vacancy->publicUrl()],
    ])->filter()->values();
@endphp

{{-- Opbouw zoals de vacaturepagina van Sustainablejobs.nl (inlog-omgeving, vacatures/show.blade.php). --}}
<section class="opdrachten-index-page vacancy-single-page">
    <div class="vacancy-single">
        <nav class="vacancy-detail__breadcrumbs" aria-label="{{ __('Breadcrumb') }}">
            @foreach ($breadcrumbs as $crumb)
                @if ($loop->last)
                    <span aria-current="page">{{ $crumb['name'] }}</span>
                @else
                    <a href="{{ $crumb['url'] }}">{{ $crumb['name'] }}</a> <span aria-hidden="true">/</span>
                @endif
            @endforeach
        </nav>

        <div class="vacancy-single__layout">
            {{-- Linker kolom: vacature-inhoud en sollicitatieformulier --}}
            <div class="vacancy-single__main">
                <article class="vacancy-single__card">
                    <header class="vacancy-single__title-row">
                        <div class="vacancy-single__title-content">
                            <h1 class="vacancy-single__title">{{ $vacancy->title }}</h1>
                            @if ($postedAt)
                                <time class="vacancy-single__posted" datetime="{{ $postedAt->toDateString() }}">
                                    {{ __('Posted on :date', ['date' => $dateFormat($postedAt)]) }}
                                </time>
                            @endif
                            <a class="vacancy-single__direct-apply" href="#apply">
                                <i class="ph ph-paper-plane-tilt" aria-hidden="true"></i>
                                {{ __('Apply now') }}
                            </a>
                        </div>
                        <button type="button" class="opdracht-card__favorite vacancy-detail__favorite" aria-pressed="false" aria-label="{{ __('Save :title', ['title' => $vacancy->title]) }}" data-favorite="{{ $vacancy->id }}">
                            <i class="ph ph-heart" aria-hidden="true"></i>
                        </button>
                    </header>

                    <div class="vacancy-single__description">
                        @if (filled($vacancy->description))
                            <div class="rich-text">{{ \App\Support\RichText::render($vacancy->description) }}</div>
                        @else
                            <p>{{ __('No description available.') }}</p>
                        @endif
                    </div>

                </article>

                <section class="vacancy-question vacancy-apply" id="apply" aria-labelledby="apply-title">
                    <h2 class="vacancy-question__title" id="apply-title">{{ __('Apply for :title', ['title' => $vacancy->title]) }}</h2>
                    @if (session('apply_status'))
                        <div class="opdracht-responded" role="status">
                            <i class="ph ph-check-circle" aria-hidden="true"></i>
                            {{ session('apply_status') }}
                        </div>
                    @else
                        <div class="opdracht-respond-form vacancy-detail__form">
                            @include('vacancies.partials.apply-form')
                        </div>
                        @if ($vacancy->apply_url)
                            <a class="opdracht-panel__external vacancy-apply__external" href="{{ $vacancy->apply_url }}" target="_blank" rel="noopener nofollow">{{ __('Or apply directly with the employer') }} <i class="ph ph-arrow-up-right" aria-hidden="true"></i></a>
                        @endif
                    @endif
                </section>
            </div>

            {{-- Rechter kolom: zijbalk --}}
            <aside class="vacancy-single__sidebar" aria-label="{{ __('About this job') }}">
                <div class="vacancy-sidebar-block vacancy-sidebar-block--company">
                    <p class="vacancy-sidebar-block__title">{{ __('About the company') }}</p>
                    <div class="vacancy-company">
                        <div class="vacancy-company__logo" aria-hidden="true">
                            @if ($logoUrl)
                                <img src="{{ $logoUrl }}" alt="">
                            @else
                                <span>{{ $initials }}</span>
                            @endif
                        </div>
                        <div class="vacancy-company__info">
                            <span class="vacancy-company__name">{{ $companyName }}</span>
                            <span class="vacancy-company__count">{{ trans_choice(':count open job|:count open jobs', $companyVacancyCount, ['count' => $companyVacancyCount]) }}</span>
                            @if ($websiteUrl)
                                <a class="vacancy-company__website" href="{{ $websiteUrl }}" target="_blank" rel="noopener nofollow">{{ __('Visit website') }} <i class="ph ph-arrow-up-right" aria-hidden="true"></i></a>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="vacancy-sidebar-block vacancy-sidebar-block--details">
                    <p class="vacancy-sidebar-block__title">{{ __('Job details') }}</p>
                    <dl class="vacancy-details">
                        <div class="vacancy-details__row">
                            <dt>{{ __('Company') }}</dt>
                            <dd>{{ $companyName }}</dd>
                        </div>
                        @if ($employmentTypes !== [])
                            <div class="vacancy-details__row">
                                <dt>{{ __('Job type') }}</dt>
                                <dd>
                                    @foreach ($employmentTypes as $type)
                                        <a class="vacancy-details__chip" href="{{ Taal::route('home', ['si_type' => [$type]]) }}">{{ __($type) }}</a>
                                    @endforeach
                                </dd>
                            </div>
                        @endif
                        <div class="vacancy-details__row">
                            <dt>{{ __('Salary') }}</dt>
                            <dd>{{ $vacancy->salaryLabel() ?? __('Not specified') }}</dd>
                        </div>
                        @if ($vacancy->hours_per_week)
                            <div class="vacancy-details__row">
                                <dt>{{ __('Hours per week') }}</dt>
                                <dd>{{ $vacancy->hours_per_week }}</dd>
                            </div>
                        @endif
                        <div class="vacancy-details__row">
                            <dt>{{ __('Closing date') }}</dt>
                            <dd>{{ $vacancy->expires_at ? $dateFormat($vacancy->expires_at) : __('Not specified') }}</dd>
                        </div>
                        @if ($vacancy->location)
                            <div class="vacancy-details__row">
                                <dt>{{ __('Location') }}</dt>
                                <dd>{{ $vacancy->location }}</dd>
                            </div>
                        @endif
                        @if ($vacancy->specialism)
                            <div class="vacancy-details__row">
                                <dt>{{ __('Specialism') }}</dt>
                                <dd>
                                    @if ($specialismUrl)
                                        <a class="vacancy-details__chip" href="{{ $specialismUrl }}">{{ __($vacancy->specialism) }}</a>
                                    @else
                                        <span class="vacancy-details__chip">{{ __($vacancy->specialism) }}</span>
                                    @endif
                                </dd>
                            </div>
                        @endif
                        @if (filled($vacancy->skills))
                            <div class="vacancy-details__row">
                                <dt>{{ __('Skills') }}</dt>
                                <dd>
                                    @foreach ($vacancy->skills as $skill)
                                        <span class="vacancy-details__chip">{{ $skill }}</span>
                                    @endforeach
                                </dd>
                            </div>
                        @endif
                    </dl>
                </div>

                <div class="vacancy-sidebar-block vacancy-sidebar-block--alert">
                    <p class="vacancy-sidebar-block__title">{{ __('Job alert') }}</p>
                    <p class="vacancy-job-alert__subtitle">{{ __('Get new jobs in your field straight to your inbox.') }}</p>
                    <a class="vacancy-job-alert__submit" href="{{ Taal::route('job-alerts.create') }}">{{ __('Set up a job alert') }}</a>
                </div>
            </aside>
        </div>

        <aside class="vacancy-single__related" aria-label="{{ __('More jobs') }}">
            @if ($related->isNotEmpty())
                <h2 class="vacancy-detail__aside-title">{{ __('Similar jobs') }}</h2>
                <ul class="vacancy-detail__related">
                    @foreach ($related as $item)
                        <li>
                            <a href="{{ $item->publicUrl() }}">
                                <strong>{{ $item->title }}</strong>
                                <span>{{ $item->company_name }}@if ($item->location) · {{ $item->location }}@endif</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
            <a class="opdracht-panel__external vacancy-detail__back" href="{{ $specialismUrl ?? Taal::route('home') }}">
                <i class="ph ph-arrow-left" aria-hidden="true"></i>
                {{ $specialismUrl ? __('All :title jobs', ['title' => __($vacancy->specialism)]) : __('All jobs') }}
            </a>
        </aside>
    </div>
</section>

@php
    $breadcrumbSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => $breadcrumbs->map(fn ($crumb, $index) => [
            '@type' => 'ListItem',
            'position' => $index + 1,
            'name' => $crumb['name'],
            'item' => $crumb['url'],
        ])->all(),
    ];
@endphp
{{-- Google for Jobs: één JobPosting per pagina, met dezelfde gegevens als hierboven zichtbaar zijn. --}}
<script type="application/ld+json">{!! json_encode($jobPostingSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
<script type="application/ld+json">{!! json_encode($breadcrumbSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // CV-uploadvak: toon de gekozen bestandsnaam en ondersteun slepen.
    document.querySelectorAll('[data-upload]').forEach(function (box) {
        const input = box.querySelector('[data-upload-input]');
        const label = box.querySelector('[data-upload-label]');
        const render = function () {
            const file = input.files && input.files[0];
            box.classList.toggle('has-file', Boolean(file));
            if (file) { label.textContent = file.name; }
        };
        input.addEventListener('change', render);
        ['dragenter', 'dragover'].forEach(function (type) {
            box.addEventListener(type, function (event) { event.preventDefault(); box.classList.add('is-dragover'); });
        });
        ['dragleave', 'drop'].forEach(function (type) {
            box.addEventListener(type, function () { box.classList.remove('is-dragover'); });
        });
        box.addEventListener('drop', function (event) {
            event.preventDefault();
            if (event.dataTransfer.files.length) {
                input.files = event.dataTransfer.files;
                render();
            }
        });
    });

});
</script>
@endsection
