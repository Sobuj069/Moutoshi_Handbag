<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Moutoshi Handbag Verification Code</title>
</head>
<body style="margin:0;padding:0;background-color:#f6f5f2;font-family:Arial,Helvetica,sans-serif;color:#1c1c1c;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:520px;background-color:#ffffff;border:1px solid #e5e5e5;">
                    <tr>
                        <td style="background-color:#1c1c1c;padding:24px;text-align:center;">
                            <div style="font-size:18px;font-weight:700;letter-spacing:4px;color:#ffffff;text-transform:uppercase;">
                                MOUTOSHI HANDBAG
                            </div>
                            <div style="font-size:11px;letter-spacing:2px;color:#c9a66b;text-transform:uppercase;margin-top:4px;">
                                HANDBAG HAVEN BANGLADESH
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:32px 28px;text-align:center;">
                            <h1 style="margin:0 0 12px;font-size:20px;color:#1c1c1c;">Your Login Verification Code</h1>
                            <p style="margin:0 0 24px;font-size:13px;line-height:1.6;color:#525252;">
                                Use the 6-digit verification code below to sign in to your Moutoshi Handbag customer account (<strong>{{ $customerEmail }}</strong>).
                            </p>

                            <div style="display:inline-block;padding:16px 32px;background-color:#faf8f5;border:2px dashed #c9a66b;font-size:32px;font-weight:800;letter-spacing:8px;color:#1c1c1c;">
                                {{ $code }}
                            </div>

                            <p style="margin:24px 0 0;font-size:12px;line-height:1.6;color:#737373;">
                                This code will expire in <strong>{{ $expiryMinutes }} minutes</strong>.<br>
                                If you did not request this code, you can safely ignore this email.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="background-color:#faf8f5;padding:16px 24px;text-align:center;border-top:1px solid #ececec;font-size:11px;color:#737373;">
                            © {{ date('Y') }} Moutoshi Handbag Bangladesh • moutoshihandbag.shop
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
