<?php

namespace App\Http\Controllers;

use App\Models\Lesson;
use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class LessonController extends Controller
{
    // Admin: Create new lesson for a course
    public function store(Request $request, $courseId)
    {
        if (!$request->user()?->canAccessAdminArea('content')) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $course = Course::find($courseId);
        if (!$course) {
            return response()->json(['message' => 'Course not found'], 404);
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:10000',
            'content' => 'nullable|string|max:50000',
            'video_url' => 'nullable|url|max:2048',
            'duration_minutes' => 'required|integer|min:0|max:10000',
            'order' => 'required|integer|min:0',
            'is_published' => 'sometimes|boolean',
        ]);

        if (empty($validated['content']) && empty($validated['video_url'])) {
            return response()->json([
                'message' => 'A lesson needs text content or a video URL.',
                'errors' => ['content' => ['A lesson needs text content or a video URL.']],
            ], 422);
        }

        $validated['course_id'] = $courseId;
        $validated['is_published'] = $validated['is_published'] ?? true;

        $lesson = Lesson::create($validated);
        Log::info('Admin created lesson', [
            'actor_id' => (string) $request->user()->_id,
            'lesson_id' => (string) $lesson->_id,
            'course_id' => (string) $course->_id,
            'is_published' => $lesson->is_published,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Lesson created successfully',
            'data' => $lesson
        ], 201);
    }

    // Admin: Update existing lesson
    public function update(Request $request, $id)
    {
        if (!$request->user()?->canAccessAdminArea('content')) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $lesson = Lesson::find($id);
        if (!$lesson) {
            return response()->json(['message' => 'Lesson not found'], 404);
        }

        $validated = $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'description' => 'sometimes|nullable|string|max:10000',
            'content' => 'sometimes|nullable|string|max:50000',
            'video_url' => 'sometimes|nullable|url|max:2048',
            'duration_minutes' => 'sometimes|integer|min:0|max:10000',
            'order' => 'sometimes|integer|min:0',
            'is_published' => 'sometimes|boolean',
        ]);

        $willBePublished = $validated['is_published'] ?? (bool) $lesson->is_published;
        $content = array_key_exists('content', $validated) ? $validated['content'] : $lesson->content;
        $videoUrl = array_key_exists('video_url', $validated) ? $validated['video_url'] : $lesson->video_url;
        if ($willBePublished && empty($content) && empty($videoUrl)) {
            return response()->json([
                'message' => 'A published lesson needs text content or a video URL.',
                'errors' => ['content' => ['A published lesson needs text content or a video URL.']],
            ], 422);
        }

        $lesson->update($validated);
        if (array_key_exists('is_published', $validated)) {
            Log::info('Admin changed lesson publication', [
                'actor_id' => (string) $request->user()->_id,
                'lesson_id' => (string) $lesson->_id,
                'is_published' => $lesson->is_published,
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Lesson updated successfully',
            'data' => $lesson
        ]);
    }

    // Admin: Delete lesson
    public function destroy(Request $request, $id)
    {
        if (!$request->user()?->canAccessAdminArea('content')) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $lesson = Lesson::find($id);
        if (!$lesson) {
            return response()->json(['message' => 'Lesson not found'], 404);
        }

        $lesson->update(['is_published' => false]);
        Log::warning('Admin unpublished lesson', [
            'actor_id' => (string) $request->user()->_id,
            'lesson_id' => (string) $lesson->_id,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Lesson unpublished successfully'
        ]);
    }
}
