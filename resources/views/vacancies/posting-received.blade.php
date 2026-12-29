@extends('layouts.app', [
    'title' => __('Job received').' | Sustainablejobs.be',
])

@section('content')
<section class="form-page" aria-labelledby="received-title">
    <div class="form-card posting-message">
        <i class="ph ph-check-circle posting-message__icon" aria-hidden="true"></i>
        <h1 id="received-title" class="form-card__title">{{ __('Thank you for submitting your job') }}</h1>
        <p class="form-card__intro">{{ __('We will review it and publish it as soon as possible, usually within one working day. You will receive an email once it is online.') }}</p>

        @if (session('posting_email'))
            <p class="form-card__intro">{{ __('We have sent a confirmation to :email.', ['email' => session('posting_email')]) }}</p>
        @endif

        <p class="form-help posting-message__questions">{!! __('Questions? Email us at :email.', ['email' => '<a href="mailto:'.e(config('company.email')).'">'.e(config('company.email')).'</a>']) !!}</p>
    </div>
</section>
@endsection
