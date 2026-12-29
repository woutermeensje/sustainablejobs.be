{{--
    Taalwisselaar: linkt naar dezelfde pagina in de andere taal, of naar de homepage van die taal als de pagina
    (nog) niet vertaald is. Geen automatische doorverwijzing. $variant = 'menu' voor het mobiele menu.
--}}
@php
    $locales = Taal::available();
    $current = Taal::current();
@endphp
@if (count($locales) > 1)
    @if (($variant ?? null) === 'menu')
        <div class="lang-list" role="group" aria-label="{{ __('Choose language') }}">
            @foreach ($locales as $locale)
                @if ($locale === $current)
                    <span class="lang-list__option is-active" lang="{{ $locale }}" aria-current="true">{{ strtoupper($locale) }}</span>
                @else
                    <a class="lang-list__option" href="{{ Taal::switchUrl($locale) }}" hreflang="{{ $locale }}" lang="{{ $locale }}" title="{{ Taal::name($locale) }}">{{ strtoupper($locale) }}</a>
                @endif
            @endforeach
        </div>
    @else
        <details class="lang-switcher" data-lang-switcher>
            <summary class="lang-switcher__btn" aria-label="{{ __('Change language') }}" title="{{ __('Change language') }}">
                
                <span>{{ strtoupper($current) }}</span>
                <i class="ph ph-caret-down lang-switcher__caret" aria-hidden="true"></i>
            </summary>
            <div class="lang-switcher__dropdown" role="group" aria-label="{{ __('Choose language') }}">
                @foreach ($locales as $locale)
                    @if ($locale === $current)
                        <span class="lang-switcher__option is-active" lang="{{ $locale }}" aria-current="true">{{ Taal::name($locale) }}</span>
                    @else
                        <a class="lang-switcher__option" href="{{ Taal::switchUrl($locale) }}" hreflang="{{ $locale }}" lang="{{ $locale }}">{{ Taal::name($locale) }}</a>
                    @endif
                @endforeach
            </div>
        </details>
    @endif
@endif
