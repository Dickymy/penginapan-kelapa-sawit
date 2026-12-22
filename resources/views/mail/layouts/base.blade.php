@php
    $prop = $property ?? \App\Support\MailContext::property();
    $preheaderText = trim((string) ($preheader ?? ''));
    $showUnsubscribe = ! empty($unsubscribeUrl ?? null);
    $isAdminEmail = (bool) ($isAdmin ?? false);
@endphp
<!DOCTYPE html>
<html lang="id" xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="color-scheme" content="light dark" />
    <meta name="supported-color-schemes" content="light dark" />
    <title>{{ $prop['property_name'] }}</title>
    <style>
        body, table, td, a { -webkit-text-size-adjust: 100%; -ms-text-size-adjust: 100%; }
        table, td { mso-table-lspace: 0pt; mso-table-rspace: 0pt; }
        img { -ms-interpolation-mode: bicubic; border: 0; height: auto; line-height: 100%; outline: none; text-decoration: none; }
        body { margin: 0 !important; padding: 0 !important; width: 100% !important; background-color: #f8fafc; color: #1f2937; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; }
        a { color: #15803d; }
        @media only screen and (max-width: 600px) {
            .email-container { width: 100% !important; border-radius: 0 !important; border-left: 0 !important; border-right: 0 !important; }
            .email-pad { padding: 24px 20px !important; }
            .email-header-pad { padding: 20px 20px 16px 20px !important; }
            .email-footer-pad { padding: 18px 20px !important; }
            .cta-btn { display: block !important; width: 100% !important; box-sizing: border-box !important; text-align: center !important; }
        }
        @media (prefers-color-scheme: dark) {
            body, .email-bg { background-color: #0f172a !important; }
            .email-container { background-color: #1e293b !important; border-color: #334155 !important; }
            .email-text, .email-heading { color: #f1f5f9 !important; }
            .email-muted { color: #94a3b8 !important; }
            .email-box { background-color: #0f172a !important; border-color: #334155 !important; }
            .email-divider { border-color: #334155 !important; }
            .email-footer { background-color: #162033 !important; border-color: #334155 !important; }
        }
    </style>
</head>
<body class="email-bg" style="margin:0;padding:0;background-color:#f8fafc;color:#1f2937;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;">
    @if($preheaderText !== '')
        <div style="display:none;font-size:1px;line-height:1px;max-height:0px;max-width:0px;opacity:0;overflow:hidden;mso-hide:all;">
            {{ $preheaderText }}&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;
        </div>
    @endif

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="email-bg" style="background-color:#f8fafc;">
        <tr>
            <td align="center" style="padding:28px 12px;">
                <table role="presentation" width="580" cellpadding="0" cellspacing="0" border="0" class="email-container" style="width:100%;max-width:580px;background-color:#ffffff;border:1px solid #e5e7eb;border-top:3px solid #15803d;border-radius:10px;overflow:hidden;">
                    {{-- Header --}}
                    <tr>
                        <td class="email-header-pad email-divider" style="padding:22px 32px 18px 32px;border-bottom:1px solid #f1f5f9;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td valign="middle" style="width:38px;padding-right:10px;">
                                        <a href="{{ $prop['home_url'] }}" style="text-decoration:none;display:inline-block;">
                                            <img src="{{ $prop['logo_url'] }}" alt="{{ $prop['property_name'] }}" width="32" height="32" style="display:block;width:32px;height:32px;border-radius:6px;" />
                                        </a>
                                    </td>
                                    <td valign="middle">
                                        <a href="{{ $prop['home_url'] }}" class="email-heading" style="font-size:15px;font-weight:600;color:#111827;text-decoration:none;letter-spacing:-0.01em;">
                                            {{ $prop['property_name'] }}
                                        </a>
                                        @if($isAdminEmail)
                                            <span style="display:inline-block;margin-left:8px;padding:2px 7px;font-size:11px;font-weight:600;color:#374151;background-color:#f3f4f6;border-radius:4px;vertical-align:middle;">Admin</span>
                                        @endif
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Content --}}
                    <tr>
                        <td class="email-pad email-text" style="padding:28px 32px 24px 32px;font-size:15px;line-height:1.6;color:#1f2937;">
                            @yield('content')

                            @if(! $isAdminEmail)
                                <p class="email-muted" style="margin:24px 0 0 0;font-size:14px;line-height:1.6;color:#4b5563;">
                                    Salam,<br />
                                    <strong class="email-text" style="color:#111827;">Tim {{ $prop['property_name'] }}</strong>
                                </p>
                            @endif
                        </td>
                    </tr>

                    {{-- Footer --}}
                    <tr>
                        <td class="email-footer email-footer-pad email-divider" style="padding:18px 32px;background-color:#f9fafb;border-top:1px solid #f1f5f9;font-size:12px;line-height:1.6;color:#6b7280;">
                            <p class="email-muted" style="margin:0 0 6px 0;color:#6b7280;">
                                {{ $prop['property_name'] }} · {{ $prop['address'] }}
                            </p>
                            <p class="email-muted" style="margin:0;color:#6b7280;">
                                @if(! empty($prop['whatsapp_url']))
                                    <a href="{{ $prop['whatsapp_url'] }}" style="color:#15803d;text-decoration:none;font-weight:500;">WhatsApp kami</a>
                                @endif
                                @if(! empty($prop['whatsapp_url']) && ! empty($prop['map_url']))
                                    &nbsp;·&nbsp;
                                @endif
                                @if(! empty($prop['map_url']))
                                    <a href="{{ $prop['map_url'] }}" style="color:#15803d;text-decoration:none;font-weight:500;">Petunjuk arah</a>
                                @endif
                                @if($showUnsubscribe)
                                    @if(! empty($prop['whatsapp_url']) || ! empty($prop['map_url']))
                                        &nbsp;·&nbsp;
                                    @endif
                                    <a href="{{ $unsubscribeUrl }}" style="color:#6b7280;text-decoration:underline;">Berhenti terima pengingat</a>
                                @endif
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
