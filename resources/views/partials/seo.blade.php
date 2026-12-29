{{--
    SEO-tags voor publieke pagina's. Een view of controller kan meegeven:
    $title, $metaDescription, $canonical, $robots, $ogImage, $ogType.
--}}
@php
    $siteName = 'Sustainablejobs.be';
    $seoTitle = $title ?? $siteName.' | '.__('Sustainability jobs in Belgium');
    $seoDescription = \Illuminate\Support\Str::limit(
        $metaDescription ?? __('Find sustainability jobs in Belgium, from renewable energy to circular economy, and apply directly.'),
        160,
        '…'
    );

    // Paginering telt mee in de canonical; filters en zoektermen niet.
    $page = (int) request()->query('page', 1);
    $seoCanonical = $canonical ?? url()->current();
    if ($page > 1 && ! str_contains($seoCanonical, 'page=')) {
        $seoCanonical .= (str_contains($seoCanonical, '?') ? '&' : '?').'page='.$page;
    }

    $seoRobots = $robots ?? 'index, follow, max-image-preview:large';
    $seoImage = $ogImage ?? asset('images/sustainablejobs-og.png');
    $seoType = $ogType ?? 'website';
@endphp
<title>{{ $seoTitle }}</title>
<meta name="description" content="{{ $seoDescription }}">
<meta name="robots" content="{{ $seoRobots }}">
<link rel="canonical" href="{{ $seoCanonical }}">
{{-- Alleen als de pagina in meer talen bestaat; x-default is de Nederlandse versie. --}}
@if ($alternates = Taal::hreflangAlternates())
    @foreach ($alternates as $alternateLocale => $alternateUrl)
        <link rel="alternate" hreflang="{{ Taal::hreflang($alternateLocale) }}" href="{{ $alternateUrl }}">
    @endforeach
    @isset($alternates[Taal::DEFAULT])
        <link rel="alternate" hreflang="x-default" href="{{ $alternates[Taal::DEFAULT] }}">
    @endisset
@endif

<meta property="og:site_name" content="{{ $siteName }}">
<meta property="og:locale" content="{{ Taal::ogLocale() }}">
@foreach (Taal::hreflangAlternates() as $alternateLocale => $alternateUrl)
    @if ($alternateLocale !== Taal::current())
        <meta property="og:locale:alternate" content="{{ Taal::ogLocale($alternateLocale) }}">
    @endif
@endforeach
<meta property="og:type" content="{{ $seoType }}">
<meta property="og:title" content="{{ $seoTitle }}">
<meta property="og:description" content="{{ $seoDescription }}">
<meta property="og:url" content="{{ $seoCanonical }}">
<meta property="og:image" content="{{ $seoImage }}">
<meta name="twitter:card" content="summary">
<meta name="twitter:title" content="{{ $seoTitle }}">
<meta name="twitter:description" content="{{ $seoDescription }}">
<meta name="twitter:image" content="{{ $seoImage }}">

@if (Taal::routeIs('home'))
    @php
        $homeUrl = Taal::route('home');
        $siteSchema = [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'Organization',
                    '@id' => $homeUrl.'#organization',
                    'name' => $siteName,
                    'url' => $homeUrl,
                    'logo' => asset('logo/sustainablejobs-logo.svg'),
                    'email' => config('company.email'),
                ],
                [
                    '@type' => 'WebSite',
                    '@id' => $homeUrl.'#website',
                    'name' => $siteName,
                    'url' => $homeUrl,
                    'inLanguage' => Taal::hreflang(Taal::current()),
                    'publisher' => ['@id' => $homeUrl.'#organization'],
                    'potentialAction' => [
                        '@type' => 'SearchAction',
                        'target' => ['@type' => 'EntryPoint', 'urlTemplate' => $homeUrl.'?si_search={search_term_string}'],
                        'query-input' => 'required name=search_term_string',
                    ],
                ],
            ],
        ];
    @endphp
    <script type="application/ld+json">{!! json_encode($siteSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endif
