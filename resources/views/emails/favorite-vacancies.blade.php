@extends('emails.layouts.base', ['preheader' => __('Your saved jobs on Sustainablejobs.be')])

@section('content')
    @include('emails.partials.heading', ['title' => __('My saved jobs')])

    <p style="margin:0;">{{ __('These are the jobs you saved on Sustainablejobs.be.') }}</p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:18px 0 4px;">
        @foreach ($vacancies as $vacancy)
            <tr>
                <td style="padding:14px 0; border-top:1px solid #E6EEF2;">
                    <p style="margin:0; font-size:16px; font-weight:700;"><a href="{{ $vacancy->publicUrl() }}" style="color:#254F6E; text-decoration:none;">{{ $vacancy->title }}</a></p>
                    <p style="margin:2px 0 0; font-size:14px; color:#64748b;">{{ collect([$vacancy->company_name, $vacancy->location, $vacancy->employmentLabel(), $vacancy->salaryLabel()])->filter()->implode(' · ') }}</p>
                </td>
            </tr>
        @endforeach
    </table>

    @include('emails.partials.button', ['url' => Taal::route('home'), 'label' => __('View all jobs')])
@endsection
