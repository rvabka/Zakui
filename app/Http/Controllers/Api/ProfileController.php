<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\UpdateProfileRequest;
use App\Http\Requests\Api\UploadAvatarRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    /**
     * Get the authenticated user's profile.
     */
    public function show(Request $request): JsonResponse
    {
        return response()->json([
            'data' => [
                'user' => $request->user(),
            ],
        ]);
    }

    /**
     * Update the authenticated user's profile.
     */
    public function update(UpdateProfileRequest $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validated();

        // Check if email is being changed
        if (isset($validated['email']) && $user->email !== $validated['email']) {
            $validated['email_verified_at'] = null;
        }

        $user->update($validated);

        // If email was changed, send new verification
        if (isset($validated['email']) && $user->wasChanged('email')) {
            $user->sendEmailVerificationNotification();
        }

        return response()->json([
            'message' => 'Profile updated successfully.',
            'data' => [
                'user' => $user->fresh(),
            ],
        ]);
    }

    /**
     * Upload a new avatar for the authenticated user.
     */
    public function updateAvatar(UploadAvatarRequest $request): JsonResponse
    {
        $user = $request->user();

        // Delete old avatar if exists
        if ($user->avatar_path) {
            Storage::disk('public')->delete($user->avatar_path);
        }

        // Store new avatar
        $path = $request->file('avatar')->store('avatars', 'public');

        $user->update(['avatar_path' => $path]);

        return response()->json([
            'message' => 'Avatar uploaded successfully.',
            'data' => [
                'user' => $user->fresh(),
                'avatar_url' => $user->fresh()->avatar_url,
            ],
        ]);
    }

    /**
     * Delete the authenticated user's avatar.
     */
    public function deleteAvatar(Request $request): JsonResponse
    {
        $user = $request->user();

        if (!$user->avatar_path) {
            return response()->json([
                'message' => 'No avatar to delete.',
            ], 404);
        }

        // Delete from storage
        Storage::disk('public')->delete($user->avatar_path);

        // Clear avatar path
        $user->update(['avatar_path' => null]);

        return response()->json([
            'message' => 'Avatar deleted successfully.',
            'data' => [
                'user' => $user->fresh(),
            ],
        ]);
    }
}
