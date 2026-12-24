<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $mailSubject }}</title>
</head>
<body style="margin:0; padding:24px; background:#f1f5f9; font-family:Arial, Helvetica, sans-serif; color:#1e293b;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:600px; margin:0 auto; background:#ffffff; border-radius:10px; border:1px solid #e2e8f0; overflow:hidden;">
        <tr>
            <td style="background:#7f1d1d; color:#ffffff; padding:18px 24px;">
                <div style="font-size:18px; font-weight:bold;">{{ $mailSubject }}</div>
            </td>
        </tr>
        <tr>
            <td style="padding:20px 24px; font-size:14px; line-height:1.5;">
                <p style="margin-top:0;">Dear <strong>{{ $studentName }}</strong>,</p>
                <p>{{ $mailTitle }}</p>
                @if(!empty($mailData))
                    <table role="presentation" width="100%" cellpadding="8" cellspacing="0" border="0" style="border-collapse:collapse; border:1px solid #e2e8f0; margin-top:14px; font-size:13px;">
                        @foreach($mailData as $key => $val)
                            <tr style="border-bottom:1px solid #f1f5f9;">
                                <td style="background:#f8fafc; font-weight:bold; width:40%;">{{ $key }}</td>
                                <td>{{ $val }}</td>
                            </tr>
                        @endforeach
                    </table>
                @endif
            </td>
        </tr>
    </table>
</body>
</html>
