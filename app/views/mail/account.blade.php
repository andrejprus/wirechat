@if ($plainText)
@include('app::mail.account-text')
@else
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <meta name="supported-color-schemes" content="light dark">
    <meta name="x-apple-disable-message-reformatting">
    <title>{{ $subject }}</title>
    <style>@include('app::mail.media')</style>
</head>
<body>
    <div class="preheader" hidden aria-hidden="true">{{ $outroLines[0] }} {{ $introLines[0] }}</div>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" class="canvas">
        <tr>
            <td align="center" class="frame">
                <!--[if mso]><table role="presentation" width="600" cellpadding="0" cellspacing="0"><tr><td><![endif]-->
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" class="letter">
                    <tr>
                        <td bgcolor="#0b3d3b" class="banner">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" class="masthead">
                                <tr>
                                    <td class="brand" valign="middle">
                                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                            <tr>
                                                <td class="mark" width="32">
                                                    <img src="{{ $mark }}" width="32" height="32" alt="">
                                                </td>
                                                <td class="name">{{ $salutation }}</td>
                                            </tr>
                                        </table>
                                    </td>
                                    <td class="art" width="44%" align="right" valign="middle">
                                        <img src="{{ $picture }}" width="300" alt="">
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td class="content">
                            <h1>{{ $subject }}</h1>
                            <p class="greeting">{{ $greeting }}</p>
                            <p class="intro">{{ $introLines[0] }}</p>
                            <table role="presentation" cellpadding="0" cellspacing="0" class="action">
                                <tr>
                                    <td align="center" bgcolor="#0f766e">
                                        <a href="{{ $actionUrl }}">{{ $actionText }}</a>
                                    </td>
                                </tr>
                            </table>
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" class="expiry">
                                <tr>
                                    <td width="18" valign="top">
                                        <img src="{{ $clock }}" width="18" height="18" alt="">
                                    </td>
                                    <td class="duration">{{ $outroLines[0] }}</td>
                                </tr>
                            </table>
                            <p class="safety">{{ $outroLines[1] }}</p>
                        </td>
                    </tr>
                    <tr>
                        <td class="help">
                            <p>{{ $linkHelp }}</p>
                            <a dir="ltr" href="{{ $actionUrl }}">{{ $displayableActionUrl }}</a>
                        </td>
                    </tr>
                </table>
                <p class="credit">© {{ date('Y') }} {{ $salutation }}. {{ __('All rights reserved.') }}</p>
                <!--[if mso]></td></tr></table><![endif]-->
            </td>
        </tr>
    </table>
</body>
</html>
@endif
