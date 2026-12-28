<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Stores the single website-wide branding and search metadata snapshot.
 */
#[Fillable([
    'brand_title',
    'brand_subtitle',
    'logo_path',
    'home_title_en',
    'home_title_bg',
    'page_title_suffix',
    'meta_description_en',
    'meta_description_bg',
    'meta_keywords_en',
    'meta_keywords_bg',
    'og_image_path',
    'copyright_holder',
    'theme_slug',
    'registration_enabled',
    'require_email_verification',
    'hosting_banner_enabled',
    'web_client_url',
    'launch_at',
    'terms_of_sale_page_id',
    'revision',
    'updated_by_administrator_id',
])]
final class WebsiteSetting extends Model
{
    /**
     * Casts the optimistic revision to a stable integer.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'revision' => 'integer',
            'registration_enabled' => 'boolean',
            'require_email_verification' => 'boolean',
            'hosting_banner_enabled' => 'boolean',
            'launch_at' => 'immutable_datetime',
            'terms_of_sale_page_id' => 'integer',
        ];
    }
}
