<!DOCTYPE html>
<html lang="en" xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="color-scheme" content="light">
<meta name="supported-color-schemes" content="light">
<title>MEDIORA verification code</title>
<link href="https://fonts.googleapis.com/css2?family=Inter+Tight:wght@400;500&family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@500&display=swap" rel="stylesheet">
<style>
  @media only screen and (max-width: 520px) {
    .wrap { width: 100% !important; }
    .pad { padding-left: 24px !important; padding-right: 24px !important; }
    .code { font-size: 32px !important; letter-spacing: 6px !important; }
    .h1 { font-size: 26px !important; line-height: 30px !important; }
  }
</style>
</head>
<body style="margin:0;padding:0;background-color:#F6F2EF;-webkit-text-size-adjust:100%;">
{{-- Preheader: shown in the inbox list, hidden in the message --}}
<div style="display:none;max-height:0;overflow:hidden;opacity:0;color:#F6F2EF;font-size:1px;line-height:1px;">
  Your code is {{ $code }}. It expires in {{ $minutes }} minutes.
</div>

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#F6F2EF" style="background-color:#F6F2EF;">
<tr><td align="center" style="padding:32px 16px;">

  <table role="presentation" class="wrap" width="560" cellpadding="0" cellspacing="0" border="0" style="width:560px;max-width:560px;">

    {{-- Header band: same obsidian + mint look as the landing hero --}}
    <tr>
      <td class="pad" bgcolor="#161212" style="background-color:#161212;border-radius:24px 24px 0 0;padding:28px 40px;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
          <tr>
            <td align="left" style="font-family:'Inter Tight',Inter,Helvetica,Arial,sans-serif;font-size:22px;line-height:24px;letter-spacing:-0.4px;color:#F4EDE8;font-weight:500;">
              MEDIORA
            </td>
            <td align="right" style="font-family:'JetBrains Mono',Menlo,Consolas,monospace;font-size:11px;line-height:16px;letter-spacing:1.6px;color:#14B8A6;text-transform:uppercase;">
              Verification
            </td>
          </tr>
        </table>
      </td>
    </tr>
    <tr><td height="3" bgcolor="#14B8A6" style="height:3px;line-height:3px;font-size:0;background-color:#14B8A6;">&nbsp;</td></tr>

    {{-- Card --}}
    <tr>
      <td class="pad" bgcolor="#FFFFFF" style="background-color:#FFFFFF;border-left:1px solid #D8E5E2;border-right:1px solid #D8E5E2;padding:40px 40px 32px 40px;">
        <p style="margin:0 0 8px 0;font-family:'JetBrains Mono',Menlo,Consolas,monospace;font-size:12px;line-height:16px;letter-spacing:1.2px;color:#006A61;text-transform:uppercase;">One-time code</p>
        <h1 class="h1" style="margin:0 0 16px 0;font-family:'Inter Tight',Inter,Helvetica,Arial,sans-serif;font-size:32px;line-height:36px;letter-spacing:-1px;font-weight:400;color:#161212;">{{ $heading }}</h1>
        <p style="margin:0 0 4px 0;font-family:Inter,Helvetica,Arial,sans-serif;font-size:16px;line-height:24px;color:#161212;">Hello {{ $name }},</p>
        <p style="margin:0 0 28px 0;font-family:Inter,Helvetica,Arial,sans-serif;font-size:16px;line-height:24px;color:#4B4545;">{{ $intro }}</p>

        {{-- The code --}}
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
          <tr>
            <td align="center" bgcolor="#E6F4F0" style="background-color:#E6F4F0;border:1px solid #B3FFF3;border-radius:16px;padding:24px 16px;">
              <div class="code" style="font-family:'JetBrains Mono',Menlo,Consolas,'Courier New',monospace;font-size:40px;line-height:44px;letter-spacing:10px;font-weight:500;color:#003732;padding-left:10px;">{{ $code }}</div>
            </td>
          </tr>
        </table>

        <p style="margin:20px 0 0 0;font-family:Inter,Helvetica,Arial,sans-serif;font-size:14px;line-height:21px;color:#4B4545;text-align:center;">
          This code expires in <strong style="color:#161212;">{{ $minutes }} minutes</strong> and can be used once.
        </p>

        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-top:28px;">
          <tr><td height="1" bgcolor="#E2DCD7" style="height:1px;line-height:1px;font-size:0;background-color:#E2DCD7;">&nbsp;</td></tr>
        </table>

        <p style="margin:24px 0 0 0;font-family:Inter,Helvetica,Arial,sans-serif;font-size:13px;line-height:20px;color:#4B4545;">
          <strong style="color:#161212;">Keep it private.</strong> MEDIORA staff will never ask you for this code.
          If you did not try to {{ $purpose === 'register' ? 'create an account' : 'sign in' }}, you can ignore this email and nothing will change.
        </p>
      </td>
    </tr>

    {{-- Footer --}}
    <tr>
      <td class="pad" bgcolor="#F4F1EE" style="background-color:#F4F1EE;border:1px solid #D8E5E2;border-top:1px solid #E2DCD7;border-radius:0 0 24px 24px;padding:20px 40px;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
          <tr>
            <td align="left" style="font-family:Inter,Helvetica,Arial,sans-serif;font-size:12px;line-height:18px;color:#7C7575;">
              Care that respects your time.
            </td>
            <td align="right" style="font-family:'JetBrains Mono',Menlo,Consolas,monospace;font-size:11px;line-height:18px;letter-spacing:0.6px;color:#7C7575;">
              MEDIORA &middot; {{ now()->year }}
            </td>
          </tr>
        </table>
      </td>
    </tr>

  </table>

  <p style="margin:16px 0 0 0;font-family:Inter,Helvetica,Arial,sans-serif;font-size:11px;line-height:16px;color:#7C7575;text-align:center;">
    This is an automated message. Please do not reply.
  </p>

</td></tr>
</table>
</body>
</html>
