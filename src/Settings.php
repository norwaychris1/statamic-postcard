<?php

namespace Urgesta\Postcard;

use Statamic\Facades\Addon;
use Statamic\Facades\Asset;

/** The addon config with the values saved on the control panel settings page laid over it. */
class Settings
{
    public const KEYS = [
        'background_color', 'text_color', 'title_font_size', 'site_font_size', 'site_name',
        'image_field', 'collections', 'published_only',
    ];

    public static function resolved(): array
    {
        $config = config('postcard', []);
        $saved = self::saved();

        foreach (self::KEYS as $key) {
            if (array_key_exists($key, $saved) && $saved[$key] !== null && $saved[$key] !== '' && $saved[$key] !== []) {
                $config[$key] = $saved[$key];
            }
        }
        // Saved values can come back as text, and the sizes must be numbers.
        foreach (['title_font_size', 'site_font_size'] as $key) {
            $config[$key] = (int) $config[$key];
        }
        // A published_only of false must win, so it is checked apart from the empty test above.
        if (array_key_exists('published_only', $saved) && is_bool($saved['published_only'])) {
            $config['published_only'] = $saved['published_only'];
        }

        $logo = $saved['logo'] ?? null;
        $logo = is_array($logo) ? ($logo[0] ?? null) : $logo;
        if (is_string($logo) && $logo !== '' && ($asset = Asset::find($logo))) {
            try {
                $config['logo'] = $asset->resolvedPath();
            } catch (\Throwable) {
                // Keep the config value.
            }
        }

        return $config;
    }

    public static function saved(): array
    {
        try {
            $addon = Addon::get('urgesta/postcard');

            return $addon ? ($addon->settings()->raw() ?? []) : [];
        } catch (\Throwable) {
            return [];
        }
    }
}
