@extends('layouts.app', [
    'title' => __('Contact').' | Sustainablejobs.be',
    'metaDescription' => __('Do you have a question about posting a job, pricing or job alerts on Sustainablejobs.be? Email or call us.'),
])

@php($company = config('company'))

@section('content')
<section class="form-page" aria-labelledby="contact-title">
    <div class="form-card">
        <h1 id="contact-title" class="form-card__title">{{ __('Contact') }}</h1>
        <p class="form-card__intro">{{ __('Do you have a question about a job, pricing or your job alert? Email or call us.') }}</p>

        <dl class="contact-list">
            <dt>{{ __('Email address') }}</dt>
            <dd><a href="mailto:{{ $company['email'] }}">{{ $company['email'] }}</a></dd>
            <dt>{{ __('Phone number') }}</dt>
            <dd><a href="tel:{{ $company['phone_href'] }}">{{ $company['phone_international'] }}</a></dd>
            <dt>{{ __('Company details') }}</dt>
            <dd>
                {{ $company['name'] }}<br>
                {{ $company['address']['street'] }}<br>
                {{ $company['address']['postal_code'] }} {{ $company['address']['city'] }}, {{ __('The Netherlands') }}
                @if (filled($company['kvk']))<br>{{ __('Chamber of Commerce: :number', ['number' => $company['kvk']]) }}@endif
            </dd>
        </dl>
    </div>
</section>
@endsection
