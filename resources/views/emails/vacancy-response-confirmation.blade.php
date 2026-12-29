@extends('emails.layouts.base', ['preheader' => __('Your application for :title has been sent', ['title' => $vacancy->title])])

@section('content')
    @include('emails.partials.heading', ['title' => __('Your application has been sent')])

    <p style="margin:0 0 14px;">{{ __('Hi :name,', ['name' => $application->first_name]) }}</p>
    <p style="margin:0;">{{ __('We have sent your application for ":title" to :company. The employer will contact you directly.', ['title' => $vacancy->title, 'company' => $vacancy->company_name]) }}</p>

    @include('emails.partials.quote', ['text' => $application->message])

    @include('emails.partials.button', ['url' => Taal::route('home'), 'label' => __('View all jobs')])
@endsection
