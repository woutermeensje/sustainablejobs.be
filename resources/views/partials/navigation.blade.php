<header id="rn-header" class="rn-header">
    <div class="rn-mainbar">
        <nav class="rn-header__inner" aria-label="{{ __('Main navigation') }}">
            <a class="rn-header__brand-link" href="{{ Taal::route('home') }}" aria-label="Sustainablejobs.be">
                <img src="{{ asset('logo/sustainablejobs-logo.svg') }}" alt="Sustainablejobs.be" class="rn-header__logo">
            </a>

            <div class="rn-nav__list">
                <a href="{{ Taal::route('home') }}">{{ __('Jobs') }}</a>
                <a href="{{ Taal::route('job-alerts.create') }}">{{ __('Job Alerts') }}</a>
                <a href="{{ Taal::route('newsletter') }}">{{ __('Newsletter') }}</a>
                <a href="{{ Taal::route('pricing') }}">{{ __('Pricing') }}</a>
                <a href="{{ Taal::route('contact') }}">{{ __('Contact') }}</a>
            </div>

            @include('partials.language-switcher')

            <div class="rn-header__cta">
                <a href="{{ Taal::route('vacancies.place') }}" class="rn-btn rn-auth-btn">{{ __('Post a Job') }}</a>
            </div>

            {{-- "Mijn vacatures": vacatures die met het hartje bewaard zijn. --}}
            <button class="rn-fav-toggle" type="button" aria-haspopup="dialog" aria-controls="favorites-drawer" aria-label="{{ __('My saved jobs') }}" data-favorites-toggle>
                <i class="ph ph-heart" aria-hidden="true"></i>
                <span class="rn-fav-toggle__count" data-favorites-count hidden>0</span>
            </button>

            <button class="rn-header__hamburger" type="button" aria-label="{{ __('Open menu') }}" aria-expanded="false" aria-controls="rn-mobile-nav" data-rn-menu-toggle>
                <span></span><span></span><span></span>
            </button>
        </nav>
    </div>
</header>

<div id="rn-mobile-nav" class="rn-mobile-nav" aria-hidden="true">
    <div class="rn-mobile-nav__panel">
        <button class="rn-mobile-nav__close" type="button" aria-label="{{ __('Close menu') }}" data-rn-menu-close>×</button>
        <a href="{{ Taal::route('home') }}" aria-label="Sustainablejobs.be">
            <img src="{{ asset('logo/sustainablejobs-logo.svg') }}" alt="Sustainablejobs.be" class="rn-mobile-nav__logo">
        </a>
        <nav class="rn-mobile-nav__list" aria-label="{{ __('Mobile navigation') }}">
            <a href="{{ Taal::route('home') }}">{{ __('Jobs') }}</a>
            <a href="{{ Taal::route('job-alerts.create') }}">{{ __('Job Alerts') }}</a>
            <a href="{{ Taal::route('newsletter') }}">{{ __('Newsletter') }}</a>
            <a href="{{ Taal::route('pricing') }}">{{ __('Pricing') }}</a>
            <a href="{{ Taal::route('contact') }}">{{ __('Contact') }}</a>
            <a class="rn-btn rn-auth-btn" href="{{ Taal::route('vacancies.place') }}">{{ __('Post a Job') }}</a>
            @include('partials.language-switcher', ['variant' => 'menu'])
        </nav>
    </div>
</div>

<div id="favorites-drawer" class="fav-drawer" hidden data-favorites-drawer data-favorites-url="{{ Taal::route('vacancies.favorites') }}" data-favorites-i18n="{{ json_encode([
    'toggle' => __('My saved jobs'),
    'toggleCount' => __('My saved jobs (:count saved)'),
    'remove' => __('Remove :title from my saved jobs'),
    'loading' => __('Loading…'),
    'loadFailed' => __('The jobs could not be loaded. Please try again later.'),
    'sending' => __('Sending…'),
    'tooSoon' => __('You have just sent the list. Please try again in a few minutes.'),
    'sendFailed' => __('Sending failed.'),
    'offline' => __('Sending failed. Please check your connection.'),
], JSON_UNESCAPED_UNICODE) }}">
    <div class="fav-drawer__backdrop" data-favorites-close></div>
    <aside class="fav-drawer__panel" role="dialog" aria-modal="true" aria-labelledby="favorites-drawer-title">
        <div class="fav-drawer__head">
            <h2 class="fav-drawer__title" id="favorites-drawer-title"><i class="ph-fill ph-heart" aria-hidden="true"></i> {{ __('My saved jobs') }}</h2>
            <button class="fav-drawer__close" type="button" aria-label="{{ __('Close') }}" data-favorites-close>
                <i class="ph ph-x" aria-hidden="true"></i>
            </button>
        </div>

        <div class="fav-drawer__body">
            <p class="fav-drawer__empty" data-favorites-empty>
                {!! __('You haven\'t saved any jobs yet. Click the :icon heart on a job to save it here.', ['icon' => '<i class="ph ph-heart" aria-hidden="true"></i>']) !!}
            </p>
            <ul class="fav-drawer__list" data-favorites-list></ul>
        </div>

        <form class="fav-drawer__mail" method="POST" action="{{ Taal::route('vacancies.favorites.mail') }}" novalidate hidden data-favorites-mail>
            @csrf
            @include('partials.spam-guard', ['honeypotId' => 'favorites_mail_reference'])
            <label class="fav-drawer__mail-label" for="favorites-email">{{ __('Email this list to yourself') }}</label>
            <div class="fav-drawer__mail-row">
                <input class="fav-drawer__mail-input" id="favorites-email" name="email" type="email" autocomplete="email" required placeholder="{{ __('you@example.com') }}">
                <button class="fav-drawer__submit" type="submit">{{ __('Send') }}</button>
            </div>
            <p class="fav-drawer__mail-status" role="status" aria-live="polite" data-favorites-mail-status></p>
        </form>
    </aside>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const toggle = document.querySelector('[data-rn-menu-toggle]');
    const menu = document.getElementById('rn-mobile-nav');
    if (!toggle || !menu) return;

    const setOpen = (open) => {
        menu.classList.toggle('is-open', open);
        toggle.setAttribute('aria-expanded', String(open));
        menu.setAttribute('aria-hidden', String(!open));
    };

    toggle.addEventListener('click', () => setOpen(!menu.classList.contains('is-open')));
    menu.querySelector('[data-rn-menu-close]').addEventListener('click', () => setOpen(false));
    menu.addEventListener('click', (event) => {
        if (event.target === menu || event.target.closest('a')) setOpen(false);
    });
});
</script>
