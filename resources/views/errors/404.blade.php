{{-- Niet gevonden: in de huisstijl, met zoeken en de belangrijkste pagina's, zodat bezoekers via een oude link niet afhaken. --}}
@extends('layouts.app', [
    'title' => __('Page not found').' | Sustainablejobs.be',
    'metaDescription' => __('This page could not be found. Search all sustainability jobs on Sustainablejobs.be or browse jobs by field.'),
    'robots' => 'noindex, follow',
])

@section('content')
<section class="not-found" aria-labelledby="not-found-title">
    <p class="not-found__code">404</p>
    <h1 id="not-found-title">{{ __('This page could not be found') }}</h1>
    <p class="not-found__lead">{{ __('The page may have moved or no longer exists. Search our sustainability jobs or pick one of the pages below.') }}</p>

    <form class="not-found__search" method="GET" action="{{ Taal::route('home') }}" role="search">
        <label class="sr-only" for="not_found_search">{{ __('Job title or specialism') }}</label>
        <input id="not_found_search" name="si_search" type="text" class="form-input" placeholder="{{ __('Job title or specialism...') }}">
        <button type="submit" class="btn-main btn-main-primary"><i class="ph ph-magnifying-glass" aria-hidden="true"></i> {{ __('Search jobs') }}</button>
    </form>

    <div class="not-found__links">
        <div>
            <h2>{{ __('Popular pages') }}</h2>
            <ul>
                <li><a href="{{ Taal::route('home') }}">{{ __('All sustainability jobs') }}</a></li>
                <li><a href="{{ Taal::route('job-alerts.create') }}">{{ __('Set up a job alert') }}</a></li>
                <li><a href="{{ Taal::route('vacancies.place') }}">{{ __('Post a job') }}</a></li>
                <li><a href="{{ Taal::route('contact') }}">{{ __('Contact') }}</a></li>
            </ul>
        </div>
        <div>
            <h2>{{ __('Browse by field') }}</h2>
            <ul>
                @foreach (array_slice(\App\Support\PortalOptions::CATEGORY_LANDING_PAGES, 0, 8, true) as $slug => $landing)
                    <li><a href="{{ \App\Support\LocalizedSlug::landingUrl($slug) }}">{{ __(':title jobs', ['title' => __($landing['title'])]) }}</a></li>
                @endforeach
            </ul>
        </div>
    </div>
</section>
@endsection
