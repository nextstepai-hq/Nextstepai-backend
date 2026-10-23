<?php

namespace App\Http\Controllers;

use App\Models\RoadmapTemplate;
use App\Services\AdminAuditLogger;
use Illuminate\Http\Request;

class RoadmapTemplateController extends Controller
{
    public function learnerIndex()
    {
        return response()->json([
            'data' => RoadmapTemplate::where('status', 'published')
                ->orderBy('title')
                ->get(['_id', 'title', 'target_role', 'description', 'experience_level', 'stages']),
        ]);
    }

    public function index(Request $request)
    {
        $validated = $request->validate([
            'search' => 'nullable|string|max:200',
            'status' => 'nullable|in:all,draft,published,archived',
            'per_page' => 'nullable|integer|min:1|max:100',
            'page' => 'nullable|integer|min:1',
        ]);
        $query = RoadmapTemplate::query();
        if (!empty($validated['search'])) {
            $search = trim($validated['search']);
            $query->where(function ($builder) use ($search) {
                $builder->where('title', 'like', "%{$search}%")
                    ->orWhere('target_role', 'like', "%{$search}%");
            });
        }
        if (($validated['status'] ?? 'all') !== 'all') {
            $query->where('status', $validated['status']);
        }
        $templates = $query->orderBy('updated_at', 'desc')->paginate($validated['per_page'] ?? 20);

        return response()->json([
            'data' => $templates->items(),
            'total' => $templates->total(),
            'page' => $templates->currentPage(),
            'pages' => $templates->lastPage(),
        ]);
    }

    public function store(Request $request)
    {
        $template = RoadmapTemplate::create($this->validateTemplate($request, true));
        AdminAuditLogger::record($request, 'roadmap_template.created', 'roadmap_template', (string) $template->_id);

        return response()->json(['data' => $template], 201);
    }

    public function update(Request $request, string $id)
    {
        $template = RoadmapTemplate::find($id);
        if (!$template) {
            return response()->json(['message' => 'Roadmap template not found'], 404);
        }
        $template->update($this->validateTemplate($request, false));
        AdminAuditLogger::record($request, 'roadmap_template.updated', 'roadmap_template', (string) $template->_id);

        return response()->json(['data' => $template]);
    }

    public function archive(Request $request, string $id)
    {
        $template = RoadmapTemplate::find($id);
        if (!$template) {
            return response()->json(['message' => 'Roadmap template not found'], 404);
        }
        $template->status = 'archived';
        $template->save();
        AdminAuditLogger::record($request, 'roadmap_template.archived', 'roadmap_template', (string) $template->_id);

        return response()->json(['message' => 'Roadmap template archived.']);
    }

    private function validateTemplate(Request $request, bool $creating): array
    {
        $required = $creating ? 'required' : 'sometimes|required';

        return $request->validate([
            'title' => "{$required}|string|max:200",
            'target_role' => "{$required}|string|max:200",
            'description' => 'sometimes|nullable|string|max:10000',
            'experience_level' => 'sometimes|nullable|in:entry,beginner,intermediate,senior,executive',
            'stages' => "{$required}|array|min:1|max:100",
            'stages.*.title' => 'required|string|max:200',
            'stages.*.description' => 'nullable|string|max:5000',
            'stages.*.skill_names' => 'sometimes|array|max:50',
            'stages.*.skill_names.*' => 'required|string|max:120',
            'stages.*.course_ids' => 'sometimes|array|max:50',
            'stages.*.course_ids.*' => 'required|string|max:80',
            'stages.*.prerequisite_stage_ids' => 'sometimes|array|max:100',
            'stages.*.prerequisite_stage_ids.*' => 'required|string|max:80',
            'status' => 'sometimes|in:draft,published,archived',
        ]);
    }
}
