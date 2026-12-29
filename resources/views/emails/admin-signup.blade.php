@extends('emails.layouts.base', ['preheader' => 'Nieuwe aanmelding: '.$name])

@section('content')
    @include('emails.partials.heading', ['title' => 'Nieuwe aanmelding '.strtolower($type)])
    @include('emails.partials.details', ['rows' => ['Naam' => $name, 'E-mailadres' => $email] + $details])
@endsection
