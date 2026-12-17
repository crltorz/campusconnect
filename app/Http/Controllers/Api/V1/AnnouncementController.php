<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponseTrait;
use App\Models\Announcement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AnnouncementController extends Controller
{
    use ApiResponseTrait;

    public function index(Request $request): JsonResponse
    {
        $announcements = Announcement::with('user:id,name,role')
            ->active()
            ->when($request->filled('category'), fn ($query) => $query->where('category', $request->query('category')))
            ->when($request->has('pinned'), fn ($query) => $query->where('is_pinned', $request->boolean('pinned')))
            ->orderByDesc('is_pinned')
            ->orderByDesc('created_at')
            ->get();

        return $this->successResponse($announcements, 'Announcements retrieved successfully.');
    }

    public function show(string $id): JsonResponse
    {
        $announcement = Announcement::with('user:id,name,role')->find($id);

        if ($announcement === null) {
            return $this->notFoundResponse('Announcement');
        }

        return $this->successResponse($announcement, 'Announcement retrieved successfully.');
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string'],
            'category' => ['required', 'string', 'max:100'],
            'priority' => ['nullable', 'in:low,medium,high'],
            'is_pinned' => ['nullable', 'boolean'],
            'expires_at' => ['nullable', 'date', 'after:now'],
        ]);

        $announcement = Announcement::create([
            'user_id' => $request->user()->id,
            'title' => $validated['title'],
            'body' => $validated['body'],
            'category' => $validated['category'],
            'priority' => $validated['priority'] ?? 'medium',
            'is_pinned' => $validated['is_pinned'] ?? false,
            'expires_at' => $validated['expires_at'] ?? null,
        ]);

        return $this->successResponse($announcement->load('user:id,name,role'), 'Announcement created successfully.', 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $announcement = Announcement::find($id);

        if ($announcement === null) {
            return $this->notFoundResponse('Announcement');
        }

        $announcement->update($request->validate([
            'title' => ['sometimes', 'string', 'max:255'],
            'body' => ['sometimes', 'string'],
            'category' => ['sometimes', 'string', 'max:100'],
            'priority' => ['sometimes', 'in:low,medium,high'],
            'is_pinned' => ['sometimes', 'boolean'],
            'expires_at' => ['nullable', 'date'],
        ]));

        return $this->successResponse($announcement->load('user:id,name,role'), 'Announcement updated successfully.');
    }

    public function destroy(string $id): JsonResponse
    {
        $announcement = Announcement::find($id);

        if ($announcement === null) {
            return $this->notFoundResponse('Announcement');
        }

        $announcement->delete();

        return $this->successResponse(null, "Announcement #{$id} deleted successfully.");
    }
}