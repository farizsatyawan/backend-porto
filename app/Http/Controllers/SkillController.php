<?php

namespace App\Http\Controllers;

use App\Models\Skill;
use App\Support\PublicStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SkillController extends Controller
{
    /**
     * Display a listing of skills/certifications.
     */
    public function index()
    {
        $skills = Skill::orderBy('category')->orderBy('name')->get();

        return response()->json([
            'success' => true,
            'data'    => $skills,
        ]);
    }

    /**
     * Store a newly created certification.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'            => 'required|string|max:255',
            'issuer'          => 'nullable|string|max:255',
            'category'        => 'required|string|max:255',
            'link_sertifikat' => 'nullable|string|max:2048',
        ]);

        $skill = Skill::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Certification created successfully.',
            'data'    => $skill,
        ], 201);
    }

    /**
     * Display the specified certification.
     */
    public function show(Skill $skill)
    {
        return response()->json([
            'success' => true,
            'data'    => $skill,
        ]);
    }

    /**
     * Update the specified certification.
     */
    public function update(Request $request, Skill $skill)
    {
        $validated = $request->validate([
            'name'            => 'sometimes|required|string|max:255',
            'issuer'          => 'nullable|string|max:255',
            'category'        => 'sometimes|required|string|max:255',
            'link_sertifikat' => 'nullable|string|max:2048',
        ]);

        $skill->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Certification updated successfully.',
            'data'    => $skill,
        ]);
    }

    /**
     * Remove the specified certification.
     */
    public function destroy(Skill $skill)
    {
        $skill->delete();

        return response()->json([
            'success' => true,
            'message' => 'Certification deleted successfully.',
        ]);
    }

    /**
     * Stream a certificate PDF inline (IDM-safe) from the active public disk
     * or legacy local public storage fallback.
     */
    public function viewCertificate($filename)
    {
        $safeName = basename(str_replace('\\', '/', $filename));

        if ($safeName === '' || $safeName === '.' || $safeName === '..') {
            abort(404, 'Certificate not found.');
        }

        // Append .pdf if stripped by frontend (IDM workaround)
        $actualFilename = str_ends_with(strtolower($safeName), '.pdf') ? $safeName : $safeName . '.pdf';
        $relativePath = 'certificates/' . $actualFilename;

        $activeDisk = PublicStorage::diskName();
        $candidateDisks = $activeDisk === 'public' ? ['public'] : [$activeDisk, 'public'];

        foreach ($candidateDisks as $diskName) {
            $disk = Storage::disk($diskName);
            if (! $disk->exists($relativePath)) {
                continue;
            }

            $headers = [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="' . $actualFilename . '"',
            ];

            if (config("filesystems.disks.{$diskName}.driver") === 'local' || is_file($disk->path($relativePath))) {
                return response()->file($disk->path($relativePath), $headers);
            }

            $stream = $disk->readStream($relativePath);
            if ($stream === false) {
                continue;
            }

            return response()->stream(function () use ($stream): void {
                fpassthru($stream);
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }, 200, $headers);
        }

        abort(404, 'Certificate not found.');
    }
}
