@isset($eyebrow)
    <p style="margin:18px 0 6px; font-size:12px; font-weight:700; letter-spacing:.06em; text-transform:uppercase; color:#2B6E8F;">{!! $eyebrow instanceof \Illuminate\Contracts\Support\Htmlable ? $eyebrow->toHtml() : e($eyebrow) !!}</p>
@endisset
<h1 class="sj-h1" style="margin:{{ isset($eyebrow) ? '0' : '18px' }} 0 14px; font-family:'Work Sans', 'Segoe UI', Helvetica, Arial, sans-serif; font-size:24px; line-height:1.25; font-weight:800; color:#254F6E;">{!! $title instanceof \Illuminate\Contracts\Support\Htmlable ? $title->toHtml() : e($title) !!}</h1>
