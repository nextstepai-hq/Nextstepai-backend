<?php

namespace App\Http\Controllers;

use App\Models\NotificationTemplate;
use App\Models\PlatformAnnouncement;
use App\Models\User;
use App\Services\AdminAuditLogger;
use Illuminate\Http\Request;

class AnnouncementController extends Controller
{
    public function learnerIndex(Request $request)
    {
        $userId = (string) $request->user()->_id;
        $announcements = PlatformAnnouncement::where('status', 'published')
            ->where(function ($query) use ($userId) {
                $query->where('audience', 'all')
                    ->orWhere(function ($selected) use ($userId) {
                        $selected->where('audience', 'selected')
                            ->where('user_ids', $userId);
                    });
            })
            ->orderBy('published_at', 'desc')
            ->limit(50)
            ->get(['_id', 'title', 'message', 'published_at']);

        return response()->json(['data' => $announcements]);
    }

    public function templates()
    {
        return response()->json([
            'data' => NotificationTemplate::orderBy('name')->paginate(50)->items(),
        ]);
    }

    public function storeTemplate(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'title' => 'required|string|max:200',
            'message' => 'required|string|max:5000',
            'status' => 'sometimes|in:active,archived',
        ]);
        $template = NotificationTemplate::create($validated + ['status' => 'active']);
        AdminAuditLogger::record($request, 'notification_template.created', 'notification_template', (string) $template->_id);

        return response()->json(['data' => $template], 201);
    }

    public function updateTemplate(Request $request, string $id)
    {
        $template = NotificationTemplate::find($id);
        if (!$template) {
            return response()->json(['message' => 'Notification template not found'], 404);
        }
        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:120',
            'title' => 'sometimes|required|string|max:200',
            'message' => 'sometimes|required|string|max:5000',
            'status' => 'sometimes|in:active,archived',
        ]);
        $template->update($validated);
        AdminAuditLogger::record($request, 'notification_template.updated', 'notification_template', (string) $template->_id);

        return response()->json(['data' => $template]);
    }

    public function send(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:200',
            'message' => 'required|string|max:5000',
            'audience' => 'required|in:all,selected',
            'user_ids' => 'required_if:audience,selected|array|max:500',
            'user_ids.*' => 'required|string|max:80',
            'template_id' => 'nullable|string|max:80',
        ]);
        if (($validated['audience'] ?? '') === 'selected') {
            $userIds = collect($validated['user_ids'] ?? [])->unique()->values();
            $found = User::whereIn('_id', $userIds->all())->count();
            if ($found !== $userIds->count()) {
                return response()->json(['message' => 'One or more selected users could not be found.'], 422);
            }
            $validated['user_ids'] = $userIds->all();
        } else {
            $validated['user_ids'] = [];
        }
        if (!empty($validated['template_id'])) {
            $template = NotificationTemplate::where('_id', $validated['template_id'])
                ->where('status', 'active')
                ->first();
            if (!$template) {
                return response()->json(['message' => 'Active notification template not found.'], 404);
            }
        }

        $announcement = PlatformAnnouncement::create([
            'title' => $validated['title'],
            'message' => $validated['message'],
            'audience' => $validated['audience'],
            'user_ids' => $validated['user_ids'],
            'status' => 'published',
            'created_by' => (string) $request->user()->_id,
            'published_at' => now(),
        ]);
        AdminAuditLogger::record($request, 'announcement.published', 'announcement', (string) $announcement->_id, [
            'audience' => $announcement->audience,
            'recipient_count' => $announcement->audience === 'all' ? User::count() : count($announcement->user_ids),
        ]);

        return response()->json(['data' => $announcement], 201);
    }
}
