<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $siteName }} Verification Code</title>
</head>
<body style="margin:0;padding:24px;background-color:#fafaf9;font-family:Figtree,Arial,sans-serif;color:#1c1917;">
    <div style="max-width:480px;margin:0 auto;background:#ffffff;border:1px solid #fed7aa;border-radius:16px;padding:28px;">
        <p style="margin:0 0 8px;font-size:12px;font-weight:700;letter-spacing:0.08em;text-transform:uppercase;color:#ea580c;">
            {{ $siteName }} Security
        </p>
        <h1 style="margin:0 0 12px;font-size:22px;font-weight:700;color:#1c1917;">
            Verify your sign-in
        </h1>
        <p style="margin:0 0 20px;font-size:14px;line-height:1.6;color:#57534e;">
            Hi {{ $userName }}, use the 6-digit verification code below to complete your sign-in. This code expires in {{ $expiresInMinutes }} minutes.
        </p>

        <div style="margin:0 0 20px;padding:16px;background:#fff7ed;border:1px dashed #fb923c;border-radius:12px;text-align:center;">
            <span style="font-size:32px;font-weight:800;letter-spacing:0.25em;color:#c2410c;">
                {{ $code }}
            </span>
        </div>

        <p style="margin:0;font-size:12px;line-height:1.5;color:#78716c;">
            If you did not try to sign in, you can safely ignore this email and consider changing your password.
        </p>
    </div>
</body>
</html>
