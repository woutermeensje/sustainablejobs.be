@extends('layouts.app', [
    'title' => __('Pricing for Posting a Sustainability Job').' | Sustainablejobs.be',
    'metaDescription' => __('Post up to 3 sustainability jobs for free on Sustainablejobs.be. A Standard job costs €275 and a Spotlight job €375, excluding VAT.'),
])

@section('content')
<section class="placement-page" aria-labelledby="placement-title">
    <div class="placement-page__intro">
        <h1 id="placement-title">{{ __('Pricing') }}</h1>
        <p>{{ __('You can post a job in three ways. Prices are excluding VAT. You do not need an account.') }}</p>
    </div>

    <div class="placement-packages">
        <article class="placement-package placement-package--free">
            <div>
                <h2>{{ __('Free job') }}</h2>
                <p class="placement-package__price">€0</p>
                <p class="placement-package__lead">{{ __('Up to 3 jobs online at the same time.') }}</p>
                <a class="placement-package__button" href="{{ Taal::route('vacancies.place', ['package' => 'gratis']) }}">{{ __('Post for free') }}</a>
                <ul>
                    <li>{{ __('Online until filled') }}</li>
                    <li>{{ __('Visible on the job board') }}</li>
                    <li>{{ __('Applications straight to your inbox') }}</li>
                    <li class="is-excluded">{{ __('Shared on social media') }}</li>
                    <li class="is-excluded">{{ __('Featured on the homepage') }}</li>
                </ul>
            </div>
            <p>{!! __('Or email your job(s) to :email.', ['email' => '<a href="mailto:'.e(config('company.email')).'">'.e(config('company.email')).'</a>']) !!}</p>
        </article>

        <article class="placement-package placement-package--standard">
            <div>
                <h2>{{ __('Standard job') }}</h2>
                <p class="placement-package__price">€275</p>
                <p class="placement-package__lead">{{ __('Per job.') }}</p>
                <a class="placement-package__button" href="{{ Taal::route('vacancies.place', ['package' => 'standaard']) }}">{{ __('Post a Standard job') }}</a>
                <ul>
                    <li>{{ __('Online until filled') }}</li>
                    <li>{{ __('Visible on the job board') }}</li>
                    <li>{{ __('Applications straight to your inbox') }}</li>
                    <li>{{ __('Shared on social media') }}</li>
                    <li class="is-excluded">{{ __('Featured on the homepage') }}</li>
                </ul>
            </div>
            <p>{!! __('Or email your job(s) to :email.', ['email' => '<a href="mailto:'.e(config('company.email')).'">'.e(config('company.email')).'</a>']) !!}</p>
        </article>

        <article class="placement-package placement-package--spotlight">
            <div>
                <h2>{{ __('Spotlight') }}</h2>
                <p class="placement-package__price">€375</p>
                <p class="placement-package__lead">{{ __('Per job.') }}</p>
                <a class="placement-package__button" href="{{ Taal::route('vacancies.place', ['package' => 'spotlight']) }}">{{ __('Post a Spotlight job') }}</a>
                <ul>
                    <li>{{ __('Online until filled') }}</li>
                    <li>{{ __('Visible on the job board') }}</li>
                    <li>{{ __('Applications straight to your inbox') }}</li>
                    <li>{{ __('Shared on social media') }}</li>
                    <li>{{ __('Featured on the homepage') }}</li>
                    <li>{{ __('Extra social media promotion') }}</li>
                </ul>
            </div>
            <p>{!! __('Or email your job(s) to :email.', ['email' => '<a href="mailto:'.e(config('company.email')).'">'.e(config('company.email')).'</a>']) !!}</p>
        </article>
    </div>

    <section class="placement-info text-block text-content">
        <h2>{{ __('Your options') }}</h2>
        <h3>{{ __('Unlimited postings') }}</h3>
        <p>{!! __('Do you want to post many jobs per year? Then we can agree on one price. Get in touch at :email.', ['email' => '<a href="mailto:'.e(config('company.email')).'">'.e(config('company.email')).'</a>']) !!}</p>
    </section>
</section>
@endsection
