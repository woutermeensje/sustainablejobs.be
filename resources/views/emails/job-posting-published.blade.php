@extends('emails.layouts.base', ['preheader' => __('Your job is online: :title', ['title' => $vacancy->title])])

@section('content')
    @include('emails.partials.heading', ['title' => __('Your job is online')])

    <p style="margin:0 0 14px;">{{ __('Hi :name,', ['name' => $vacancy->contact_first_name]) }}</p>
    <p style="margin:0;">{{ __('Your job ":title" is now online on Sustainablejobs.be. We send applications to :email.', ['title' => $vacancy->title, 'email' => $vacancy->contact_email]) }}</p>

    @if ($vacancy->expires_at)
        <p style="margin:14px 0 0;">{{ __('The job is online until :date.', ['date' => $vacancy->expires_at->timezone('Europe/Brussels')->locale(app()->getLocale())->translatedFormat('j F Y')]) }}</p>
    @endif

    @include('emails.partials.button', ['url' => $vacancy->publicUrl(), 'label' => __('View the job')])

    <p style="margin:0;">{{ __('Do you want to change something or take the job offline? Email us at :email.', ['email' => config('company.email')]) }}</p>
@endsection
