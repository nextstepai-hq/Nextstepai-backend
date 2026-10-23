<?php

namespace App\Http\Controllers;

use App\Models\CareerRole;
use App\Models\Skill;
use App\Services\AdminAuditLogger;
use Illuminate\Http\Request;

class CareerCatalogController extends Controller
{
    public function roles(Request $request)
    {
        $validated = $request->validate([
            'search' => 'nullable|string|max:200',
            'status' => 'nullable|in:all,draft,published,archived',
            'per_page' => 'nullable|integer|min:1|max:100',
            'page' => 'nullable|integer|min:1',
        ]);

        $query = CareerRole::query();
        if (!empty($validated['search'])) {
            $search = trim($validated['search']);
            $query->where(function ($builder) use ($search) {
                $builder->where('title', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%");
            });
        }
        if (($validated['status'] ?? 'all') !== 'all') {
            $query->where('status', $validated['status']);
        }

        $roles = $query->orderBy('title')->paginate($validated['per_page'] ?? 20);

        return response()->json([
            'data' => $roles->items(),
            'total' => $roles->total(),
            'page' => $roles->currentPage(),
            'pages' => $roles->lastPage(),
        ]);
    }

    public function storeRole(Request $request)
    {
        $role = CareerRole::create($this->validateRole($request, true));
        AdminAuditLogger::record($request, 'career_role.created', 'career_role', (string) $role->_id);

        return response()->json(['data' => $role], 201);
    }

    public function updateRole(Request $request, string $id)
    {
        $role = CareerRole::find($id);
        if (!$role) {
            return response()->json(['message' => 'Career role not found'], 404);
        }

        $role->update($this->validateRole($request, false));
        AdminAuditLogger::record($request, 'career_role.updated', 'career_role', (string) $role->_id);

        return response()->json(['data' => $role]);
    }

    public function archiveRole(Request $request, string $id)
    {
        $role = CareerRole::find($id);
        if (!$role) {
            return response()->json(['message' => 'Career role not found'], 404);
        }

        $role->status = 'archived';
        $role->save();
        AdminAuditLogger::record($request, 'career_role.archived', 'career_role', (string) $role->_id);

        return response()->json(['message' => 'Career role archived.']);
    }

    public function skills(Request $request)
    {
        $validated = $request->validate([
            'search' => 'nullable|string|max:200',
            'status' => 'nullable|in:all,draft,published,archived',
            'per_page' => 'nullable|integer|min:1|max:100',
            'page' => 'nullable|integer|min:1',
        ]);

        $query = Skill::query();
        if (!empty($validated['search'])) {
            $search = trim($validated['search']);
            $query->where(function ($builder) use ($search) {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%");
            });
        }
        if (($validated['status'] ?? 'all') !== 'all') {
            $query->where('status', $validated['status']);
        }

        $skills = $query->orderBy('name')->paginate($validated['per_page'] ?? 20);

        return response()->json([
            'data' => $skills->items(),
            'total' => $skills->total(),
            'page' => $skills->currentPage(),
            'pages' => $skills->lastPage(),
        ]);
    }

    public function storeSkill(Request $request)
    {
        $skill = Skill::create($this->validateSkill($request, true));
        AdminAuditLogger::record($request, 'skill.created', 'skill', (string) $skill->_id);

        return response()->json(['data' => $skill], 201);
    }

    public function updateSkill(Request $request, string $id)
    {
        $skill = Skill::find($id);
        if (!$skill) {
            return response()->json(['message' => 'Skill not found'], 404);
        }

        $skill->update($this->validateSkill($request, false));
        AdminAuditLogger::record($request, 'skill.updated', 'skill', (string) $skill->_id);

        return response()->json(['data' => $skill]);
    }

    public function archiveSkill(Request $request, string $id)
    {
        $skill = Skill::find($id);
        if (!$skill) {
            return response()->json(['message' => 'Skill not found'], 404);
        }

        $skill->status = 'archived';
        $skill->save();
        AdminAuditLogger::record($request, 'skill.archived', 'skill', (string) $skill->_id);

        return response()->json(['message' => 'Skill archived.']);
    }

    private function validateRole(Request $request, bool $creating): array
    {
        $required = $creating ? 'required' : 'sometimes|required';

        return $request->validate([
            'title' => "{$required}|string|max:200",
            'description' => 'sometimes|nullable|string|max:10000',
            'category' => 'sometimes|nullable|string|max:120',
            'experience_level' => 'sometimes|nullable|in:entry,beginner,intermediate,senior,executive',
            'required_skills' => 'sometimes|array|max:100',
            'required_skills.*' => 'required|string|max:120',
            'recommended_skills' => 'sometimes|array|max:100',
            'recommended_skills.*' => 'required|string|max:120',
            'learning_resources' => 'sometimes|array|max:100',
            'learning_resources.*.title' => 'required|string|max:200',
            'learning_resources.*.url' => 'required|url|max:2048',
            'status' => 'sometimes|in:draft,published,archived',
        ]);
    }

    private function validateSkill(Request $request, bool $creating): array
    {
        $required = $creating ? 'required' : 'sometimes|required';

        return $request->validate([
            'name' => "{$required}|string|max:120",
            'description' => 'sometimes|nullable|string|max:5000',
            'category' => 'sometimes|nullable|string|max:120',
            'proficiency_levels' => 'sometimes|array|max:10',
            'proficiency_levels.*' => 'required|string|max:80',
            'career_role_ids' => 'sometimes|array|max:100',
            'career_role_ids.*' => 'required|string|max:80',
            'status' => 'sometimes|in:draft,published,archived',
        ]);
    }
}
