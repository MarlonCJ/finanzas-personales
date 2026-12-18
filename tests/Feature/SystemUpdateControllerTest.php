<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;
use ZipArchive;

class SystemUpdateControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_view_updates_module_with_pulsodigitalweb_branding(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('updates.index'))
            ->assertOk()
            ->assertSee('Actualizaciones de Fynanzia')
            ->assertSee('pulsodigitalweb.com')
            ->assertSee('PulsoDigitalWeb');
    }

    public function test_import_rejects_zip_without_official_fynanzia_manifest(): void
    {
        $user = User::factory()->create();
        $tmpZip = tempnam(sys_get_temp_dir(), 'fyn_bad_').'.zip';

        $zip = new ZipArchive;
        $zip->open($tmpZip, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('readme.txt', 'archivo sin manifiesto');
        $zip->close();

        try {
            $upload = new UploadedFile($tmpZip, 'update.zip', 'application/zip', null, true);

            $this->actingAs($user)
                ->post(route('updates.import'), ['update_package' => $upload])
                ->assertRedirect(route('updates.index'))
                ->assertSessionHas('error');
        } finally {
            @unlink($tmpZip);
        }
    }

    public function test_installer_displays_fynanzia_corporate_welcome_message(): void
    {
        $this->get(route('installer.index'))
            ->assertOk()
            ->assertSee('¡Gracias por adquirir Fynanzia!')
            ->assertSee('Te llevaremos paso a paso por la instalación')
            ->assertSee('pulsodigitalweb.com');
    }
}
