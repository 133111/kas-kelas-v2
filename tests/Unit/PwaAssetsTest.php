<?php

namespace Tests\Unit;

use Tests\TestCase;

class PwaAssetsTest extends TestCase
{
    public function test_manifest_json_has_browser_backed_installable_pwa_configuration(): void
    {
        $manifestPath = public_path('manifest.json');
        $this->assertFileExists($manifestPath);

        $manifest = json_decode((string) file_get_contents($manifestPath), true);
        $this->assertIsArray($manifest);
        $this->assertSame('minimal-ui', $manifest['display'] ?? null);
        $this->assertSame(['minimal-ui', 'browser'], $manifest['display_override'] ?? null);
        $this->assertSame('/', $manifest['start_url'] ?? null);
        $this->assertSame('/', $manifest['scope'] ?? null);

        $icons = collect($manifest['icons'] ?? []);
        $icon192 = $icons->firstWhere('sizes', '192x192');
        $icon512 = $icons->firstWhere('sizes', '512x512');
        $iconSvg = $icons->firstWhere('type', 'image/svg+xml');

        $this->assertNotNull($icon192);
        $this->assertNotNull($icon512);
        $this->assertNotNull($iconSvg);
        $this->assertSame('any maskable', $icon192['purpose'] ?? null);
        $this->assertSame('any maskable', $icon512['purpose'] ?? null);

        $this->assertFileExists(public_path(ltrim($icon192['src'], '/')));
        $this->assertFileExists(public_path(ltrim($icon512['src'], '/')));
        $this->assertFileExists(public_path(ltrim($iconSvg['src'], '/')));

        $size192 = getimagesize(public_path(ltrim($icon192['src'], '/')));
        $size512 = getimagesize(public_path(ltrim($icon512['src'], '/')));
        $this->assertSame([192, 192], [$size192[0], $size192[1]]);
        $this->assertSame([512, 512], [$size512[0], $size512[1]]);
    }

    public function test_service_worker_and_blade_template_have_browser_pwa_setup(): void
    {
        $swPath = public_path('sw.js');
        $this->assertFileExists($swPath);

        $sw = (string) file_get_contents($swPath);
        $this->assertStringContainsString("addEventListener('install'", $sw);
        $this->assertStringContainsString("addEventListener('activate'", $sw);
        $this->assertStringContainsString("addEventListener('fetch'", $sw);
        $this->assertStringContainsString("request.headers.has('X-Inertia')", $sw);
        $this->assertStringContainsString("request.mode === 'navigate'", $sw);

        $blade = (string) file_get_contents(resource_path('views/app.blade.php'));
        $this->assertStringContainsString('<link rel="manifest" href="/manifest.json">', $blade);
        $this->assertStringNotContainsString('apple-mobile-web-app-capable', $blade);
        $this->assertStringNotContainsString('mobile-web-app-capable', $blade);
        $this->assertStringContainsString('beforeinstallprompt', $blade);
        $this->assertStringContainsString('appinstalled', $blade);
        $this->assertStringContainsString("navigator.serviceWorker.register('/sw.js'", $blade);
    }
}
