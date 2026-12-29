@extends('layouts.app')

@section('content')
@php
    $selectedCategories = $selected['si_categorie'] ?? [];
    $selectedTypes = $selected['si_type'] ?? [];
    $selectedSkills = $selected['si_skill'] ?? [];
    $locationFilterActive = $location !== '';
    $hasActiveFilters = $search !== ''
        || $locationFilterActive
        || $selectedCategories !== []
        || $selectedTypes !== []
        || $selectedSkills !== [];
    // Meest gebruikte skills eerst; de rest achter "Toon alle skills", aangevinkte skills altijd zichtbaar.
    $skillsVisible = 8;
@endphp

<section class="opdrachten-index-page">
    <div class="opdrachten-page-shell">

        <section class="opdrachten-filter-wrap" aria-label="{{ __('Search') }}">
            <form class="opdrachten-job-filters" method="GET" action="{{ $listingRoute }}" data-opdrachten-filter-form>
                <div class="filter-header">
                    @if ($landingTitle)
                        <p class="filter-header__eyebrow"><a href="{{ Taal::route('home') }}">{{ __('All jobs') }}</a> / {{ $landingTitle }}</p>
                    @endif
                    {{-- De h1 draagt de zoekterm; de wisselende titel eronder is visueel de blikvanger. --}}
                    <h1 class="filter-header__title">{{ $landingTitle ? __(':title Jobs', ['title' => $landingTitle]) : __('Sustainability Jobs') }}</h1>
                    <p class="filter-title">
                        <span>{{ __('Find a job in:') }}</span>
                        <span
                            class="filter-title-term"
                            data-filter-title-terms="{{ implode('|', array_map(fn ($category) => __($category), $categories)) }}"
                            aria-live="polite"
                        >{{ __($categories[0] ?? 'Sustainability') }}</span>
                    </p>
                </div>

                <div class="filter-row">
                    <div class="search-basic">
                        <div class="search_keywords">
                            <label class="sr-only" for="si_search">{{ __('Job title or specialism') }}</label>
                            <input id="si_search" name="si_search" type="text" placeholder="{{ __('Job title or specialism...') }}" value="{{ $search }}" data-auto-submit="input" autocomplete="off">
                        </div>

                        <div class="search_location">
                            <label class="sr-only" for="si_location">{{ __('City or country') }}</label>
                            {{-- Zoekt na 1,5 s stilte, bij Enter, bij verlaten van het veld of bij kiezen van een straal (zie script onderaan). --}}
                            <input id="si_location" name="si_location" type="text" placeholder="{{ __('City or country') }}" value="{{ $location }}" enterkeyhint="search" autocomplete="off">
                        </div>

                        <div class="search_radius">
                            <label class="sr-only" for="si_radius">{{ __('Distance from the city') }}</label>
                            <select id="si_radius" name="si_radius" data-radius-select>
                                @foreach ($radiusOptions as $km)
                                    <option value="{{ $km }}" @selected($km === $radius)>+ {{ $km }} km</option>
                                @endforeach
                            </select>
                        </div>

                        <button class="opdrachten-search-submit" type="submit" aria-label="{{ __('Search jobs') }}">
                            <i class="ph ph-magnifying-glass" aria-hidden="true"></i>
                        </button>
                    </div>

                    @foreach ($selectedTypes as $type)
                        <input type="hidden" name="si_type[]" value="{{ $type }}">
                    @endforeach
                    @foreach ($selectedCategories as $category)
                        <input type="hidden" name="si_categorie[]" value="{{ $category }}">
                    @endforeach
                    @foreach ($selectedSkills as $skill)
                        <input type="hidden" name="si_skill[]" value="{{ $skill }}">
                    @endforeach
                </div>

                <p class="opdrachten-alert-hint">
                    {!! __('Or :link for the sustainability job newsletter.', ['link' => '<a href="'.e(Taal::route('newsletter')).'">'.e(__('sign up')).'</a>']) !!}
                </p>

                <noscript>
                    <div class="opdrachten-filter__fallback">
                        <button class="btn btn-primary" type="submit">{{ __('Apply filters') }}</button>
                        <a class="btn btn-ghost" href="{{ $listingRoute }}">{{ __('Reset') }}</a>
                    </div>
                </noscript>
            </form>
        </section>

        <div class="opdrachten-section-divider"></div>

        <div class="opdrachten-results-head">
            <p class="opdrachten-results-count">
                {{ trans_choice('{1} :count job found|[0,*] :count jobs found', $vacancies->total(), ['count' => $vacancies->total()]) }}
            </p>
            @if ($hasActiveFilters)
                <a class="opdrachten-reset-link" href="{{ $listingRoute }}">{{ __('Clear all filters') }}</a>
            @endif
        </div>

        <div class="opdrachten-content-layout">
            <section class="opdrachten-results-section" aria-label="{{ __('Results') }}">
                <div class="opdrachten-results">
                    @forelse ($vacancies as $vacancy)
                        @if ($loop->iteration > 2 && ($loop->iteration - 3) % 4 === 0)
                            <article class="card opdracht-card opdracht-card--promo">
                                <div class="opdracht-promo__inner">
                                    <div class="opdracht-promo__content">
                                        <h2 class="opdracht-promo__title">{{ __('Get new jobs in your field straight to your inbox.') }}</h2>
                                    </div>
                                    <div class="opdracht-promo__actions">
                                        <a href="{{ Taal::route('job-alerts.create') }}" class="btn btn-primary">{{ __('Set up a job alert') }}</a>
                                    </div>
                                </div>
                            </article>
                        @endif

                        @include('vacancies.partials.card', ['vacancy' => $vacancy])
                    @empty
                        <article class="card opdracht-empty">
                            <h2>{{ __('No jobs found') }}</h2>
                            <p>{{ __('Adjust your filters or reset your search to see more results.') }}</p>
                        </article>
                    @endforelse
                </div>

                @if ($vacancies->hasPages())
                    <div class="opdracht-pagination">
                        {{ $vacancies->links() }}
                    </div>
                @endif
            </section>

            <aside class="opdrachten-sidebar" aria-label="{{ __('Filters') }}">
                <form method="GET" action="{{ $listingRoute }}" class="sidebar-filter-form">
                    @if ($search !== '')
                        <input type="hidden" name="si_search" value="{{ $search }}">
                    @endif
                    @if ($locationFilterActive)
                        <input type="hidden" name="si_location" value="{{ $location }}">
                        <input type="hidden" name="si_radius" value="{{ $radius }}">
                    @endif

                    @unless ($landingTitle)
                        <div class="sidebar-filter-group is-open" data-filter-group>
                            <button type="button" class="sidebar-filter-group__header" aria-expanded="true" data-filter-group-toggle>
                                <span>{{ __('Categories') }}</span>
                                <i class="ph ph-caret-up" aria-hidden="true"></i>
                            </button>
                            <div class="sidebar-filter-group__body">
                                @foreach ($categories as $category)
                                    <label class="sidebar-filter-option">
                                        <input type="checkbox" name="si_categorie[]" value="{{ $category }}" @checked(in_array($category, $selectedCategories, true)) data-filter-autosubmit>
                                        <span class="sidebar-filter-option__label">{{ __($category) }}</span>
                                        @if (($categoryCounts[$category] ?? 0) > 0)
                                            <span class="sidebar-filter-count">{{ $categoryCounts[$category] }}</span>
                                        @endif
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endunless

                    <div class="sidebar-filter-group is-open" data-filter-group>
                        <button type="button" class="sidebar-filter-group__header" aria-expanded="true" data-filter-group-toggle>
                            <span>{{ __('Employment type') }}</span>
                            <i class="ph ph-caret-up" aria-hidden="true"></i>
                        </button>
                        <div class="sidebar-filter-group__body">
                            @foreach ($types as $type)
                                <label class="sidebar-filter-option">
                                    <input type="checkbox" name="si_type[]" value="{{ $type }}" @checked(in_array($type, $selectedTypes, true)) data-filter-autosubmit>
                                    <span class="sidebar-filter-option__label">{{ __($type) }}</span>
                                    @if (($typeCounts[$type] ?? 0) > 0)
                                        <span class="sidebar-filter-count">{{ $typeCounts[$type] }}</span>
                                    @endif
                                </label>
                            @endforeach
                        </div>
                    </div>

                    @if ($skillCounts !== [])
                        <div class="sidebar-filter-group is-open" data-filter-group>
                            <button type="button" class="sidebar-filter-group__header" aria-expanded="true" data-filter-group-toggle>
                                <span>{{ __('Skills') }}</span>
                                <i class="ph ph-caret-up" aria-hidden="true"></i>
                            </button>
                            <div class="sidebar-filter-group__body" data-skill-list>
                                @foreach ($skillCounts as $skill => $count)
                                    @php
                                        $isChecked = in_array($skill, $selectedSkills, true);
                                    @endphp
                                    <label class="sidebar-filter-option" @if ($loop->index >= $skillsVisible && ! $isChecked) hidden data-skill-extra @endif>
                                        <input type="checkbox" name="si_skill[]" value="{{ $skill }}" @checked($isChecked) data-filter-autosubmit>
                                        <span class="sidebar-filter-option__label">{{ $skill }}</span>
                                        <span class="sidebar-filter-count">{{ $count }}</span>
                                    </label>
                                @endforeach
                                @if (count($skillCounts) > $skillsVisible)
                                    <button type="button" class="sidebar-filter-more" aria-expanded="false" data-skill-more>
                                        {{ __('Show all skills (:count)', ['count' => count($skillCounts)]) }}
                                    </button>
                                @endif
                            </div>
                        </div>
                    @endif

                    @if ($hasActiveFilters)
                        <a href="{{ $listingRoute }}" class="sidebar-filter-reset">
                            <i class="ph ph-x"></i> {{ __('Clear filters') }}
                        </a>
                    @endif

                    <noscript><button class="btn btn-primary" type="submit">{{ __('Apply filters') }}</button></noscript>
                </form>
            </aside>
        </div>

        {{-- Eigen tekst van Wouter over werken in duurzaamheid in België; de tekst van .com gaat over de VS en Canada. --}}
        @if ($landingTitle === null && app()->isLocal())
            <section class="opdrachten-seo text-block text-content">
                <p>[TEKST WOUTER: introductie over duurzame vacatures in België. Dit blok is alleen lokaal zichtbaar.]</p>
            </section>
        @endif
    </div>
</section>

@php
    $collectionSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'CollectionPage',
        'name' => $pageTitle,
        'url' => $listingRoute,
        'mainEntity' => [
            '@type' => 'ItemList',
            'itemListElement' => $vacancies->getCollection()->values()->map(fn ($vacancy, $index) => [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'url' => $vacancy->publicUrl(),
                'name' => (string) $vacancy->title,
            ])->all(),
        ],
    ];
@endphp
<script type="application/ld+json">{!! json_encode($collectionSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.querySelector('[data-opdrachten-filter-form]');
    const rotatingTerm = document.querySelector('[data-filter-title-terms]');
    const FOCUS_KEY = 'sj-vacancy-search-focus';
    let submitTimer = null;

    if (rotatingTerm) {
        const terms = rotatingTerm.dataset.filterTitleTerms.split('|').filter(Boolean);
        let termIndex = 0;

        if (terms.length > 1) {
            window.setInterval(function () {
                termIndex = (termIndex + 1) % terms.length;
                rotatingTerm.classList.add('is-changing');

                window.setTimeout(function () {
                    rotatingTerm.textContent = terms[termIndex];
                    rotatingTerm.classList.remove('is-changing');
                }, 180);
            }, 2600);
        }
    }

    // Automatisch zoeken tijdens het typen, zoals op het student-inhuren-platform.
    function scheduleSubmit(field, delay) {
        window.clearTimeout(submitTimer);
        submitTimer = window.setTimeout(function () {
            try { sessionStorage.setItem(FOCUS_KEY, field ? field.id : ''); } catch (e) {}
            form.requestSubmit();
        }, delay || 600);
    }

    // Na het herladen de cursor terugzetten in het veld waarin gebruiker aan het typen was.
    try {
        const focusId = sessionStorage.getItem(FOCUS_KEY);
        sessionStorage.removeItem(FOCUS_KEY);
        const focusField = focusId ? document.getElementById(focusId) : null;
        if (focusField) {
            focusField.focus();
            focusField.setSelectionRange(focusField.value.length, focusField.value.length);
        }
    } catch (e) {}

    if (form) {
        form.querySelectorAll('input[data-auto-submit="input"]').forEach(function (input) {
            input.addEventListener('input', function () {
                scheduleSubmit(input);
            });
        });

        // Plaats en straal: zoeken zodra er iets anders staat dan de zoekopdracht op deze pagina.
        const radiusSelect = form.querySelector('[data-radius-select]');
        const locationInput = form.querySelector('#si_location');
        if (radiusSelect && locationInput) {
            const applied = { location: locationInput.value.trim(), radius: radiusSelect.value };
            const searchIfChanged = function () {
                const location = locationInput.value.trim();
                if (location !== applied.location || (location && radiusSelect.value !== applied.radius)) {
                    form.requestSubmit();
                }
            };

            // Tijdens het typen pas zoeken na 1,5 s stilte: halve plaatsnamen ("rot") geven verkeerde
            // plekken, en letters die je typt terwijl de pagina herlaadt raken kwijt.
            locationInput.addEventListener('input', function () {
                scheduleSubmit(locationInput, 1500);
            });

            // Straal kiezen (ook dezelfde als al geselecteerd) past een net getypte plaats toe.
            radiusSelect.addEventListener('change', function () {
                window.clearTimeout(submitTimer);
                searchIfChanged();
            });

            // Plaatsveld verlaten zoekt ook, behalve als je naar de straal of de zoekknop gaat;
            // die zoeken zelf, en herladen zou die klik onderbreken.
            locationInput.addEventListener('blur', function (event) {
                const next = event.relatedTarget;
                if (next && (next.closest('.search_radius') || next.closest('.opdrachten-search-submit'))) return;
                window.clearTimeout(submitTimer);
                searchIfChanged();
            });

            enhanceRadiusSelect(radiusSelect);
        }
    }

    // Eigen uitklaplijst voor de straal, in de stijl van de zoekbalk (de native select blijft het formulierveld).
    function enhanceRadiusSelect(select) {
        const wrap = select.parentElement;
        const trigger = document.createElement('button');
        const list = document.createElement('ul');
        const listId = select.id + '-list';

        trigger.type = 'button';
        trigger.className = 'radius-trigger';
        trigger.setAttribute('aria-haspopup', 'listbox');
        trigger.setAttribute('aria-expanded', 'false');
        trigger.setAttribute('aria-controls', listId);
        trigger.setAttribute('aria-label', @json(__('Distance from the city')));

        list.id = listId;
        list.className = 'radius-menu';
        list.setAttribute('role', 'listbox');
        list.tabIndex = -1;
        list.hidden = true;

        Array.from(select.options).forEach(function (option, index) {
            const item = document.createElement('li');
            item.className = 'radius-menu__option';
            item.setAttribute('role', 'option');
            item.dataset.index = index;
            item.textContent = option.textContent;
            list.appendChild(item);
        });

        const items = Array.from(list.children);
        let activeIndex = select.selectedIndex;

        function sync() {
            trigger.textContent = select.options[select.selectedIndex].textContent;
            items.forEach(function (item, index) {
                item.setAttribute('aria-selected', String(index === select.selectedIndex));
                item.classList.toggle('is-active', index === activeIndex);
            });
        }

        function open() {
            activeIndex = select.selectedIndex;
            list.hidden = false;
            trigger.setAttribute('aria-expanded', 'true');
            sync();
            list.focus();
        }

        function close(focusTrigger) {
            list.hidden = true;
            trigger.setAttribute('aria-expanded', 'false');
            if (focusTrigger) trigger.focus();
        }

        function choose(index) {
            select.selectedIndex = index;
            sync();
            close(true);
            // Altijd melden: ook dezelfde straal opnieuw kiezen moet een net getypte plaats toepassen.
            select.dispatchEvent(new Event('change', { bubbles: true }));
        }

        trigger.addEventListener('click', function () { list.hidden ? open() : close(true); });
        trigger.addEventListener('keydown', function (event) {
            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') { event.preventDefault(); open(); }
        });

        list.addEventListener('click', function (event) {
            const item = event.target.closest('.radius-menu__option');
            if (item) choose(Number(item.dataset.index));
        });
        list.addEventListener('mousemove', function (event) {
            const item = event.target.closest('.radius-menu__option');
            if (item && Number(item.dataset.index) !== activeIndex) { activeIndex = Number(item.dataset.index); sync(); }
        });
        list.addEventListener('keydown', function (event) {
            if (event.key === 'ArrowDown') { event.preventDefault(); activeIndex = Math.min(activeIndex + 1, items.length - 1); sync(); }
            else if (event.key === 'ArrowUp') { event.preventDefault(); activeIndex = Math.max(activeIndex - 1, 0); sync(); }
            else if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); choose(activeIndex); }
            else if (event.key === 'Escape' || event.key === 'Tab') { close(event.key === 'Escape'); }
        });

        document.addEventListener('click', function (event) {
            if (!list.hidden && !wrap.contains(event.target)) close(false);
        });

        select.classList.add('sr-only');
        select.tabIndex = -1;
        select.setAttribute('aria-hidden', 'true');
        wrap.classList.add('is-enhanced');
        wrap.append(trigger, list);
        sync();
    }

    document.querySelectorAll('[data-filter-autosubmit]').forEach(function (checkbox) {
        checkbox.addEventListener('change', function () { checkbox.form.submit(); });
    });

    document.querySelectorAll('[data-filter-group-toggle]').forEach(function (toggle) {
        toggle.addEventListener('click', function () {
            const group = toggle.closest('[data-filter-group]');
            const open = !group.classList.contains('is-open');
            group.classList.toggle('is-open', open);
            toggle.setAttribute('aria-expanded', String(open));
            const icon = toggle.querySelector('i');
            icon.classList.toggle('ph-caret-up', open);
            icon.classList.toggle('ph-caret-down', !open);
        });
    });

    // Skills: de minder gebruikte skills pas tonen na "Toon alle skills".
    const skillMore = document.querySelector('[data-skill-more]');
    if (skillMore) {
        const moreLabel = skillMore.textContent.trim();
        skillMore.addEventListener('click', function () {
            const open = skillMore.getAttribute('aria-expanded') !== 'true';
            document.querySelectorAll('[data-skill-extra]').forEach(function (option) { option.hidden = !open; });
            skillMore.setAttribute('aria-expanded', String(open));
            skillMore.textContent = open ? @json(__('Show less')) : moreLabel;
        });
    }

    // Hartje en "Mijn vacatures": zie resources/js/favorites.js.

    // Kaarten linken naar de eigen vacaturepagina. Oude links naar een uitgeklapte kaart (#job-12) gaan daar ook naartoe.
    const hashCard = window.location.hash.startsWith('#job-') ? document.getElementById(window.location.hash.slice(1)) : null;
    if (hashCard && hashCard.dataset.vacancyUrl) {
        window.location.replace(hashCard.dataset.vacancyUrl);
    }
});
</script>
@endsection
