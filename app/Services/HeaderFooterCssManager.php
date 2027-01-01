<?php

namespace App\Services;

use App\Models\CmsSetting;
use Illuminate\Support\Facades\Cache;

class HeaderFooterCssManager
{
    /**
     * List of all CSS Manager configurable root variables with default values.
     */
    public static function getDefaultVariables(): array
    {
        return [
            'primary_accent_color'                           => '#026C80',
            'secondary_accent_color'                         => '#76B5C5',
            'tertiary_accent_color'                          => '#669999',
            'header_background_color'                        => '#F3F3F3',
            'top_nav_container_background'                   => 'transparent',
            'top_nav_menu_background_color'                  => 'transparent',
            'top_nav_menu_desktop_font_color'                => '#000000',
            'top_nav_menu_desktop_font_weight'               => '500',
            'top_nav_menu_desktop_font_size'                 => '1em',
            'top_nav_menu_desktop_tab_hover_background'      => '#76B5C5',
            'top_nav_menu_desktop_tab_hover_label_color'      => '#000000',
            'top_nav_menu_desktop_tab_active_background'     => '#76B5C5',
            'top_nav_menu_desktop_tab_active_label_color'     => '#000000',
            'top_nav_menu_desktop_drop_down_background_color'=> '#FFFFFF',
            'top_nav_menu_desktop_drop_down_list_item_hover' => '#76B5C5',
            'top_nav_menu_desktop_drop_down_list_item_hover_label_color' => '#000000',
            'top_nav_menu_desktop_drop_down_list_item_label_color'       => '#000000',
            'top_nav_menu_mobile_font_color'                 => '#000000',
            'top_nav_menu_mobile_font_size'                  => '1.25rem',
            'top_nav_menu_mobile_font_weight'                => '600',
            'top_nav_menu_mobile_view_list_expand'          => '#76B5C5',
            'top_nav_menu_mobile_view_list_expanded_background' => '#FFFFFF',
            'top_nav_menu_drop_down_menus_font_size'         => '1em',
            'top_nav_sub_menu_drop_downs_font_size'          => '1em',
            'top_nav_menu_borders_radius'                    => '4px',
            'top_nav_menu_borders_color'                     => 'transparent',
            'footer_background_color'                        => '#363538',
            'footer_header_title_color'                      => '#eeeeee',
            'footer_link_color'                              => '#76B5C5',
            'footer_link_hover_color'                        => '#ffffff',
            'footer_text_color'                              => '#cccccc',
            'footer_font_size'                               => '0.9rem',
            'footer_heading_font_size'                       => '1.2rem',
            'header_bg_image_url'                            => '',
            'header_bg_repeat'                               => 'no-repeat',
            'header_bg_size'                                 => 'cover',
            'header_bg_position'                             => 'center center',
            'footer_bg_image_url'                            => '',
            'footer_bg_repeat'                               => 'no-repeat',
            'footer_bg_size'                                 => 'cover',
            'footer_bg_position'                             => 'center center',
            'site_max_width'                                 => '1400px',
            'header_min_height'                              => '75px',
            'header_padding_top'                             => '14px',
            'header_padding_bottom'                          => '14px',
            'nav_inside_main_header'                         => '0',
            'top_nav_sticky'                                 => '1',
            'sticky_body_offset'                             => '0px',
            'search_placement_desktop'                       => 'main_header',
            'search_placement_tablet'                        => 'main_header',
            'mobile_search_position'                         => 'top',
            'backtop_bg_color'                               => '',
            'backtop_hover_bg_color'                         => '',
            'backtop_icon_color'                             => '#ffffff',
            'shop_view_mode_active_bg'                       => '#4f46e5',
            'shop_view_mode_active_text'                     => '#ffffff',
            'shop_view_mode_inactive_bg'                     => '#f1f5f9',
            'shop_view_mode_inactive_text'                   => '#64748b',
            'pagination_active_bg'                           => '#4f46e5',
            'pagination_active_text'                         => '#ffffff',
            'pagination_inactive_bg'                         => '#ffffff',
            'pagination_inactive_text'                       => '#334155',
            'pagination_hover_bg'                            => '#e0e7ff',
            'shop_category_pill_bg'                          => '#EEF2FF',
            'shop_category_pill_text'                        => '#4338CA',
            'shop_category_pill_border'                      => '#C7D2FE',
            'shop_category_pill_hover_bg'                    => '#4338CA',
            'shop_category_pill_hover_text'                  => '#FFFFFF',
            'shop_category_pill_hover_border'                => '#4338CA',
            'shop_brand_pill_bg'                             => '#F5F3FF',
            'shop_brand_pill_text'                           => '#6D28D9',
            'shop_brand_pill_border'                         => '#DDD6FE',
            'shop_brand_pill_hover_bg'                       => '#6D28D9',
            'shop_brand_pill_hover_text'                     => '#FFFFFF',
            'shop_brand_pill_hover_border'                   => '#6D28D9',
            'shop_subcat_pill_bg'                            => '#F0FDF4',
            'shop_subcat_pill_text'                          => '#15803D',
            'shop_subcat_pill_border'                        => '#BBF7D0',
            'shop_subcat_pill_hover_bg'                      => '#15803D',
            'shop_subcat_pill_hover_text'                    => '#FFFFFF',
            'shop_subcat_pill_hover_border'                  => '#15803D',
            'shop_active_filter_pill_bg'                     => '',
            'shop_active_filter_pill_text'                   => '',
            'shop_active_filter_pill_border'                 => '',
            'shop_active_filter_pill_remove_hover'           => '',
            'shop_clear_filters_color'                       => '',
            'shop_clear_filters_hover_color'                 => '',
            'shop_active_filter_custom_css'                  => '',
            'custom_cart_icon_svg'                           => '',
            'custom_account_icon_svg'                        => '',
            'header_custom_css'                              => '',
            'footer_custom_css'                              => '',
        ];
    }

    /**
     * Get active variables from cms_settings with defaults.
     */
    public static function getActiveVariables(): array
    {
        $settings = CmsSetting::allCached();
        $defaults = self::getDefaultVariables();
        $active   = [];

        // Keys managed directly on /admin/settings (not edited in Header & Footer Builder)
        // must take precedence over any stale css_var_* entries in cms_settings.
        $settingsManagedKeys = [
            'backtop_bg_color',
            'backtop_hover_bg_color',
            'backtop_icon_color',
            'shop_view_mode_active_bg',
            'shop_view_mode_active_text',
            'shop_view_mode_inactive_bg',
            'shop_view_mode_inactive_text',
            'pagination_active_bg',
            'pagination_active_text',
            'pagination_inactive_bg',
            'pagination_inactive_text',
            'pagination_hover_bg',
            'shop_category_pill_bg',
            'shop_category_pill_text',
            'shop_category_pill_border',
            'shop_category_pill_hover_bg',
            'shop_category_pill_hover_text',
            'shop_category_pill_hover_border',
            'shop_brand_pill_bg',
            'shop_brand_pill_text',
            'shop_brand_pill_border',
            'shop_brand_pill_hover_bg',
            'shop_brand_pill_hover_text',
            'shop_brand_pill_hover_border',
            'shop_subcat_pill_bg',
            'shop_subcat_pill_text',
            'shop_subcat_pill_border',
            'shop_subcat_pill_hover_bg',
            'shop_subcat_pill_hover_text',
            'shop_subcat_pill_hover_border',
            'shop_active_filter_pill_bg',
            'shop_active_filter_pill_text',
            'shop_active_filter_pill_border',
            'shop_active_filter_pill_remove_hover',
            'shop_clear_filters_color',
            'shop_clear_filters_hover_color',
            'shop_active_filter_custom_css',
        ];

        foreach ($defaults as $key => $defaultVal) {
            if (in_array($key, $settingsManagedKeys, true)) {
                $primary  = $settings[$key] ?? null;
                $fallback = $settings['css_var_' . $key] ?? null;
            } else {
                $primary  = $settings['css_var_' . $key] ?? null;
                $fallback = $settings[$key] ?? null;
            }

            $val = (!is_null($primary) && $primary !== '') ? $primary : $fallback;
            $active[$key] = (!is_null($val) && $val !== '') ? $val : $defaultVal;
        }

        return $active;
    }

    /**
     * Save updated CSS variables to cms_settings and clear cache.
     */
    public static function saveVariables(array $vars): void
    {
        $payload = [];
        foreach ($vars as $key => $val) {
            $payload['css_var_' . $key] = $val;
        }
        CmsSetting::setMany($payload);
    }

    /**
     * Render the configured custom Shopping Cart SVG icon site-wide (header, slide-out cart,
     * cart page, confirmation modal, navigation), applying the caller's sizing/utility classes
     * and falling back to the default shopping bag outline SVG when unconfigured.
     */
    public static function renderCartIconSvg(string $class = 'w-6 h-6', string $fallbackStrokeWidth = '2'): string
    {
        $custom = trim((string) (self::getActiveVariables()['custom_cart_icon_svg'] ?? ''));
        if ($custom !== '') {
            return self::applySvgClass($custom, $class);
        }

        return '<svg class="' . e($class) . '" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="' . e($fallbackStrokeWidth) . '" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>';
    }

    /**
     * Render the configured custom My Account SVG icon site-wide, applying the caller's
     * sizing/utility classes and falling back to the default user outline SVG when unconfigured.
     */
    public static function renderAccountIconSvg(string $class = 'w-6 h-6', string $fallbackStrokeWidth = '2'): string
    {
        $custom = trim((string) (self::getActiveVariables()['custom_account_icon_svg'] ?? ''));
        if ($custom !== '') {
            return self::applySvgClass($custom, $class);
        }

        return '<svg class="' . e($class) . '" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="' . e($fallbackStrokeWidth) . '" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>';
    }

    /**
     * Apply or replace the class attribute on the root <svg> element so a single custom SVG
     * scales cleanly across all icon slots (e.g. w-4, w-5, w-6, w-8, h-12 w-12).
     */
    private static function applySvgClass(string $svg, string $class): string
    {
        if ($class === '' || !preg_match('/<svg\b[^>]*>/i', $svg)) {
            return $svg;
        }

        return (string) preg_replace_callback('/<svg\b([^>]*)>/i', static function (array $m) use ($class): string {
            $attrs = $m[1];
            if (preg_match('/\bclass\s*=\s*("[^"]*"|\'[^\']*\')/i', $attrs)) {
                $attrs = (string) preg_replace('/\bclass\s*=\s*("[^"]*"|\'[^\']*\')/i', 'class="' . e($class) . '"', $attrs, 1);
            } else {
                $attrs = ' class="' . e($class) . '"' . $attrs;
            }
            return '<svg' . $attrs . '>';
        }, $svg, 1);
    }

    /**
     * Clear all cached CSS compiled rules and settings.
     */
    public static function clearCompiledCssCache(): void
    {
        Cache::forget('cms_header_footer_compiled_css');
        Cache::forget('cms_header_footer_variables');
        Cache::forget('cms_settings_all');
        Cache::forget('header_footer_compiled_css');
    }

    /**
     * Compile CSS rules and :root variables (alias for generateCompiledCss).
     */
    public static function compileCss(?array $vars = null): string
    {
        return self::generateCompiledCss();
    }

    /**
     * Generate minified CSS output for dynamic site components.
     */
    public static function generateCompiledCss(): string
    {
        $v = self::getActiveVariables();

        $headerBg = !empty($v['header_bg_image_url']) ? "url('" . addslashes($v['header_bg_image_url']) . "')" : "none";
        $footerBg = !empty($v['footer_bg_image_url']) ? "url('" . addslashes($v['footer_bg_image_url']) . "')" : "none";

        $customBacktopBg    = trim($v['backtop_bg_color'] ?? CmsSetting::get('backtop_bg_color', ''));
        $customBacktopHover = trim($v['backtop_hover_bg_color'] ?? CmsSetting::get('backtop_hover_bg_color', ''));
        $customBacktopIcon  = trim($v['backtop_icon_color'] ?? CmsSetting::get('backtop_icon_color', '#ffffff'));

        if (empty($customBacktopBg) || $customBacktopBg === '#026C80') {
            $backtopBgCss = 'var(--theme-primary, #4f46e5)';
        } else {
            $backtopBgCss = $customBacktopBg;
        }

        if (empty($customBacktopHover) || $customBacktopHover === '#76B5C5') {
            $backtopHoverBgCss = 'var(--theme-primary-hover, #4338ca)';
        } else {
            $backtopHoverBgCss = $customBacktopHover;
        }

        $backtopIconCss = !empty($customBacktopIcon) ? $customBacktopIcon : '#ffffff';

        $defaults = self::getDefaultVariables();
        $isGroupCustomized = static function (array $keys) use ($v, $defaults): bool {
            foreach ($keys as $k) {
                if (strcasecmp(trim((string) ($v[$k] ?? '')), trim((string) ($defaults[$k] ?? ''))) !== 0) {
                    return true;
                }
            }
            return false;
        };

        $catPillCustomized = $isGroupCustomized([
            'shop_category_pill_bg', 'shop_category_pill_text', 'shop_category_pill_border',
            'shop_category_pill_hover_bg', 'shop_category_pill_hover_text', 'shop_category_pill_hover_border',
        ]);
        $brandPillCustomized = $isGroupCustomized([
            'shop_brand_pill_bg', 'shop_brand_pill_text', 'shop_brand_pill_border',
            'shop_brand_pill_hover_bg', 'shop_brand_pill_hover_text', 'shop_brand_pill_hover_border',
        ]);
        $subcatPillCustomized = $isGroupCustomized([
            'shop_subcat_pill_bg', 'shop_subcat_pill_text', 'shop_subcat_pill_border',
            'shop_subcat_pill_hover_bg', 'shop_subcat_pill_hover_text', 'shop_subcat_pill_hover_border',
        ]);

        $darkCatBg           = $catPillCustomized ? $v['shop_category_pill_bg'] : 'rgba(30, 41, 59, 0.75)';
        $darkCatText         = $catPillCustomized ? $v['shop_category_pill_text'] : '#94a3b8';
        $darkCatBorder       = $catPillCustomized ? $v['shop_category_pill_border'] : 'rgba(71, 85, 105, 0.55)';
        $darkCatHoverBg      = $catPillCustomized ? $v['shop_category_pill_hover_bg'] : 'rgba(44, 74, 124, 0.50)';
        $darkCatHoverText    = $catPillCustomized ? $v['shop_category_pill_hover_text'] : '#cbd5e1';
        $darkCatHoverBorder  = $catPillCustomized ? $v['shop_category_pill_hover_border'] : 'rgba(44, 74, 124, 0.70)';

        $darkBrandBg         = $brandPillCustomized ? $v['shop_brand_pill_bg'] : 'rgba(30, 41, 59, 0.75)';
        $darkBrandText       = $brandPillCustomized ? $v['shop_brand_pill_text'] : '#94a3b8';
        $darkBrandBorder     = $brandPillCustomized ? $v['shop_brand_pill_border'] : 'rgba(71, 85, 105, 0.55)';
        $darkBrandHoverBg    = $brandPillCustomized ? $v['shop_brand_pill_hover_bg'] : 'rgba(44, 74, 124, 0.50)';
        $darkBrandHoverText  = $brandPillCustomized ? $v['shop_brand_pill_hover_text'] : '#cbd5e1';
        $darkBrandHoverBorder= $brandPillCustomized ? $v['shop_brand_pill_hover_border'] : 'rgba(44, 74, 124, 0.70)';

        $darkSubcatBg         = $subcatPillCustomized ? $v['shop_subcat_pill_bg'] : 'rgba(30, 41, 59, 0.75)';
        $darkSubcatText       = $subcatPillCustomized ? $v['shop_subcat_pill_text'] : '#94a3b8';
        $darkSubcatBorder     = $subcatPillCustomized ? $v['shop_subcat_pill_border'] : 'rgba(71, 85, 105, 0.55)';
        $darkSubcatHoverBg    = $subcatPillCustomized ? $v['shop_subcat_pill_hover_bg'] : 'rgba(44, 74, 124, 0.50)';
        $darkSubcatHoverText  = $subcatPillCustomized ? $v['shop_subcat_pill_hover_text'] : '#cbd5e1';
        $darkSubcatHoverBorder= $subcatPillCustomized ? $v['shop_subcat_pill_hover_border'] : 'rgba(44, 74, 124, 0.70)';

        // Build optional Active Filter Pills & Clear Filters Link overrides (only emitted when configured)
        $activeFilterCssBlocks = [];
        $activePillProps = [];
        if (!empty(trim((string) ($v['shop_active_filter_pill_bg'] ?? '')))) {
            $activePillProps[] = 'background-color: ' . trim($v['shop_active_filter_pill_bg']) . ' !important;';
        }
        if (!empty(trim((string) ($v['shop_active_filter_pill_text'] ?? '')))) {
            $activePillProps[] = 'color: ' . trim($v['shop_active_filter_pill_text']) . ' !important;';
        }
        if (!empty(trim((string) ($v['shop_active_filter_pill_border'] ?? '')))) {
            $activePillProps[] = 'border-color: ' . trim($v['shop_active_filter_pill_border']) . ' !important;';
        }
        if (!empty($activePillProps)) {
            $propsJoined = implode(' ', $activePillProps);
            $activeFilterCssBlocks[] = "body .shop-active-filter-pill, html.dark body .shop-active-filter-pill { {$propsJoined} }";
        }
        if (!empty(trim((string) ($v['shop_active_filter_pill_remove_hover'] ?? '')))) {
            $removeHover = trim($v['shop_active_filter_pill_remove_hover']);
            $activeFilterCssBlocks[] = "body .shop-active-filter-pill-remove:hover, html.dark body .shop-active-filter-pill-remove:hover { color: {$removeHover} !important; }";
        }
        if (!empty(trim((string) ($v['shop_clear_filters_color'] ?? '')))) {
            $clearColor = trim($v['shop_clear_filters_color']);
            $activeFilterCssBlocks[] = "body .shop-clear-filters-link, html.dark body .shop-clear-filters-link { color: {$clearColor} !important; }";
        }
        if (!empty(trim((string) ($v['shop_clear_filters_hover_color'] ?? '')))) {
            $clearHoverColor = trim($v['shop_clear_filters_hover_color']);
            $activeFilterCssBlocks[] = "body .shop-clear-filters-link:hover, html.dark body .shop-clear-filters-link:hover { color: {$clearHoverColor} !important; }";
        }
        $rawActiveFilterCustomCss = trim((string) ($v['shop_active_filter_custom_css'] ?? ''));
        if ($rawActiveFilterCustomCss !== '') {
            if (str_contains($rawActiveFilterCustomCss, '{')) {
                $activeFilterCssBlocks[] = $rawActiveFilterCustomCss;
            } else {
                $activeFilterCssBlocks[] = "body .shop-active-filter-pill, html.dark body .shop-active-filter-pill { {$rawActiveFilterCustomCss} }";
            }
        }
        $activeFilterOverridesCss = implode("\n", $activeFilterCssBlocks);

        $css = "
:root {
  --primary-accent-color: {$v['primary_accent_color']};
  --secondary-accent-color: {$v['secondary_accent_color']};
  --tertiary-accent-color: {$v['tertiary_accent_color']};
  --header-background-color: {$v['header_background_color']};
  --top-nav-container-background: {$v['top_nav_container_background']};
  --top-nav-menu-background-color: {$v['top_nav_menu_background_color']};
  --top-nav-menu-desktop-font-color: {$v['top_nav_menu_desktop_font_color']};
  --top-nav-menu-desktop-font-weight: {$v['top_nav_menu_desktop_font_weight']};
  --top-nav-menu-desktop-font-size: {$v['top_nav_menu_desktop_font_size']};
  --top-nav-menu-desktop-tab-hover-background: {$v['top_nav_menu_desktop_tab_hover_background']};
  --top-nav-menu-desktop-tab-hover-label-color: {$v['top_nav_menu_desktop_tab_hover_label_color']};
  --top-nav-menu-desktop-tab-active-background: {$v['top_nav_menu_desktop_tab_active_background']};
  --top-nav-menu-desktop-tab-active-label-color: {$v['top_nav_menu_desktop_tab_active_label_color']};
  --top-nav-menu-desktop-drop-down-background-color: {$v['top_nav_menu_desktop_drop_down_background_color']};
  --top-nav-menu-desktop-drop-down-list-item-hover: {$v['top_nav_menu_desktop_drop_down_list_item_hover']};
  --top-nav-menu-desktop-drop-down-list-item-hover-label-color: {$v['top_nav_menu_desktop_drop_down_list_item_hover_label_color']};
  --top-nav-menu-desktop-drop-down-list-item-label-color: {$v['top_nav_menu_desktop_drop_down_list_item_label_color']};
  --top-nav-menu-mobile-font-color: {$v['top_nav_menu_mobile_font_color']};
  --top-nav-menu-mobile-font-size: {$v['top_nav_menu_mobile_font_size']};
  --top-nav-menu-mobile-font-weight: {$v['top_nav_menu_mobile_font_weight']};
  --top-nav-menu-mobile-view-list-expand: {$v['top_nav_menu_mobile_view_list_expand']};
  --top-nav-menu-mobile-view-list-expanded-background: {$v['top_nav_menu_mobile_view_list_expanded_background']};
  --top-nav-menu-drop-down-menus-font-size: {$v['top_nav_menu_drop_down_menus_font_size']};
  --top-nav-sub-menu-drop-downs-font-size: {$v['top_nav_sub_menu_drop_downs_font_size']};
  --top-nav-menu-borders-radius: {$v['top_nav_menu_borders_radius']};
  --top-nav-menu-borders-color: {$v['top_nav_menu_borders_color']};
  --footer-background-color: {$v['footer_background_color']};
  --footer-header-title-color: {$v['footer_header_title_color']};
  --footer-link-color: {$v['footer_link_color']};
  --footer-link-hover-color: {$v['footer_link_hover_color']};
  --footer-text-color: {$v['footer_text_color']};
  --footer-font-size: {$v['footer_font_size']};
  --footer-heading-font-size: {$v['footer_heading_font_size']};
  --header-bg-image: {$headerBg};
  --footer-bg-image: {$footerBg};
  --site-max-width: {$v['site_max_width']};
  --header-min-height: {$v['header_min_height']};
  --header-padding-top: {$v['header_padding_top']};
  --header-padding-bottom: {$v['header_padding_bottom']};
  --sticky-body-offset: {$v['sticky_body_offset']};
  --shop-view-active-bg: {$v['shop_view_mode_active_bg']};
  --shop-view-active-text: {$v['shop_view_mode_active_text']};
  --shop-view-inactive-bg: {$v['shop_view_mode_inactive_bg']};
  --shop-view-inactive-text: {$v['shop_view_mode_inactive_text']};
  --pagination-active-bg: {$v['pagination_active_bg']};
  --pagination-active-text: {$v['pagination_active_text']};
  --pagination-inactive-bg: {$v['pagination_inactive_bg']};
  --pagination-inactive-text: {$v['pagination_inactive_text']};
  --pagination-hover-bg: {$v['pagination_hover_bg']};
  --shop-category-pill-bg: {$v['shop_category_pill_bg']};
  --shop-category-pill-text: {$v['shop_category_pill_text']};
  --shop-category-pill-border: {$v['shop_category_pill_border']};
  --shop-category-pill-hover-bg: {$v['shop_category_pill_hover_bg']};
  --shop-category-pill-hover-text: {$v['shop_category_pill_hover_text']};
  --shop-category-pill-hover-border: {$v['shop_category_pill_hover_border']};
  --shop-brand-pill-bg: {$v['shop_brand_pill_bg']};
  --shop-brand-pill-text: {$v['shop_brand_pill_text']};
  --shop-brand-pill-border: {$v['shop_brand_pill_border']};
  --shop-brand-pill-hover-bg: {$v['shop_brand_pill_hover_bg']};
  --shop-brand-pill-hover-text: {$v['shop_brand_pill_hover_text']};
  --shop-brand-pill-hover-border: {$v['shop_brand_pill_hover_border']};
  --shop-subcat-pill-bg: {$v['shop_subcat_pill_bg']};
  --shop-subcat-pill-text: {$v['shop_subcat_pill_text']};
  --shop-subcat-pill-border: {$v['shop_subcat_pill_border']};
  --shop-subcat-pill-hover-bg: {$v['shop_subcat_pill_hover_bg']};
  --shop-subcat-pill-hover-text: {$v['shop_subcat_pill_hover_text']};
  --shop-subcat-pill-hover-border: {$v['shop_subcat_pill_hover_border']};
  --backtop-bg-color: {$backtopBgCss};
  --backtop-hover-bg-color: {$backtopHoverBgCss};
  --backtop-icon-color: {$backtopIconCss};
}

/* Shop Catalog View Mode Buttons */
.btn-view-mode {
    background-color: var(--shop-view-inactive-bg) !important;
    color: var(--shop-view-inactive-text) !important;
    border: 1px solid var(--shop-view-inactive-bg) !important;
    transition: all 0.2s ease !important;
}
.btn-view-mode.active,
.btn-view-mode:hover {
    background-color: var(--shop-view-active-bg) !important;
    color: var(--shop-view-active-text) !important;
    border-color: var(--shop-view-active-bg) !important;
}

/* Shop Category, Brand & Subcategory Filter Pills */
html.dark body {
  --shop-category-pill-bg: {$darkCatBg};
  --shop-category-pill-text: {$darkCatText};
  --shop-category-pill-border: {$darkCatBorder};
  --shop-category-pill-hover-bg: {$darkCatHoverBg};
  --shop-category-pill-hover-text: {$darkCatHoverText};
  --shop-category-pill-hover-border: {$darkCatHoverBorder};
  --shop-brand-pill-bg: {$darkBrandBg};
  --shop-brand-pill-text: {$darkBrandText};
  --shop-brand-pill-border: {$darkBrandBorder};
  --shop-brand-pill-hover-bg: {$darkBrandHoverBg};
  --shop-brand-pill-hover-text: {$darkBrandHoverText};
  --shop-brand-pill-hover-border: {$darkBrandHoverBorder};
  --shop-subcat-pill-bg: {$darkSubcatBg};
  --shop-subcat-pill-text: {$darkSubcatText};
  --shop-subcat-pill-border: {$darkSubcatBorder};
  --shop-subcat-pill-hover-bg: {$darkSubcatHoverBg};
  --shop-subcat-pill-hover-text: {$darkSubcatHoverText};
  --shop-subcat-pill-hover-border: {$darkSubcatHoverBorder};
}

a.shop-category-pill,
.shop-category-pill {
    background-color: var(--shop-category-pill-bg) !important;
    color: var(--shop-category-pill-text) !important;
    border: 1px solid var(--shop-category-pill-border) !important;
    transition: all 0.2s ease !important;
}
a.shop-category-pill:hover,
.shop-category-pill:hover {
    background-color: var(--shop-category-pill-hover-bg) !important;
    color: var(--shop-category-pill-hover-text) !important;
    border-color: var(--shop-category-pill-hover-border) !important;
}

a.shop-brand-pill,
.shop-brand-pill {
    background-color: var(--shop-brand-pill-bg) !important;
    color: var(--shop-brand-pill-text) !important;
    border: 1px solid var(--shop-brand-pill-border) !important;
    transition: all 0.2s ease !important;
}
a.shop-brand-pill:hover,
.shop-brand-pill:hover {
    background-color: var(--shop-brand-pill-hover-bg) !important;
    color: var(--shop-brand-pill-hover-text) !important;
    border-color: var(--shop-brand-pill-hover-border) !important;
}

a.shop-subcat-pill,
.shop-subcat-pill {
    background-color: var(--shop-subcat-pill-bg) !important;
    color: var(--shop-subcat-pill-text) !important;
    border: 1px solid var(--shop-subcat-pill-border) !important;
    transition: all 0.2s ease !important;
}
a.shop-subcat-pill:hover,
.shop-subcat-pill:hover {
    background-color: var(--shop-subcat-pill-hover-bg) !important;
    color: var(--shop-subcat-pill-hover-text) !important;
    border-color: var(--shop-subcat-pill-hover-border) !important;
}

/* Shop Active Filter Pills & Clear Filters Link Overrides */
{$activeFilterOverridesCss}

/* Cohesive Segmented Pagination Group Styling */
nav[role='navigation'] .pagination-unit,
nav[role='navigation'] .pagination,
.pagination-unit {
    display: inline-flex !important;
    border-radius: var(--theme-border-radius, 0.75rem) !important;
    box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.05) !important;
    overflow: hidden !important;
}

/* Remove rounding from ALL inner page buttons, links and active indicators so they form a single unit */
body nav[role='navigation'] .pagination-unit button,
body nav[role='navigation'] .pagination-unit a,
body nav[role='navigation'] .pagination-unit span,
.pagination-unit button,
.pagination-unit a,
.pagination-unit span,
nav[role='navigation'] span[aria-current],
nav[role='navigation'] .page-item,
nav[role='navigation'] .page-link {
    border-radius: 0 !important;
    margin: 0 !important;
}

/* Round ONLY the first item on the far left of the group */
body nav[role='navigation'] .pagination-unit > *:first-child,
.pagination-unit > *:first-child,
.pagination-unit > *:first-child > button,
.pagination-unit > *:first-child > a,
.pagination-unit > *:first-child > span {
    border-top-left-radius: var(--theme-border-radius, 0.75rem) !important;
    border-bottom-left-radius: var(--theme-border-radius, 0.75rem) !important;
    border-top-right-radius: 0 !important;
    border-bottom-right-radius: 0 !important;
}

/* Round ONLY the last item on the far right of the group */
body nav[role='navigation'] .pagination-unit > *:last-child,
.pagination-unit > *:last-child,
.pagination-unit > *:last-child > button,
.pagination-unit > *:last-child > a,
.pagination-unit > *:last-child > span {
    border-top-right-radius: var(--theme-border-radius, 0.75rem) !important;
    border-bottom-right-radius: var(--theme-border-radius, 0.75rem) !important;
    border-top-left-radius: 0 !important;
    border-bottom-left-radius: 0 !important;
}

/* Inactive (non-active) Pagination Page Buttons & Mobile Controls */
body nav[role='navigation'] .pagination-unit a,
body nav[role='navigation'] .pagination-unit button:not([aria-current='page']),
body nav[role='navigation'] .pagination-unit span:not([aria-current='page']),
body nav[role='navigation'] .sm\:hidden a,
body nav[role='navigation'] .sm\:hidden button,
body nav[role='navigation'] .sm\:hidden span,
body .pagination-unit a,
body .pagination-unit button:not([aria-current='page']),
body .pagination-unit span:not([aria-current='page']),
body .page-item:not(.active) .page-link {
    background-color: var(--pagination-inactive-bg, #ffffff) !important;
    color: var(--pagination-inactive-text, #334155) !important;
}
html.dark body nav[role='navigation'] .pagination-unit a,
html.dark body nav[role='navigation'] .pagination-unit button:not([aria-current='page']),
html.dark body nav[role='navigation'] .pagination-unit span:not([aria-current='page']),
html.dark body nav[role='navigation'] .sm\:hidden a,
html.dark body nav[role='navigation'] .sm\:hidden button,
html.dark body nav[role='navigation'] .sm\:hidden span,
html.dark body .pagination-unit a,
html.dark body .pagination-unit button:not([aria-current='page']),
html.dark body .pagination-unit span:not([aria-current='page']),
html.dark body .page-item:not(.active) .page-link {
    background-color: var(--pagination-inactive-bg, #1e293b) !important;
    color: var(--pagination-inactive-text, #94a3b8) !important;
}

/* Hover States for Inactive Page Numbers (after Inactive rules so hover wins in light & dark modes) */
body nav[role='navigation'] .pagination-unit a:hover,
body nav[role='navigation'] .pagination-unit button:not([aria-current='page']):hover,
body nav[role='navigation'] .sm\:hidden a:hover,
body nav[role='navigation'] .sm\:hidden button:hover,
body .pagination-unit a:hover,
body .pagination-unit button:not([aria-current='page']):hover,
body .page-item:not(.active) .page-link:hover {
    background-color: var(--pagination-hover-bg, #e0e7ff) !important;
    color: var(--pagination-active-bg, var(--theme-primary, #4f46e5)) !important;
}
html.dark body nav[role='navigation'] .pagination-unit a:hover,
html.dark body nav[role='navigation'] .pagination-unit button:not([aria-current='page']):hover,
html.dark body nav[role='navigation'] .sm\:hidden a:hover,
html.dark body nav[role='navigation'] .sm\:hidden button:hover,
html.dark body .pagination-unit a:hover,
html.dark body .pagination-unit button:not([aria-current='page']):hover,
html.dark body .page-item:not(.active) .page-link:hover {
    background-color: var(--pagination-hover-bg, #e0e7ff) !important;
    color: var(--pagination-active-bg, var(--theme-primary, #4f46e5)) !important;
}

/* Active Page Numbers (last & higher specificity than storefront .bg-indigo-600) */
body nav[role='navigation'] .pagination-unit [aria-current='page'],
body nav[role='navigation'] .pagination-unit [aria-current='page'] > span,
body nav[role='navigation'] .pagination-unit [aria-current='page'] > button,
body nav[role='navigation'] [aria-current='page'],
body nav[role='navigation'] [aria-current='page'] > span,
body nav[role='navigation'] [aria-current='page'] > button,
body .pagination-unit [aria-current='page'],
body .pagination .active,
body .page-item.active .page-link {
    background-color: var(--pagination-active-bg, var(--theme-primary, #4f46e5)) !important;
    color: var(--pagination-active-text, #ffffff) !important;
    border-color: var(--pagination-active-bg, var(--theme-primary, #4f46e5)) !important;
}
html.dark body nav[role='navigation'] .pagination-unit [aria-current='page'],
html.dark body nav[role='navigation'] .pagination-unit [aria-current='page'] > span,
html.dark body nav[role='navigation'] .pagination-unit [aria-current='page'] > button,
html.dark body nav[role='navigation'] [aria-current='page'],
html.dark body nav[role='navigation'] [aria-current='page'] > span,
html.dark body nav[role='navigation'] [aria-current='page'] > button,
html.dark body .pagination-unit [aria-current='page'],
html.dark body .pagination .active,
html.dark body .page-item.active .page-link {
    background-color: var(--pagination-active-bg, #2c4a7c) !important;
    color: var(--pagination-active-text, #ffffff) !important;
    border-color: var(--pagination-active-bg, #2c4a7c) !important;
}

/* Header & Site Container Rules */
.header_container {
    position: relative !important;
}
.site_header_container,
.site_header_contents,
.footer_contents,
.site_container {
    max-width: var(--site-max-width, 1400px);
    margin-left: auto;
    margin-right: auto;
}
.site_header_contents {
    padding-top: var(--header-padding-top);
    padding-bottom: var(--header-padding-bottom);
    display: flex !important;
    flex-wrap: nowrap !important;
    align-items: center !important;
    justify-content: space-between !important;
}
.header_logo {
    display: flex !important;
    align-items: center !important;
    margin-right: auto !important;
    flex-shrink: 0 !important;
}
#header_features_bar {
    display: flex !important;
    align-items: center !important;
    margin-left: auto !important;
    flex-shrink: 0 !important;
}
.header_row2 { display: none; }

@media only screen and (min-width: 1024px) {
    .header_container {
        min-height: var(--header-min-height);
    }
}

@media only screen and (max-width: 1023px) {
    .header_container {
        min-height: auto !important;
        height: auto !important;
    }
}

.top_sharing_container {
    width: 100%;
    display: flex;
    justify-content: center;
    align-items: center;
    background-color: var(--primary-accent-color);
    position: relative;
    padding-left: 10px;
    padding-right: 10px;
    min-height: 40px;
}

@media only screen and (max-width: 767px) {
    .header_container { min-height: auto; }
}

#top_sharing_section {
    max-width: var(--site-max-width);
    width: 100%;
}

.top_sharing_contents {
    width: 100%;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    min-height: 2em;
}

.top_sharing_contents li {
    padding: 0;
    margin: 0;
    list-style-type: none;
}

.sharing_col1 {
    height: 100%;
    position: relative;
    min-width: 300px;
    flex-grow: 1;
    font-weight: 600;
    color: white;
}
.sharing_col2 {
    display: flex;
    justify-content: center;
    align-items: center;
    position: relative;
    min-width: 300px;
    flex-grow: 1;
}
.sharing_col3 {
    display: flex;
    justify-content: flex-end;
    align-items: center;
    position: relative;
    height: 100%;
}
.top_sharing_container a,
.top_sharing_contents a,
.top_nav_container .social-icon-link,
.top_sharing_container .social-icon-link,
.site_header_container .social-icon-link,
.social-icon-link {
    color: var(--top-nav-menu-desktop-font-color, inherit);
    transition: color 0.2s ease;
}
.top_sharing_container a:hover,
.top_sharing_contents a:hover,
.top_nav_container .social-icon-link:hover,
.top_sharing_container .social-icon-link:hover,
.site_header_container .social-icon-link:hover,
.social-icon-link:hover {
    color: var(--top-nav-menu-desktop-tab-hover-label-color, var(--top-nav-menu-desktop-font-color, inherit));
}

.header_logo {
    display: flex !important;
    align-items: center !important;
    padding: 0 !important;
    margin: 0 !important;
}
.site-logo-title {
    font-size: 1.125rem !important;
    font-weight: 800 !important;
}

@media only screen and (min-width: 1024px) {
    .header_mobile_toggle { display: none !important; }
    .top_nav_container {
        width: 100%;
        display: flex !important;
        justify-content: center;
        align-items: center;
        background-color: var(--top-nav-container-background, transparent);
        position: relative;
    }
    .dyn-nav-link,
    .top_nav_container a,
    .top_nav_container button {
        font-size: 0.875rem !important;
        font-weight: 600 !important;
        line-height: 1.25rem !important;
        color: var(--nav-text, #334155) !important;
    }
    .dyn-nav-link:hover,
    .top_nav_container a:hover,
    .top_nav_container button:hover {
        color: var(--nav-text-hover, #4f46e5) !important;
    }
    .site_header_contents {
        display: flex !important;
        align-items: center !important;
    }
   .top_nav_container,
    .header_top_bar .top_nav_container {
        width: auto !important;
        flex: 1 1 auto !important;
        display: flex !important;
        justify-content: center !important;
        align-items: center !important;
        margin-left: auto !important;
        margin-right: auto !important;
        text-align: center !important;
    }
    .site_header_contents .top_nav_container ul {
        justify-content: center !important;
        align-items: center !important;
        margin-left: auto !important;
        margin-right: auto !important;
    }
    #top_nav_area {
        max-width: var(--site-max-width, 1280px);
        width: 100%;
    }
    header[id^='top-nav-'] {
        display: block !important;
        width: 100%;
    }
    .site_header_contents .top_nav_container header[id^='top-nav-'] {
        width: auto !important;
        background: transparent !important;
        border: none !important;
        box-shadow: none !important;
    }
    .site_header_contents .top_nav_container header[id^='top-nav-'] > div {
        padding-top: 0 !important;
        padding-bottom: 0 !important;
        max-width: none !important;
    }
}
@media only screen and (max-width: 1023px) {
    .top_nav_container,
    #top_nav_area,
    #top_nav_contents,
    #top_nav_row,
    #top_nav_row_fallback,
    header[id^='top-nav-'] {
        display: none !important;
        height: 0 !important;
        min-height: 0 !important;
        padding: 0 !important;
        margin: 0 !important;
        border: none !important;
    }
    .site_header_contents {
        display: flex !important;
        justify-content: space-between !important;
        align-items: center !important;
        width: 100% !important;
    }
    .header_logo {
        margin-right: auto !important;
        margin-left: 0 !important;
    }
    #header_features_bar {
        margin-left: auto !important;
        margin-right: 0 !important;
    }
    .header_mobile_toggle,
    #header_mobile_toggle {
        display: inline-flex !important;
        visibility: visible !important;
        opacity: 1 !important;
        margin-left: auto !important;
    }
}

#top_nav_area {
    max-width: var(--site-max-width);
    width: auto;
}

.site_header_container {
    width: 100%;
    display: flex;
    justify-content: center;
    align-items: center;
    position: relative;
    background-color: var(--header-background-color);
    background-image: var(--header-bg-image);
    background-repeat: {$v['header_bg_repeat']};
    background-size: {$v['header_bg_size']};
    background-position: {$v['header_bg_position']};
    padding-left: 10px;
    padding-right: 10px;
}

#site_header {
    max-width: var(--site-max-width);
    width: 100%;
}

.site_header_contents {
    padding-top: var(--header-padding-top, 14px) !important;
    padding-bottom: var(--header-padding-bottom, 14px) !important;
    width: 100%;
    max-width: var(--site-max-width);
    display: flex !important;
    flex-wrap: nowrap !important;
    align-items: center !important;
    justify-content: space-between !important;
    margin: 0;
    gap: 10px;
}

.site_header_contents li {
    padding: 0;
    margin: 0;
    list-style-type: none;
}

.header_elements { flex-grow: 1; }
.embedded_top_navigation { background: none !important; }

.header_row1 {
    min-height: 25px;
    width: 100%;
    display: flex;
    justify-content: center;
    align-items: center;
    background: var(--secondary-accent-color);
}
.header_logo {
    position: relative;
    width: auto !important;
    max-width: max-content !important;
    flex-shrink: 0;
    display: flex;
    align-items: center;
    margin-top: auto;
    margin-bottom: auto;
}

.header-search-form {
    min-width: 120px;
    flex-shrink: 1;
    max-width: 448px;
    width: 100%;
}
.online-store-quick-search-field {
    min-width: 100px;
    width: 100%;
}
.header_col1 { align-items: center; position: relative; min-width: 0; flex-shrink: 1; z-index: 1; }
.header_col2 {
    align-items: center;
    position: relative;
    width: 100%;
    min-width: 0;
    flex-shrink: 1;
    vertical-align: middle;
    z-index: 1;
}

.header_row2 {
    background: var(--tertiary-accent-color);
    display: none;
}

@media only screen and (max-width: 600px) {
    .header_logo {
        width: auto !important;
        max-width: max-content !important;
        flex-shrink: 0 !important;
        display: flex !important;
        align-items: center !important;
        margin-top: auto !important;
        margin-bottom: auto !important;
        margin-right: auto !important;
        padding-top: 4px !important;
        padding-bottom: 4px !important;
    }
    #header_features_bar {
        margin-left: auto !important;
        flex-shrink: 0 !important;
    }
    .header_mobile_toggle {
        margin-left: 4px !important;
        flex-shrink: 0 !important;
    }
    .header_row2 {
        display: block;
        width: 100%;
        background: var(--tertiary-accent-color);
        padding: 1px 5px;
        border-top: 1px solid var(--top-nav-menu-borders-color);
    }
    .site_header_contents {
        justify-content: space-between !important;
        align-items: center !important;
        flex-wrap: nowrap !important;
        padding-top: 10px !important;
        padding-bottom: 10px !important;
        padding-left: 10px !important;
        padding-right: 10px !important;
    }
    #header_features {
        height: 45px;
        max-height: 45px;
        padding: 0;
        margin-bottom: 10px;
    }
}

.header_container ul {
    list-style-type: none;
    margin: 0;
    padding: 0;
}
.nav-dropdown {
    max-height: 22rem;
    overflow-y: auto;
    overscroll-behavior: contain;
}
#header_features { flex-grow: 0; }
.header-pre-load { display: none; }

/* Footer Rules */
.footer_container {
    width: 100%;
    margin-left: auto;
    margin-right: auto;
    background-color: var(--footer-background-color);
    background-image: var(--footer-bg-image);
    background-repeat: {$v['footer_bg_repeat']};
    background-size: {$v['footer_bg_size']};
    background-position: {$v['footer_bg_position']};
    color: var(--footer-text-color);
    font-size: var(--footer-font-size);
}

.footer_container ul {
    list-style-type: none;
    margin: 0;
    padding: 0;
}
.footer_contents {
    max-width: var(--site-max-width);
    width: 100%;
    display: flex;
    margin: 15px auto 10px auto;
    min-height: 300px;
    padding: 0 15px;
}

.footer_contents a:link,
.footer_contents a:visited,
.footer_container a,
.footer_container .social-icon-link {
    color: var(--footer-link-color) !important;
    text-decoration: none;
    transition: color 0.2s ease;
}
.footer_contents a:hover,
.footer_container a:hover,
.footer_container .social-icon-link:hover {
    color: var(--footer-link-hover-color) !important;
    text-decoration: none;
}

.footer_rows { padding: 0; margin: 0; width: 100%; }
.footer_row1 {
    display: flex;
    justify-content: center;
    background-color: var(--primary-accent-color);
    min-height: 2em;
}
.footer_row2 {
    display: flex;
    justify-content: center;
    background-color: var(--secondary-accent-color);
    min-height: 1em;
}
.footer_row3 {
    display: flex;
    justify-content: center;
    background-color: var(--tertiary-accent-color);
    min-height: 2em;
}
.footer_row4 {
    display: flex;
    justify-content: center;
    gap: 10px;
    flex-wrap: wrap;
    background-color: rgba(0,0,0,0.6);
    font-size: var(--footer-font-size);
    color: var(--footer-text-color);
    align-items: center;
    padding: 10px 25px;
}
.footer_row4 img { opacity: 0.7 !important; }
.footer_row4 img:hover { opacity: 1.0 !important; }

.site_footer_columns_primary {
    width: 100%;
    display: flex;
    justify-content: flex-start;
    flex-wrap: wrap;
    gap: 1.5rem;
}
.site_footer_columns_primary > li {
    width: calc(20% - 1.2rem);
    flex: 1 1 calc(20% - 1.2rem);
    min-width: 0;
}
@media only screen and (max-width: 1150px) {
    .site_footer_columns_primary > li {
        width: calc(33.333% - 1rem);
        flex: 1 1 calc(33.333% - 1rem);
    }
}
@media only screen and (max-width: 900px) {
    .site_footer_columns_primary > li {
        width: calc(50% - 1rem);
        flex: 1 1 calc(50% - 1rem);
    }
}
@media only screen and (max-width: 600px) {
    .site_footer_columns_primary > li {
        width: 100%;
        flex: 1 1 100%;
    }
}

.footer_columns h3,
.footer_container h3,
.footer_container h4 {
    margin: 15px 0 10px 0 !important;
    color: var(--footer-header-title-color) !important;
    letter-spacing: 1px;
    font-weight: 600 !important;
    font-size: var(--footer-heading-font-size) !important;
}

.footer_col1, .footer_col2, .footer_col3, .footer_col4, .footer_col5 {
    padding: 0 15px;
    border-right: 1px dotted var(--tertiary-accent-color);
}
.footer_col5 { border-right: none; }

@media only screen and (max-width: 1150px) {
    .footer_col1, .footer_col2, .footer_col3, .footer_col4, .footer_col5 {
        border-right: none;
    }
}

#backtop {
    position: fixed;
    right: 20px;
    bottom: 20px;
    color: var(--backtop-icon-color, #ffffff) !important;
    text-align: center;
    background-color: var(--backtop-bg-color, var(--theme-primary, #4f46e5)) !important;
    height: 48px;
    width: 48px;
    line-height: 48px;
    font-size: 1.25rem;
    cursor: pointer;
    transition: all 0.3s ease;
    z-index: 99999;
    border-radius: var(--theme-border-radius, var(--top-nav-menu-borders-radius, 8px));
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    opacity: 0;
    visibility: hidden;
    pointer-events: none;
    border: 1px solid transparent;
}
#backtop.show {
    opacity: 1;
    visibility: visible;
    pointer-events: auto;
}
#backtop:hover {
    background-color: var(--backtop-hover-bg-color, var(--theme-primary-hover, #4338ca)) !important;
    transform: translateY(-2px);
}

/* Dark Mode Override for Go To Top Button */
html.dark #backtop {
    background-color: var(--backtop-bg-color, #334155) !important;
    color: var(--backtop-icon-color, #f8fafc) !important;
    border-color: rgba(255, 255, 255, 0.12) !important;
    box-shadow: 0 4px 14px rgba(0, 0, 0, 0.4) !important;
}
html.dark #backtop:hover {
    background-color: var(--backtop-hover-bg-color, #475569) !important;
}

/* Dark Mode Override for Footer Links */
html.dark .footer_container a,
html.dark .footer_contents a,
html.dark .footer_row1 a,
html.dark .footer_row2 a,
html.dark .footer_row3 a,
html.dark .footer_row4 a,
html.dark footer a {
    color: #94a3b8 !important;
    transition: color 0.15s ease !important;
}
html.dark .footer_container a:hover,
html.dark .footer_contents a:hover,
html.dark .footer_row1 a:hover,
html.dark .footer_row2 a:hover,
html.dark .footer_row3 a:hover,
html.dark .footer_row4 a:hover,
html.dark footer a:hover {
    color: #e2e8f0 !important;
}

/* Dark Mode: Strip ALL button shadows & glows entirely */
html.dark button,
html.dark .btn,
html.dark .btn-primary,
html.dark .btn-secondary,
html.dark .btn-theme-primary,
html.dark .btn-theme-secondary,
html.dark a.bg-indigo-600,
html.dark a.bg-indigo-700,
html.dark a.bg-purple-600,
html.dark a.bg-violet-600,
html.dark a[class*='shadow'],
html.dark button[class*='shadow'],
html.dark input[type='submit'],
html.dark input[type='button'] {
    box-shadow: none !important;
    --tw-shadow: 0 0 #0000 !important;
    --tw-shadow-colored: 0 0 #0000 !important;
    filter: none !important;
}
" . ($v['header_custom_css'] ?? '') . "\n" . ($v['footer_custom_css'] ?? '');

        return \App\Services\CssMinifierService::minify($css);
    }

    /**
     * Clear cached CSS theme variables.
     */
    public static function clearCache(): void
    {
        Cache::forget('cms_header_footer_variables');
        Cache::forget('cms_header_footer_compiled_css');
    }

    /**
     * Get default Header CSS rules for reference documentation.
     */
    public static function getDefaultHeaderCss(): string
    {
        return <<<'CSS'
/* ==========================================================================
   DEFAULT HEADER CSS (READ-ONLY REFERENCE)
   NOTE: Dynamic Top Navigation Bar styling (color scheme, link/hover colors,
   dropdown menus, mobile drawer, and custom nav CSS) is managed under:
   Admin -> Navigation Builder (/admin/nav-builder/1/edit)
   ========================================================================== */

:root {
  --primary-accent-color: #026C80;
  --secondary-accent-color: #76B5C5;
  --tertiary-accent-color: #669999;
  --header-background-color: #F3F3F3;
  --top-nav-container-background: transparent;
  --top-nav-menu-desktop-font-color: #000000;            /* Used by top bar & social icon links */
  --top-nav-menu-desktop-tab-hover-label-color: #000000; /* Used by top bar & social icon link hover */
  --top-nav-menu-borders-color: transparent;             /* Used by mobile .header_row2 top border */
  --site-max-width: 1400px;
  --header-min-height: 75px;
  --header-padding-top: 14px;
  --header-padding-bottom: 14px;
}

/* Header & Site Container Rules */
.header_container {
    position: relative !important;
}
.site_header_container,
.site_header_contents,
.site_container {
    max-width: var(--site-max-width, 1400px);
    margin-left: auto;
    margin-right: auto;
}
.site_header_contents {
    padding-top: var(--header-padding-top, 14px);
    padding-bottom: var(--header-padding-bottom, 14px);
    display: flex !important;
    flex-wrap: nowrap !important;
    align-items: center !important;
    justify-content: space-between !important;
}
.header_logo {
    display: flex !important;
    align-items: center !important;
    margin-right: auto !important;
    flex-shrink: 0 !important;
}
#header_features_bar {
    display: flex !important;
    align-items: center !important;
    margin-left: auto !important;
    flex-shrink: 0 !important;
}
.header_row2 { display: none; }

@media only screen and (min-width: 1024px) {
    .header_container {
        min-height: var(--header-min-height, 75px);
    }
}

@media only screen and (max-width: 1023px) {
    .header_container {
        min-height: auto !important;
        height: auto !important;
    }
}

.top_sharing_container {
    width: 100%;
    display: flex;
    justify-content: center;
    align-items: center;
    background-color: var(--primary-accent-color);
    position: relative;
    padding-left: 10px;
    padding-right: 10px;
    min-height: 40px;
}

@media only screen and (max-width: 767px) {
    .header_container { min-height: auto; }
}

#top_sharing_section {
    max-width: var(--site-max-width);
    width: 100%;
}

.top_sharing_contents {
    width: 100%;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    min-height: 2em;
}

.top_sharing_contents li {
    padding: 0;
    margin: 0;
    list-style-type: none;
}

.sharing_col1 {
    height: 100%;
    position: relative;
    min-width: 300px;
    flex-grow: 1;
    font-weight: 600;
    color: white;
}
.sharing_col2 {
    display: flex;
    justify-content: center;
    align-items: center;
    position: relative;
    min-width: 300px;
    flex-grow: 1;
}
.sharing_col3 {
    display: flex;
    justify-content: flex-end;
    align-items: center;
    position: relative;
    height: 100%;
}
.top_sharing_container a,
.top_sharing_contents a,
.top_nav_container .social-icon-link,
.top_sharing_container .social-icon-link,
.site_header_container .social-icon-link,
.social-icon-link {
    color: var(--top-nav-menu-desktop-font-color, inherit);
    transition: color 0.2s ease;
}
.top_sharing_container a:hover,
.top_sharing_contents a:hover,
.top_nav_container .social-icon-link:hover,
.top_sharing_container .social-icon-link:hover,
.site_header_container .social-icon-link:hover,
.social-icon-link:hover {
    color: var(--top-nav-menu-desktop-tab-hover-label-color, var(--top-nav-menu-desktop-font-color, inherit));
}

.header_logo {
    display: flex !important;
    align-items: center !important;
    padding: 0 !important;
    margin: 0 !important;
}
.site-logo-title {
    font-size: 1.125rem !important;
    font-weight: 800 !important;
}

@media only screen and (min-width: 1024px) {
    .header_mobile_toggle { display: none !important; }
    .top_nav_container {
        width: 100%;
        display: flex !important;
        justify-content: center;
        align-items: center;
        background-color: var(--top-nav-container-background, transparent);
        position: relative;
    }
    .dyn-nav-link,
    .top_nav_container a,
    .top_nav_container button {
        font-size: 0.875rem !important;
        font-weight: 600 !important;
        line-height: 1.25rem !important;
        color: var(--nav-text, #334155) !important;
    }
    .dyn-nav-link:hover,
    .top_nav_container a:hover,
    .top_nav_container button:hover {
        color: var(--nav-text-hover, #4f46e5) !important;
    }
    .site_header_contents {
        display: flex !important;
        align-items: center !important;
    }
   .top_nav_container,
    .header_top_bar .top_nav_container {
        width: auto !important;
        flex: 1 1 auto !important;
        display: flex !important;
        justify-content: center !important;
        align-items: center !important;
        margin-left: auto !important;
        margin-right: auto !important;
        text-align: center !important;
    }
    .site_header_contents .top_nav_container ul {
        justify-content: center !important;
        align-items: center !important;
        margin-left: auto !important;
        margin-right: auto !important;
    }
    #top_nav_area {
        max-width: var(--site-max-width, 1280px);
        width: 100%;
    }
    header[id^='top-nav-'] {
        display: block !important;
        width: 100%;
    }
    .site_header_contents .top_nav_container header[id^='top-nav-'] {
        width: auto !important;
        background: transparent !important;
        border: none !important;
        box-shadow: none !important;
    }
    .site_header_contents .top_nav_container header[id^='top-nav-'] > div {
        padding-top: 0 !important;
        padding-bottom: 0 !important;
        max-width: none !important;
    }
}
@media only screen and (max-width: 1023px) {
    .top_nav_container,
    #top_nav_area,
    #top_nav_contents,
    #top_nav_row,
    #top_nav_row_fallback,
    header[id^='top-nav-'] {
        display: none !important;
        height: 0 !important;
        min-height: 0 !important;
        padding: 0 !important;
        margin: 0 !important;
        border: none !important;
    }
    .site_header_contents {
        display: flex !important;
        justify-content: space-between !important;
        align-items: center !important;
        width: 100% !important;
    }
    .header_logo {
        margin-right: auto !important;
        margin-left: 0 !important;
    }
    #header_features_bar {
        margin-left: auto !important;
        margin-right: 0 !important;
    }
    .header_mobile_toggle,
    #header_mobile_toggle {
        display: inline-flex !important;
        visibility: visible !important;
        opacity: 1 !important;
        margin-left: auto !important;
    }
}

#top_nav_area {
    max-width: var(--site-max-width);
    width: auto;
}

.site_header_container {
    width: 100%;
    display: flex;
    justify-content: center;
    align-items: center;
    position: relative;
    background-color: var(--header-background-color);
    background-image: var(--header-bg-image);
    background-repeat: no-repeat;
    background-size: cover;
    background-position: center center;
    padding-left: 10px;
    padding-right: 10px;
}

#site_header {
    max-width: var(--site-max-width);
    width: 100%;
}

.site_header_contents {
    padding-top: var(--header-padding-top, 14px) !important;
    padding-bottom: var(--header-padding-bottom, 14px) !important;
    width: 100%;
    max-width: var(--site-max-width);
    display: flex !important;
    flex-wrap: nowrap !important;
    align-items: center !important;
    justify-content: space-between !important;
    margin: 0;
    gap: 10px;
}

.site_header_contents li {
    padding: 0;
    margin: 0;
    list-style-type: none;
}

.header_elements { flex-grow: 1; }
.embedded_top_navigation { background: none !important; }

.header_row1 {
    min-height: 25px;
    width: 100%;
    display: flex;
    justify-content: center;
    align-items: center;
    background: var(--secondary-accent-color);
}
.header_logo {
    position: relative;
    width: auto !important;
    max-width: max-content !important;
    flex-shrink: 0;
    display: flex;
    align-items: center;
    margin-top: auto;
    margin-bottom: auto;
}

.header-search-form {
    min-width: 120px;
    flex-shrink: 1;
    max-width: 448px;
    width: 100%;
}
.online-store-quick-search-field {
    min-width: 100px;
    width: 100%;
}
.header_col1 { align-items: center; position: relative; min-width: 0; flex-shrink: 1; z-index: 1; }
.header_col2 {
    align-items: center;
    position: relative;
    width: 100%;
    min-width: 0;
    flex-shrink: 1;
    vertical-align: middle;
    z-index: 1;
}

.header_row2 {
    background: var(--tertiary-accent-color);
    display: none;
}

@media only screen and (max-width: 600px) {
    .header_logo {
        width: auto !important;
        max-width: max-content !important;
        flex-shrink: 0 !important;
        display: flex !important;
        align-items: center !important;
        margin-top: auto !important;
        margin-bottom: auto !important;
        margin-right: auto !important;
        padding-top: 4px !important;
        padding-bottom: 4px !important;
    }
    #header_features_bar {
        margin-left: auto !important;
        flex-shrink: 0 !important;
    }
    .header_mobile_toggle {
        margin-left: 4px !important;
        flex-shrink: 0 !important;
    }
    .header_row2 {
        display: block;
        width: 100%;
        background: var(--tertiary-accent-color);
        padding: 1px 5px;
        border-top: 1px solid var(--top-nav-menu-borders-color);
    }
    .site_header_contents {
        justify-content: space-between !important;
        align-items: center !important;
        flex-wrap: nowrap !important;
        padding-top: 10px !important;
        padding-bottom: 10px !important;
        padding-left: 10px !important;
        padding-right: 10px !important;
    }
    #header_features {
        height: 45px;
        max-height: 45px;
        padding: 0;
        margin-bottom: 10px;
    }
}

.header_container ul {
    list-style-type: none;
    margin: 0;
    padding: 0;
}
.nav-dropdown {
    max-height: 22rem;
    overflow-y: auto;
    overscroll-behavior: contain;
}
#header_features { flex-grow: 0; }
.header-pre-load { display: none; }
CSS;
    }

    /**
     * Get default Footer CSS rules for reference documentation.
     */
    public static function getDefaultFooterCss(): string
    {
        return <<<'CSS'
/* ==========================================================================
   DEFAULT FOOTER CSS (READ-ONLY REFERENCE)
   ========================================================================== */

:root {
  --footer-background-color: #363538;
  --footer-header-title-color: #eeeeee;
  --footer-link-color: #76B5C5;
  --footer-link-hover-color: #ffffff;
  --footer-text-color: #cccccc;
  --footer-font-size: 0.9rem;
  --footer-heading-font-size: 1.2rem;
  --footer-bg-image: none;
  --site-max-width: 1400px;
}

/* Footer Rules */
.footer_container {
    width: 100%;
    margin-left: auto;
    margin-right: auto;
    background-color: var(--footer-background-color);
    background-image: var(--footer-bg-image);
    background-repeat: no-repeat;
    background-size: cover;
    background-position: center center;
    color: var(--footer-text-color);
    font-size: var(--footer-font-size);
}

.footer_container ul {
    list-style-type: none;
    margin: 0;
    padding: 0;
}
.footer_contents {
    max-width: var(--site-max-width);
    width: 100%;
    display: flex;
    margin: 15px auto 10px auto;
    min-height: 300px;
    padding: 0 15px;
}

.footer_contents a:link,
.footer_contents a:visited,
.footer_container a,
.footer_container .social-icon-link {
    color: var(--footer-link-color) !important;
    text-decoration: none;
    transition: color 0.2s ease;
}
.footer_contents a:hover,
.footer_container a:hover,
.footer_container .social-icon-link:hover {
    color: var(--footer-link-hover-color) !important;
    text-decoration: none;
}

.footer_rows { padding: 0; margin: 0; width: 100%; }
.footer_row1 {
    display: flex;
    justify-content: center;
    background-color: var(--primary-accent-color);
    min-height: 2em;
}
.footer_row2 {
    display: flex;
    justify-content: center;
    background-color: var(--secondary-accent-color);
    min-height: 1em;
}
.footer_row3 {
    display: flex;
    justify-content: center;
    background-color: var(--tertiary-accent-color);
    min-height: 2em;
}
.footer_row4 {
    display: flex;
    justify-content: center;
    gap: 10px;
    flex-wrap: wrap;
    background-color: rgba(0,0,0,0.6);
    font-size: var(--footer-font-size);
    color: var(--footer-text-color);
    align-items: center;
    padding: 10px 25px;
}
.footer_row4 img { opacity: 0.7 !important; }
.footer_row4 img:hover { opacity: 1.0 !important; }

.site_footer_columns_primary {
    width: 100%;
    display: flex;
    justify-content: flex-start;
    flex-wrap: wrap;
    gap: 1.5rem;
}
.site_footer_columns_primary > li {
    width: calc(20% - 1.2rem);
    flex: 1 1 calc(20% - 1.2rem);
    min-width: 0;
}
@media only screen and (max-width: 1150px) {
    .site_footer_columns_primary > li {
        width: calc(33.333% - 1rem);
        flex: 1 1 calc(33.333% - 1rem);
    }
}
@media only screen and (max-width: 900px) {
    .site_footer_columns_primary > li {
        width: calc(50% - 1rem);
        flex: 1 1 calc(50% - 1rem);
    }
}
@media only screen and (max-width: 600px) {
    .site_footer_columns_primary > li {
        width: 100%;
        flex: 1 1 100%;
    }
}

.footer_columns h3,
.footer_container h3,
.footer_container h4 {
    margin: 15px 0 10px 0 !important;
    color: var(--footer-header-title-color) !important;
    letter-spacing: 1px;
    font-weight: 600 !important;
    font-size: var(--footer-heading-font-size) !important;
}

.footer_col1, .footer_col2, .footer_col3, .footer_col4, .footer_col5 {
    padding: 0 15px;
    border-right: 1px dotted var(--tertiary-accent-color);
}
.footer_col5 { border-right: none; }

@media only screen and (max-width: 1150px) {
    .footer_col1, .footer_col2, .footer_col3, .footer_col4, .footer_col5 {
        border-right: none;
    }
}

#backtop {
    position: fixed;
    right: 20px;
    bottom: 20px;
    color: var(--backtop-icon-color, #ffffff) !important;
    text-align: center;
    background-color: var(--backtop-bg-color, var(--theme-primary, #4f46e5)) !important;
    height: 48px;
    width: 48px;
    line-height: 48px;
    font-size: 1.25rem;
    cursor: pointer;
    transition: all 0.3s ease;
    z-index: 99999;
    border-radius: var(--theme-border-radius, var(--top-nav-menu-borders-radius, 8px));
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    opacity: 0;
    visibility: hidden;
    pointer-events: none;
    border: 1px solid transparent;
}
#backtop.show {
    opacity: 1;
    visibility: visible;
    pointer-events: auto;
}
#backtop:hover {
    background-color: var(--backtop-hover-bg-color, var(--theme-primary-hover, #4338ca)) !important;
    transform: translateY(-2px);
}

/* Dark Mode Override for Go To Top Button */
html.dark #backtop {
    background-color: var(--backtop-bg-color, #334155) !important;
    color: var(--backtop-icon-color, #f8fafc) !important;
    border-color: rgba(255, 255, 255, 0.12) !important;
    box-shadow: 0 4px 14px rgba(0, 0, 0, 0.4) !important;
}
html.dark #backtop:hover {
    background-color: var(--backtop-hover-bg-color, #475569) !important;
}

/* Dark Mode Override for Footer Links */
html.dark .footer_container a,
html.dark .footer_contents a,
html.dark .footer_row1 a,
html.dark .footer_row2 a,
html.dark .footer_row3 a,
html.dark .footer_row4 a,
html.dark footer a {
    color: #94a3b8 !important;
    transition: color 0.15s ease !important;
}
html.dark .footer_container a:hover,
html.dark .footer_contents a:hover,
html.dark .footer_row1 a:hover,
html.dark .footer_row2 a:hover,
html.dark .footer_row3 a:hover,
html.dark .footer_row4 a:hover,
html.dark footer a:hover {
    color: #e2e8f0 !important;
}
CSS;
    }
}
