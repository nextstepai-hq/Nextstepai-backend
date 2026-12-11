<?php

namespace App\Http\Controllers;

use App\Models\PlatformSetting;
use App\Services\AdminAuditLogger;
use Illuminate\Http\Request;

class PlatformSettingsController extends Controller
{
    private const ALLOWED_SETTINGS = [
        'site_name' => ['type' => 'string', 'max' => 120],
        'support_email' => ['type' => 'email', 'max' => 255],
        'support_url' => ['type' => 'url', 'max' => 2048],
        'maintenance_notice' => ['type' => 'string', 'max' => 1000],
        'social_link_1_label' => ['type' => 'string', 'max' => 40],
        'social_link_1_url' => ['type' => 'url:http,https', 'max' => 2048],
        'social_link_2_label' => ['type' => 'string', 'max' => 40],
        'social_link_2_url' => ['type' => 'url:http,https', 'max' => 2048],
    ];

    public function index()
    {
        return response()->json([
            'data' => PlatformSetting::whereIn('key', array_keys(self::ALLOWED_SETTINGS))
                ->get(['key', 'value']),
        ]);
    }

    public function socialLinks()
    {
        $settings = PlatformSetting::whereIn('key', [
            'social_link_1_label',
            'social_link_1_url',
            'social_link_2_label',
            'social_link_2_url',
        ])->pluck('value', 'key');

        $links = collect([1, 2])
            ->map(function ($number) use ($settings) {
                $label = $settings->get("social_link_{$number}_label");
                $url = $settings->get("social_link_{$number}_url");

                return $label && $url ? ['label' => $label, 'url' => $url] : null;
            })
            ->filter()
            ->values();

        return response()->json(['data' => $links]);
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'settings' => 'required|array|min:1|max:'.count(self::ALLOWED_SETTINGS),
            'settings.*' => 'nullable|string|max:2048',
        ]);
        $settings = $validated['settings'];
        $unknown = array_diff(array_keys($settings), array_keys(self::ALLOWED_SETTINGS));
        if ($unknown) {
            return response()->json(['message' => 'Unsupported setting key.', 'keys' => array_values($unknown)], 422);
        }
        foreach ($settings as $key => $value) {
            $rules = self::ALLOWED_SETTINGS[$key];
            $validator = validator([$key => $value], [$key => "nullable|{$rules['type']}|max:{$rules['max']}"]);
            if ($validator->fails()) {
                return response()->json(['message' => 'Invalid setting value.', 'errors' => $validator->errors()], 422);
            }
            PlatformSetting::updateOrCreate(
                ['key' => $key],
                ['value' => $value, 'updated_by' => (string) $request->user()->_id]
            );
        }
        AdminAuditLogger::record($request, 'platform_settings.updated', 'platform_settings', null, [
            'keys' => array_keys($settings),
        ]);

        return $this->index();
    }
}
