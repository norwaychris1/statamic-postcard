<?php

namespace Urgesta\Postcard\Listeners;

use Statamic\Events\EntrySaved;
use Urgesta\Postcard\Generator;

class GenerateOnSave
{
    public function __construct(private Generator $generator) {}

    public function handle(EntrySaved $event): void
    {
        $entry = $event->entry;
        if ($this->generator->enabledFor($entry)) {
            $this->generator->generate($entry);
        }
    }
}
