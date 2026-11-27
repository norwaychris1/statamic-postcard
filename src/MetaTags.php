<?php

namespace Urgesta\Postcard;

use Statamic\Contracts\Entries\Entry;

/** Builds the share image meta tags. Shared by the Antlers tag and the Blade component. */
class MetaTags
{
    public function __construct(private Generator $generator, private array $config) {}

    public function html(?Entry $entry): string
    {
        if (! $entry || ! ($asset = $this->generator->assetFor($entry))) {
            return '';
        }
        $url = e($asset->absoluteUrl());
        $w = (int) ($this->config['width'] ?? 1200);
        $h = (int) ($this->config['height'] ?? 630);

        return implode("\n", [
            '<meta property="og:image" content="'.$url.'">',
            '<meta property="og:image:width" content="'.$w.'">',
            '<meta property="og:image:height" content="'.$h.'">',
            '<meta name="twitter:card" content="summary_large_image">',
            '<meta name="twitter:image" content="'.$url.'">',
        ]);
    }
}
