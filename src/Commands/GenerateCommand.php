<?php

namespace Urgesta\Postcard\Commands;

use Illuminate\Console\Command;
use Statamic\Console\RunsInPlease;
use Statamic\Facades\Entry;
use Urgesta\Postcard\Generator;

class GenerateCommand extends Command
{
    use RunsInPlease;

    protected $name = 'postcard:generate';

    protected $description = 'Draw share images for existing entries in the collections set in config/postcard.php';

    protected $signature = 'postcard:generate {--collection=* : Only these collection handles}';

    public function handle(Generator $generator): int
    {
        $chosen = (array) (\Urgesta\Postcard\Settings::resolved()['collections'] ?? []);
        $collections = $this->option('collection') ?: $chosen;
        if (! $collections) {
            $this->warn('No collections set. Pick them on the Where tab of the Postcard settings page, or add handles to "collections" in config/postcard.php.');

            return self::SUCCESS;
        }
        if (! $generator->container()) {
            $this->error('Asset container "'.(\Urgesta\Postcard\Settings::resolved()['asset_container'] ?? 'assets').'" was not found.');

            return self::FAILURE;
        }

        $made = 0;
        foreach ($collections as $handle) {
            if (! in_array($handle, $chosen, true)) {
                $this->warn("Skipped \"$handle\": it is not one of the collections chosen in the Postcard settings.");

                continue;
            }
            foreach (Entry::query()->where('collection', $handle)->get() as $entry) {
                if ($generator->enabledFor($entry) && $generator->generate($entry)) {
                    $made++;
                }
            }
        }
        $this->info("Made $made share image".($made === 1 ? '' : 's').'.');

        return self::SUCCESS;
    }
}
