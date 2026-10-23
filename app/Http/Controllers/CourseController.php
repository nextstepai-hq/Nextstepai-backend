<?php

namespace App\Http\Controllers;

use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class CourseController extends Controller
{
    public function index()
    {
        $courses = Course::where('is_published', true)
            ->where(function ($query) {
                $query->where('is_archived', false)->orWhereNull('is_archived');
            })
            ->get();

        return response()->json([
            'success' => true,
            'data' => $courses,
            'count' => $courses->count(),
        ]);
    }

    public function show(string $id)
    {
        $course = Course::where('_id', $id)
            ->where('is_published', true)
            ->where(function ($query) {
                $query->where('is_archived', false)->orWhereNull('is_archived');
            })
            ->with(['lessons' => function ($query) {
                $query->where('is_published', true)->orderBy('order');
            }])
            ->first();

        if (!$course) {
            return response()->json([
                'success' => false,
                'message' => 'Course not found',
            ], 404);
        }

        return response()->json(['success' => true, 'data' => $course]);
    }

    public function adminIndex(Request $request)
    {
        $validated = $request->validate([
            'search' => 'nullable|string|max:200',
            'status' => 'nullable|in:all,published,draft,archived',
            'per_page' => 'nullable|integer|min:1|max:100',
            'page' => 'nullable|integer|min:1',
        ]);

        $query = Course::query();
        if (!empty($validated['search'])) {
            $search = trim($validated['search']);
            $query->where(function ($builder) use ($search) {
                $builder->where('title', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%");
            });
        }

        if (($validated['status'] ?? 'all') === 'published') {
            $query->where('is_published', true)
                ->where(function ($builder) {
                    $builder->where('is_archived', false)->orWhereNull('is_archived');
                });
        } elseif (($validated['status'] ?? 'all') === 'draft') {
            $query->where('is_published', false)
                ->where(function ($builder) {
                    $builder->where('is_archived', false)->orWhereNull('is_archived');
                });
        } elseif (($validated['status'] ?? 'all') === 'archived') {
            $query->where('is_archived', true);
        } else {
            $query->where(function ($builder) {
                $builder->where('is_archived', false)->orWhereNull('is_archived');
            });
        }

        $courses = $query->orderBy('created_at', 'desc')
            ->paginate($validated['per_page'] ?? 20);

        return response()->json([
            'data' => $courses->items(),
            'total' => $courses->total(),
            'page' => $courses->currentPage(),
            'pages' => $courses->lastPage(),
        ]);
    }

    public function adminShow(string $id)
    {
        $course = Course::with(['lessons' => function ($query) {
            $query->orderBy('order');
        }])->find($id);

        if (!$course) {
            return response()->json(['message' => 'Course not found'], 404);
        }

        return response()->json(['success' => true, 'data' => $course]);
    }

    public function store(Request $request)
    {
        if (!$request->user()?->canAccessAdminArea('content')) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string|max:10000',
            'instructor_id' => 'required|string',
            'category' => 'required|string|max:120',
            'level' => 'required|in:beginner,intermediate,advanced',
            'duration_hours' => 'required|integer|min:0|max:10000',
            'price' => 'required|numeric|min:0',
            'image_url' => 'nullable|url|max:2048',
            'is_published' => 'sometimes|boolean',
        ]);

        $validated['is_published'] = $validated['is_published'] ?? true;
        $validated['is_archived'] = false;
        $course = Course::create($validated);
        Log::info('Admin created course', [
            'actor_id' => (string) $request->user()->_id,
            'course_id' => (string) $course->_id,
            'is_published' => $course->is_published,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Course created successfully',
            'data' => $course,
        ], 201);
    }

    public function update(Request $request, string $id)
    {
        if (!$request->user()?->canAccessAdminArea('content')) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $course = Course::find($id);
        if (!$course) {
            return response()->json(['success' => false, 'message' => 'Course not found'], 404);
        }

        $validated = $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'description' => 'sometimes|required|string|max:10000',
            'category' => 'sometimes|required|string|max:120',
            'level' => 'sometimes|required|in:beginner,intermediate,advanced',
            'duration_hours' => 'sometimes|required|integer|min:0|max:10000',
            'price' => 'sometimes|required|numeric|min:0',
            'image_url' => 'sometimes|nullable|url|max:2048',
            'is_published' => 'sometimes|boolean',
            'is_archived' => 'sometimes|boolean',
        ]);
        $course->update($validated);
        if (array_key_exists('is_published', $validated) || array_key_exists('is_archived', $validated)) {
            Log::info('Admin changed course publication', [
                'actor_id' => (string) $request->user()->_id,
                'course_id' => (string) $course->_id,
                'is_published' => $course->is_published,
                'is_archived' => $course->is_archived ?? false,
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Course updated successfully',
            'data' => $course,
        ]);
    }

    public function destroy(Request $request, string $id)
    {
        if (!$request->user()?->canAccessAdminArea('content')) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $course = Course::find($id);
        if (!$course) {
            return response()->json(['success' => false, 'message' => 'Course not found'], 404);
        }

        $course->update(['is_published' => false, 'is_archived' => true]);
        Log::warning('Admin archived course', [
            'actor_id' => (string) $request->user()->_id,
            'course_id' => (string) $course->_id,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Course archived successfully',
        ]);
    }
}
