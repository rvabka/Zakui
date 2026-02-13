<?php

namespace App\Http\Controllers;

use App\Models\Folder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FolderController extends Controller
{
    /**
     * Get all folders for user (API)
     */
    public function index(Request $request): JsonResponse
    {
        $folders = $request->user()->folders()
            ->withCount('uploads')
            ->orderBy('name')
            ->get();

        return response()->json($folders);
    }

    /**
     * Store a new folder
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'color' => 'nullable|string|max:7|regex:/^#[a-fA-F0-9]{6}$/',
            'icon' => 'nullable|string|max:50',
        ]);

        $request->user()->folders()->create([
            'name' => $validated['name'],
            'color' => $validated['color'] ?? '#6366f1',
            'icon' => $validated['icon'] ?? 'folder',
        ]);

        return back();
    }

    /**
     * Update folder
     */
    public function update(Request $request, Folder $folder): JsonResponse|RedirectResponse
    {
        $this->authorize('update', $folder);

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:100',
            'color' => 'nullable|string|max:7',
            'icon' => 'nullable|string|max:50',
        ]);

        $folder->update($validated);

        if ($request->wantsJson()) {
            return response()->json($folder);
        }

        return back();
    }

    /**
     * Delete folder (uploads become unfolder'd)
     */
    public function destroy(Request $request, Folder $folder): JsonResponse|RedirectResponse
    {
        $this->authorize('delete', $folder);

        // Uploads will have folder_id set to null due to onDelete('set null')
        $folder->delete();

        if ($request->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return back();
    }

    /**
     * Move upload to folder
     */
    public function moveUpload(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'upload_id' => 'required|exists:uploads,id',
            'folder_id' => 'nullable|exists:folders,id',
        ]);

        $upload = $request->user()->uploads()->findOrFail($validated['upload_id']);

        // Verify folder belongs to user if provided
        if ($validated['folder_id']) {
            $request->user()->folders()->findOrFail($validated['folder_id']);
        }

        $upload->update(['folder_id' => $validated['folder_id']]);

        return back();
    }
}
