@extends('layouts.app')

{{-- Wordt met HTTP 410 getoond: zo haalt Google een verlopen vacature snel uit Google for Jobs. --}}
@section('content')
<section class="opdrachten-index-page vacancy-detail-page">
    <div class="opdrachten-page-shell">
        <div class="vacancy-detail__layout">
            <article class="card vacancy-detail">
                <h1 class="vacancy-detail__title">{{ __('This job is no longer available') }}</h1>
                <p>{{ $vacancy->title
                    ? __('The job ":title" has been taken offline or has expired. Browse the latest sustainability jobs or set up a job alert so you hear about new openings first.', ['title' => $vacancy->title])
                    : __('The job has been taken offline or has expired. Browse the latest sustainability jobs or set up a job alert so you hear about new openings first.') }}</p>
                <div class="opdracht-panel__actions">
                    <a class="btn btn-primary" href="{{ Taal::route('home') }}">{{ __('View all jobs') }}</a>
                    <a class="opdracht-panel__external" href="{{ Taal::route('job-alerts.create') }}">{{ __('Set up a job alert') }} <i class="ph ph-arrow-right"></i></a>
                </div>
            </article>

            @if ($related->isNotEmpty())
                <aside class="vacancy-detail__aside" aria-label="{{ __('More jobs') }}">
                    <h2 class="vacancy-detail__aside-title">{{ __('Latest jobs') }}</h2>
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
                </aside>
            @endif
        </div>
    </div>
</section>
@endsection
