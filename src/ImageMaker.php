<?php

namespace Urgesta\Postcard;

use GdImage;
use InvalidArgumentException;
use RuntimeException;

/**
 * Draws a share image with PHP's GD. Knows nothing about Statamic, so it can be tested alone.
 */
class ImageMaker
{
    private array $config;

    public function __construct(array $config = [])
    {
        $defaults = require __DIR__.'/../config/postcard.php';
        $this->config = array_merge($defaults, array_filter($config, fn ($v) => $v !== null));

        if (! extension_loaded('gd')) {
            throw new RuntimeException('Postcard needs the PHP GD extension.');
        }
    }

    /**
     * @param  string  $title  Entry title.
     * @param  string|null  $imagePath  Optional picture on the entry. A missing or unreadable file is ignored.
     * @return string PNG bytes
     */
    public function make(string $title, ?string $imagePath = null, ?string $siteName = null): string
    {
        $w = (int) $this->config['width'];
        $h = (int) $this->config['height'];
        $pad = (int) $this->config['padding'];

        $img = imagecreatetruecolor($w, $h);
        imagealphablending($img, true);

        [$r, $g, $b] = $this->rgb($this->config['background_color']);
        imagefilledrectangle($img, 0, 0, $w, $h, imagecolorallocate($img, $r, $g, $b));

        if ($bg = $this->load($this->config['background_image'])) {
            $this->cover($img, $bg, 0, 0, $w, $h);
            // Darken so the text stays readable.
            imagefilledrectangle($img, 0, 0, $w, $h, imagecolorallocatealpha($img, $r, $g, $b, 40));
        }

        $textRight = $w - $pad;
        if ($pic = $this->load($imagePath)) {
            $picW = (int) round($w * 0.30);
            $picH = $h - 2 * $pad;
            $this->cover($img, $pic, $w - $pad - $picW, $pad, $picW, $picH);
            $textRight = $w - $pad - $picW - 40;
        }

        [$tr, $tg, $tb] = $this->rgb($this->config['text_color']);
        $color = imagecolorallocate($img, $tr, $tg, $tb);
        $bold = $this->font('Inter-Bold.otf');
        $regular = $this->font('Inter-Regular.otf');

        $top = $pad;
        if ($logo = $this->load($this->config['logo'])) {
            $lh = (int) $this->config['logo_height'];
            $lw = (int) round(imagesx($logo) * $lh / max(1, imagesy($logo)));
            imagecopyresampled($img, $logo, $pad, $pad, 0, 0, $lw, $lh, imagesx($logo), imagesy($logo));
            $top = $pad + $lh + 30;
        }

        // Title: shrink until it fits the box, wrapping on words.
        $boxW = $textRight - $pad;
        $siteSize = (int) $this->config['site_font_size'];
        $bottomReserve = $siteSize + 40;
        $boxH = $h - $top - $pad - $bottomReserve;
        $size = (int) $this->config['title_font_size'];
        $title = $this->cleanTitle($title);
        $minSize = 20;
        while (true) {
            $lines = $this->wrap($title, $bold, $size, $boxW);
            $lineH = (int) round($size * 1.25);
            $fits = count($lines) * $lineH <= $boxH;
            if ($fits || $size <= $minSize) {
                break;
            }
            // Never go below the minimum, so the lines are drawn at the size they were wrapped at.
            $size = max($minSize, $size - 2);
        }

        if (! $fits) {
            // Still too long at the smallest size: cut lines and end with an ellipsis.
            $max = max(1, intdiv($boxH, $lineH));
            $lines = array_slice($lines, 0, $max);
            $last = rtrim($lines[$max - 1], '. ');
            while ($last !== '' && $this->width($last.'…', $bold, $size) > $boxW) {
                $last = mb_substr($last, 0, -1);
            }
            $lines[$max - 1] = $last.'…';
        }

        $y = $top + $size;
        foreach ($lines as $line) {
            imagettftext($img, $size, 0, $pad, $y, $color, $bold, $line);
            $y += $lineH;
        }

        $site = $siteName ?? $this->config['site_name'];
        if ($site) {
            imagettftext($img, $siteSize, 0, $pad, $h - $pad, $color, $regular, $site);
        }

        ob_start();
        imagepng($img);
        $png = ob_get_clean();
        imagedestroy($img);

        return $png;
    }

    /**
     * Collapses white space and caps the title at 240 characters, cut on a word break and ended
     * with an ellipsis. wrap() measures by trial, so the cap keeps drawing fast.
     */
    public function cleanTitle(string $title): string
    {
        $title = trim(preg_replace('/\s+/u', ' ', $title));
        if (mb_strlen($title) > 240) {
            $cut = mb_substr($title, 0, 239);
            $space = mb_strrpos($cut, ' ');
            $title = rtrim($space !== false && $space > 160 ? mb_substr($cut, 0, $space) : $cut, ' .,;:').'…';
        }

        return $title === '' ? ' ' : $title;
    }

    /** Words wrapped to a pixel width. A single word wider than the box is split by characters. */
    public function wrap(string $text, string $font, int $size, int $maxWidth): array
    {
        $lines = [];
        $current = '';
        foreach (explode(' ', $text) as $word) {
            while ($this->width($word, $font, $size) > $maxWidth && mb_strlen($word) > 1) {
                $cut = mb_strlen($word);
                while ($cut > 1 && $this->width(mb_substr($word, 0, $cut), $font, $size) > $maxWidth) {
                    $cut--;
                }
                if ($current !== '') {
                    $lines[] = $current;
                    $current = '';
                }
                $lines[] = mb_substr($word, 0, $cut);
                $word = mb_substr($word, $cut);
            }
            $try = $current === '' ? $word : $current.' '.$word;
            if ($current !== '' && $this->width($try, $font, $size) > $maxWidth) {
                $lines[] = $current;
                $current = $word;
            } else {
                $current = $try;
            }
        }
        if ($current !== '') {
            $lines[] = $current;
        }

        return $lines;
    }

    public function width(string $text, string $font, int $size): int
    {
        $box = imagettfbbox($size, 0, $font, $text);

        return (int) abs($box[2] - $box[0]);
    }

    private function font(string $name): string
    {
        $path = __DIR__.'/../resources/fonts/'.$name;
        if (! is_file($path)) {
            throw new RuntimeException("Postcard font missing: $name");
        }

        return $path;
    }

    private function rgb(string $hex): array
    {
        $hex = ltrim($hex, '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }
        if (! preg_match('/^[0-9a-fA-F]{6}$/', $hex)) {
            throw new InvalidArgumentException("Not a hex colour: $hex");
        }

        return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
    }

    private function load(?string $path): ?GdImage
    {
        if (! $path || ! is_file($path) || ! is_readable($path)) {
            return null;
        }
        $data = @file_get_contents($path);
        $img = $data === false ? false : @imagecreatefromstring($data);

        return $img instanceof GdImage ? $img : null;
    }

    /** Scale and crop the source so it fills the target rectangle. */
    private function cover(GdImage $dst, GdImage $src, int $x, int $y, int $w, int $h): void
    {
        $sw = imagesx($src);
        $sh = imagesy($src);
        $scale = max($w / $sw, $h / $sh);
        $cw = (int) round($w / $scale);
        $ch = (int) round($h / $scale);
        imagecopyresampled($dst, $src, $x, $y, intdiv($sw - $cw, 2), intdiv($sh - $ch, 2), $w, $h, $cw, $ch);
    }
}
