{{-- Beoordelen via de ondertekende link uit de beheerdersmail. Alleen voor de beheerder, dus alleen Nederlands. --}}
@extends('layouts.app')

@php
    $isPending = $vacancy->status === \App\Models\Vacancy::STATUS_PENDING;
    $heading = match (true) {
        $isPending => $action === 'approve' ? 'Vacature goedkeuren?' : 'Vacature afwijzen?',
        $vacancy->status === \App\Models\Vacancy::STATUS_ONLINE => 'De vacature staat online',
        default => 'De vacature is niet geplaatst',
    };
@endphp

@section('content')
<section class="form-page" aria-labelledby="moderated-title">
    <div class="form-card posting-message">
        <h1 id="moderated-title" class="form-card__title">{{ $heading }}</h1>
        <p class="form-card__intro"><strong>{{ $vacancy->title }}</strong>, {{ $vacancy->company_name }}</p>

        @if ($isPending)
            <p class="form-card__intro">{{ $action === 'approve' ? 'De vacature komt direct online en de werkgever krijgt een mail.' : 'De vacature komt niet online. De werkgever krijgt hier geen mail over.' }}</p>
            <form method="POST" action="{{ request()->fullUrl() }}">
                @csrf
                <button class="btn-main btn-main-primary" type="submit">{{ $action === 'approve' ? 'Zet vacature online' : 'Wijs vacature af' }}</button>
            </form>
        @elseif ($vacancy->isPublished())
            <a class="btn-main btn-main-primary" href="{{ $vacancy->publicUrl() }}">{{ __('View the job') }}</a>
        @endif
    </div>
</section>
@endsection
