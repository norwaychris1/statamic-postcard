<?php

namespace Urgesta\Postcard\Http;

use Illuminate\Http\Request;
use Urgesta\Postcard\ImageMaker;
use Urgesta\Postcard\Settings;

/** Draws a sample image from the saved settings. Optional query values try a change before saving it. */
class PreviewController
{
    public function __invoke(Request $request)
    {
        $config = Settings::resolved();

        $hex = '/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/';
        foreach (['background_color', 'text_color'] as $key) {
            $value = $request->query($key);
            if (is_string($value) && preg_match($hex, $value)) {
                $config[$key] = $value;
            }
        }
        foreach (['title_font_size' => [24, 120], 'site_font_size' => [14, 60]] as $key => [$min, $max]) {
            $value = $request->query($key);
            if (is_numeric($value)) {
                $config[$key] = max($min, min($max, (int) $value));
            }
        }

        $title = $request->query('title');
        $title = is_string($title) && $title !== '' ? mb_substr($title, 0, 240) : 'Your page title goes here and wraps to fit';
        $site = $config['site_name'] ?? config('app.name', 'Your site');

        return response((new ImageMaker($config))->make($title, null, $site), 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'no-store',
        ]);
    }
}
