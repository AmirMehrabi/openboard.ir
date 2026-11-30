<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $copy['subject'] }}</title>
</head>
<body dir="rtl" style="margin:0;background:#f5f8fd;color:#000c1c;font-family:Tahoma,Arial,sans-serif">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0">
    <tr><td align="center" style="padding:28px 12px">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" dir="rtl" style="max-width:540px;background:#fff;border:1px solid #dbe5f2;text-align:right">
            <tr><td style="padding:18px 24px;border-bottom:1px solid #dbe5f2;background:#fafcff">
                <table role="presentation" cellpadding="0" cellspacing="0" dir="rtl">
                    <tr>
                        <td style="padding-left:8px"><img src="{{ $message->embed(resource_path('images/openboard-email.png')) }}" width="32" height="32" alt="" style="display:block"></td>
                        <td style="font-size:16px;font-weight:bold">{{ $brand }}</td>
                    </tr>
                </table>
            </td></tr>
            <tr><td style="padding:22px 24px;font-size:15px;line-height:1.9">
                <h1 style="margin:0 0 12px;font-size:20px;line-height:1.6">{{ $copy['subject'] }}</h1>
                <p style="margin:0 0 16px">{{ $copy['body'] }}</p>
                <table role="presentation" cellpadding="0" cellspacing="0">
                    <tr><td bgcolor="#0050d0" style="border-radius:6px">
                        <a href="{{ $url }}" style="display:inline-block;padding:8px 16px;color:#fff;text-decoration:none;font-weight:bold">{{ $copy['action'] }}</a>
                    </td></tr>
                </table>
                <p style="margin:16px 0 0;color:#475569">{{ $expiry }}</p>
                <p style="margin:8px 0 0;color:#475569">{{ $copy['ignore'] }}</p>
            </td></tr>
            <tr><td style="padding:14px 24px;border-top:1px solid #dbe5f2;font-size:12px;line-height:1.8;color:#475569">
                {{ $fallback }}
                <a href="{{ $url }}" dir="ltr" style="display:block;text-align:left;word-break:break-all;color:#0050d0">{{ $url }}</a>
            </td></tr>
        </table>
    </td></tr>
</table>
</body>
</html>
