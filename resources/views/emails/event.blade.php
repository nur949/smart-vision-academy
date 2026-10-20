<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"></head>
<body style="margin:0;background:#f4f6f8;font-family:Arial,Helvetica,sans-serif;color:#1f2937">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f6f8;padding:24px 12px"><tr><td align="center">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:10px;overflow:hidden">
<tr><td style="background:#0f2a44;padding:18px 24px;color:#ffffff;font-size:18px;font-weight:bold">{{ setting('site_name', 'Smart Vision Academy') }}</td></tr>
<tr><td style="padding:24px">
<h1 style="margin:0 0 14px;font-size:20px;color:#0f2a44">{{ $heading }}</h1>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:14px;line-height:1.5">
@foreach ($rows as $k => $v)<tr><td style="padding:6px 0;color:#6b7280;width:38%;vertical-align:top">{{ $k }}</td><td style="padding:6px 0;font-weight:bold">{{ $v }}</td></tr>@endforeach
</table>
@if ($actionText && $actionUrl)<p style="margin:22px 0 0"><a href="{{ $actionUrl }}" style="background:#0f766e;color:#ffffff;text-decoration:none;padding:11px 18px;border-radius:6px;font-weight:bold;display:inline-block">{{ $actionText }}</a></p>@endif
</td></tr>
<tr><td style="background:#f9fafb;padding:16px 24px;font-size:12px;color:#6b7280">
{{ setting('address') }}<br>{{ setting('phone') }}@if ($replyTo) · {{ $replyTo }}@endif<br>Reply to this email to reach the right team.
</td></tr>
</table></td></tr></table>
</body></html>
