<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\WithFileUploads;
use App\Models\CmsSetting;
use App\Helpers\TimezoneHelper;
use App\Services\HeaderFooterCssManager;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Services\DemoPurgeService;

class AdminSettings extends Component
{
    use WithFileUploads;

    public function boot(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
    }

    // Demo content state
    public bool $confirmingDemoPurge = false;

    // Site Identity
    public string $site_name = '';
    public string $invoice_company_name = '';
    public string $invoice_company_address = '';
    public string $invoice_company_phone_email = '';
    public bool   $header_show_logo = true;
    public bool   $header_show_site_title = true;
    public string $logo_type = '';        // local|s3|cdn|url|svg
    public string $logo_path = '';
    public string $logo_cdn_url = '';
    public string $logo_svg_html = '';
    public string $logo_s3_bucket = '';
    public string $logo_s3_key = '';
    public string $logo_s3_secret = '';
    public string $logo_s3_region = 'us-east-1';
    public $logo_upload = null;           // Livewire temporary upload

    // Favicon Configuration
    public string $favicon_type = '';     // local|s3|custom_s3|cdn|url|svg
    public string $favicon_path = '';
    public string $favicon_cdn_url = '';
    public string $favicon_svg_html = '';
    public string $favicon_s3_bucket = '';
    public string $favicon_s3_key = '';
    public string $favicon_s3_secret = '';
    public string $favicon_s3_region = 'us-east-1';
    public $favicon_upload = null;        // Livewire temporary upload

    // Appearance
    public bool $frontend_dark_mode = false;
    public bool $admin_dark_mode = false;
    public bool $show_frontend_dark_mode_switcher = false;
    public bool $show_admin_dark_mode_switcher = true;
    public string $theme_primary_color = '';
    public string $theme_hover_color = '';
    public string $theme_text_color = '';
    public string $theme_primary_border_color = '';
    public string $theme_primary_hover_text_color = '';
    public string $theme_border_radius = '0.75rem';
    public string $theme_secondary_bg_color = 'transparent';
    public string $theme_secondary_text_color = '#4f46e5';
    public string $theme_secondary_border_color = '#4f46e5';
    public string $theme_secondary_hover_bg_color = '#4f46e5';
    public string $theme_secondary_hover_text_color = '#ffffff';

    // Go to Top Button
    public string $backtop_bg_color = '';
    public string $backtop_hover_bg_color = '';
    public string $backtop_icon_color = '#ffffff';

    // Shop Catalog View Mode Colors
    public string $shop_view_mode_active_bg = '#4f46e5';
    public string $shop_view_mode_active_text = '#ffffff';
    public string $shop_view_mode_inactive_bg = '#f1f5f9';
    public string $shop_view_mode_inactive_text = '#64748b';

    // Shop Category Filter Pill Colors
    public string $shop_category_pill_bg = '#EEF2FF';
    public string $shop_category_pill_text = '#4338CA';
    public string $shop_category_pill_border = '#C7D2FE';
    public string $shop_category_pill_hover_bg = '#4338CA';
    public string $shop_category_pill_hover_text = '#FFFFFF';
    public string $shop_category_pill_hover_border = '#4338CA';

    // Shop Brand Filter Pill Colors
    public string $shop_brand_pill_bg = '#F5F3FF';
    public string $shop_brand_pill_text = '#6D28D9';
    public string $shop_brand_pill_border = '#DDD6FE';
    public string $shop_brand_pill_hover_bg = '#6D28D9';
    public string $shop_brand_pill_hover_text = '#FFFFFF';
    public string $shop_brand_pill_hover_border = '#6D28D9';

    // Shop Subcategory Filter Pill Colors
    public string $shop_subcat_pill_bg = '#F0FDF4';
    public string $shop_subcat_pill_text = '#15803D';
    public string $shop_subcat_pill_border = '#BBF7D0';
    public string $shop_subcat_pill_hover_bg = '#15803D';
    public string $shop_subcat_pill_hover_text = '#FFFFFF';
    public string $shop_subcat_pill_hover_border = '#15803D';

    // Shop Active Filter Pills & Clear Filters Link Styling
    public string $shop_active_filter_pill_bg = '';
    public string $shop_active_filter_pill_text = '';
    public string $shop_active_filter_pill_border = '';
    public string $shop_active_filter_pill_remove_hover = '';
    public string $shop_clear_filters_color = '';
    public string $shop_clear_filters_hover_color = '';
    public string $shop_active_filter_custom_css = '';

    // Sitewide Pagination Colors
    public string $pagination_active_bg = '#4f46e5';
    public string $pagination_active_text = '#ffffff';
    public string $pagination_inactive_bg = '#ffffff';
    public string $pagination_inactive_text = '#334155';
    public string $pagination_hover_bg = '#e0e7ff';

    // Site Theme Customization: Background Media
    public string $page_bg_mode = 'default'; // default | color | image | video
    public string $page_bg_color = '';

    // Page Background Image Storage
    public string $page_bg_image_type = 'local';
    public string $page_bg_image_path = '';
    public string $page_bg_image_url = '';
    public string $page_bg_image_s3_cdn_url = '';  // Optional CDN/CloudFront base URL for S3 image
    public string $page_bg_image_s3_bucket = '';
    public string $page_bg_image_s3_key = '';
    public string $page_bg_image_s3_secret = '';
    public string $page_bg_image_s3_region = 'us-east-1';
    public $page_bg_image_upload = null;

    // Page Background Video Storage
    public string $page_bg_video_type = 'local';
    public string $page_bg_video_path = '';
    public string $page_bg_video_url = '';
    public string $page_bg_video_s3_cdn_url = '';  // Optional CDN/CloudFront base URL for S3 video
    public string $page_bg_video_s3_bucket = '';
    public string $page_bg_video_s3_key = '';
    public string $page_bg_video_s3_secret = '';
    public string $page_bg_video_s3_region = 'us-east-1';
    public $page_bg_video_upload = null;

    // Header Navigation Settings
    public bool $top_nav_sticky = true;
    public string $sticky_body_offset = '0px';

    // Overlay Tint
    public string $page_bg_overlay_color = '#000000';
    public string $page_bg_overlay_opacity = '0';

    // Site Theme Customization: Typography
    public string $theme_body_font_family = '';
    public string $theme_body_font_size = '';
    public string $theme_body_font_color = '';
    public string $theme_paragraph_font_family = '';
    public string $theme_paragraph_font_size = '';
    public string $theme_paragraph_font_color = '';
    public string $theme_h1_font_family = '';
    public string $theme_h1_font_size = '';
    public string $theme_h1_font_color = '';
    public string $theme_h2_font_family = '';
    public string $theme_h2_font_size = '';
    public string $theme_h2_font_color = '';
    public string $theme_h3_font_family = '';
    public string $theme_h3_font_size = '';
    public string $theme_h3_font_color = '';
    public string $theme_link_color = '';
    public string $theme_link_hover_color = '';
    public string $theme_link_active_color = '';

    // Site Theme Customization: Content Cards
    public string $theme_content_bg_color = '';
    public string $theme_card_bg_color = '';
    public string $theme_card_border_color = '';
    public string $theme_card_shadow = '';

    // Loaders
    public ?string $google_fonts_url = '';
    public ?string $google_analytics_id = '';
    public ?string $custom_js_loader = '';
    public bool    $sitewide_plugin_shortcode_enabled = false;
    public ?string $sitewide_plugin_shortcode = '';

    // Store Maintenance / Under Construction Mode
    public bool    $store_maintenance_mode = false;
    public string  $store_maintenance_heading = "We'll Be Back Soon";
    public string  $store_maintenance_message = 'Our store is currently undergoing scheduled maintenance. Please check back soon.';

    // Visperity AI Tools Integration (API v4)
    public string  $visperity_dataset_api_key  = '';
    public string  $visperity_api_secret_key   = '';
    public string  $visperity_api_base_url     = 'https://api.visperity.com';
    public bool    $visperity_index_new_pages       = true;
    public bool    $visperity_index_new_posts       = true;
    public bool    $visperity_index_new_products    = true;
    public bool    $visperity_index_new_brands      = true;
    public bool    $visperity_index_new_categories  = true;
    public bool    $visperity_index_new_kb_articles = true;
    public bool    $visperity_patch_pages           = true;
    public bool    $visperity_patch_posts           = true;
    public bool    $visperity_patch_products        = true;
    public bool    $visperity_patch_brands          = true;
    public bool    $visperity_patch_categories      = true;
    public bool    $visperity_patch_kb_articles     = true;
    public ?string $visperityTestMessage       = null;
    public ?bool   $visperityTestSuccess       = null;
    public bool    $showVisperityBulkSyncModal = false;
    public string  $visperityBulkSyncMode      = 'sync'; // 'sync' | 'replace'
    public array   $visperityEligibleCounts    = [
        'pages'       => 0,
        'posts'       => 0,
        'products'    => 0,
        'brands'      => 0,
        'categories'  => 0,
        'kb_articles' => 0,
        'total'       => 0,
    ];
    public ?string $visperityBulkSyncMessage   = null;
    public ?bool   $visperityBulkSyncSuccess   = null;
    public array   $visperityBulkSyncErrors    = [];

    // General
    public string $timezone = 'America/New_York';

    // Reviews Settings
    public bool $enable_reviews = false;
    public string $third_party_reviews_js = '';

    // Knowledge Base Settings
    public string $kb_custom_search_js = '';

    // CMS Downloads
    public string $file_icon_pack = 'vivid'; // vivid | classic | square

    // Shop Display
    public string $product_image_orientation = '16:9'; // 16:9 | 1:1
    public string $product_placeholder_type = '';      // local|s3|custom_s3|cdn|url|svg
    public string $product_placeholder_path = '';
    public string $product_placeholder_cdn_url = '';
    public string $product_placeholder_svg_html = '';
    public string $product_placeholder_s3_bucket = '';
    public string $product_placeholder_s3_key = '';
    public string $product_placeholder_s3_secret = '';
    public string $product_placeholder_s3_region = 'us-east-1';
    public $product_placeholder_upload = null;         // Livewire temporary upload
    public bool   $disable_shop_landing = false;
    public bool   $enable_advanced_shop_search = false;
    public bool   $enable_advanced_shop_search_attributes = true;
    public bool   $enable_abandoned_cart_reminder_1 = true;
    public bool   $enable_abandoned_cart_reminder_2 = true;
    public bool   $send_retail_registration_email = false;

    // Account Dashboard Tab Visibility
    public bool $disable_account_downloads_tab = false;
    public bool $disable_account_tickets_tab   = false;

    // Checkout Field Visibility & Guest Checkout
    public bool   $checkout_hide_company_field = false;
    public bool   $disable_guest_checkout = false;
    public bool   $checkout_show_subtotal = true;
    public bool   $checkout_show_shipping = true;
    public bool   $checkout_show_tax      = true;
    public string $coupon_entry_position  = 'checkout'; // checkout | billing | both | none

    // Two-Factor Authentication (2FA) & Security
    public bool $enable_checkout_2fa = false;
    public bool $enable_login_2fa = false;

    // Breadcrumbs & Shop Customization
    public bool   $show_product_details_breadcrumbs = true;
    public bool   $show_return_to_search_results = true;
    public bool   $show_shop_breadcrumbs = true;
    public bool   $shop_disable_default_product_listing = false;
    public bool   $shop_hide_filters_until_applied = false;
    public string $shop_header_custom_html = '';
    public bool   $hide_catalog_brand_name = false;

    // Cart & Order Details Item Title Display Options
    public bool   $cart_show_sku = true;
    public bool   $cart_show_part_number = false;
    public bool   $cart_show_variant_name = false;

    // Pricing & Variant Display Options
    public bool   $hide_zero_price_variants = false;
    public bool   $display_stock_25_plus = false;

    // Admin Area Button Colours — isolated from frontend theme
    public ?string $admin_btn_primary_bg       = '#4f46e5';
    public ?string $admin_btn_primary_text      = '#ffffff';
    public ?string $admin_btn_primary_hover_bg  = '#4338ca';
    public ?string $admin_btn_primary_border    = '#4f46e5';

    public function mount(): void
    {
        $settings = CmsSetting::allCached();

        // Site Identity
        $this->site_name              = $settings['site_name'] ?? '';
        $this->invoice_company_name   = $settings['invoice_company_name'] ?? '';
        $this->invoice_company_address = $settings['invoice_company_address'] ?? '';
        $this->invoice_company_phone_email = $settings['invoice_company_phone_email'] ?? '';
        $this->header_show_logo       = (bool) ($settings['header_show_logo'] ?? true);
        $this->header_show_site_title = (bool) ($settings['header_show_site_title'] ?? true);
        $this->logo_type              = $settings['logo_type'] ?? '';
        $this->logo_path     = $settings['logo_path'] ?? '';
        $this->logo_cdn_url  = $settings['logo_cdn_url'] ?? '';
        $this->logo_svg_html = $settings['logo_svg_html'] ?? '';
        $this->logo_s3_bucket= $settings['logo_s3_bucket'] ?? '';
        $this->logo_s3_key   = $settings['logo_s3_key'] ?? '';
        $this->logo_s3_secret= $settings['logo_s3_secret'] ?? '';
        $this->logo_s3_region= $settings['logo_s3_region'] ?? 'us-east-1';

        // Favicon Configuration
        $this->favicon_type     = $settings['favicon_type'] ?? '';
        $this->favicon_path     = $settings['favicon_path'] ?? '';
        $this->favicon_cdn_url  = $settings['favicon_cdn_url'] ?? '';
        $this->favicon_svg_html = $settings['favicon_svg_html'] ?? '';
        $this->favicon_s3_bucket= $settings['favicon_s3_bucket'] ?? '';
        $this->favicon_s3_key   = $settings['favicon_s3_key'] ?? '';
        $this->favicon_s3_secret= $settings['favicon_s3_secret'] ?? '';
        $this->favicon_s3_region= $settings['favicon_s3_region'] ?? 'us-east-1';

        // Appearance
        $this->frontend_dark_mode                  = (bool) ($settings['frontend_dark_mode'] ?? false);
        $this->admin_dark_mode                     = (bool) ($settings['admin_dark_mode'] ?? false);
        $this->show_frontend_dark_mode_switcher    = (bool) ($settings['show_frontend_dark_mode_switcher'] ?? false);
        $this->show_admin_dark_mode_switcher       = (bool) ($settings['show_admin_dark_mode_switcher'] ?? true);
        $this->theme_primary_color         = $settings['theme_primary_color'] ?? '';
        $this->theme_hover_color           = $settings['theme_hover_color'] ?? '';
        $this->theme_text_color            = $settings['theme_text_color'] ?? '';
        $this->theme_primary_border_color  = $settings['theme_primary_border_color'] ?? '';
        $this->theme_primary_hover_text_color = $settings['theme_primary_hover_text_color'] ?? '';
        $this->theme_border_radius         = ($settings['theme_border_radius'] ?? '') ?: '0.75rem';
        $this->theme_secondary_bg_color    = $settings['theme_secondary_bg_color'] ?? 'transparent';
        $this->theme_secondary_text_color  = $settings['theme_secondary_text_color'] ?? '#1e3a8a';
        $this->theme_secondary_border_color= $settings['theme_secondary_border_color'] ?? '#1e3a8a';
        $this->theme_secondary_hover_bg_color   = $settings['theme_secondary_hover_bg_color'] ?? '#1e3a8a';
        $this->theme_secondary_hover_text_color = $settings['theme_secondary_hover_text_color'] ?? '#ffffff';

        $this->backtop_bg_color            = $settings['backtop_bg_color'] ?? '';
        $this->backtop_hover_bg_color      = $settings['backtop_hover_bg_color'] ?? '';
        $this->backtop_icon_color          = $settings['backtop_icon_color'] ?? '#FFFFFF';

        $this->shop_view_mode_active_bg    = $settings['shop_view_mode_active_bg'] ?? '#e2e8f0';
        $this->shop_view_mode_active_text  = $settings['shop_view_mode_active_text'] ?? '#0f172a';
        $this->shop_view_mode_inactive_bg  = $settings['shop_view_mode_inactive_bg'] ?? '#f8fafc';
        $this->shop_view_mode_inactive_text= $settings['shop_view_mode_inactive_text'] ?? '#64748b';

        $this->shop_category_pill_bg          = $settings['shop_category_pill_bg'] ?? '#EEF2FF';
        $this->shop_category_pill_text        = $settings['shop_category_pill_text'] ?? '#4338CA';
        $this->shop_category_pill_border      = $settings['shop_category_pill_border'] ?? '#C7D2FE';
        $this->shop_category_pill_hover_bg    = $settings['shop_category_pill_hover_bg'] ?? '#4338CA';
        $this->shop_category_pill_hover_text  = $settings['shop_category_pill_hover_text'] ?? '#FFFFFF';
        $this->shop_category_pill_hover_border= $settings['shop_category_pill_hover_border'] ?? '#4338CA';

        $this->shop_brand_pill_bg             = $settings['shop_brand_pill_bg'] ?? '#F5F3FF';
        $this->shop_brand_pill_text           = $settings['shop_brand_pill_text'] ?? '#6D28D9';
        $this->shop_brand_pill_border         = $settings['shop_brand_pill_border'] ?? '#DDD6FE';
        $this->shop_brand_pill_hover_bg       = $settings['shop_brand_pill_hover_bg'] ?? '#6D28D9';
        $this->shop_brand_pill_hover_text     = $settings['shop_brand_pill_hover_text'] ?? '#FFFFFF';
        $this->shop_brand_pill_hover_border   = $settings['shop_brand_pill_hover_border'] ?? '#6D28D9';

        $this->shop_subcat_pill_bg            = $settings['shop_subcat_pill_bg'] ?? '#F0FDF4';
        $this->shop_subcat_pill_text          = $settings['shop_subcat_pill_text'] ?? '#15803D';
        $this->shop_subcat_pill_border        = $settings['shop_subcat_pill_border'] ?? '#BBF7D0';
        $this->shop_subcat_pill_hover_bg      = $settings['shop_subcat_pill_hover_bg'] ?? '#15803D';
        $this->shop_subcat_pill_hover_text    = $settings['shop_subcat_pill_hover_text'] ?? '#FFFFFF';
        $this->shop_subcat_pill_hover_border  = $settings['shop_subcat_pill_hover_border'] ?? '#15803D';

        $this->shop_active_filter_pill_bg           = $settings['shop_active_filter_pill_bg'] ?? '';
        $this->shop_active_filter_pill_text         = $settings['shop_active_filter_pill_text'] ?? '';
        $this->shop_active_filter_pill_border       = $settings['shop_active_filter_pill_border'] ?? '';
        $this->shop_active_filter_pill_remove_hover = $settings['shop_active_filter_pill_remove_hover'] ?? '';
        $this->shop_clear_filters_color             = $settings['shop_clear_filters_color'] ?? '';
        $this->shop_clear_filters_hover_color       = $settings['shop_clear_filters_hover_color'] ?? '';
        $this->shop_active_filter_custom_css        = $settings['shop_active_filter_custom_css'] ?? '';

        $this->pagination_active_bg        = $settings['pagination_active_bg'] ?? '#4f46e5';
        $this->pagination_active_text      = $settings['pagination_active_text'] ?? '#ffffff';
        $this->pagination_inactive_bg      = $settings['pagination_inactive_bg'] ?? '#ffffff';
        $this->pagination_inactive_text    = $settings['pagination_inactive_text'] ?? '#334155';
        $this->pagination_hover_bg         = $settings['pagination_hover_bg'] ?? '#e0e7ff';

        // Loaders
        $this->google_fonts_url    = $settings['google_fonts_url']    ?? '';
        $this->google_analytics_id = $settings['google_analytics_id'] ?? '';
        $this->custom_js_loader    = $settings['custom_js_loader']    ?? '';
        $this->sitewide_plugin_shortcode_enabled = CmsSetting::isEnabled('sitewide_plugin_shortcode_enabled', false);
        $this->sitewide_plugin_shortcode         = (string) ($settings['sitewide_plugin_shortcode'] ?? '');

        $this->store_maintenance_mode            = CmsSetting::isEnabled('store_maintenance_mode', false);
        $this->store_maintenance_heading         = (string) ($settings['store_maintenance_heading'] ?? "We'll Be Back Soon");
        $this->store_maintenance_message         = (string) ($settings['store_maintenance_message'] ?? 'Our store is currently undergoing scheduled maintenance. Please check back soon.');

        // Visperity AI Tools Integration (API v4)
        $this->visperity_dataset_api_key    = (string) ($settings['visperity_dataset_api_key'] ?? '');
        $this->visperity_api_secret_key     = (string) ($settings['visperity_api_secret_key']  ?? '');
        $this->visperity_api_base_url       = (string) (($settings['visperity_api_base_url'] ?? '') ?: \App\Services\VisperitySyncService::DEFAULT_API_BASE_URL);
        $this->visperity_index_new_pages       = CmsSetting::isEnabled('visperity_index_new_pages', true);
        $this->visperity_index_new_posts       = CmsSetting::isEnabled('visperity_index_new_posts', true);
        $this->visperity_index_new_products    = CmsSetting::isEnabled('visperity_index_new_products', true);
        $this->visperity_index_new_brands      = CmsSetting::isEnabled('visperity_index_new_brands', true);
        $this->visperity_index_new_categories  = CmsSetting::isEnabled('visperity_index_new_categories', true);
        $this->visperity_index_new_kb_articles = CmsSetting::isEnabled('visperity_index_new_kb_articles', true);
        $this->visperity_patch_pages           = CmsSetting::isEnabled('visperity_patch_pages', true);
        $this->visperity_patch_posts           = CmsSetting::isEnabled('visperity_patch_posts', true);
        $this->visperity_patch_products        = CmsSetting::isEnabled('visperity_patch_products', true);
        $this->visperity_patch_brands          = CmsSetting::isEnabled('visperity_patch_brands', true);
        $this->visperity_patch_categories      = CmsSetting::isEnabled('visperity_patch_categories', true);
        $this->visperity_patch_kb_articles     = CmsSetting::isEnabled('visperity_patch_kb_articles', true);

        // General
        $savedTimezone = trim((string) ($settings['timezone'] ?? ''));
        $this->timezone = ($savedTimezone !== '' && in_array($savedTimezone, TimezoneHelper::all(), true))
            ? $savedTimezone
            : 'America/New_York';

        // Reviews
        $this->enable_reviews = (bool) ($settings['enable_reviews'] ?? false);
        $this->third_party_reviews_js = $settings['third_party_reviews_js'] ?? '';

        // Knowledge Base
        $this->kb_custom_search_js = (string) ($settings['kb_custom_search_js'] ?? '');

        // CMS Downloads
        $savedIconPack = trim((string) ($settings['file_icon_pack'] ?? ''));
        $this->file_icon_pack = in_array($savedIconPack, ['vivid', 'classic', 'square'], true) ? $savedIconPack : 'vivid';

        // Shop Display
        $savedOrientation = trim((string) ($settings['product_image_orientation'] ?? ''));
        $this->product_image_orientation            = in_array($savedOrientation, ['16:9', '1:1'], true) ? $savedOrientation : '16:9';
        $this->product_placeholder_type             = (string) ($settings['product_placeholder_type'] ?? '');
        $this->product_placeholder_path             = (string) ($settings['product_placeholder_path'] ?? '');
        $this->product_placeholder_cdn_url          = (string) ($settings['product_placeholder_cdn_url'] ?? '');
        $this->product_placeholder_svg_html         = (string) ($settings['product_placeholder_svg_html'] ?? '');
        $this->product_placeholder_s3_bucket        = (string) ($settings['product_placeholder_s3_bucket'] ?? '');
        $this->product_placeholder_s3_key           = (string) ($settings['product_placeholder_s3_key'] ?? '');
        $this->product_placeholder_s3_secret        = (string) ($settings['product_placeholder_s3_secret'] ?? '');
        $this->product_placeholder_s3_region        = (string) (($settings['product_placeholder_s3_region'] ?? '') ?: 'us-east-1');
        $this->disable_shop_landing                 = (bool) ($settings['disable_shop_landing'] ?? false);
        $this->enable_advanced_shop_search          = (bool) ($settings['enable_advanced_shop_search'] ?? false);
        $this->enable_advanced_shop_search_attributes = (bool) ($settings['enable_advanced_shop_search_attributes'] ?? true);
        $this->enable_abandoned_cart_reminder_1     = (bool) ($settings['enable_abandoned_cart_reminder_1'] ?? true);
        $this->enable_abandoned_cart_reminder_2     = (bool) ($settings['enable_abandoned_cart_reminder_2'] ?? true);
        $this->send_retail_registration_email       = CmsSetting::isEnabled('send_retail_registration_email', false);
        $this->show_product_details_breadcrumbs      = (bool) ($settings['show_product_details_breadcrumbs'] ?? true);
        $this->show_return_to_search_results         = (bool) ($settings['show_return_to_search_results'] ?? true);
        $this->show_shop_breadcrumbs                 = (bool) ($settings['show_shop_breadcrumbs'] ?? true);
        $this->shop_disable_default_product_listing  = (bool) ($settings['shop_disable_default_product_listing'] ?? false);
        $this->shop_hide_filters_until_applied       = (bool) ($settings['shop_hide_filters_until_applied'] ?? false);
        $this->shop_header_custom_html               = (string) ($settings['shop_header_custom_html'] ?? '');
        $this->hide_catalog_brand_name               = (bool) ($settings['hide_catalog_brand_name'] ?? false);
        $this->cart_show_sku                         = (bool) ($settings['cart_show_sku'] ?? true);
        $this->cart_show_part_number                = (bool) ($settings['cart_show_part_number'] ?? false);
        $this->cart_show_variant_name                = (bool) ($settings['cart_show_variant_name'] ?? false);
        $this->hide_zero_price_variants              = (bool) ($settings['hide_zero_price_variants'] ?? false);
        $this->display_stock_25_plus                 = (bool) ($settings['display_stock_25_plus'] ?? false);

        // Account Dashboard Tab Visibility
        $this->disable_account_downloads_tab = (bool) ($settings['disable_account_downloads_tab'] ?? false);
        $this->disable_account_tickets_tab   = (bool) ($settings['disable_account_tickets_tab'] ?? false);

        // Checkout Field Visibility & Guest Checkout
        $this->checkout_hide_company_field = (bool) ($settings['checkout_hide_company_field'] ?? false);
        $this->disable_guest_checkout      = (bool) ($settings['disable_guest_checkout'] ?? false);
        $this->checkout_show_subtotal      = (bool) ($settings['checkout_show_subtotal'] ?? true);
        $this->checkout_show_shipping      = (bool) ($settings['checkout_show_shipping'] ?? true);
        $this->checkout_show_tax           = (bool) ($settings['checkout_show_tax'] ?? true);
        $savedCouponPos = trim((string) ($settings['coupon_entry_position'] ?? ''));
        $this->coupon_entry_position       = in_array($savedCouponPos, ['checkout', 'billing', 'both', 'none'], true) ? $savedCouponPos : 'checkout';

        // Two-Factor Authentication (2FA) & Security
        $this->enable_checkout_2fa = (bool) ($settings['enable_checkout_2fa'] ?? false);
        $this->enable_login_2fa    = (bool) ($settings['enable_login_2fa'] ?? false);

        // Admin area button colours
        $this->admin_btn_primary_bg      = $settings['admin_btn_primary_bg']      ?? '#4f46e5';
        $this->admin_btn_primary_text    = $settings['admin_btn_primary_text']    ?? '#ffffff';
        $this->admin_btn_primary_hover_bg= $settings['admin_btn_primary_hover_bg']?? '#4338ca';
        $this->admin_btn_primary_border  = $settings['admin_btn_primary_border']  ?? '#4f46e5';

        // Site Theme Customization
        $this->page_bg_mode                = $settings['page_bg_mode'] ?? 'default';
        $this->page_bg_color               = $settings['page_bg_color'] ?? '';
        $this->page_bg_image_type          = $settings['page_bg_image_type'] ?? 'local';
        $this->page_bg_image_path          = $settings['page_bg_image_path'] ?? '';
        $this->page_bg_image_url           = $settings['page_bg_image_url'] ?? '';
        $this->page_bg_image_s3_cdn_url    = $settings['page_bg_image_s3_cdn_url'] ?? '';
        $this->page_bg_image_s3_bucket     = $settings['page_bg_image_s3_bucket'] ?? '';
        $this->page_bg_image_s3_key        = $settings['page_bg_image_s3_key'] ?? '';
        $this->page_bg_image_s3_secret     = $settings['page_bg_image_s3_secret'] ?? '';
        $this->page_bg_image_s3_region     = $settings['page_bg_image_s3_region'] ?? 'us-east-1';

        $this->page_bg_video_type          = $settings['page_bg_video_type'] ?? 'local';
        $this->page_bg_video_path          = $settings['page_bg_video_path'] ?? '';
        $this->page_bg_video_url           = $settings['page_bg_video_url'] ?? '';
        $this->page_bg_video_s3_cdn_url    = $settings['page_bg_video_s3_cdn_url'] ?? '';
        $this->page_bg_video_s3_bucket     = $settings['page_bg_video_s3_bucket'] ?? '';
        $this->page_bg_video_s3_key        = $settings['page_bg_video_s3_key'] ?? '';
        $this->page_bg_video_s3_secret     = $settings['page_bg_video_s3_secret'] ?? '';
        $this->page_bg_video_s3_region     = $settings['page_bg_video_s3_region'] ?? 'us-east-1';

        $this->page_bg_overlay_color       = $settings['page_bg_overlay_color'] ?? '#000000';
        $this->page_bg_overlay_opacity     = $settings['page_bg_overlay_opacity'] ?? '0';

        $this->theme_body_font_family      = $settings['theme_body_font_family'] ?? '';
        $this->theme_body_font_size        = $settings['theme_body_font_size'] ?? '';
        $this->theme_body_font_color       = $settings['theme_body_font_color'] ?? '';
        $this->theme_paragraph_font_family = $settings['theme_paragraph_font_family'] ?? '';
        $this->theme_paragraph_font_size   = $settings['theme_paragraph_font_size'] ?? '';
        $this->theme_paragraph_font_color = $settings['theme_paragraph_font_color'] ?? '';
        $this->theme_h1_font_family        = $settings['theme_h1_font_family'] ?? '';
        $this->theme_h1_font_size          = $settings['theme_h1_font_size'] ?? '';
        $this->theme_h1_font_color         = $settings['theme_h1_font_color'] ?? '';
        $this->theme_h2_font_family        = $settings['theme_h2_font_family'] ?? '';
        $this->theme_h2_font_size          = $settings['theme_h2_font_size'] ?? '';
        $this->theme_h2_font_color         = $settings['theme_h2_font_color'] ?? '';
        $this->theme_h3_font_family        = $settings['theme_h3_font_family'] ?? '';
        $this->theme_h3_font_size          = $settings['theme_h3_font_size'] ?? '';
        $this->theme_h3_font_color         = $settings['theme_h3_font_color'] ?? '';
        $this->theme_link_color            = $settings['theme_link_color'] ?? '';
        $this->theme_link_hover_color      = $settings['theme_link_hover_color'] ?? '';
        $this->theme_link_active_color     = $settings['theme_link_active_color'] ?? '';

        $this->theme_content_bg_color      = $settings['theme_content_bg_color'] ?? '';
        $this->theme_card_bg_color         = $settings['theme_card_bg_color'] ?? '';
        $this->theme_card_border_color     = $settings['theme_card_border_color'] ?? '';
        $this->theme_card_shadow           = $settings['theme_card_shadow'] ?? '';

        $this->top_nav_sticky              = ($settings['top_nav_sticky'] ?? '1') !== '0';
        $this->sticky_body_offset          = $settings['sticky_body_offset'] ?? '0px';
    }

    private function handleFileUpload($fileUpload, string $type, string $targetFolder, ?string $s3Bucket = null, ?string $s3Key = null, ?string $s3Secret = null, ?string $s3Region = null): ?string
    {
        if (!$fileUpload) return null;

        if ($type === 'local') {
            return $fileUpload->store($targetFolder, 'public');
        }

        if ($type === 's3') {
            try {
                return $fileUpload->store($targetFolder, 's3') ?: null;
            } catch (\Throwable $e) {
                \Log::error('S3 default upload error: ' . $e->getMessage());
                $this->dispatch('toast', message: 'S3 (.env) Upload error: ' . $e->getMessage(), type: 'error');
                return null;
            }
        }

        if ($type === 'custom_s3') {
            $bucket = trim($s3Bucket ?? '');
            $region = trim($s3Region ?? '') ?: 'us-east-1';
            $key    = trim($s3Key ?? '') ?: config('filesystems.disks.s3.key');
            $secret = trim($s3Secret ?? '') ?: config('filesystems.disks.s3.secret');

            if (empty($bucket)) {
                $this->dispatch('toast', message: 'Custom S3 Upload failed: Bucket Name is required.', type: 'error');
                return null;
            }

            if (empty($key) || empty($secret)) {
                $this->dispatch('toast', message: 'Custom S3 Upload failed: AWS Access Key ID and Secret Access Key are required.', type: 'error');
                return null;
            }

            $diskName = 'custom_s3_' . md5($bucket . $region . $key);
            \Illuminate\Support\Facades\Storage::forgetDisk($diskName);
            config([
                "filesystems.disks.{$diskName}" => [
                    'driver'                  => 's3',
                    'key'                     => $key,
                    'secret'                  => $secret,
                    'region'                  => $region,
                    'bucket'                  => $bucket,
                    'use_path_style_endpoint' => false,
                ]
            ]);

            try {
                return $fileUpload->store($targetFolder, $diskName) ?: null;
            } catch (\Throwable $e) {
                \Log::error('Custom S3 upload error: ' . $e->getMessage());
                $this->dispatch('toast', message: 'Custom S3 Upload error: ' . $e->getMessage(), type: 'error');
                return null;
            }
        }

        return null;
    }

    public function save(): void
    {
        $this->logo_cdn_url           = trim($this->logo_cdn_url);
        $this->favicon_cdn_url        = trim($this->favicon_cdn_url);
        $this->product_placeholder_cdn_url = trim($this->product_placeholder_cdn_url);
        $this->visperity_api_base_url = trim($this->visperity_api_base_url);
        $this->theme_border_radius    = trim($this->theme_border_radius) ?: '0.75rem';
        $this->timezone               = trim($this->timezone) ?: 'America/New_York';
        $this->file_icon_pack         = trim($this->file_icon_pack) ?: 'vivid';
        $this->product_image_orientation = trim($this->product_image_orientation) ?: '16:9';
        $this->coupon_entry_position  = trim($this->coupon_entry_position) ?: 'checkout';

        try {
            $this->validate([
            'site_name'           => 'nullable|string|max:255',
            'invoice_company_name'        => 'nullable|string|max:255',
            'invoice_company_address'     => 'nullable|string|max:1000',
            'invoice_company_phone_email' => 'nullable|string|max:500',
            'logo_type'           => 'nullable|string|in:local,s3,custom_s3,cdn,url,svg,',
            'logo_path'           => 'nullable|string|max:500',
            'logo_cdn_url'        => 'nullable|url|max:500',
            'logo_svg_html'       => 'nullable|string',
            'logo_s3_bucket'      => 'nullable|string|max:255',
            'logo_s3_key'         => 'nullable|string|max:255',
            'logo_s3_secret'      => 'nullable|string|max:255',
            'logo_s3_region'      => 'nullable|string|max:100',
            'favicon_type'        => 'nullable|string|in:local,s3,custom_s3,cdn,url,svg,',
            'favicon_path'        => 'nullable|string|max:500',
            'favicon_cdn_url'     => 'nullable|url|max:500',
            'favicon_svg_html'    => 'nullable|string',
            'favicon_s3_bucket'   => 'nullable|string|max:255',
            'favicon_s3_key'      => 'nullable|string|max:255',
            'favicon_s3_secret'   => 'nullable|string|max:255',
            'favicon_s3_region'   => 'nullable|string|max:100',
            'google_fonts_url'    => 'nullable|string',
            'google_analytics_id' => 'nullable|string|max:50',
            'custom_js_loader'    => 'nullable|string',
            'visperity_dataset_api_key' => 'nullable|string|max:255',
            'visperity_api_secret_key'  => 'nullable|string|max:255',
            'visperity_api_base_url'    => 'nullable|url|max:255',
            'timezone'            => ['required', 'string', \Illuminate\Validation\Rule::in(TimezoneHelper::all())],
            'theme_primary_color'            => 'nullable|string|max:100',
            'theme_hover_color'              => 'nullable|string|max:100',
            'theme_text_color'               => 'nullable|string|max:100',
            'theme_primary_border_color'     => 'nullable|string|max:100',
            'theme_primary_hover_text_color' => 'nullable|string|max:100',
            'theme_link_color'               => 'nullable|string|max:100',
            'theme_link_hover_color'         => 'nullable|string|max:100',
            'theme_link_active_color'        => 'nullable|string|max:100',
            'theme_border_radius'            => 'required|string|max:50',
            'backtop_bg_color'       => 'nullable|string|max:100',
            'backtop_hover_bg_color' => 'nullable|string|max:100',
            'backtop_icon_color'     => 'nullable|string|max:100',
            'enable_reviews'      => 'boolean',
            'third_party_reviews_js' => 'nullable|string',
            'kb_custom_search_js' => 'nullable|string',
            'file_icon_pack'      => 'required|string|in:vivid,classic,square',
            'product_image_orientation' => 'required|string|in:16:9,1:1',
            'product_placeholder_type'      => 'nullable|string|in:local,s3,custom_s3,cdn,url,svg,',
            'product_placeholder_path'      => 'nullable|string|max:500',
            'product_placeholder_cdn_url'   => 'nullable|url|max:500',
            'product_placeholder_svg_html'  => 'nullable|string',
            'product_placeholder_s3_bucket' => 'nullable|string|max:255',
            'product_placeholder_s3_key'    => 'nullable|string|max:255',
            'product_placeholder_s3_secret' => 'nullable|string|max:255',
            'product_placeholder_s3_region' => 'nullable|string|max:100',
            'disable_shop_landing' => 'boolean',
            'enable_advanced_shop_search' => 'boolean',
            'enable_advanced_shop_search_attributes' => 'boolean',
            'enable_abandoned_cart_reminder_1' => 'boolean',
            'enable_abandoned_cart_reminder_2' => 'boolean',
            'send_retail_registration_email' => 'boolean',
            'sitewide_plugin_shortcode_enabled' => 'boolean',
            'sitewide_plugin_shortcode' => 'nullable|string|max:2000',
            'store_maintenance_mode' => 'boolean',
            'store_maintenance_heading' => 'nullable|string|max:255',
            'store_maintenance_message' => 'nullable|string|max:10000',
            'show_product_details_breadcrumbs' => 'boolean',
            'show_return_to_search_results' => 'boolean',
            'show_shop_breadcrumbs' => 'boolean',
            'shop_disable_default_product_listing' => 'boolean',
            'shop_hide_filters_until_applied' => 'boolean',
            'hide_catalog_brand_name' => 'boolean',
            'hide_zero_price_variants' => 'boolean',
            'display_stock_25_plus' => 'boolean',
            'cart_show_sku' => 'boolean',
            'cart_show_part_number' => 'boolean',
            'cart_show_variant_name' => 'boolean',
            'show_frontend_dark_mode_switcher' => 'boolean',
            'show_admin_dark_mode_switcher'    => 'boolean',
            'admin_btn_primary_bg'       => 'nullable|string|max:100',
            'admin_btn_primary_text'     => 'nullable|string|max:100',
            'admin_btn_primary_hover_bg' => 'nullable|string|max:100',
            'admin_btn_primary_border'   => 'nullable|string|max:100',
            'disable_account_downloads_tab' => 'boolean',
            'disable_account_tickets_tab'   => 'boolean',
            'checkout_hide_company_field'   => 'boolean',
            'disable_guest_checkout'        => 'boolean',
            'coupon_entry_position'         => 'required|in:checkout,billing,both,none',
            'enable_checkout_2fa'           => 'boolean',
            'enable_login_2fa'              => 'boolean',
        ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            $firstError = collect($e->errors())->flatten()->first() ?? 'Please fix the highlighted validation errors before saving.';
            $this->dispatch('toast', message: 'Settings not saved: ' . $firstError, type: 'error');
            throw $e;
        }

        // Handle logo file upload (local, s3, custom_s3)
        if ($this->logo_upload) {
            $path = $this->handleFileUpload($this->logo_upload, $this->logo_type, 'logos', $this->logo_s3_bucket, $this->logo_s3_key, $this->logo_s3_secret, $this->logo_s3_region);
            if ($path) $this->logo_path = $path;
        }

        // Handle favicon file upload (local, s3, custom_s3)
        if ($this->favicon_upload) {
            $path = $this->handleFileUpload($this->favicon_upload, $this->favicon_type, 'favicons', $this->favicon_s3_bucket, $this->favicon_s3_key, $this->favicon_s3_secret, $this->favicon_s3_region);
            if ($path) $this->favicon_path = $path;
        }

        // Handle page background image upload (local, s3, custom_s3)
        if ($this->page_bg_image_upload) {
            $path = $this->handleFileUpload($this->page_bg_image_upload, $this->page_bg_image_type, 'backgrounds', $this->page_bg_image_s3_bucket, $this->page_bg_image_s3_key, $this->page_bg_image_s3_secret, $this->page_bg_image_s3_region);
            if ($path) $this->page_bg_image_path = $path;
        }

        // Handle page background video upload (local, s3, custom_s3)
        if ($this->page_bg_video_upload) {
            $path = $this->handleFileUpload($this->page_bg_video_upload, $this->page_bg_video_type, 'backgrounds', $this->page_bg_video_s3_bucket, $this->page_bg_video_s3_key, $this->page_bg_video_s3_secret, $this->page_bg_video_s3_region);
            if ($path) $this->page_bg_video_path = $path;
        }

        // Handle product placeholder image upload (local, s3, custom_s3)
        if ($this->product_placeholder_upload) {
            $path = $this->handleFileUpload(
                $this->product_placeholder_upload,
                $this->product_placeholder_type,
                'placeholders',
                $this->product_placeholder_s3_bucket,
                $this->product_placeholder_s3_key,
                $this->product_placeholder_s3_secret,
                $this->product_placeholder_s3_region
            );
            if ($path) {
                $this->product_placeholder_path = $path;
            }
            $this->product_placeholder_upload = null;
        }

        CmsSetting::setMany([
            'site_name'                   => trim($this->site_name),
            'invoice_company_name'        => trim($this->invoice_company_name),
            'invoice_company_address'     => trim($this->invoice_company_address),
            'invoice_company_phone_email' => trim($this->invoice_company_phone_email),
            'header_show_logo'            => $this->header_show_logo ? '1' : '0',
            'header_show_site_title' => $this->header_show_site_title ? '1' : '0',
            'logo_type'              => $this->logo_type,
            'logo_path'          => trim($this->logo_path),
            'logo_cdn_url'       => trim($this->logo_cdn_url),
            'logo_svg_html'      => trim($this->logo_svg_html),
            'logo_s3_bucket'     => trim($this->logo_s3_bucket),
            'logo_s3_key'        => trim($this->logo_s3_key),
            'logo_s3_secret'     => trim($this->logo_s3_secret),
            'logo_s3_region'     => trim($this->logo_s3_region) ?: 'us-east-1',

            'favicon_type'       => $this->favicon_type,
            'favicon_path'       => trim($this->favicon_path),
            'favicon_cdn_url'    => trim($this->favicon_cdn_url),
            'favicon_svg_html'   => trim($this->favicon_svg_html),
            'favicon_s3_bucket'  => trim($this->favicon_s3_bucket),
            'favicon_s3_key'     => trim($this->favicon_s3_key),
            'favicon_s3_secret'  => trim($this->favicon_s3_secret),
            'favicon_s3_region'  => trim($this->favicon_s3_region) ?: 'us-east-1',

            // Site Theme Customization: Background Media
            'page_bg_mode'            => $this->page_bg_mode,
            'page_bg_color'           => trim($this->page_bg_color),
            'page_bg_image_type'          => $this->page_bg_image_type,
            'page_bg_image_path'          => trim($this->page_bg_image_path),
            'page_bg_image_url'           => trim($this->page_bg_image_url),
            'page_bg_image_s3_cdn_url'    => trim($this->page_bg_image_s3_cdn_url),
            'page_bg_image_s3_bucket'     => trim($this->page_bg_image_s3_bucket),
            'page_bg_image_s3_key'        => trim($this->page_bg_image_s3_key),
            'page_bg_image_s3_secret'     => trim($this->page_bg_image_s3_secret),
            'page_bg_image_s3_region'     => trim($this->page_bg_image_s3_region) ?: 'us-east-1',

            'page_bg_video_type'          => $this->page_bg_video_type,
            'page_bg_video_path'          => trim($this->page_bg_video_path),
            'page_bg_video_url'           => trim($this->page_bg_video_url),
            'page_bg_video_s3_cdn_url'    => trim($this->page_bg_video_s3_cdn_url),
            'page_bg_video_s3_bucket'     => trim($this->page_bg_video_s3_bucket),
            'page_bg_video_s3_key'        => trim($this->page_bg_video_s3_key),
            'page_bg_video_s3_secret'     => trim($this->page_bg_video_s3_secret),
            'page_bg_video_s3_region'     => trim($this->page_bg_video_s3_region) ?: 'us-east-1',

            'page_bg_overlay_color'   => trim($this->page_bg_overlay_color),
            'page_bg_overlay_opacity' => trim($this->page_bg_overlay_opacity),

            // Site Theme Customization: Typography
            'theme_body_font_family'      => trim($this->theme_body_font_family),
            'theme_body_font_size'        => trim($this->theme_body_font_size),
            'theme_body_font_color'       => trim($this->theme_body_font_color),
            'theme_paragraph_font_family' => trim($this->theme_paragraph_font_family),
            'theme_paragraph_font_size'   => trim($this->theme_paragraph_font_size),
            'theme_paragraph_font_color' => trim($this->theme_paragraph_font_color),
            'theme_h1_font_family'        => trim($this->theme_h1_font_family),
            'theme_h1_font_size'          => trim($this->theme_h1_font_size),
            'theme_h1_font_color'         => trim($this->theme_h1_font_color),
            'theme_h2_font_family'        => trim($this->theme_h2_font_family),
            'theme_h2_font_size'          => trim($this->theme_h2_font_size),
            'theme_h2_font_color'         => trim($this->theme_h2_font_color),
            'theme_h3_font_family'        => trim($this->theme_h3_font_family),
            'theme_h3_font_size'          => trim($this->theme_h3_font_size),
            'theme_h3_font_color'         => trim($this->theme_h3_font_color),
            'theme_link_color'            => trim($this->theme_link_color),
            'theme_link_hover_color'      => trim($this->theme_link_hover_color),
            'theme_link_active_color'     => trim($this->theme_link_active_color),

            // Site Theme Customization: Content Cards
            'theme_content_bg_color'      => trim($this->theme_content_bg_color),
            'theme_card_bg_color'         => trim($this->theme_card_bg_color),
            'theme_card_border_color'     => trim($this->theme_card_border_color),
            'theme_card_shadow'           => trim($this->theme_card_shadow),
            'top_nav_sticky'              => $this->top_nav_sticky ? '1' : '0',

            'frontend_dark_mode'               => $this->frontend_dark_mode               ? '1' : '0',
            'admin_dark_mode'                  => $this->admin_dark_mode                  ? '1' : '0',
            'show_frontend_dark_mode_switcher' => $this->show_frontend_dark_mode_switcher ? '1' : '0',
            'show_admin_dark_mode_switcher'    => $this->show_admin_dark_mode_switcher    ? '1' : '0',
            'theme_primary_color'            => trim($this->theme_primary_color),
            'theme_hover_color'              => trim($this->theme_hover_color),
            'theme_text_color'               => trim($this->theme_text_color),
            'theme_primary_border_color'     => trim($this->theme_primary_border_color),
            'theme_primary_hover_text_color' => trim($this->theme_primary_hover_text_color),
            'theme_border_radius'            => $this->theme_border_radius,
            'theme_secondary_bg_color'         => $this->theme_secondary_bg_color,
            'theme_secondary_text_color'       => $this->theme_secondary_text_color,
            'theme_secondary_border_color'     => $this->theme_secondary_border_color,
            'theme_secondary_hover_bg_color'   => $this->theme_secondary_hover_bg_color,
            'theme_secondary_hover_text_color' => $this->theme_secondary_hover_text_color,
            'backtop_bg_color'       => trim($this->backtop_bg_color),
            'backtop_hover_bg_color' => trim($this->backtop_hover_bg_color),
            'backtop_icon_color'     => trim($this->backtop_icon_color),
            'shop_view_mode_active_bg'    => trim($this->shop_view_mode_active_bg),
            'shop_view_mode_active_text'  => trim($this->shop_view_mode_active_text),
            'shop_view_mode_inactive_bg'  => trim($this->shop_view_mode_inactive_bg),
            'shop_view_mode_inactive_text'=> trim($this->shop_view_mode_inactive_text),
            'shop_category_pill_bg'          => trim($this->shop_category_pill_bg),
            'shop_category_pill_text'        => trim($this->shop_category_pill_text),
            'shop_category_pill_border'      => trim($this->shop_category_pill_border),
            'shop_category_pill_hover_bg'    => trim($this->shop_category_pill_hover_bg),
            'shop_category_pill_hover_text'  => trim($this->shop_category_pill_hover_text),
            'shop_category_pill_hover_border'=> trim($this->shop_category_pill_hover_border),
            'css_var_shop_category_pill_bg'          => trim($this->shop_category_pill_bg),
            'css_var_shop_category_pill_text'        => trim($this->shop_category_pill_text),
            'css_var_shop_category_pill_border'      => trim($this->shop_category_pill_border),
            'css_var_shop_category_pill_hover_bg'    => trim($this->shop_category_pill_hover_bg),
            'css_var_shop_category_pill_hover_text'  => trim($this->shop_category_pill_hover_text),
            'css_var_shop_category_pill_hover_border'=> trim($this->shop_category_pill_hover_border),
            'shop_brand_pill_bg'             => trim($this->shop_brand_pill_bg),
            'shop_brand_pill_text'           => trim($this->shop_brand_pill_text),
            'shop_brand_pill_border'         => trim($this->shop_brand_pill_border),
            'shop_brand_pill_hover_bg'       => trim($this->shop_brand_pill_hover_bg),
            'shop_brand_pill_hover_text'     => trim($this->shop_brand_pill_hover_text),
            'shop_brand_pill_hover_border'   => trim($this->shop_brand_pill_hover_border),
            'css_var_shop_brand_pill_bg'             => trim($this->shop_brand_pill_bg),
            'css_var_shop_brand_pill_text'           => trim($this->shop_brand_pill_text),
            'css_var_shop_brand_pill_border'         => trim($this->shop_brand_pill_border),
            'css_var_shop_brand_pill_hover_bg'       => trim($this->shop_brand_pill_hover_bg),
            'css_var_shop_brand_pill_hover_text'     => trim($this->shop_brand_pill_hover_text),
            'css_var_shop_brand_pill_hover_border'   => trim($this->shop_brand_pill_hover_border),
            'shop_subcat_pill_bg'            => trim($this->shop_subcat_pill_bg),
            'shop_subcat_pill_text'          => trim($this->shop_subcat_pill_text),
            'shop_subcat_pill_border'        => trim($this->shop_subcat_pill_border),
            'shop_subcat_pill_hover_bg'      => trim($this->shop_subcat_pill_hover_bg),
            'shop_subcat_pill_hover_text'    => trim($this->shop_subcat_pill_hover_text),
            'shop_subcat_pill_hover_border'  => trim($this->shop_subcat_pill_hover_border),
            'css_var_shop_subcat_pill_bg'            => trim($this->shop_subcat_pill_bg),
            'css_var_shop_subcat_pill_text'          => trim($this->shop_subcat_pill_text),
            'css_var_shop_subcat_pill_border'        => trim($this->shop_subcat_pill_border),
            'css_var_shop_subcat_pill_hover_bg'      => trim($this->shop_subcat_pill_hover_bg),
            'css_var_shop_subcat_pill_hover_text'    => trim($this->shop_subcat_pill_hover_text),
            'css_var_shop_subcat_pill_hover_border'  => trim($this->shop_subcat_pill_hover_border),
            'shop_active_filter_pill_bg'             => trim($this->shop_active_filter_pill_bg),
            'shop_active_filter_pill_text'           => trim($this->shop_active_filter_pill_text),
            'shop_active_filter_pill_border'         => trim($this->shop_active_filter_pill_border),
            'shop_active_filter_pill_remove_hover'   => trim($this->shop_active_filter_pill_remove_hover),
            'shop_clear_filters_color'               => trim($this->shop_clear_filters_color),
            'shop_clear_filters_hover_color'         => trim($this->shop_clear_filters_hover_color),
            'shop_active_filter_custom_css'          => trim($this->shop_active_filter_custom_css),
            'css_var_shop_active_filter_pill_bg'           => trim($this->shop_active_filter_pill_bg),
            'css_var_shop_active_filter_pill_text'         => trim($this->shop_active_filter_pill_text),
            'css_var_shop_active_filter_pill_border'       => trim($this->shop_active_filter_pill_border),
            'css_var_shop_active_filter_pill_remove_hover' => trim($this->shop_active_filter_pill_remove_hover),
            'css_var_shop_clear_filters_color'             => trim($this->shop_clear_filters_color),
            'css_var_shop_clear_filters_hover_color'       => trim($this->shop_clear_filters_hover_color),
            'css_var_shop_active_filter_custom_css'        => trim($this->shop_active_filter_custom_css),
            'pagination_active_bg'        => trim($this->pagination_active_bg),
            'pagination_active_text'      => trim($this->pagination_active_text),
            'pagination_inactive_bg'      => trim($this->pagination_inactive_bg),
            'pagination_inactive_text'    => trim($this->pagination_inactive_text),
            'pagination_hover_bg'         => trim($this->pagination_hover_bg),
            'css_var_pagination_active_bg'        => trim($this->pagination_active_bg),
            'css_var_pagination_active_text'      => trim($this->pagination_active_text),
            'css_var_pagination_inactive_bg'      => trim($this->pagination_inactive_bg),
            'css_var_pagination_inactive_text'    => trim($this->pagination_inactive_text),
            'css_var_pagination_hover_bg'         => trim($this->pagination_hover_bg),
            'google_fonts_url'   => trim($this->google_fonts_url ?? ''),
            'google_analytics_id'=> trim($this->google_analytics_id ?? ''),
            'custom_js_loader'   => trim($this->custom_js_loader ?? ''),
            'sitewide_plugin_shortcode_enabled' => $this->sitewide_plugin_shortcode_enabled ? '1' : '0',
            'sitewide_plugin_shortcode'         => trim($this->sitewide_plugin_shortcode ?? ''),
            'store_maintenance_mode'            => $this->store_maintenance_mode ? '1' : '0',
            'store_maintenance_heading'         => trim($this->store_maintenance_heading) !== '' ? trim($this->store_maintenance_heading) : "We'll Be Back Soon",
            'store_maintenance_message'         => trim($this->store_maintenance_message) !== '' ? trim($this->store_maintenance_message) : 'Our store is currently undergoing scheduled maintenance. Please check back soon.',
            // Visperity AI Tools Integration (API v4)
            'visperity_dataset_api_key'    => trim($this->visperity_dataset_api_key),
            'visperity_api_secret_key'     => trim($this->visperity_api_secret_key),
            'visperity_api_base_url'       => rtrim(preg_replace('#/v4/?$#i', '', trim($this->visperity_api_base_url)) ?: \App\Services\VisperitySyncService::DEFAULT_API_BASE_URL, '/'),
            'visperity_index_new_pages'       => $this->visperity_index_new_pages       ? '1' : '0',
            'visperity_index_new_posts'       => $this->visperity_index_new_posts       ? '1' : '0',
            'visperity_index_new_products'    => $this->visperity_index_new_products    ? '1' : '0',
            'visperity_index_new_brands'      => $this->visperity_index_new_brands      ? '1' : '0',
            'visperity_index_new_categories'  => $this->visperity_index_new_categories  ? '1' : '0',
            'visperity_index_new_kb_articles' => $this->visperity_index_new_kb_articles ? '1' : '0',
            'visperity_patch_pages'           => $this->visperity_patch_pages           ? '1' : '0',
            'visperity_patch_posts'           => $this->visperity_patch_posts           ? '1' : '0',
            'visperity_patch_products'        => $this->visperity_patch_products        ? '1' : '0',
            'visperity_patch_brands'          => $this->visperity_patch_brands          ? '1' : '0',
            'visperity_patch_categories'      => $this->visperity_patch_categories      ? '1' : '0',
            'visperity_patch_kb_articles'     => $this->visperity_patch_kb_articles     ? '1' : '0',
            'timezone'           => $this->timezone,
            'enable_reviews'     => $this->enable_reviews ? '1' : '0',
            'third_party_reviews_js' => trim($this->third_party_reviews_js),
            'kb_custom_search_js' => trim($this->kb_custom_search_js),
            'file_icon_pack'     => $this->file_icon_pack,
            'product_image_orientation' => $this->product_image_orientation,
            'product_placeholder_type'      => $this->product_placeholder_type,
            'product_placeholder_path'      => trim($this->product_placeholder_path),
            'product_placeholder_cdn_url'   => trim($this->product_placeholder_cdn_url),
            'product_placeholder_svg_html'  => trim($this->product_placeholder_svg_html),
            'product_placeholder_s3_bucket' => trim($this->product_placeholder_s3_bucket),
            'product_placeholder_s3_key'    => trim($this->product_placeholder_s3_key),
            'product_placeholder_s3_secret' => trim($this->product_placeholder_s3_secret),
            'product_placeholder_s3_region' => trim($this->product_placeholder_s3_region) ?: 'us-east-1',
            'disable_shop_landing'      => $this->disable_shop_landing ? '1' : '0',
            'enable_advanced_shop_search' => $this->enable_advanced_shop_search ? '1' : '0',
            'enable_advanced_shop_search_attributes' => $this->enable_advanced_shop_search_attributes ? '1' : '0',
            'enable_abandoned_cart_reminder_1' => $this->enable_abandoned_cart_reminder_1 ? '1' : '0',
            'enable_abandoned_cart_reminder_2' => $this->enable_abandoned_cart_reminder_2 ? '1' : '0',
            'send_retail_registration_email'   => $this->send_retail_registration_email ? '1' : '0',
            'show_product_details_breadcrumbs'     => $this->show_product_details_breadcrumbs ? '1' : '0',
            'show_return_to_search_results'         => $this->show_return_to_search_results ? '1' : '0',
            'show_shop_breadcrumbs'                => $this->show_shop_breadcrumbs ? '1' : '0',
            'shop_disable_default_product_listing'  => $this->shop_disable_default_product_listing ? '1' : '0',
            'shop_hide_filters_until_applied'      => $this->shop_hide_filters_until_applied ? '1' : '0',
            'hide_catalog_brand_name'              => $this->hide_catalog_brand_name ? '1' : '0',
            'hide_zero_price_variants'             => $this->hide_zero_price_variants ? '1' : '0',
            'display_stock_25_plus'                => $this->display_stock_25_plus ? '1' : '0',
            'shop_header_custom_html'              => $this->shop_header_custom_html ?? '',
            'cart_show_sku'                        => $this->cart_show_sku ? '1' : '0',
            'cart_show_part_number'               => $this->cart_show_part_number ? '1' : '0',
            'cart_show_variant_name'               => $this->cart_show_variant_name ? '1' : '0',
            // Account Dashboard Tab Visibility
            'disable_account_downloads_tab' => $this->disable_account_downloads_tab ? '1' : '0',
            'disable_account_tickets_tab'   => $this->disable_account_tickets_tab   ? '1' : '0',
            // Checkout Field Visibility & Guest Checkout
            'checkout_hide_company_field'   => $this->checkout_hide_company_field   ? '1' : '0',
            'disable_guest_checkout'        => $this->disable_guest_checkout        ? '1' : '0',
            'checkout_show_subtotal'        => $this->checkout_show_subtotal        ? '1' : '0',
            'checkout_show_shipping'        => $this->checkout_show_shipping        ? '1' : '0',
            'checkout_show_tax'             => $this->checkout_show_tax             ? '1' : '0',
            'coupon_entry_position'         => $this->coupon_entry_position,
            // Two-Factor Authentication (2FA) & Security
            'enable_checkout_2fa'           => $this->enable_checkout_2fa           ? '1' : '0',
            'enable_login_2fa'              => $this->enable_login_2fa              ? '1' : '0',
            // Admin area button colours
            'admin_btn_primary_bg'       => trim($this->admin_btn_primary_bg)      ?: '#4f46e5',
            'admin_btn_primary_text'     => trim($this->admin_btn_primary_text)    ?: '#ffffff',
            'admin_btn_primary_hover_bg' => trim($this->admin_btn_primary_hover_bg)?: '#4338ca',
            'admin_btn_primary_border'   => trim($this->admin_btn_primary_border)  ?: '#4f46e5',
            // Sticky Header & Offset
            'top_nav_sticky'             => $this->top_nav_sticky ? '1' : '0',
            'sticky_body_offset'         => trim($this->sticky_body_offset) ?: '0px',
        ]);

        \App\Services\HeaderFooterCssManager::clearCompiledCssCache();

        // Explicitly clear the cache to ensure updates are visible on the next request
        CmsSetting::flushCache();

        // Apply the new timezone immediately for this request
        if (in_array($this->timezone, \DateTimeZone::listIdentifiers(), true)) {
            config(['app.timezone' => $this->timezone]);
            date_default_timezone_set($this->timezone);
        }

        $this->dispatch('toast', message: 'Settings saved successfully.', type: 'success');
        $this->dispatch('settings-saved');
    }

    /**
     * Returns true when the database contains demo-seeded records.
     * The admin "Purge Demo Content" banner is only shown when this is true.
     */
    public function getHasDemoContentProperty(): bool
    {
        return DemoPurgeService::hasDemoContent();
    }

    public function purgeDemoContent(): void
    {
        DemoPurgeService::purgeDemoContent();

        $this->confirmingDemoPurge = false;
        $this->dispatch('toast', message: 'All demo store content has been permanently deleted.', type: 'success');
    }

    public function clearLogo(): void
    {
        // Handle product placeholder image upload (local, s3, custom_s3)
        if ($this->product_placeholder_upload) {
            $path = $this->handleFileUpload(
                $this->product_placeholder_upload,
                $this->product_placeholder_type,
                'placeholders',
                $this->product_placeholder_s3_bucket,
                $this->product_placeholder_s3_key,
                $this->product_placeholder_s3_secret,
                $this->product_placeholder_s3_region
            );
            if ($path) {
                $this->product_placeholder_path = $path;
            }
            $this->product_placeholder_upload = null;
        }

        CmsSetting::setMany([
            'logo_type' => '',
            'logo_path' => '',
            'logo_cdn_url' => '',
            'logo_svg_html' => '',
        ]);
        $this->logo_type = '';
        $this->logo_path = '';
        $this->logo_cdn_url = '';
        $this->logo_svg_html = '';
        Cache::forget('cms_settings_all');
        $this->dispatch('toast', message: 'Logo cleared — default icon will be shown.', type: 'success');
    }

    public function clearFavicon(): void
    {
        // Handle product placeholder image upload (local, s3, custom_s3)
        if ($this->product_placeholder_upload) {
            $path = $this->handleFileUpload(
                $this->product_placeholder_upload,
                $this->product_placeholder_type,
                'placeholders',
                $this->product_placeholder_s3_bucket,
                $this->product_placeholder_s3_key,
                $this->product_placeholder_s3_secret,
                $this->product_placeholder_s3_region
            );
            if ($path) {
                $this->product_placeholder_path = $path;
            }
            $this->product_placeholder_upload = null;
        }

        CmsSetting::setMany([
            'favicon_type' => '',
            'favicon_path' => '',
            'favicon_cdn_url' => '',
            'favicon_svg_html' => '',
            'favicon_s3_bucket' => '',
            'favicon_s3_key' => '',
            'favicon_s3_secret' => '',
            'favicon_s3_region' => 'us-east-1',
        ]);
        $this->favicon_type = '';
        $this->favicon_path = '';
        $this->favicon_cdn_url = '';
        $this->favicon_svg_html = '';
        $this->favicon_s3_bucket = '';
        $this->favicon_s3_key = '';
        $this->favicon_s3_secret = '';
        $this->favicon_s3_region = 'us-east-1';
        $this->favicon_upload = null;
        Cache::forget('cms_settings_all');
        $this->dispatch('toast', message: 'Favicon cleared — default favicon.ico will be used.', type: 'success');
    }

    public function clearProductPlaceholder(): void
    {
        CmsSetting::setMany([
            'product_placeholder_type'      => '',
            'product_placeholder_path'      => '',
            'product_placeholder_cdn_url'   => '',
            'product_placeholder_svg_html'  => '',
            'product_placeholder_s3_bucket' => '',
            'product_placeholder_s3_key'    => '',
            'product_placeholder_s3_secret' => '',
            'product_placeholder_s3_region' => 'us-east-1',
        ]);
        $this->product_placeholder_type      = '';
        $this->product_placeholder_path      = '';
        $this->product_placeholder_cdn_url   = '';
        $this->product_placeholder_svg_html  = '';
        $this->product_placeholder_s3_bucket = '';
        $this->product_placeholder_s3_key    = '';
        $this->product_placeholder_s3_secret = '';
        $this->product_placeholder_s3_region = 'us-east-1';
        $this->product_placeholder_upload    = null;
        CmsSetting::flushCache();
        $this->dispatch('toast', message: 'Default product placeholder image cleared — built-in fallback will be used.', type: 'success');
    }

    public function clearBgImage(): void
    {
        $this->page_bg_image_type      = 'local';
        $this->page_bg_image_path      = '';
        $this->page_bg_image_url       = '';
        $this->page_bg_image_s3_bucket = '';
        $this->page_bg_image_s3_key    = '';
        $this->page_bg_image_s3_secret = '';
        $this->page_bg_image_s3_region = 'us-east-1';
        $this->page_bg_image_upload    = null;

        if ($this->page_bg_mode === 'image') {
            $this->page_bg_mode = 'default';
        }

        // Handle product placeholder image upload (local, s3, custom_s3)
        if ($this->product_placeholder_upload) {
            $path = $this->handleFileUpload(
                $this->product_placeholder_upload,
                $this->product_placeholder_type,
                'placeholders',
                $this->product_placeholder_s3_bucket,
                $this->product_placeholder_s3_key,
                $this->product_placeholder_s3_secret,
                $this->product_placeholder_s3_region
            );
            if ($path) {
                $this->product_placeholder_path = $path;
            }
            $this->product_placeholder_upload = null;
        }

        CmsSetting::setMany([
            'page_bg_mode'              => $this->page_bg_mode,
            'page_bg_image_type'        => 'local',
            'page_bg_image_path'        => '',
            'page_bg_image_url'         => '',
            'page_bg_image_s3_bucket'   => '',
            'page_bg_image_s3_key'      => '',
            'page_bg_image_s3_secret'   => '',
            'page_bg_image_s3_region'   => 'us-east-1',
        ]);

        HeaderFooterCssManager::clearCompiledCssCache();
        $this->dispatch('toast', message: 'Page background image settings cleared and reset to default.', type: 'success');
    }

    public function clearBgVideo(): void
    {
        $this->page_bg_video_type      = 'local';
        $this->page_bg_video_path      = '';
        $this->page_bg_video_url       = '';
        $this->page_bg_video_s3_bucket = '';
        $this->page_bg_video_s3_key    = '';
        $this->page_bg_video_s3_secret = '';
        $this->page_bg_video_s3_region = 'us-east-1';
        $this->page_bg_video_upload    = null;

        if ($this->page_bg_mode === 'video') {
            $this->page_bg_mode = 'default';
        }

        // Handle product placeholder image upload (local, s3, custom_s3)
        if ($this->product_placeholder_upload) {
            $path = $this->handleFileUpload(
                $this->product_placeholder_upload,
                $this->product_placeholder_type,
                'placeholders',
                $this->product_placeholder_s3_bucket,
                $this->product_placeholder_s3_key,
                $this->product_placeholder_s3_secret,
                $this->product_placeholder_s3_region
            );
            if ($path) {
                $this->product_placeholder_path = $path;
            }
            $this->product_placeholder_upload = null;
        }

        CmsSetting::setMany([
            'page_bg_mode'              => $this->page_bg_mode,
            'page_bg_video_type'        => 'local',
            'page_bg_video_path'        => '',
            'page_bg_video_url'         => '',
            'page_bg_video_s3_bucket'   => '',
            'page_bg_video_s3_key'      => '',
            'page_bg_video_s3_secret'   => '',
            'page_bg_video_s3_region'   => 'us-east-1',
        ]);

        HeaderFooterCssManager::clearCompiledCssCache();
        $this->dispatch('toast', message: 'Page background video settings cleared and reset to default.', type: 'success');
    }

    public function getVisperityConfiguredProperty(): bool
    {
        return trim($this->visperity_dataset_api_key) !== '' && trim($this->visperity_api_secret_key) !== '';
    }

    public function getVisperitySyncLogProperty()
    {
        try {
            if (!\Illuminate\Support\Facades\Schema::hasTable('visperity_sync_records')) {
                return collect();
            }
            return \App\Models\VisperitySyncRecord::orderByDesc('last_synced_at')
                ->orderByDesc('id')
                ->limit(25)
                ->get();
        } catch (\Throwable) {
            return collect();
        }
    }

    public function testVisperityConnection(): void
    {
        $result = app(\App\Services\VisperitySyncService::class)->testConnection(
            $this->visperity_api_secret_key,
            $this->visperity_dataset_api_key,
            $this->visperity_api_base_url
        );

        $this->visperityTestSuccess = (bool) ($result['success'] ?? false);
        $this->visperityTestMessage = (string) ($result['message'] ?? 'Unable to verify Visperity API connection.');
    }

    public function clearVisperitySyncLog(): void
    {
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('visperity_sync_records')) {
                \App\Models\VisperitySyncRecord::query()->delete();
            }
        } catch (\Throwable) {
            // ignore
        }

        $this->dispatch('toast', message: 'Visperity sync activity log cleared.', type: 'success');
    }

    public function openVisperityBulkSyncModal(): void
    {
        if (!$this->visperityConfigured) {
            $this->visperityBulkSyncSuccess = false;
            $this->visperityBulkSyncMessage = 'Please enter both your Dataset API Key and API Secret Key before indexing content.';
            $this->visperityBulkSyncErrors  = [];
            return;
        }

        $this->visperityEligibleCounts = app(\App\Services\VisperitySyncService::class)->getEligibleContentCounts();
        $this->visperityBulkSyncMode   = 'sync';
        $this->showVisperityBulkSyncModal = true;
    }

    public function closeVisperityBulkSyncModal(): void
    {
        $this->showVisperityBulkSyncModal = false;
    }

    public function confirmVisperityBulkSync(): void
    {
        if (!$this->visperityConfigured) {
            $this->showVisperityBulkSyncModal = false;
            $this->visperityBulkSyncSuccess   = false;
            $this->visperityBulkSyncMessage   = 'Please enter both your Dataset API Key and API Secret Key before indexing content.';
            return;
        }

        // Persist the currently entered Visperity API credentials so syncAllContent uses them immediately.
        // Handle product placeholder image upload (local, s3, custom_s3)
        if ($this->product_placeholder_upload) {
            $path = $this->handleFileUpload(
                $this->product_placeholder_upload,
                $this->product_placeholder_type,
                'placeholders',
                $this->product_placeholder_s3_bucket,
                $this->product_placeholder_s3_key,
                $this->product_placeholder_s3_secret,
                $this->product_placeholder_s3_region
            );
            if ($path) {
                $this->product_placeholder_path = $path;
            }
            $this->product_placeholder_upload = null;
        }

        CmsSetting::setMany([
            'visperity_dataset_api_key' => trim($this->visperity_dataset_api_key),
            'visperity_api_secret_key'  => trim($this->visperity_api_secret_key),
            'visperity_api_base_url'    => trim($this->visperity_api_base_url) ?: \App\Services\VisperitySyncService::DEFAULT_API_BASE_URL,
        ]);

        $mode   = $this->visperityBulkSyncMode === 'replace' ? 'replace' : 'sync';
        $result = app(\App\Services\VisperitySyncService::class)->syncAllContent($mode);

        $this->showVisperityBulkSyncModal = false;
        $this->visperityBulkSyncSuccess   = (bool) ($result['success'] ?? false);
        $this->visperityBulkSyncMessage   = (string) ($result['message'] ?? 'Bulk sync completed.');
        $this->visperityBulkSyncErrors    = is_array($result['errors'] ?? null) ? $result['errors'] : [];

        $this->dispatch(
            'toast',
            message: $this->visperityBulkSyncMessage,
            type: $this->visperityBulkSyncSuccess ? 'success' : 'error'
        );
    }

    public string $shortcodeSearchScope = 'all';
    public string $shortcodeSearchQuery = '';

    public function render()
    {
        return view('livewire.admin-settings', [
            'timezoneGroups' => TimezoneHelper::grouped(),
            'displayPlugins' => \App\Models\Plugin::where('type', 'display')->get(),
        ])->layout('layouts.app');
    }
}
