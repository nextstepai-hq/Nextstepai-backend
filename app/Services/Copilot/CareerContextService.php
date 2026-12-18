<?php

namespace App\Services\Copilot;

use App\Models\Certificate;
use App\Models\Progress;
use App\Models\QuizAttempt;
use App\Models\Resume;
use App\Models\ResumeAnalysis;
use App\Models\Roadmap;
use App\Models\SkillAssessment;
use App\Models\User;
use App\Models\UserStats;
use Illuminate\Support\Carbon;
use Throwable;

/**
 * Builds a small, structured snapshot of the authenticated learner's own data
 * for the Career Copilot. These are the copilot's read-only "tools": each
 * section is a controlled query scoped to the user id taken from the auth guard,
 * never an id supplied by the client.
 *
 * Only fields that exist in the database are included, and lists are capped so
 * the prompt stays small. Missing data is simply omitted, so the model can see
 * that it is unknown rather than guess.
 */
class CareerContextService
{
    protected const MAX_SKILLS = 20;
    protected const MAX_STEPS = 30;

    /** Cached per request so the summary endpoint and chat do not query twice. */
    protected array $memo = [];

    /**
     * The compact context sent with every copilot message, plus the extra
     * sections the current message actually needs.
     */
    public function forMessage(User $user, string $message): array
    {
        $context = $this->core($user);
        $intents = $this->detectIntents($message);

        if (in_array('roadmap', $intents, true) && !empty($this->activeRoadmap($user))) {
            $context['active_roadmap']['all_steps'] = $this->roadmapSteps($user);
        }
        if (in_array('resume', $intents, true)) {
            $resume = $this->latestResume($user);
            if ($resume) {
                $context['latest_resume_builder_draft'] = $resume;
            }
        }
        if (in_array('assessment', $intents, true)) {
            $assessment = $this->latestAssessment($user, true);
            if ($assessment) {
                $context['latest_skill_assessment'] = $assessment;
            }
        }

        return $context;
    }

    /** Facts used for the personalised welcome screen. */
    public function summary(User $user): array
    {
        $core = $this->core($user);
        $roadmap = $core['active_roadmap'] ?? null;

        return [
            'first_name' => $core['learner']['first_name'] ?? null,
            'career_goal' => $roadmap['target_role'] ?? ($core['resume_analysis']['target_role'] ?? null),
            'has_roadmap' => (bool) $roadmap,
            'has_resume_analysis' => isset($core['resume_analysis']),
            'roadmap_progress_percent' => $roadmap['progress_percent'] ?? null,
            'next_step' => $roadmap['next_step']['title'] ?? null,
            'next_skill' => $roadmap['next_step']['skill'] ?? null,
        ];
    }

    public function core(User $user): array
    {
        $key = 'core:' . $this->userId($user);
        if (isset($this->memo[$key])) {
            return $this->memo[$key];
        }

        $context = [
            'today' => now()->toDateString(),
            'learner' => $this->learner($user),
        ];

        foreach ([
            'resume_analysis' => fn () => $this->latestAnalysis($user),
            'active_roadmap' => fn () => $this->activeRoadmap($user),
            'other_roadmaps' => fn () => $this->otherRoadmaps($user),
            'latest_skill_assessment' => fn () => $this->latestAssessment($user, false),
            'quiz_results' => fn () => $this->quizSummary($user),
            'gamification' => fn () => $this->stats($user),
            'certificates_earned' => fn () => $this->certificateCount($user),
        ] as $section => $loader) {
            try {
                $value = $loader();
            } catch (Throwable $e) {
                // One unreadable section must not stop the conversation.
                report($e);
                $value = null;
            }
            if ($value !== null && $value !== []) {
                $context[$section] = $value;
            }
        }

        return $this->memo[$key] = $context;
    }

    /** Very small keyword router deciding which optional sections to load. */
    public function detectIntents(string $message): array
    {
        $text = mb_strtolower($message);
        $map = [
            'roadmap' => ['roadmap', 'milestone', 'next', 'learn', 'step', 'stuck', 'today', 'plan', 'progress', 'task', 'week', 'month', 'ready', 'focus'],
            'resume' => ['resume', 'cv', 'bullet', 'summary', 'linkedin', 'portfolio', 'profile', 'project description'],
            'assessment' => ['assessment', 'score', 'test result', 'weak', 'strength', 'ready', 'level'],
        ];

        return array_keys(array_filter($map, function (array $words) use ($text) {
            foreach ($words as $word) {
                if (str_contains($text, $word)) {
                    return true;
                }
            }
            return false;
        }));
    }

    protected function userId(User $user): string
    {
        return (string) $user->_id;
    }

    protected function learner(User $user): array
    {
        $name = trim((string) ($user->name ?? ''));

        return array_filter([
            'first_name' => $name !== '' ? explode(' ', $name)[0] : null,
            'field_or_domain' => $this->str($user->domain ?? null, 80),
            'profile_skills' => $this->strings($user->skills ?? [], self::MAX_SKILLS),
            'member_since' => $user->created_at ? Carbon::parse($user->created_at)->toDateString() : null,
        ], fn ($value) => $value !== null && $value !== []);
    }

    protected function latestAnalysis(User $user): ?array
    {
        $analysis = ResumeAnalysis::where('user_id', $this->userId($user))
            ->where('status', 'completed')
            ->orderBy('completed_at', 'desc')
            ->first();

        if (!$analysis) {
            return null;
        }

        return array_filter([
            'target_role' => $this->str($analysis->target_role, 120),
            'industry' => $this->str($analysis->industry, 80),
            'experience_level' => $this->str($analysis->experience_level, 60),
            'resume_was_uploaded' => (bool) $analysis->has_resume,
            'current_skills' => $this->strings($analysis->current_skills ?? [], self::MAX_SKILLS),
            'skill_gaps' => $this->strings($analysis->skill_gaps ?? [], self::MAX_SKILLS),
            'analysed_on' => $analysis->completed_at ? Carbon::parse($analysis->completed_at)->toDateString() : null,
        ], fn ($value) => $value !== null && $value !== []);
    }

    /** Most recent roadmap that is not finished (falls back to the most recent one). */
    protected function activeRoadmap(User $user): ?array
    {
        $key = 'active:' . $this->userId($user);
        if (array_key_exists($key, $this->memo)) {
            return $this->memo[$key];
        }

        $roadmaps = $this->roadmapsWithProgress($user);
        $active = collect($roadmaps)->first(fn ($item) => !$item['finished']) ?? ($roadmaps[0] ?? null);
        if (!$active) {
            return $this->memo[$key] = null;
        }

        /** @var Roadmap $roadmap */
        $roadmap = $active['roadmap'];
        $nodes = $this->orderedNodes($roadmap);
        $completed = $active['completed'];
        $pending = array_values(array_filter($nodes, fn ($node) => !in_array((string) ($node['id'] ?? ''), $completed, true)));
        $next = $pending[0] ?? null;

        $practice = collect($active['progress']?->practice_tasks ?? [])
            ->filter(fn ($task) => is_array($task) && empty($task['completed']));

        return $this->memo[$key] = array_filter([
            'target_role' => $this->str($roadmap->target_role, 120),
            'learner_goal_description' => $this->str($roadmap->description, 300),
            'total_steps' => count($nodes),
            'completed_steps' => count(array_intersect(array_map(fn ($node) => (string) ($node['id'] ?? ''), $nodes), $completed)),
            'progress_percent' => $active['percent'],
            'started_tracking' => (bool) $active['progress'],
            'last_step_completed_on' => $active['last_completed_at'],
            'next_step' => $next ? $this->nodeSummary($next, true) : null,
            'upcoming_steps' => array_map(fn ($node) => $this->nodeSummary($node, false), array_slice($pending, 1, 2)),
            'open_practice_tasks' => $practice->count() ?: null,
            'skills_already_listed_on_roadmap' => $this->strings($roadmap->current_skills ?? [], self::MAX_SKILLS),
        ], fn ($value) => $value !== null && $value !== []);
    }

    protected function roadmapSteps(User $user): array
    {
        $roadmaps = $this->roadmapsWithProgress($user);
        $active = collect($roadmaps)->first(fn ($item) => !$item['finished']) ?? ($roadmaps[0] ?? null);
        if (!$active) {
            return [];
        }

        return array_map(fn ($node) => [
            'step' => (int) ($node['order'] ?? 0),
            'title' => $this->str($node['title'] ?? '', 120),
            'skill' => $this->str($node['skill_name'] ?? '', 60),
            'level' => $this->str($node['level'] ?? '', 20),
            'done' => in_array((string) ($node['id'] ?? ''), $active['completed'], true),
        ], array_slice($this->orderedNodes($active['roadmap']), 0, self::MAX_STEPS));
    }

    protected function otherRoadmaps(User $user): array
    {
        $roadmaps = $this->roadmapsWithProgress($user);
        $active = collect($roadmaps)->first(fn ($item) => !$item['finished']) ?? ($roadmaps[0] ?? null);
        $activeId = $active ? (string) $active['roadmap']->_id : null;

        return collect($roadmaps)
            ->filter(fn ($item) => (string) $item['roadmap']->_id !== $activeId)
            ->take(3)
            ->map(fn ($item) => [
                'target_role' => $this->str($item['roadmap']->target_role, 120),
                'progress_percent' => $item['percent'],
                'finished' => $item['finished'],
            ])
            ->values()
            ->all();
    }

    /** @return array<int, array{roadmap: Roadmap, progress: ?Progress, completed: array, percent: int, finished: bool, last_completed_at: ?string}> */
    protected function roadmapsWithProgress(User $user): array
    {
        $key = 'roadmaps:' . $this->userId($user);
        if (isset($this->memo[$key])) {
            return $this->memo[$key];
        }

        $roadmaps = Roadmap::where('user_id', $this->userId($user))
            ->orderBy('created_at', 'desc')
            ->limit(6)
            ->get();
        $progress = Progress::where('user_id', $this->userId($user))
            ->whereIn('roadmap_id', $roadmaps->map(fn ($roadmap) => (string) $roadmap->_id)->all())
            ->get()
            ->keyBy(fn ($item) => (string) $item->roadmap_id);

        return $this->memo[$key] = $roadmaps->map(function (Roadmap $roadmap) use ($progress) {
            $record = $progress->get((string) $roadmap->_id);
            $completed = array_map('strval', $record->completed_nodes ?? []);
            $total = count($roadmap->nodes ?? []);
            $done = count(array_intersect(array_map(fn ($node) => (string) ($node['id'] ?? ''), $roadmap->nodes ?? []), $completed));
            $last = collect($record->node_activity ?? [])->pluck('completed_at')->filter()->sort()->last();

            return [
                'roadmap' => $roadmap,
                'progress' => $record,
                'completed' => $completed,
                'percent' => $total > 0 ? (int) round($done / $total * 100) : 0,
                'finished' => ($record->status ?? null) === 'completed' || ($total > 0 && $done >= $total),
                'last_completed_at' => $last ? Carbon::parse($last)->toDateString() : null,
            ];
        })->all();
    }

    protected function orderedNodes(Roadmap $roadmap): array
    {
        $nodes = array_values(array_filter($roadmap->nodes ?? [], 'is_array'));
        usort($nodes, fn ($a, $b) => (int) ($a['order'] ?? 0) <=> (int) ($b['order'] ?? 0));

        return $nodes;
    }

    protected function nodeSummary(array $node, bool $withDescription): array
    {
        return array_filter([
            'step' => (int) ($node['order'] ?? 0),
            'title' => $this->str($node['title'] ?? '', 120),
            'skill' => $this->str($node['skill_name'] ?? '', 60),
            'level' => $this->str($node['level'] ?? '', 20),
            'estimated_time' => $this->str($node['estimated_time'] ?? '', 30),
            'description' => $withDescription ? $this->str($node['description'] ?? '', 400) : null,
        ], fn ($value) => $value !== null && $value !== '' && $value !== 0);
    }

    protected function latestAssessment(User $user, bool $detailed): ?array
    {
        $assessment = SkillAssessment::where('user_id', $this->userId($user))
            ->where('status', 'completed')
            ->orderBy('completed_at', 'desc')
            ->first();
        $result = $assessment?->result;
        if (!is_array($result)) {
            return null;
        }

        $skills = collect($result['skills'] ?? [])->filter('is_array')->take(self::MAX_SKILLS)->map(fn ($skill) => array_filter([
            'skill' => $this->str($skill['skill_name'] ?? '', 60),
            'score_percent' => isset($skill['percentage']) ? (int) round((float) $skill['percentage']) : null,
            'level' => $this->str($skill['level'] ?? '', 30),
            'interview_importance' => $detailed ? $this->str($skill['interview_importance'] ?? '', 20) : null,
        ], fn ($value) => $value !== null && $value !== ''))->values()->all();

        return array_filter([
            'target_role' => $this->str($assessment->target_role, 120),
            'overall_percent' => isset($result['percentage']) ? (int) round((float) $result['percentage']) : null,
            'passed' => isset($result['passed']) ? (bool) $result['passed'] : null,
            'per_skill' => $skills,
            'taken_on' => $assessment->completed_at ? Carbon::parse($assessment->completed_at)->toDateString() : null,
        ], fn ($value) => $value !== null && $value !== []);
    }

    protected function quizSummary(User $user): ?array
    {
        $attempts = QuizAttempt::where('user_id', $this->userId($user))
            ->orderBy('completed_at', 'desc')
            ->limit(20)
            ->get();
        if ($attempts->isEmpty()) {
            return null;
        }

        return [
            'recent_attempts_counted' => $attempts->count(),
            'passed' => $attempts->where('passed', true)->count(),
            'average_percent' => (int) round((float) $attempts->avg('percentage')),
            'last_attempts' => $attempts->take(3)->map(fn ($attempt) => array_filter([
                'percent' => (int) round((float) $attempt->percentage),
                'passed' => (bool) $attempt->passed,
                'on' => $attempt->completed_at ? Carbon::parse($attempt->completed_at)->toDateString() : null,
            ], fn ($value) => $value !== null))->values()->all(),
        ];
    }

    protected function stats(User $user): ?array
    {
        $stats = UserStats::where('user_id', $this->userId($user))->first();
        if (!$stats) {
            return null;
        }

        return array_filter([
            'xp' => (int) ($stats->xp ?? 0),
            'level' => (int) ($stats->level ?? 1),
            'streak_days' => (int) ($stats->streak ?? 0),
            'last_active' => $stats->last_active ? Carbon::parse($stats->last_active)->toDateString() : null,
        ], fn ($value) => $value !== null);
    }

    protected function certificateCount(User $user): ?int
    {
        $count = Certificate::where('user_id', $this->userId($user))->whereNull('revoked_at')->count();

        return $count > 0 ? $count : null;
    }

    /** Latest resume-builder draft, reduced to what helps with writing advice. */
    protected function latestResume(User $user): ?array
    {
        $resume = Resume::where('user_id', $this->userId($user))->orderBy('updated_at', 'desc')->first();
        $data = $resume?->resume_data;
        if (!is_array($data)) {
            return null;
        }

        $skills = $data['skills'] ?? [];
        $flatSkills = is_array($skills)
            ? collect($skills)->flatten()->filter(fn ($skill) => is_string($skill))->all()
            : [];

        return array_filter([
            'target_role' => $this->str($resume->target_role, 120),
            'professional_title' => $this->str($data['personal_info']['professional_title'] ?? '', 120),
            'summary' => $this->str($data['summary'] ?? '', 700),
            'skills' => $this->strings($flatSkills, 30),
            'work_experience' => collect($data['work_experience'] ?? [])->filter('is_array')->take(4)->map(fn ($job) => array_filter([
                'role' => $this->str($job['role'] ?? '', 100),
                'company' => $this->str($job['company'] ?? '', 100),
                'duration' => $this->str($job['duration'] ?? '', 60),
                'achievements' => $this->strings($job['achievements'] ?? [], 4, 300),
            ]))->values()->all(),
            'projects' => collect($data['projects'] ?? [])->filter('is_array')->take(4)->map(fn ($project) => array_filter([
                'name' => $this->str($project['name'] ?? ($project['title'] ?? ''), 100),
                'description' => $this->str($project['description'] ?? '', 300),
            ]))->values()->all(),
            'education' => collect($data['education'] ?? [])->filter('is_array')->take(3)->map(fn ($item) => array_filter([
                'degree' => $this->str($item['degree'] ?? '', 120),
                'institution' => $this->str($item['institution'] ?? '', 120),
                'year' => $this->str($item['year'] ?? '', 20),
            ]))->values()->all(),
            'certifications' => $this->strings($data['certifications'] ?? [], 8),
        ], fn ($value) => $value !== null && $value !== [] && $value !== '');
    }

    protected function str($value, int $max): ?string
    {
        if (!is_scalar($value)) {
            return null;
        }
        $text = trim(preg_replace('/\s+/u', ' ', (string) $value));

        return $text === '' ? null : mb_substr($text, 0, $max);
    }

    /** Normalise a list that may hold strings or {name|skill_name|skill} objects. */
    protected function strings($items, int $limit, int $max = 80): array
    {
        if (!is_array($items)) {
            return [];
        }

        $out = [];
        foreach ($items as $item) {
            $value = is_array($item)
                ? ($item['name'] ?? $item['skill_name'] ?? $item['skill'] ?? $item['title'] ?? null)
                : $item;
            $value = $this->str($value, $max);
            if ($value !== null && !in_array($value, $out, true)) {
                $out[] = $value;
            }
            if (count($out) >= $limit) {
                break;
            }
        }

        return $out;
    }
}
