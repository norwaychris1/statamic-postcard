<?php

namespace Urgesta\Postcard\Tests;

use Statamic\Facades\User;
use Statamic\Facades\YAML;
use Urgesta\Postcard\Settings;

class SettingsTest extends TestCase
{
    private function blueprintFields(): array
    {
        $yaml = YAML::file(__DIR__.'/../resources/blueprints/settings.yaml')->parse();
        $handles = [];
        foreach ($yaml['tabs'] as $tab) {
            foreach ($tab['sections'] as $section) {
                foreach ($section['fields'] as $field) {
                    $handles[] = $field['handle'];
                }
            }
        }

        return $handles;
    }

    public function test_blueprint_has_the_promised_fields(): void
    {
        $handles = $this->blueprintFields();
        foreach (['background_color', 'text_color', 'title_font_size', 'site_font_size', 'logo', 'image_field', 'collections', 'site_name', 'published_only'] as $h) {
            $this->assertContains($h, $handles);
        }
        $this->assertSame([], array_diff(Settings::KEYS, $handles));
    }

    public function test_settings_default_to_the_config_file(): void
    {
        $this->assertSame('#1f2a44', Settings::resolved()['background_color']);
        $this->assertSame(['pages'], Settings::resolved()['collections']);
    }

    public function test_saved_settings_override_the_config(): void
    {
        $addon = \Statamic\Facades\Addon::get('urgesta/postcard');
        $this->assertNotNull($addon, 'The addon should be known to Statamic');
        $addon->settings()->set(['background_color' => '#aa0000', 'title_font_size' => 50, 'collections' => ['notes'], 'published_only' => false])->save();
        try {
            $resolved = Settings::resolved();
            $this->assertSame('#aa0000', $resolved['background_color']);
            $this->assertSame(50, $resolved['title_font_size']);
            $this->assertSame(['notes'], $resolved['collections']);
            $this->assertFalse($resolved['published_only']);
            $this->assertSame('#ffffff', $resolved['text_color']);
        } finally {
            $addon->settings()->delete();
        }
    }

    public function test_preview_route_returns_a_png_for_a_signed_in_user(): void
    {
        $user = User::make()->makeSuper()->email('a@example.test')->save();
        $response = $this->actingAs($user)->get('/cp/postcard/preview?background_color=%23336699&title=Hello');
        $response->assertOk();
        $this->assertStringStartsWith('image/png', $response->headers->get('Content-Type'));
        $info = getimagesizefromstring($response->getContent());
        $this->assertSame([1200, 630], [$info[0], $info[1]]);
    }

    public function test_preview_query_changes_the_picture_and_bad_values_are_ignored(): void
    {
        $user = User::make()->makeSuper()->email('a@example.test')->save();
        $a = $this->actingAs($user)->get('/cp/postcard/preview?background_color=%23336699')->getContent();
        $b = $this->actingAs($user)->get('/cp/postcard/preview?background_color=%23993333')->getContent();
        $bad = $this->actingAs($user)->get('/cp/postcard/preview?background_color=javascript&title_font_size=999999')->getContent();
        $default = $this->actingAs($user)->get('/cp/postcard/preview')->getContent();
        $this->assertNotSame($a, $b);
        $this->assertNotSame($bad, $a);
        $this->assertNotNull(getimagesizefromstring($bad));
        $this->assertNotNull(getimagesizefromstring($default));
    }

    public function test_preview_route_refuses_a_guest(): void
    {
        $response = $this->get('/cp/postcard/preview');
        $this->assertNotSame(200, $response->getStatusCode());
    }

    public function test_preview_image_in_the_settings_page_uses_the_control_panel_route(): void
    {
        $blueprint = \Statamic\Facades\Addon::get('urgesta/postcard')->settingsBlueprint();
        $html = $blueprint->field('preview')->config()['html'];
        $this->assertStringContainsString('src="'.e(cp_route('postcard.preview')).'"', $html);
    }
}
