{{-- Gegevensblok: $rows = ['Label' => 'waarde'], als de mail-table in inlog-omgeving. --}}
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:12px 0 18px; border-top:1px solid #E6EEF2;">
    @foreach ($rows as $label => $value)
        @continue(blank($value))
        <tr>
            <td class="sj-label" style="padding:11px 12px 11px 0; width:170px; border-bottom:1px solid #E6EEF2; font-size:14px; font-weight:800; color:#2B6E8F; vertical-align:top;">{{ $label }}</td>
            <td class="sj-value" style="padding:11px 0; border-bottom:1px solid #E6EEF2; font-size:14px; color:#254F6E; vertical-align:top;">{{ $value }}</td>
        </tr>
    @endforeach
</table>
