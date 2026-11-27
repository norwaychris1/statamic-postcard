<?php

namespace Urgesta\Postcard;

use Statamic\Contracts\Entries\Entry;
use Statamic\Facades\AssetContainer;
use Statamic\Facades\Site;

/**
 * Makes or refreshes the share image of one entry and knows where it lives.
 */
class Generator
{
    public function __construct(private ImageMaker $maker, private array $config) {}

    public function enabledFor(Entry $entry): bool
    {
        if (! in_array($entry->collectionHandle(), (array) ($this->config['collections'] ?? []), true)) {
            return false;
        }

        return ! ($this->config['published_only'] ?? true) || $entry->published();
    }

    /** Path inside the asset container, the same every time for the same entry. */
    public function pathFor(Entry $entry): string
    {
        $folder = trim((string) ($this->config['folder'] ?? 'postcard'), '/');
        $name = preg_replace('/[^A-Za-z0-9_-]+/', '-', $entry->id());

        return $folder.'/'.$entry->collectionHandle().'/'.$name.'.png';
    }

    public function container()
    {
        return AssetContainer::findByHandle($this->config['asset_container'] ?? 'assets');
    }

    /** The saved image as an asset, or null when none has been drawn yet. */
    public function assetFor(Entry $entry)
    {
        return $this->container()?->asset($this->pathFor($entry));
    }

    /** Draw the image and store it. Returns the asset, or null if the container is missing. */
    public function generate(Entry $entry)
    {
        $container = $this->container();
        if (! $container) {
            return null;
        }

        $png = $this->maker->make(
            (string) $entry->get('title'),
            $this->entryImagePath($entry),
            $this->config['site_name'] ?? ($entry->site() ?? Site::current())->name()
        );

        $path = $this->pathFor($entry);
        $container->disk()->put($path, $png);

        $asset = $container->asset($path) ?? $container->makeAsset($path);
        $asset->hydrate();
        $asset->save();

        return $asset;
    }

    /** Remove the saved image of an entry, if there is one. */
    public function delete(Entry $entry): void
    {
        $this->assetFor($entry)?->delete();
    }

    /** Local file path of the picture in the configured field, if it is a local asset. */
    private function entryImagePath(Entry $entry): ?string
    {
        $field = $this->config['image_field'] ?? null;
        $value = $field ? $entry->get($field) : null;
        if (is_array($value)) {
            $value = $value[0] ?? null;
        }
        if (! is_string($value) || $value === '') {
            return null;
        }

        $asset = \Statamic\Facades\Asset::find($value);
        if (! $asset) {
            return null;
        }
        try {
            $path = $asset->resolvedPath();
        } catch (\Throwable) {
            return null;
        }

        return is_string($path) && is_file($path) ? $path : null;
    }
}
