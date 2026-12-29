{{-- Bulletproof knop (werkt ook in Outlook), in de stijl van inlog-omgeving. --}}
<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:20px 0 16px;">
    <tr>
        <td align="center" bgcolor="{{ $color ?? '#0a6b8d' }}" style="border-radius:5px; background-color:{{ $color ?? '#0a6b8d' }};">
            <a href="{{ $url }}" target="_blank" style="display:inline-block; padding:12px 18px; font-family:'Work Sans', 'Segoe UI', Helvetica, Arial, sans-serif; font-size:14px; font-weight:800; line-height:1.2; color:#ffffff; text-decoration:none; border:1px solid {{ $color ?? '#0a6b8d' }}; border-radius:5px;">{{ $label }}</a>
        </td>
    </tr>
</table>
