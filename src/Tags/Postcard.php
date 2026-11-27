<?php

namespace Urgesta\Postcard\Tags;

use Statamic\Facades\Entry;
use Statamic\Tags\Tags;
use Urgesta\Postcard\MetaTags;

class Postcard extends Tags
{
    protected static $handle = 'postcard';

    /** {{ postcard:meta }} prints the image meta tags for the current entry, or for id="..." */
    public function meta()
    {
        $id = $this->params->get('id') ?? $this->context->get('id');
        $entry = $id ? Entry::find($id) : null;

        return app(MetaTags::class)->html($entry);
    }
}
