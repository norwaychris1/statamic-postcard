<?php

namespace Urgesta\Postcard\Tests;

use Illuminate\Support\Facades\File;
use Statamic\Facades\AssetContainer;
use Statamic\Facades\Collection;
use Statamic\Testing\AddonTestCase;
use Statamic\Testing\Concerns\PreventsSavingStacheItemsToDisk;
use Urgesta\Postcard\ServiceProvider;

abstract class TestCase extends AddonTestCase
{
    use PreventsSavingStacheItemsToDisk;

    protected string $addonServiceProvider = ServiceProvider::class;

    protected string $diskRoot;

    protected function setUp(): void
    {
        parent::setUp();

        $this->diskRoot = sys_get_temp_dir().'/postcard-assets-'.uniqid();
        File::makeDirectory($this->diskRoot, 0777, true);
        config([
            'filesystems.disks.postcard_test' => ['driver' => 'local', 'root' => $this->diskRoot, 'url' => '/assets'],
            'app.key' => 'base64:'.base64_encode(str_repeat('k', 32)),
            'app.cipher' => 'AES-256-CBC',
            'postcard.collections' => ['pages'],
            'postcard.asset_container' => 'assets',
            'postcard.site_name' => 'Test Site',
        ]);
        // The container is read through the config, so rebuild the singletons that copied it.
        foreach ([\Urgesta\Postcard\ImageMaker::class, \Urgesta\Postcard\Generator::class, \Urgesta\Postcard\MetaTags::class] as $c) {
            $this->app->forgetInstance($c);
        }

        AssetContainer::make('assets')->disk('postcard_test')->save();
        Collection::make('pages')->routes('/{slug}')->save();
        Collection::make('notes')->routes('/n/{slug}')->save();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->diskRoot);
        parent::tearDown();
    }
}
