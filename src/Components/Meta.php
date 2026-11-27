<?php

namespace Urgesta\Postcard\Components;

use Illuminate\View\Component;
use Statamic\Facades\Entry;
use Urgesta\Postcard\MetaTags;

/** <x-postcard-meta :id="$id" /> in a Blade layout. */
class Meta extends Component
{
    public function __construct(public ?string $id = null) {}

    public function render()
    {
        $entry = $this->id ? Entry::find($this->id) : null;
        $html = app(MetaTags::class)->html($entry);

        return fn () => $html;
    }
}
