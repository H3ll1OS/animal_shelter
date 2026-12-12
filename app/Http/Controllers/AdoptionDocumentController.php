<?php

namespace App\Http\Controllers;

use App\Models\Adoption;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AdoptionDocumentController extends Controller
{
    public function forOwner(Request $request, Adoption $adoption, int $index)
    {
        abort_unless((int) $request->user()->id === (int) $adoption->user_id, 404);

        return $this->documentResponse($adoption, $index);
    }

    public function forAdministrator(Request $request, Adoption $adoption, int $index)
    {
        $user = $request->user();
        abort_unless(
            $user?->isActive() && ($user->isSuperAdmin() || ($user->isAdmin() && $user->hasPermission('adoptions.view'))),
            403,
        );

        return $this->documentResponse($adoption, $index);
    }

    private function documentResponse(Adoption $adoption, int $index)
    {
        $paths = json_decode((string) $adoption->document_path, true);
        abort_unless(is_array($paths) && array_is_list($paths) && array_key_exists($index, $paths), 404);

        $path = $paths[$index];
        abort_unless(
            is_string($path)
                && preg_match('/\\Aadoption-documents\\/(?:web\\/)?[A-Za-z0-9]{40}\\.[A-Za-z0-9]{1,8}\\z/i', $path) === 1,
            404,
        );

        $disk = Storage::disk('local');
        if (! $disk->exists($path)) {
            // Existing web uploads used the public disk. This fallback preserves
            // authorized access while the documented migration command is run.
            $disk = Storage::disk('public');
        }

        abort_unless($disk->exists($path), 404);

        return $disk->response($path, basename($path), [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
        ]);
    }
}
