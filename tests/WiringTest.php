<?php

namespace Urgesta\Postcard\Tests;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Blade;
use Statamic\Statamic;
use Statamic\Facades\Entry;
use Urgesta\Postcard\Generator;

class WiringTest extends TestCase
{
    private function entry(string $collection, string $id, string $title, bool $published = true)
    {
        $entry = Entry::make()->id($id)->collection($collection)->slug($id)->published($published)->data(['title' => $title]);
        $entry->save();

        return $entry;
    }

    private function png(string $path): ?string
    {
        return is_file($this->diskRoot.'/'.$path) ? file_get_contents($this->diskRoot.'/'.$path) : null;
    }

    public function test_saving_an_entry_in_a_chosen_collection_draws_its_image(): void
    {
        $this->entry('pages', 'abc', 'Hello world');
        $png = $this->png('postcard/pages/abc.png');
        $this->assertNotNull($png);
        $this->assertSame([1200, 630], array_slice(getimagesizefromstring($png), 0, 2));
        $this->assertNotNull(app(Generator::class)->assetFor(Entry::find('abc')));
    }

    public function test_saving_again_refreshes_the_image(): void
    {
        $entry = $this->entry('pages', 'abc', 'First title');
        $first = $this->png('postcard/pages/abc.png');
        $entry->set('title', 'A completely different title')->save();
        $this->assertNotSame($first, $this->png('postcard/pages/abc.png'));
    }

    public function test_other_collections_and_drafts_are_left_alone(): void
    {
        $this->entry('notes', 'n1', 'Not chosen');
        $this->entry('pages', 'd1', 'Draft', false);
        $this->assertNull($this->png('postcard/notes/n1.png'));
        $this->assertNull($this->png('postcard/pages/d1.png'));
    }

    public function test_antlers_tag_prints_the_image_tags(): void
    {
        $this->entry('pages', 'abc', 'Hello');
        $html = (string) Statamic::tag('postcard:meta')->context(['id' => 'abc'])->fetch();
        $this->assertStringContainsString('<meta property="og:image" content="http://localhost/assets/postcard/pages/abc.png">', $html);
        $this->assertStringContainsString('<meta property="og:image:width" content="1200">', $html);
        $this->assertStringContainsString('<meta property="og:image:height" content="630">', $html);
        $this->assertStringContainsString('<meta name="twitter:image" content="http://localhost/assets/postcard/pages/abc.png">', $html);
    }

    public function test_tag_prints_nothing_when_there_is_no_image(): void
    {
        $this->entry('notes', 'n1', 'Not chosen');
        $this->assertSame('', trim((string) Statamic::tag('postcard:meta')->context(['id' => 'n1'])->fetch()));
        $this->assertSame('', trim((string) Statamic::tag('postcard:meta')->fetch()));
    }

    public function test_antlers_tag_takes_an_id_parameter(): void
    {
        $this->entry('pages', 'abc', 'Hello');
        $html = (string) Statamic::tag('postcard:meta')->params(['id' => 'abc'])->fetch();
        $this->assertStringContainsString('og:image" content="http://localhost/assets/postcard/pages/abc.png"', $html);
    }

    public function test_blade_component_prints_the_same_tags(): void
    {
        $this->entry('pages', 'abc', 'Hello');
        $html = Blade::render('<x-postcard-meta id="abc" />');
        $this->assertStringContainsString('og:image" content="http://localhost/assets/postcard/pages/abc.png"', $html);
        $this->assertStringContainsString('og:image:width', $html);
        $this->assertStringContainsString('og:image:height', $html);
        $this->assertStringContainsString('twitter:image"', $html);
    }

    public function test_command_draws_images_for_existing_entries(): void
    {
        $this->entry('pages', 'a1', 'One');
        $this->entry('pages', 'a2', 'Two');
        unlink($this->diskRoot.'/postcard/pages/a1.png');
        unlink($this->diskRoot.'/postcard/pages/a2.png');

        $this->assertSame(0, Artisan::call('postcard:generate'));
        $this->assertStringContainsString('Made 2 share images.', Artisan::output());
        $this->assertNotNull($this->png('postcard/pages/a1.png'));
        $this->assertNotNull($this->png('postcard/pages/a2.png'));
    }

    public function test_command_says_so_when_no_collections_are_set(): void
    {
        config(['postcard.collections' => []]);
        $this->assertSame(0, Artisan::call('postcard:generate'));
        $this->assertStringContainsString('No collections set', Artisan::output());
    }

    public function test_command_fails_clearly_without_the_container(): void
    {
        config(['postcard.asset_container' => 'nope']);
        $this->app->forgetInstance(Generator::class);
        $this->assertSame(1, Artisan::call('postcard:generate'));
    }

    public function test_deleting_an_entry_removes_its_image(): void
    {
        $entry = $this->entry('pages', 'gone', 'Soon deleted');
        $this->assertNotNull($this->png('postcard/pages/gone.png'));
        $entry->delete();
        $this->assertNull($this->png('postcard/pages/gone.png'));
        $this->assertNull(app(Generator::class)->assetFor($entry));
    }

    public function test_command_skips_a_collection_that_is_not_chosen(): void
    {
        $this->entry('notes', 'n2', 'Not chosen');
        $this->assertSame(0, Artisan::call('postcard:generate', ['--collection' => ['notes']]));
        $output = Artisan::output();
        $this->assertStringContainsString('Skipped "notes"', $output);
        $this->assertStringContainsString('Made 0 share images.', $output);
        $this->assertNull($this->png('postcard/notes/n2.png'));
    }
}
