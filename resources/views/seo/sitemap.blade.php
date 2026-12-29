{!! '<'.'?xml version="1.0" encoding="UTF-8"?'.'>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">
@foreach ($urls as $url)
    <url>
        <loc>{{ $url['loc'] }}</loc>
@foreach ($url['alternates'] ?? [] as $alternateLocale => $alternateUrl)
        <xhtml:link rel="alternate" hreflang="{{ Taal::hreflang($alternateLocale) }}" href="{{ $alternateUrl }}"/>
@endforeach
@isset($url['alternates'][Taal::DEFAULT])
        <xhtml:link rel="alternate" hreflang="x-default" href="{{ $url['alternates'][Taal::DEFAULT] }}"/>
@endisset
@if (! empty($url['lastmod']))
        <lastmod>{{ \Illuminate\Support\Carbon::parse($url['lastmod'])->toAtomString() }}</lastmod>
@endif
    </url>
@endforeach
</urlset>
