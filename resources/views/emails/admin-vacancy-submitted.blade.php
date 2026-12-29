@extends('emails.layouts.base', ['preheader' => 'Nieuwe vacature van '.$vacancy->company_name])

@section('content')
    @include('emails.partials.heading', ['title' => 'Nieuwe vacature van '.$vacancy->company_name])

    @include('emails.partials.details', ['rows' => [
        'Functietitel' => $vacancy->title,
        'Organisatie' => $vacancy->company_name,
        'Website' => $vacancy->website_url,
        'Locatie' => $vacancy->location,
        'Dienstverband' => $vacancy->employmentLabel(),
        'Pakket' => $vacancy->packageLabel(),
        'Link' => $vacancy->apply_url,
        'Contactpersoon' => trim($vacancy->contact_first_name.' '.$vacancy->contact_last_name).' ('.$vacancy->contact_email.')',
        'Telefoon' => $vacancy->contact_phone,
        'Taal' => strtoupper($vacancy->locale),
    ]])

    <div style="margin:14px 0; padding:14px; border:1px solid #D9E5EB; border-radius:5px;">{{ \App\Support\RichText::render($vacancy->description) }}</div>

    @include('emails.partials.button', ['url' => $approveUrl, 'label' => 'Vacature goedkeuren'])
    <p style="margin:0; font-size:13px; color:#64748b;">Toch niet plaatsen? <a href="{{ $rejectUrl }}" style="color:#b42318;">Wijs de vacature af</a>. De links werken 30 dagen.</p>
@endsection
