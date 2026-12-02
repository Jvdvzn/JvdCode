<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Prescription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Serves an uploaded prescription from private storage.
 *
 * Files are never placed on the public disk: only the owning customer, a staff
 * member, or the session that uploaded it may download the document.
 */
class PrescriptionFileController extends Controller
{
    public function __invoke(Request $request, Prescription $prescription): StreamedResponse
    {
        $user = $request->user();

        $owns = $user !== null
            && ((int) $prescription->user_id === $user->id || $user->isAdmin());

        $sessionIds = collect($request->session()->get('prescription_access', []))
            ->map(fn ($id) => (int) $id);

        abort_unless($owns || $sessionIds->contains($prescription->id), 404);

        abort_unless(
            filled($prescription->file_path) && Storage::disk('local')->exists($prescription->file_path),
            404,
        );

        return Storage::disk('local')->download(
            $prescription->file_path,
            $prescription->file_name ?: 'prescription',
        );
    }
}
