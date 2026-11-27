<?php

return [
    // Image size in pixels. 1200 x 630 suits Facebook, LinkedIn and X.
    'width' => 1200,
    'height' => 630,

    // Background: a hex colour, and optionally a path to an image drawn over it (cropped to fit).
    'background_color' => '#1f2a44',
    'background_image' => null,

    // Text.
    'text_color' => '#ffffff',
    'title_font_size' => 68,
    'site_font_size' => 30,
    'padding' => 70,
    'site_name' => null, // falls back to the Statamic site name

    // Optional logo (png or jpg path), drawn top left, scaled to this height.
    'logo' => null,
    'logo_height' => 64,

    // Field on the entry that holds an optional picture, drawn on the right.
    'image_field' => 'image',

    // Collection handles that get an image when an entry is saved. An empty list means no collection does.
    'collections' => [],

    // Where the images go: an asset container handle and a folder inside it.
    'asset_container' => 'assets',
    'folder' => 'postcard',

    // Only published entries get an image. Set to false to draw drafts too.
    'published_only' => true,
];
