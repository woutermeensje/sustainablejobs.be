@php
    // Huisstijl van inlog-omgeving (platform.sustainablejobs.nl), zodat de mails van alle Sustainablejobs-sites hetzelfde ogen.
    $font = "'Work Sans', 'Segoe UI', Helvetica, Arial, sans-serif";
    $line = '#E6EEF2'; // rgba(43,110,143,0.12) op wit, als hex voor Outlook
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="x-apple-disable-message-reformatting">
    <meta name="color-scheme" content="light only">
    <title>{{ $subject ?? config('app.name') }}</title>
    <style>
        @media only screen and (max-width: 620px) {
            .sj-wrapper { padding:16px 8px !important; }
            .sj-container { width:100% !important; max-width:100% !important; }
            .sj-pad { padding-left:18px !important; padding-right:18px !important; }
            .sj-h1 { font-size:22px !important; }
            .sj-label, .sj-value { display:block !important; width:auto !important; }
            .sj-label { padding-bottom:2px !important; }
            .sj-value { padding-top:0 !important; }
        }
        a { color:#0a6b8d; }
    </style>
</head>
<body style="margin:0; padding:0; background-color:#FBFAF8; -webkit-text-size-adjust:100%; text-size-adjust:100%;">
    @isset($preheader)
        <div style="display:none; max-height:0; overflow:hidden; mso-hide:all;">{{ $preheader }}&#8203;&nbsp;&#8203;&nbsp;&#8203;&nbsp;</div>
    @endisset

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#FBFAF8;">
        <tr>
            <td class="sj-wrapper" align="center" style="padding:40px 12px 32px;">
                <table role="presentation" class="sj-container" width="600" cellpadding="0" cellspacing="0" border="0" style="width:600px; max-width:600px; background-color:#ffffff; border:1px solid #dedede; border-collapse:separate; border-radius:5px; overflow:hidden;">
                    {{-- Merk: blokje met S + naam, net als in inlog-omgeving --}}
                    <tr>
                        <td class="sj-pad" style="padding:30px 26px 18px; background-color:#ffffff; border-bottom:1px solid {{ $line }}; font-family:{!! $font !!};">
                            <a href="{{ Taal::route('home') }}" style="text-decoration:none;">
                                <span style="display:inline-block; width:34px; height:34px; border-radius:5px; background-color:#E3F3EA; color:#0a6b8d; font-size:20px; font-weight:800; line-height:34px; text-align:center; vertical-align:middle;">S</span>
                                <span style="display:inline-block; margin-left:10px; color:#254F6E; font-size:18px; font-weight:800; line-height:34px; vertical-align:middle;">Sustainablejobs.be</span>
                            </a>
                        </td>
                    </tr>
                    <tr>
                        <td class="sj-pad" style="padding:8px 26px 26px; background-color:#ffffff; font-family:{!! $font !!}; font-size:14px; line-height:1.7; color:#334155;">
                            @yield('content')
                        </td>
                    </tr>
                    <tr>
                        <td class="sj-pad" style="padding:16px 26px; background-color:#F4F8F6; border-top:1px solid {{ $line }}; font-family:{!! $font !!}; font-size:12px; line-height:1.5; color:#6b7280;">
                            <p style="margin:0 0 6px;">
                                <a href="{{ Taal::route('home') }}" style="color:#6b7280; text-decoration:none;">{{ __('Jobs') }}</a>
                                &nbsp;·&nbsp;
                                <a href="{{ Taal::route('job-alerts.create') }}" style="color:#6b7280; text-decoration:none;">{{ __('Job Alerts') }}</a>
                                &nbsp;·&nbsp;
                                <a href="{{ Taal::route('contact') }}" style="color:#6b7280; text-decoration:none;">{{ __('Contact') }}</a>
                            </p>
                            <p style="margin:0;"><a href="{{ Taal::route('home') }}" style="color:#6b7280; text-decoration:none;">Sustainablejobs.be</a></p>
                            @hasSection('footer_note')
                                <p style="margin:8px 0 0;">@yield('footer_note')</p>
                            @endif
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
