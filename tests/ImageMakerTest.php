<?php

namespace Urgesta\Postcard\Tests;

use PHPUnit\Framework\TestCase;
use Urgesta\Postcard\ImageMaker;

class ImageMakerTest extends TestCase
{
    private function info(string $png): array
    {
        return getimagesizefromstring($png);
    }

    public function test_output_is_a_1200_by_630_png(): void
    {
        $png = (new ImageMaker)->make('A short title', null, 'My Site');
        $this->assertSame("\x89PNG\r\n\x1a\n", substr($png, 0, 8));
        $info = $this->info($png);
        $this->assertSame(1200, $info[0]);
        $this->assertSame(630, $info[1]);
        $this->assertSame(IMAGETYPE_PNG, $info[2]);
        $this->assertNotFalse(imagecreatefromstring($png));
    }

    public function test_long_titles_wrap_within_the_frame(): void
    {
        $maker = new ImageMaker;
        $font = __DIR__.'/../resources/fonts/Inter-Bold.otf';
        $title = str_repeat('How to plan a garden that grows food all year round ', 6);
        $lines = $maker->wrap(trim($title), $font, 68, 1060);
        $this->assertGreaterThan(1, count($lines));
        foreach ($lines as $line) {
            $this->assertLessThanOrEqual(1060, $maker->width($line, $font, 68));
        }
        $this->assertSame(1200, $this->info($maker->make($title))[0]);
    }

    public function test_one_enormous_word_is_split_not_overflowed(): void
    {
        $maker = new ImageMaker;
        $font = __DIR__.'/../resources/fonts/Inter-Bold.otf';
        foreach ($maker->wrap(str_repeat('W', 80), $font, 68, 1060) as $line) {
            $this->assertLessThanOrEqual(1060, $maker->width($line, $font, 68));
        }
        $this->assertSame(630, $this->info($maker->make(str_repeat('W', 400)))[1]);
    }

    public function test_missing_or_broken_image_falls_back(): void
    {
        $bad = sys_get_temp_dir().'/postcard-bad-'.uniqid().'.jpg';
        file_put_contents($bad, 'not an image');
        try {
            $maker = new ImageMaker(['background_image' => '/no/such/file.jpg', 'logo' => $bad]);
            $png = $maker->make('Title', '/no/such/entry-image.png');
            $this->assertSame(1200, $this->info($png)[0]);
            $this->assertSame($png, (new ImageMaker)->make('Title'));
        } finally {
            unlink($bad);
        }
    }

    public function test_entry_image_is_drawn_when_present(): void
    {
        $pic = imagecreatetruecolor(200, 200);
        imagefill($pic, 0, 0, imagecolorallocate($pic, 255, 0, 0));
        $path = sys_get_temp_dir().'/postcard-pic-'.uniqid().'.png';
        imagepng($pic, $path);
        try {
            $maker = new ImageMaker;
            $with = $maker->make('Title', $path);
            $this->assertNotSame($maker->make('Title'), $with);
            $im = imagecreatefromstring($with);
            $rgb = imagecolorat($im, 1000, 300);
            $this->assertSame(255, ($rgb >> 16) & 0xFF);
        } finally {
            unlink($path);
        }
    }

    public function test_bad_colour_is_refused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new ImageMaker(['background_color' => 'blue']))->make('x');
    }

    public function test_drawn_title_stays_inside_the_padding_at_every_length(): void
    {
        // Solid background and no site name, so any pixel outside the padded box that is not
        // the background colour is text that ran off.
        $maker = new ImageMaker(['background_color' => '#000000', 'text_color' => '#ffffff', 'site_name' => '']);
        $pad = 70;
        foreach ([40, 120, 240] as $length) {
            $title = mb_substr(str_repeat('Wonderful planning notes for long winter evenings ', 8), 0, $length);
            $img = imagecreatefromstring($maker->make($title, null, ''));
            foreach ([[0, 0, 1200, $pad - 4], [0, 630 - $pad + 4, 1200, 630], [0, 0, $pad - 4, 630], [1200 - $pad + 4, 0, 1200, 630]] as [$x1, $y1, $x2, $y2]) {
                for ($x = $x1; $x < $x2; $x += 2) {
                    for ($y = $y1; $y < $y2; $y += 2) {
                        $this->assertSame(0, imagecolorat($img, $x, $y) & 0xFFFFFF, "Text outside the frame at $x,$y for a $length character title");
                    }
                }
            }
        }
    }

    public function test_a_title_over_240_characters_ends_with_an_ellipsis_on_a_word_break(): void
    {
        $maker = new ImageMaker;
        $clean = $maker->cleanTitle(trim(str_repeat('Planting notes for small gardens ', 10)));
        $this->assertLessThanOrEqual(240, mb_strlen($clean));
        $this->assertStringEndsWith('gardens…', $clean);
        $this->assertSame('Short  title', str_replace(' ', '  ', $maker->cleanTitle("  Short \n title ")));
        $this->assertSame(1200, getimagesizefromstring($maker->make(str_repeat('word ', 100)))[0]);
    }
}
