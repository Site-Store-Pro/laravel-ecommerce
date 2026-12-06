<?php

namespace App\Models;

use App\Traits\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CmsModal extends Model
{
    use HasTranslations;

    protected $table = 'cms_modals';

    protected array $translatable = ['title', 'body'];

    protected $fillable = [
        'title',
        'show_title',
        'body',
        'position',
        'max_width',
        'bg_color',
        'custom_css',
        'cookie_name',
        'cookie_lifetime',
        'auto_open',
        'open_delay',
        'auto_close',
        'auto_close_seconds',
        'overlay_dismissible',
        'backdrop_blur',
        'show_close_button',
        'trigger_selector',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'show_title'          => 'boolean',
        'auto_open'           => 'boolean',
        'auto_close'          => 'boolean',
        'overlay_dismissible' => 'boolean',
        'backdrop_blur'       => 'boolean',
        'show_close_button'   => 'boolean',
        'is_active'           => 'boolean',
        'cookie_lifetime'     => 'integer',
        'open_delay'          => 'integer',
        'auto_close_seconds'  => 'integer',
        'sort_order'          => 'integer',
    ];

    /**
     * The cookie key used to track whether this modal has been dismissed.
     * Falls back to cms_modal_{id} if no custom name is set.
     */
    public function cookieKey(): string
    {
        return !empty($this->cookie_name) ? $this->cookie_name : "cms_modal_{$this->id}";
    }

    /** All translations for this modal. */
    public function translations(): HasMany
    {
        return $this->hasMany(CmsModalTranslation::class, 'cms_modal_id');
    }
}
