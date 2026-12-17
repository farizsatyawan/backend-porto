<?php

namespace App\Http\Controllers;

use App\Models\Profile;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    /**
     * Display a listing of profiles.
     */
    public function index()
    {
        $profiles = Profile::all();

        return response()->json([
            'success' => true,
            'data'    => $profiles,
        ]);
    }

    /**
     * Store a newly created profile.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'headline'       => 'required|string|max:255',
            'sub_headline'   => 'nullable|string|max:255',
            'description'    => 'nullable|string',
            'profile_photo'  => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'resume_pdf'     => 'nullable|mimes:pdf|max:5120',
            'github_link'    => 'nullable|string|max:255',
            'linkedin_link'  => 'nullable|string|max:255',
        ]);

        unset($validated['profile_photo'], $validated['resume_pdf']);

        // Handle profile photo upload
        if ($request->hasFile('profile_photo')) {
            $validated['profile_photo'] = $this->storePublicFile(
                $request->file('profile_photo'),
                'profiles',
                'profile'
            );
        }

        // Handle resume PDF upload
        if ($request->hasFile('resume_pdf')) {
            $validated['resume_pdf'] = $this->storePublicFile(
                $request->file('resume_pdf'),
                'resumes',
                'resume'
            );
        }

        $profile = Profile::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Profile created successfully.',
            'data'    => $profile,
        ], 201);
    }

    /**
     * Display the specified profile.
     */
    public function show(Profile $profile)
    {
        return response()->json([
            'success' => true,
            'data'    => $profile,
        ]);
    }

    /**
     * Update the specified profile.
     */
    public function update(Request $request, Profile $profile)
    {
        $validated = $request->validate([
            'headline'       => 'sometimes|required|string|max:255',
            'sub_headline'   => 'nullable|string|max:255',
            'description'    => 'nullable|string',
            'profile_photo'  => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'resume_pdf'     => 'nullable|mimes:pdf|max:5120',
            'github_link'    => 'nullable|string|max:255',
            'linkedin_link'  => 'nullable|string|max:255',
        ]);

        unset($validated['profile_photo'], $validated['resume_pdf']);

        // Handle profile photo upload (replace old file after new upload succeeds)
        if ($request->hasFile('profile_photo')) {
            $validated['profile_photo'] = $this->storePublicFile(
                $request->file('profile_photo'),
                'profiles',
                'profile',
                $profile->profile_photo
            );
        }

        // Handle resume PDF upload (replace old file after new upload succeeds)
        if ($request->hasFile('resume_pdf')) {
            $validated['resume_pdf'] = $this->storePublicFile(
                $request->file('resume_pdf'),
                'resumes',
                'resume',
                $profile->resume_pdf
            );
        }

        $profile->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Profile updated successfully.',
            'data'    => $profile->fresh(),
        ]);
    }

    /**
     * Remove the specified profile.
     */
    public function destroy(Profile $profile)
    {
        // Delete associated files from storage
        $this->deletePublicFile('profiles', $profile->profile_photo);
        $this->deletePublicFile('resumes', $profile->resume_pdf);

        $profile->delete();

        return response()->json([
            'success' => true,
            'message' => 'Profile deleted successfully.',
        ]);
    }
}
