@php
    $excerpt = \Illuminate\Support\Str::limit(\App\Support\RichText::toPlainText($vacancy->description), 82, '...');
    $companyName = $vacancy->company_name;
    $logoUrl = $vacancy->logoUrl();
    $initials = collect(preg_split('/\s+/', trim($companyName)))->filter()->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('');
    $postedAt = $vacancy->published_at ?? $vacancy->created_at;
@endphp

<article id="{{ $vacancy->anchorId() }}" class="card opdracht-card" data-vacancy-card data-vacancy-url="{{ $vacancy->publicUrl() }}">
    <div class="opdracht-card__logo" aria-hidden="true">
        @if ($logoUrl)
            <img src="{{ $logoUrl }}" alt="" loading="lazy">
        @else
            <span class="opdracht-card__logo-initials">{{ $initials }}</span>
        @endif
    </div>

    {{-- De hele kaart linkt naar de eigen vacaturepagina (zoals op Sustainablejobs.nl); daar staan de omschrijving en het sollicitatieformulier. --}}
    <a class="opdracht-card__body" href="{{ $vacancy->publicUrl() }}">
        <div class="opdracht-card__main">
            <h2 class="opdracht-card__title">{{ $vacancy->title }}</h2>

            <div class="opdracht-card__meta">
                <span class="opdracht-meta-item"><i class="ph ph-users" aria-hidden="true"></i><span class="sr-only">{{ __('Organisation:') }}</span> {{ $companyName }}</span>
                @if ($vacancy->location)
                    <span class="opdracht-meta-item"><i class="ph ph-map-pin" aria-hidden="true"></i><span class="sr-only">{{ __('Location:') }}</span> {{ $vacancy->location }}</span>
                @endif
                @if ($vacancy->employmentLabel())
                    <span class="opdracht-meta-item"><i class="ph ph-briefcase" aria-hidden="true"></i><span class="sr-only">{{ __('Employment type:') }}</span> {{ $vacancy->employmentLabel() }}</span>
                @endif
            </div>

            @if ($excerpt !== '')
                <p class="opdracht-card__excerpt">{{ $excerpt }}</p>
            @endif
        </div>

        @if ($postedAt)
            <time class="opdracht-card__date" datetime="{{ $postedAt->toDateString() }}">{{ $postedAt->locale(app()->getLocale())->translatedFormat('j F Y') }}</time>
        @endif
    </a>

    <button type="button" class="opdracht-card__favorite" aria-pressed="false" aria-label="{{ __('Save :title', ['title' => $vacancy->title]) }}" data-favorite="{{ $vacancy->id }}">
        <i class="ph ph-heart" aria-hidden="true"></i>
    </button>
</article>
