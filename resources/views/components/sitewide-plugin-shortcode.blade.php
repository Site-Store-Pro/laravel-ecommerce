@php
    $sitewideShortcodeEnabled = \App\Models\CmsSetting::isEnabled('sitewide_plugin_shortcode_enabled', false);
    $sitewideShortcodeRaw     = trim((string) \App\Models\CmsSetting::get('sitewide_plugin_shortcode', ''));

    $isExcludedRoute = request()->routeIs(
        'shop.checkout-success',
        'dashboard',
        'profile',
        'guest.set-password',
        'tickets.create',
        'tickets.show',
        'admin.*'
    ) || request()->is(
        'checkout/success',
        'checkout/success/*',
        'dashboard',
        'dashboard/*',
        'profile',
        'account/*',
        'admin',
        'admin/*'
    );

    $sitewideShortcodeOutput = '';
    if ($sitewideShortcodeEnabled && $sitewideShortcodeRaw !== '' && ! $isExcludedRoute) {
        // Normalize curly/smart quotes, non-breaking spaces, and HTML-encoded brackets from copy/paste
        $normalizedShortcode = str_replace(
            ["\u{00A0}", '&nbsp;', "\u{201C}", "\u{201D}", "\u{2018}", "\u{2019}", '&#91;', '&#93;', '&lsqb;', '&rsqb;'],
            [' ',        ' ',      '"',        '"',        "'",        "'",        '[',     ']',     '[',      ']'],
            $sitewideShortcodeRaw
        );

        $sitewideShortcodeOutput = \App\Services\ContentParserService::parse($normalizedShortcode);
    }
@endphp
@if($sitewideShortcodeOutput !== '')
    {!! $sitewideShortcodeOutput !!}
@endif
