@extends('emails.layouts.base', ['preheader' => $application->fullName().' solliciteerde op '.$vacancy->title])

@section('content')
    @include('emails.partials.heading', ['title' => 'Nieuwe sollicitatie van '.$application->fullName()])

    @include('emails.partials.details', ['rows' => [
        'Vacature' => $vacancy->title,
        'Organisatie' => $vacancy->company_name,
        'Naam' => $application->fullName(),
        'E-mailadres' => $application->email,
        'Telefoon' => $application->phone,
        'Cv' => $application->hasCv() ? 'Bijgevoegd' : 'Niet meegestuurd',
    ]])

    @include('emails.partials.quote', ['text' => $application->message])
@endsection
