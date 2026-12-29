@extends('emails.layouts.base', ['preheader' => __('New application for :title', ['title' => $vacancy->title])])

@section('content')
    @include('emails.partials.heading', ['title' => __('New application for :title', ['title' => $vacancy->title])])

    @include('emails.partials.details', ['rows' => [
        __('Name') => $application->fullName(),
        __('Email address') => $application->email,
        __('Phone number') => $application->phone,
        'CV' => $application->hasCv() ? __('Attached') : __('Not included'),
    ]])

    @include('emails.partials.quote', ['text' => $application->message])

    <p style="margin:14px 0 0;">{{ __('Reply to this email to contact :name directly.', ['name' => $application->fullName()]) }}</p>
@endsection
