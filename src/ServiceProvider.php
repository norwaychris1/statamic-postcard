<?php

namespace Urgesta\Postcard;

use Illuminate\Support\Facades\Blade;
use Statamic\Events\EntryDeleted;
use Statamic\Events\EntrySaved;
use Statamic\Facades\YAML;
use Statamic\Providers\AddonServiceProvider;
use Statamic\Statamic;
use Urgesta\Postcard\Commands\GenerateCommand;
use Urgesta\Postcard\Components\Meta;
use Urgesta\Postcard\Listeners\DeleteOnDelete;
use Urgesta\Postcard\Listeners\GenerateOnSave;
use Urgesta\Postcard\Tags\Postcard;

class ServiceProvider extends AddonServiceProvider
{
    protected $tags = [Postcard::class];

    protected $commands = [GenerateCommand::class];

    protected $listen = [
        EntrySaved::class => [GenerateOnSave::class],
        EntryDeleted::class => [DeleteOnDelete::class],
    ];

    public function register()
    {
        parent::register();

        $this->mergeConfigFrom(__DIR__.'/../config/postcard.php', 'postcard');

        $this->app->singleton(ImageMaker::class, fn () => new ImageMaker(Settings::resolved()));
        $this->app->singleton(Generator::class, fn ($app) => new Generator($app->make(ImageMaker::class), Settings::resolved()));
        $this->app->singleton(MetaTags::class, fn ($app) => new MetaTags($app->make(Generator::class), Settings::resolved()));
    }

    public function bootAddon()
    {
        $this->publishes([
            __DIR__.'/../config/postcard.php' => config_path('postcard.php'),
        ], 'postcard-config');

        Blade::component('postcard-meta', Meta::class);

        // The preview image address follows the control panel route, so it works when a site
        // moves the control panel away from /cp. This replaces the blueprint Statamic loads itself.
        $this->registerSettingsBlueprint(function () {
            $blueprint = YAML::file(__DIR__.'/../resources/blueprints/settings.yaml')->parse();
            $html = $blueprint['tabs']['preview']['sections'][0]['fields'][0]['field']['html'] ?? null;
            if (is_string($html)) {
                $blueprint['tabs']['preview']['sections'][0]['fields'][0]['field']['html'] =
                    str_replace('/cp/postcard/preview', e(Statamic::cpRoute('postcard.preview')), $html);
            }

            return $blueprint;
        });
    }
}
