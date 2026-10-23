<?php

namespace App\Services;

use App\Models\AdminAuditLog;
use Illuminate\Http\Request;

class AdminAuditLogger
{
    public static function record(Request $request, string $action, string $subjectType, ?string $subjectId = null, array $metadata = []): void
    {
        AdminAuditLog::create([
            'actor_id' => (string) $request->user()->_id,
            'action' => $action,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'metadata' => $metadata,
            'created_at' => now(),
        ]);
    }
}
