<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoAssetsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Prüft, dass public/favicon.ico existiert, nicht leer ist, gültige ICO-Magic-Bytes besitzt
     * und die Auflösungen 16x16, 32x32 sowie 48x48 enthält.
     */
    public function test_favicon_ico_is_valid_multi_resolution_icon(): void
    {
        $path = public_path('favicon.ico');

        $this->assertFileExists($path);
        $this->assertGreaterThan(0, filesize($path));

        $binary = file_get_contents($path);
        $this->assertIsString($binary);
        $this->assertSame("\x00\x00\x01\x00", substr($binary, 0, 4));

        $header = unpack('vreserved/vtype/vcount', $binary);
        $this->assertIsArray($header);
        $this->assertSame(3, $header['count']);

        $dimensions = [];
        for ($i = 0; $i < $header['count']; $i++) {
            $entry = unpack('Cw/Ch/Ccc/Cr/vplanes/vbpp/Vsize/Voffset', substr($binary, 6 + ($i * 16), 16));
            $this->assertIsArray($entry);
            $this->assertGreaterThan(0, $entry['size']);
            $dimensions[] = "{$entry['w']}x{$entry['h']}";
        }

        $this->assertSame(['16x16', '32x32', '48x48'], $dimensions);
    }

    /**
     * Prüft, dass public/apple-touch-icon.png existiert und exakt ein 180x180 PNG ist.
     */
    public function test_apple_touch_icon_is_180x180_png(): void
    {
        $path = public_path('apple-touch-icon.png');

        $this->assertFileExists($path);

        $info = getimagesize($path);
        $this->assertIsArray($info);
        $this->assertSame(180, $info[0]);
        $this->assertSame(180, $info[1]);
        $this->assertSame(IMAGETYPE_PNG, $info[2]);
    }

    /**
     * Prüft, dass public/site.webmanifest gültiges JSON enthält und alle Manifest-Icons
     * existieren sowie exakt quadratische 192x192- und 512x512-PNGs sind.
     */
    public function test_manifest_icons_exist_and_are_strictly_square_pngs(): void
    {
        $manifestPath = public_path('site.webmanifest');
        $this->assertFileExists($manifestPath);

        $manifest = json_decode((string) file_get_contents($manifestPath), true);
        $this->assertIsArray($manifest);
        $this->assertArrayHasKey('icons', $manifest);
        $this->assertIsArray($manifest['icons']);
        $this->assertNotEmpty($manifest['icons']);

        $foundSizes = [];

        foreach ($manifest['icons'] as $icon) {
            $this->assertIsArray($icon);
            $this->assertSame('image/png', $icon['type'] ?? null);
            $this->assertSame('any', $icon['purpose'] ?? null);

            $relativePath = ltrim((string) ($icon['src'] ?? ''), '/');
            $iconPath = public_path($relativePath);
            $this->assertFileExists($iconPath);

            $info = getimagesize($iconPath);
            $this->assertIsArray($info);
            $this->assertSame(IMAGETYPE_PNG, $info[2]);
            $this->assertSame($info[0], $info[1], "Manifest icon {$relativePath} must be square.");
            $this->assertSame("{$info[0]}x{$info[1]}", $icon['sizes'] ?? null);

            $foundSizes[] = $icon['sizes'];
        }

        $this->assertSame(['192x192', '512x512'], $foundSizes);
    }

    /**
     * Prüft, dass die HTML-Antwort von / die Links für favicon.ico,
     * apple-touch-icon.png und site.webmanifest enthält.
     */
    public function test_home_page_includes_favicon_apple_touch_icon_and_manifest_links(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('<link rel="icon" href="/favicon.ico" sizes="any">', false)
            ->assertSee('<link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">', false)
            ->assertSee('<link rel="manifest" href="/site.webmanifest">', false);
    }
}
