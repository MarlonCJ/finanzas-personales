<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\SystemUpdateService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\View\View;

class SystemUpdateController extends Controller
{
    public function __construct(
        private readonly SystemUpdateService $updateService
    ) {}

    public function index(): View
    {
        return view('updates.index', [
            'currentVersion' => $this->updateService->currentVersion(),
            'releaseDate' => (string) config('fynanzia.release_date'),
            'creator' => (string) config('fynanzia.creator'),
            'website' => (string) config('fynanzia.website'),
            'updatesUrl' => (string) config('fynanzia.updates_url'),
            'history' => $this->updateService->history(),
        ]);
    }

    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'update_package' => ['required', 'file', 'mimes:zip', 'max:51200'],
        ], [
            'update_package.required' => 'Selecciona el paquete .zip de actualización descargado desde pulsodigitalweb.com.',
            'update_package.mimes' => 'El paquete de actualización debe ser un archivo .zip válido.',
            'update_package.max' => 'El archivo .zip no puede superar los 50 MB.',
        ]);

        /** @var User $user */
        $user = $request->user();
        /** @var UploadedFile $file */
        $file = $request->file('update_package');

        try {
            $result = $this->updateService->applyUpdatePackage($user, $file);
        } catch (DomainException $exception) {
            return redirect()
                ->route('updates.index')
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('updates.index')
            ->with('status', sprintf(
                '¡Fynanzia actualizado a la versión %s! (%d archivo(s) actualizados).',
                $result['version'],
                $result['files_updated'],
            ));
    }
}
