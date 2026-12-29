@extends('emails.layouts.base', ['preheader' => __('We have received your job: :title', ['title' => $vacancy->title])])

@section('content')
    @include('emails.partials.heading', ['title' => __('We have received your job')])

    <p style="margin:0 0 14px;">{{ __('Hi :name,', ['name' => $vacancy->contact_first_name]) }}</p>
    <p style="margin:0 0 14px;">{{ __('We will review your job, usually within one working day. You will receive an email once it is online.') }}</p>

    @include('emails.partials.details', ['rows' => [
        __('Job title') => $vacancy->title,
        __('Organisation') => $vacancy->company_name,
        __('Location') => $vacancy->location,
        __('Employment type') => $vacancy->employmentLabel(),
        __('Package') => $vacancy->packageLabel(),
        __('Applications to') => $vacancy->contact_email,
    ]])

    @unless ($vacancy->isFree())
        <p style="margin:0 0 14px;">{{ __('You chose a paid package. You will receive the invoice by email within a week.') }}</p>
    @endunless

    <p style="margin:0;">{{ __('Do you want to change something or take the job offline? Email us at :email.', ['email' => config('company.email')]) }}</p>
@endsection
