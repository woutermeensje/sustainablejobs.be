@php($company = config('company'))
@php($categoryPages = \App\Support\PortalOptions::CATEGORY_LANDING_PAGES)

<footer class="site-footer">
    <div class="footer-inner">
        <div class="footer-brand">
            <a href="{{ Taal::route('home') }}" class="footer-logo">Sustainablejobs.be</a>
            <p class="footer-tagline">{{ __('The job board for sustainable work in Belgium.') }}</p>

            <h2 class="footer-heading footer-heading--spaced">{{ __('Our network') }}</h2>
            <ul class="footer-list">
                <li><a href="https://sustainablejobs.nl" target="_blank" rel="noopener noreferrer">Sustainablejobs.nl</a></li>
                <li><a href="https://sustainablejobs.com" target="_blank" rel="noopener noreferrer">Sustainablejobs.com</a></li>
                <li><a href="https://fondsen.org" target="_blank" rel="noopener noreferrer">Fondsen.org</a></li>
            </ul>
        </div>

        @if ($categoryPages !== [])
            <nav class="footer-col" aria-labelledby="footer-categories-heading">
                <h2 class="footer-heading" id="footer-categories-heading">{{ __('Categories') }}</h2>
                <ul class="footer-list footer-list--columns">
                    @foreach ($categoryPages as $slug => $landing)
                        <li><a href="{{ \App\Support\LocalizedSlug::landingUrl($slug) }}">{{ __(':title jobs', ['title' => __($landing['title'])]) }}</a></li>
                    @endforeach
                </ul>
            </nav>
        @endif

        <nav class="footer-col" aria-label="{{ __('Employers and sustainability professionals') }}">
            <h2 class="footer-heading">{{ __('Employers') }}</h2>
            <ul class="footer-list">
                <li><a href="{{ Taal::route('vacancies.place') }}">{{ __('Post a job') }}</a></li>
                <li><a href="{{ Taal::route('pricing') }}">{{ __('Pricing') }}</a></li>
            </ul>

            <h2 class="footer-heading footer-heading--spaced">{{ __('Job seekers') }}</h2>
            <ul class="footer-list">
                <li><a href="{{ Taal::route('home') }}">{{ __('All jobs') }}</a></li>
                <li><a href="{{ Taal::route('job-alerts.create') }}">{{ __('Set up a job alert') }}</a></li>
                <li><a href="{{ Taal::route('newsletter') }}">{{ __('Newsletter') }}</a></li>
            </ul>
        </nav>

        <div class="footer-col">
            <h2 class="footer-heading">{{ __('Company details') }}</h2>
            <address class="footer-list footer-address">
                <span>{{ $company['name'] }}</span>
                <span>{{ $company['address']['street'] }}</span>
                <span>{{ $company['address']['postal_code'] }} {{ $company['address']['city'] }}, {{ __('The Netherlands') }}</span>
                @if (filled($company['kvk']))
                    <span>{{ __('Chamber of Commerce: :number', ['number' => $company['kvk']]) }}</span>
                @endif
            </address>

            <h2 class="footer-heading footer-heading--spaced">{{ __('Contact') }}</h2>
            <ul class="footer-list">
                <li><i class="ph ph-envelope-simple" aria-hidden="true"></i><a href="mailto:{{ $company['email'] }}">{{ $company['email'] }}</a></li>
                <li><i class="ph ph-phone" aria-hidden="true"></i><a href="tel:{{ $company['phone_href'] }}">{{ $company['phone_international'] }}</a></li>
            </ul>

            <a class="footer-social" href="https://www.linkedin.com/company/sustainablejobs-com/" target="_blank" rel="noopener noreferrer" aria-label="{{ __('Sustainablejobs on LinkedIn') }}">
                <i class="ph-fill ph-linkedin-logo" aria-hidden="true"></i>
            </a>
        </div>
    </div>

    <div class="footer-bottom">
        <p>&copy; {{ now()->year }} <a href="{{ Taal::route('home') }}">Sustainablejobs.be</a>, {{ __('part of :company', ['company' => $company['name']]) }}</p>
    </div>
</footer>
