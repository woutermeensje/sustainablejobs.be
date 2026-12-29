@extends('emails.layouts.base', ['preheader' => __('You are signed up for the newsletter')])

@section('content')
    @include('emails.partials.heading', ['title' => __('You are signed up for the newsletter')])

    <p style="margin:0 0 14px;">{{ __('Hi :name,', ['name' => $subscriber->first_name]) }}</p>
    <p style="margin:0 0 14px;">{{ __('Thank you for signing up. From now on you will receive the latest sustainability jobs from Sustainablejobs.be in your inbox.') }}</p>
    <p style="margin:18px 0 0;">{{ __('Regards,') }}<br>Wouter Meens</p>
@endsection

@section('footer_note')
    {{ __('You are receiving this email because you signed up for the newsletter with :email. Want to unsubscribe? Reply to this email.', ['email' => $subscriber->email]) }}
@endsection
