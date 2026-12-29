@extends('layouts.app', [
    'title' => __('Sustainability Job Newsletter').' | Sustainablejobs.be',
    'metaDescription' => __('Sign up for the free sustainability job newsletter and receive new sustainability jobs in Belgium in your inbox.'),
])

@section('content')
<section class="form-page" aria-labelledby="newsletter-title">
    <form class="form-card" method="POST" action="{{ Taal::route('newsletter.store') }}" novalidate>
        @csrf
        @include('partials.spam-guard')

        <h1 id="newsletter-title" class="form-card__title">{{ __('Sustainability job newsletter') }}</h1>
        <p class="form-card__intro">{{ __('Sign up for free and receive the latest sustainability jobs in your inbox.') }}</p>

        @if (session('newsletter_status'))
            <div class="form-alert" role="status">{{ session('newsletter_status') }}</div>
        @endif

        <div class="form-field">
            <label for="first_name">{{ __('First name') }}</label>
            <input class="form-input" id="first_name" name="first_name" type="text" value="{{ old('first_name') }}" autocomplete="given-name" required>
            @error('first_name')<p class="form-error">{{ $message }}</p>@enderror
        </div>

        <div class="form-field">
            <label for="email">{{ __('Email address') }}</label>
            <input class="form-input" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required>
            @error('email')<p class="form-error">{{ $message }}</p>@enderror
        </div>

        @include('partials.math-question')

        <button class="btn-main btn-main-primary" type="submit">{{ __('Sign up for the newsletter') }}</button>
    </form>
</section>
@endsection
