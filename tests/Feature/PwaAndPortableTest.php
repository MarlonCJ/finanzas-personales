<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PwaAndPortableTest extends TestCase
{
    use RefreshDatabase;

    public function test_pwa_manifest_icons_and_service_worker_files_exist_and_are_valid(): void
    {
        $manifestPath = public_path('manifest.webmanifest');
        $this->assertFileExists($manifestPath);
        $manifest = json_decode((string) file_get_contents($manifestPath), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame('Fynanzia — Tu dinero, tu control, tu futuro', $manifest['name']);
        $this->assertSame('standalone', $manifest['display']);
        $this->assertFileExists(public_path('sw.js'));
        $this->assertFileExists(public_path('offline.html'));
        $this->assertFileExists(public_path('icons/icon-192.png'));
        $this->assertFileExists(public_path('icons/icon-512.png'));
        $this->assertFileExists(public_path('icons/icon.svg'));
    }

    public function test_layouts_include_pwa_manifest_and_meta_tags(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('/manifest.webmanifest', false);

        $user = User::factory()->create();
        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('/manifest.webmanifest', false)
            ->assertSee('apple-mobile-web-app-capable', false);
    }
}
