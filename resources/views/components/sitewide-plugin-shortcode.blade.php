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

    $sitewideShortcodeOutput = ($sitewideShortcodeEnabled && $sitewideShortcodeRaw !== '' && ! $isExcludedRoute)
        ? \App\Services\ContentParserService::parse($sitewideShortcodeRaw)
        : '';
@endphp
@if($sitewideShortcodeOutput !== '')
    {!! $sitewideShortcodeOutput !!}
@endif
