<?php

namespace Urgesta\Postcard\Listeners;

use Statamic\Events\EntryDeleted;
use Urgesta\Postcard\Generator;

/** Removes an entry's share image when the entry is deleted, so no orphan assets are left behind. */
class DeleteOnDelete
{
    public function __construct(private Generator $generator) {}

    public function handle(EntryDeleted $event): void
    {
        $this->generator->delete($event->entry);
    }
}
