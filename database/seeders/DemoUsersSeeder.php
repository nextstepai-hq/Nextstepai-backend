<?php

namespace Database\Seeders;

use App\Models\Certificate;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\PlatformAnnouncement;
use App\Models\Progress;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Resume;
use App\Models\ResumeAnalysis;
use App\Models\Roadmap;
use App\Models\SkillAssessment;
use App\Models\User;
use App\Models\UserStats;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Five demo learners whose data exercises every learner feature:
 * roadmaps (completed / in progress / just started), progress and weak points,
 * practice tasks in every review state, quizzes (passed and failed),
 * certificates (active and revoked), course enrollments, resume, skill gap
 * analysis, skill assessment, Copilot chat history, leaderboard, streaks and
 * an announcement.
 *
 * Idempotent: records are matched on stable keys, so re-running updates them.
 * All accounts use the reserved .test domain, so no real inbox is involved.
 * Remove everything again with: php artisan db:seed --class=RemoveDemoUsersSeeder
 *
 *   php artisan db:seed --class=DemoUsersSeeder
 *   Password for every demo account: Demo@12345
 */
class DemoUsersSeeder extends Seeder
{
    public const EMAIL_DOMAIN = '@nextstepai.test';
    public const PASSWORD = 'Demo@12345';
    public const ANNOUNCEMENT_TITLE = 'Demo: Welcome to your NextStep AI test account';

    /** Real YouTube video ids already used by the platform's fixtures. */
    private const VIDEO_A = 'aqz-KE-bpKQ';
    private const VIDEO_B = 'M7lc1UVf-VE';

    public function run(): void
    {
        // Enrollments point at catalogue courses, so make sure they exist.
        $this->call(CourseCatalogSeeder::class);

        $userIds = [];
        foreach ($this->people() as $person) {
            $user = User::updateOrCreate(
                ['email' => $person['email']],
                [
                    'name' => $person['name'],
                    'password' => self::PASSWORD,
                    'role' => 'user',
                    'status' => 'active',
                    'domain' => $person['domain'],
                    'skills' => $person['skills'],
                    'location' => $person['location'],
                ]
            );
            $userId = (string) $user->_id;
            $userIds[] = $userId;

            $progressIds = [];
            foreach ($person['roadmaps'] as $index => $plan) {
                $progressIds[] = $this->seedRoadmap($userId, $person, $plan, $index);
            }

            UserStats::updateOrCreate(['user_id' => $userId], $person['stats'] + ['last_active' => now()->subDays($person['inactive_days'] ?? 0)]);

            $this->seedQuizzes($userId, $progressIds[0] ?? '', $person['quizzes'] ?? []);
            $this->seedEnrollments($userId, $person['courses'] ?? []);
            if (! empty($person['resume'])) {
                $this->seedResume($user, $person);
            }
            if (! empty($person['analysis'])) {
                $this->seedAnalysis($userId, $person);
            }
            if (! empty($person['assessment'])) {
                $this->seedAssessment($userId, $person);
            }
            $this->seedChats($userId, $person['chats'] ?? []);
        }

        PlatformAnnouncement::updateOrCreate(
            ['title' => self::ANNOUNCEMENT_TITLE],
            [
                'message' => 'This announcement is only visible to the five demo accounts and confirms the in-app announcements feed is working.',
                'audience' => 'selected',
                'user_ids' => $userIds,
                'status' => 'published',
                'created_by' => $userIds[0],
                'published_at' => now()->subHours(5),
            ]
        );

        $this->command?->info('Demo users seeded: ' . count($userIds));
        foreach ($this->people() as $person) {
            $this->command?->line('  ' . $person['email'] . '  (' . $person['persona'] . ')');
        }
        $this->command?->line('Password for all: ' . self::PASSWORD);
    }

    // ---------------------------------------------------------------- roadmaps

    private function seedRoadmap(string $userId, array $person, array $plan, int $index): string
    {
        $nodes = [];
        foreach ($plan['nodes'] as $i => [$skill, $title, $description, $time, $level]) {
            $nodes[] = [
                'id' => (string) ($i + 1), 'skill_name' => $skill, 'title' => $title, 'description' => $description,
                'estimated_time' => $time, 'level' => $level, 'order' => $i + 1,
            ];
        }
        $done = $plan['done'];
        $total = count($nodes);
        $completed = $done >= $total;
        $startedDaysAgo = $plan['started_days_ago'];

        $roadmap = Roadmap::updateOrCreate(
            ['user_id' => $userId, 'target_role' => $plan['role']],
            [
                'description' => $plan['description'],
                'current_skills' => $person['skills'],
                'skill_gaps' => array_column(array_slice($nodes, $done), 'skill_name'),
                'language' => 'English',
                'status' => $completed ? 'completed' : 'active',
                'nodes' => $nodes,
            ]
        );
        $roadmapId = (string) $roadmap->_id;

        $activity = [];
        $tasks = [];
        foreach ($nodes as $i => $node) {
            $isDone = $i < $done;
            if ($isDone) {
                // Spread completions between the start date and today; the most recent fall in this week.
                $daysAgo = (int) round($startedDaysAgo - ($startedDaysAgo * ($i + 1) / max($done, 1)));
                $activity[] = ['node_id' => $node['id'], 'skill_name' => $node['skill_name'], 'title' => $node['title'], 'completed_at' => now()->subDays(max($daysAgo, 0) + ($person['inactive_days'] ?? 0))->subHours($i)->toIso8601String()];
            }
            $status = $plan['task_states'][$i] ?? ($isDone ? 'approved' : 'not_submitted');
            $tasks[] = $this->practiceTask($node, $status, $person['slug']);
        }

        $progress = Progress::updateOrCreate(
            ['user_id' => $userId, 'roadmap_id' => $roadmapId],
            [
                'completed_nodes' => array_map('strval', $done ? range(1, $done) : []),
                'videos_watched' => $done > 0 ? array_slice([self::VIDEO_A, self::VIDEO_B], 0, min($done, 2)) : [],
                'passed_quizzes' => $done > 1 ? [self::VIDEO_A] : [],
                'node_activity' => $activity,
                'practice_tasks' => $tasks,
                'status' => $completed ? 'completed' : 'in_progress',
                'started_at' => now()->subDays($startedDaysAgo),
                'completed_at' => $completed ? now()->subDays(max(1, (int) floor($startedDaysAgo / 6))) : null,
            ]
        );

        if ($completed) {
            $certificate = $plan['certificate'] ?? [];
            Certificate::updateOrCreate(
                ['user_id' => $userId, 'roadmap_id' => $roadmapId],
                [
                    'certificate_code' => 'NSDEMO' . strtoupper($person['slug']) . ($index + 1),
                    'issued_at' => now()->subDays(max(1, (int) floor($startedDaysAgo / 6))),
                    'revoked_at' => ! empty($certificate['revoked']) ? now()->subDays(3) : null,
                    'revocation_reason' => $certificate['revoked'] ?? null,
                ]
            );
        }

        return (string) $progress->_id;
    }

    private function practiceTask(array $node, string $status, string $slug): array
    {
        $submitted = in_array($status, ['submitted', 'approved', 'needs_revision'], true);
        $feedback = [
            'approved' => 'Clear implementation with a good README. Approved.',
            'needs_revision' => 'Good start. Please add input validation and explain your design choices in the README, then resubmit.',
        ][$status] ?? null;

        return [
            'task_id' => 'task-' . $node['id'],
            'node_id' => $node['id'],
            'skill_name' => $node['skill_name'],
            'title' => 'Build a practical project for ' . $node['skill_name'],
            'deliverable' => 'Create a small portfolio-ready example using ' . $node['skill_name'] . '.',
            'revision_step' => 'Review the implementation and explain your decisions.',
            'completed' => $status === 'approved',
            'completed_at' => $submitted ? now()->subDays(2)->toIso8601String() : null,
            'portfolio_url' => $submitted ? 'https://github.com/example/' . $slug . '-' . Str::slug($node['skill_name']) : null,
            'submission_notes' => $submitted ? 'Project for ' . $node['skill_name'] . ' with a short write-up of what I learned.' : null,
            'submission_file_url' => null,
            'mentor_review_status' => $status,
            'mentor_feedback' => $feedback,
        ];
    }

    // ----------------------------------------------------------------- quizzes

    private function seedQuizzes(string $userId, string $progressId, array $plans): void
    {
        $definitions = [
            self::VIDEO_A => ['Laravel Routing & REST API Design', 'Laravel APIs', [
                ['Which Laravel feature validates incoming request data?', ['Form Request', 'Blade component', 'Migration', 'Seeder'], 'Form Request', 'Form Request classes keep request validation organized.'],
                ['Which HTTP method is commonly used to partially update a resource?', ['PATCH', 'GET', 'HEAD', 'OPTIONS'], 'PATCH', 'PATCH describes a partial update to a resource.'],
                ['Which status code represents a validation error?', ['422', '201', '301', '503'], '422', '422 Unprocessable Entity is commonly used for validation failures.'],
            ]],
            self::VIDEO_B => ['Web Fundamentals Refresher', 'Web Fundamentals', [
                ['Which HTML element is best for the main navigation?', ['<nav>', '<div>', '<span>', '<section>'], '<nav>', 'The nav landmark tells assistive technology where navigation lives.'],
                ['Which CSS layout is designed for two-dimensional grids?', ['CSS Grid', 'Floats', 'Inline-block', 'Tables'], 'CSS Grid', 'Grid controls rows and columns together.'],
                ['What does "async" in JavaScript let a function do?', ['Use await', 'Run faster', 'Skip errors', 'Block the page'], 'Use await', 'An async function can pause on promises with await.'],
            ]],
        ];

        foreach ($plans as $i => [$videoId, $correctCount]) {
            [$videoTitle, $skill, $raw] = $definitions[$videoId];
            $questions = array_map(fn ($q) => ['question' => $q[0], 'options' => $q[1], 'correct_answer' => $q[2], 'explanation' => $q[3]], $raw);

            $quiz = Quiz::firstOrCreate(['video_id' => $videoId], ['video_title' => $videoTitle, 'skill_name' => $skill, 'questions' => $questions]);
            if (empty($quiz->questions)) {
                $quiz->update(['video_title' => $videoTitle, 'skill_name' => $skill, 'questions' => $questions]);
                $quiz->refresh();
            }

            // Score against whatever questions the stored quiz really has.
            $results = [];
            foreach (array_values($quiz->questions ?? []) as $n => $question) {
                $correct = $question['correct_answer'] ?? '';
                $isCorrect = $n < $correctCount;
                $wrong = collect($question['options'] ?? [])->first(fn ($o) => $o !== $correct) ?? '';
                $results[] = [
                    'question' => $question['question'] ?? '',
                    'user_answer' => $isCorrect ? $correct : $wrong,
                    'correct_answer' => $correct,
                    'explanation' => $question['explanation'] ?? '',
                    'is_correct' => $isCorrect,
                ];
            }
            $total = count($results);
            if ($total === 0) {
                continue;
            }
            $score = count(array_filter($results, fn ($r) => $r['is_correct']));
            $percentage = (int) round($score / $total * 100);

            QuizAttempt::updateOrCreate(
                ['quiz_id' => (string) $quiz->_id, 'user_id' => $userId, 'progress_id' => $progressId, 'node_id' => (string) ($i + 1)],
                [
                    'score' => $score, 'total' => $total, 'percentage' => $percentage, 'passed' => $percentage >= 70,
                    'results' => $results, 'completed_at' => now()->subDays(2 + $i),
                ]
            );
        }
    }

    // ------------------------------------------------------------- enrollments

    private function seedEnrollments(string $userId, array $plans): void
    {
        foreach ($plans as $title => $percent) {
            $course = Course::where('title', $title)->first();
            if (! $course) {
                continue;
            }
            $lessons = max(1, $course->lessons()->count());
            $status = $percent >= 100 ? 'completed' : 'in_progress';
            Enrollment::updateOrCreate(
                ['user_id' => $userId, 'course_id' => (string) $course->_id],
                [
                    'progress_percentage' => $percent,
                    'completed_lessons' => (int) floor($lessons * $percent / 100),
                    'status' => $status,
                    'enrolled_at' => now()->subDays(20),
                    'completed_at' => $status === 'completed' ? now()->subDays(4) : null,
                ]
            );
        }
    }

    // ------------------------------------------------------- resume & analysis

    private function seedResume(User $user, array $person): void
    {
        $r = $person['resume'];
        Resume::updateOrCreate(
            ['user_id' => (string) $user->_id, 'target_role' => $person['target_role']],
            [
                'title' => $person['name'] . ' – ' . $person['target_role'],
                'industry' => 'Technology',
                'experience_level' => $r['level'],
                'raw_prompt' => 'Create a ' . $person['target_role'] . ' resume.',
                'raw_input' => $r['summary'],
                'photo_url' => null,
                'meta_data' => [
                    'template_id' => 'TEMPL_TECH_MINIMAL',
                    'ats_score_forecast' => $r['ats'],
                    'ats_breakdown' => ['keywords' => $r['ats'] + 2, 'structure' => min(95, $r['ats'] + 6), 'impact' => $r['ats'] - 8],
                ],
                'resume_data' => [
                    'personal_info' => [
                        'full_name' => $person['name'],
                        'professional_title' => $person['target_role'],
                        'email' => $person['email'],
                        'phone' => '',
                        'location' => $person['location']['city'] . ', Pakistan',
                    ],
                    'summary' => $r['summary'],
                    'skills' => [
                        'hard_skills' => $person['skills'],
                        'soft_skills' => ['Communication', 'Problem solving', 'Teamwork'],
                        'tools_technologies' => $r['tools'],
                    ],
                    'work_experience' => [[
                        'company' => 'Example Tech',
                        'role' => $r['job'],
                        'location' => $person['location']['city'] . ', Pakistan',
                        'duration' => '2025 - Present',
                        'achievements' => $r['achievements'],
                    ]],
                    'education' => [[
                        'degree' => $r['degree'],
                        'institution' => 'Example University',
                        'year' => '2024',
                    ]],
                    'projects' => [[
                        'name' => $r['project'][0],
                        'description' => $r['project'][1],
                        'technologies' => array_slice($person['skills'], 0, 3),
                    ]],
                ],
            ]
        );
    }

    private function seedAnalysis(string $userId, array $person): void
    {
        $a = $person['analysis'];
        ResumeAnalysis::updateOrCreate(
            ['user_id' => $userId, 'target_role' => $person['target_role']],
            [
                'language' => 'English',
                'status' => 'completed',
                'has_resume' => ! empty($person['resume']),
                'current_skills' => $person['skills'],
                'required_skills' => array_merge(array_slice($person['skills'], 0, 2), $a['gaps']),
                'skill_gaps' => $a['gaps'],
                'industry' => 'Technology',
                'experience_level' => $person['resume']['level'] ?? 'Entry Level',
                'skill_importance' => array_map(fn ($g, $i) => [
                    'skill' => $g, 'market_usage_percent' => 82 - $i * 9,
                    'interview_importance' => $i === 0 ? 'High' : 'Medium',
                    'reason' => $g . ' appears often in current ' . $person['target_role'] . ' job listings.',
                ], $a['gaps'], array_keys($a['gaps'])),
                'started_at' => now()->subDays(6),
                'completed_at' => now()->subDays(6)->addMinutes(2),
            ]
        );
    }

    private function seedAssessment(string $userId, array $person): void
    {
        [$skill, $questionsRaw, $correctCount] = $person['assessment'];
        $questions = array_map(fn ($q) => [
            'id' => (string) Str::uuid(), 'skill_name' => $skill, 'question' => $q[0], 'options' => $q[1],
            'correct_answer' => $q[2], 'explanation' => $q[3], 'difficulty' => 'Beginner',
        ], $questionsRaw);
        $total = count($questions);
        $percentage = (int) round($correctCount / $total * 100);
        $passed = $percentage >= 70;
        $level = $percentage >= 80 ? 'Professional' : ($percentage >= 50 ? 'Intermediate' : 'Beginner');

        $existing = SkillAssessment::where('user_id', $userId)->where('target_role', $person['target_role'])->first();
        if ($existing && ! empty($existing->questions)) {
            // Keep stable question ids on re-runs.
            foreach ($questions as $n => &$q) {
                $q['id'] = $existing->questions[$n]['id'] ?? $q['id'];
            }
            unset($q);
        }

        SkillAssessment::updateOrCreate(
            ['user_id' => $userId, 'target_role' => $person['target_role']],
            [
                'industry' => 'Technology',
                'experience_level' => 'Entry Level',
                'language' => 'English',
                'skills' => [['skill_name' => $skill, 'market_usage_percent' => 80, 'interview_importance' => 'High', 'importance_reason' => 'Core skill for a ' . $person['target_role'] . '.']],
                'questions' => $questions,
                'status' => 'completed',
                'result' => [
                    'score' => $correctCount, 'total' => $total, 'percentage' => $percentage, 'passed' => $passed,
                    'skills' => [['skill_name' => $skill, 'score' => $correctCount, 'total' => $total, 'percentage' => $percentage, 'level' => $level, 'market_usage_percent' => 80, 'interview_importance' => 'High', 'importance_reason' => 'Core skill for a ' . $person['target_role'] . '.']],
                    'questions' => array_map(fn ($q, $n) => [
                        'id' => $q['id'], 'skill_name' => $q['skill_name'], 'question' => $q['question'],
                        'selected_answer' => $n < $correctCount ? $q['correct_answer'] : collect($q['options'])->first(fn ($o) => $o !== $q['correct_answer']),
                        'correct_answer' => $q['correct_answer'], 'explanation' => $q['explanation'], 'difficulty' => $q['difficulty'],
                        'is_correct' => $n < $correctCount,
                    ], $questions, array_keys($questions)),
                    'xp_awarded' => $passed ? 25 : 10,
                ],
                'completed_at' => now()->subDays(5),
            ]
        );
    }

    // ------------------------------------------------------------------- chats

    private function seedChats(string $userId, array $chats): void
    {
        foreach ($chats as $c => [$title, $turns]) {
            $conversation = ChatConversation::updateOrCreate(
                ['user_id' => $userId, 'title' => $title],
                ['message_count' => count($turns), 'last_message_at' => now()->subDays($c + 1)]
            );
            $conversationId = (string) $conversation->_id;
            ChatMessage::where('conversation_id', $conversationId)->delete();
            foreach ($turns as $t => $content) {
                $message = new ChatMessage([
                    'conversation_id' => $conversationId,
                    'user_id' => $userId,
                    'role' => $t % 2 === 0 ? 'user' : 'assistant',
                    'content' => $content,
                ]);
                $message->created_at = now()->subDays($c + 1)->addMinutes($t);
                $message->save();
            }
        }
    }

    // ------------------------------------------------------------------ people

    public function people(): array
    {
        return [
            [
                'slug' => 'ayesha', 'persona' => 'top learner: completed roadmap + certificate, passed quizzes, full resume',
                'name' => 'Ayesha Khan', 'email' => 'ayesha.khan' . self::EMAIL_DOMAIN,
                'domain' => 'Software Development', 'target_role' => 'Frontend Developer',
                'skills' => ['HTML', 'CSS', 'JavaScript', 'React', 'Git'],
                'location' => ['city' => 'Lahore', 'country' => 'Pakistan', 'lat' => 31.5204, 'lng' => 74.3587],
                'stats' => ['xp' => 1240, 'level' => 9, 'streak' => 21, 'badges' => ['Fast Starter', 'Weekly Learner', 'Roadmap Finisher', 'Quiz Master', 'Project Builder']],
                'roadmaps' => [
                    ['role' => 'Frontend Developer', 'description' => 'Build modern, accessible web interfaces with React.', 'done' => 4, 'started_days_ago' => 40, 'nodes' => [
                        ['HTML & Semantics', 'Write semantic, accessible HTML', 'Landmarks, forms and accessible markup.', '3 days', 'Beginner'],
                        ['Responsive CSS', 'Build responsive layouts', 'Flexbox, Grid and mobile-first design.', '4 days', 'Beginner'],
                        ['React Fundamentals', 'Build React interfaces', 'Components, props, state and events.', '5 days', 'Intermediate'],
                        ['Frontend Testing', 'Test UI behaviour', 'Component and integration tests.', '4 days', 'Intermediate'],
                    ]],
                    ['role' => 'Full Stack Developer', 'description' => 'Add backend APIs and databases to your frontend skills.', 'done' => 2, 'started_days_ago' => 9, 'task_states' => [2 => 'submitted'], 'nodes' => [
                        ['Node.js Basics', 'Run JavaScript on the server', 'Modules, npm and the event loop.', '3 days', 'Beginner'],
                        ['REST APIs', 'Design REST endpoints', 'Routing, validation and status codes.', '4 days', 'Intermediate'],
                        ['Databases', 'Store data with MongoDB', 'Schemas, queries and indexes.', '4 days', 'Intermediate'],
                        ['Authentication', 'Secure your API', 'Tokens, sessions and permissions.', '3 days', 'Intermediate'],
                        ['Deployment', 'Ship to production', 'Environment variables, builds and hosting.', '3 days', 'Intermediate'],
                    ]],
                ],
                'quizzes' => [[self::VIDEO_B, 3], [self::VIDEO_A, 3]],
                'courses' => ['HTML & CSS Foundations' => 100, 'React from Zero to Components' => 60, 'TypeScript for JavaScript Developers' => 25],
                'resume' => ['level' => 'Entry Level', 'ats' => 86, 'job' => 'Frontend Intern', 'degree' => 'BS Computer Science', 'tools' => ['Vite', 'Figma', 'Jest'],
                    'summary' => 'Frontend developer who builds accessible, responsive React applications and cares about clean UI code.',
                    'achievements' => ['Built 12 reusable React components used across three internal tools.', 'Improved Lighthouse accessibility score from 72 to 96.'],
                    'project' => ['Study Planner', 'A responsive React app for planning study sessions with progress charts.']],
                'analysis' => ['gaps' => ['TypeScript', 'Frontend Testing', 'Performance Optimization']],
                'assessment' => ['React', [
                    ['Which hook stores component state?', ['useState', 'useEffect', 'useMemo', 'useRef'], 'useState', 'useState creates and updates local component state.'],
                    ['What does a key prop help React do?', ['Track list items', 'Style elements', 'Fetch data', 'Handle errors'], 'Track list items', 'Keys let React match list items between renders.'],
                    ['Where should side effects such as data fetching run?', ['useEffect', 'render body', 'useState', 'JSX'], 'useEffect', 'Effects run after render, outside the render body.'],
                    ['What should an icon-only button include?', ['An accessible name', 'A shadow', 'A tooltip only', 'A background image'], 'An accessible name', 'Assistive technology needs a label for the control.'],
                ], 4],
                'chats' => [
                    ['Preparing for a frontend interview', [
                        'I have a frontend interview next week. What should I revise first?',
                        'Based on your roadmap you have already completed React Fundamentals and Frontend Testing, so focus on explaining your projects clearly, then revise JavaScript closures, the event loop and how React re-renders. Practise one small component live, such as a searchable list.',
                        'Can you give me one practice question on closures?',
                        'Sure: write a function makeCounter() that returns a function; each call to the returned function should return the next number starting from 1. Then explain why the count is not reset between calls.',
                    ]],
                ],
            ],
            [
                'slug' => 'bilal', 'persona' => 'mid-progress: weak points, task awaiting review, a failed quiz',
                'name' => 'Bilal Ahmed', 'email' => 'bilal.ahmed' . self::EMAIL_DOMAIN,
                'domain' => 'Data & Analytics', 'target_role' => 'Data Analyst',
                'skills' => ['Excel', 'SQL', 'Python'],
                'location' => ['city' => 'Karachi', 'country' => 'Pakistan', 'lat' => 24.8607, 'lng' => 67.0011],
                'stats' => ['xp' => 640, 'level' => 6, 'streak' => 5, 'badges' => ['Fast Starter', 'Weekly Learner']],
                'roadmaps' => [
                    ['role' => 'Data Analyst', 'description' => 'Turn raw data into clear business insights.', 'done' => 2, 'started_days_ago' => 12, 'task_states' => [0 => 'approved', 1 => 'submitted'], 'nodes' => [
                        ['SQL Querying', 'Query relational data', 'Joins, grouping and filtering.', '4 days', 'Beginner'],
                        ['Data Cleaning', 'Clean messy datasets', 'Missing values, types and duplicates.', '3 days', 'Beginner'],
                        ['Statistics', 'Apply core statistics', 'Distributions, sampling and tests.', '5 days', 'Intermediate'],
                        ['Data Visualization', 'Tell stories with charts', 'Choose the right chart for each question.', '4 days', 'Intermediate'],
                        ['Dashboards', 'Build a KPI dashboard', 'Combine visuals into one report.', '4 days', 'Intermediate'],
                    ]],
                ],
                'quizzes' => [[self::VIDEO_B, 1], [self::VIDEO_A, 3]],
                'courses' => ['SQL for Data Analysis' => 80, 'Python for Data Analysis' => 30, 'Statistics for Data Science' => 10],
                'resume' => ['level' => 'Entry Level', 'ats' => 71, 'job' => 'Junior Data Assistant', 'degree' => 'BS Statistics', 'tools' => ['Excel', 'Jupyter', 'Power BI'],
                    'summary' => 'Detail-oriented analyst learning to turn spreadsheets and SQL data into clear reports.',
                    'achievements' => ['Automated a weekly Excel report, saving about 3 hours per week.'],
                    'project' => ['Sales Insights', 'SQL analysis of a sample retail dataset with monthly trends.']],
                'analysis' => ['gaps' => ['Statistics', 'Data Visualization', 'Power BI']],
                'assessment' => ['SQL', [
                    ['Which clause filters grouped results?', ['HAVING', 'WHERE', 'ORDER BY', 'LIMIT'], 'HAVING', 'HAVING filters after GROUP BY; WHERE filters rows before.'],
                    ['Which join keeps every row from the left table?', ['LEFT JOIN', 'INNER JOIN', 'CROSS JOIN', 'SELF JOIN'], 'LEFT JOIN', 'A LEFT JOIN keeps all left rows and fills missing matches with NULL.'],
                    ['What does COUNT(DISTINCT x) return?', ['Unique values of x', 'All rows', 'The largest x', 'Null values'], 'Unique values of x', 'DISTINCT removes duplicates before counting.'],
                    ['Which function gives a running total?', ['SUM() OVER (...)', 'MAX()', 'ROUND()', 'CONCAT()'], 'SUM() OVER (...)', 'Window functions compute values across ordered rows.'],
                    ['What does NULL represent?', ['A missing value', 'Zero', 'An empty string', 'False'], 'A missing value', 'NULL means the value is unknown or missing.'],
                ], 3],
                'chats' => [
                    ['Struggling with statistics', [
                        'Statistics is my weak point on the roadmap. How should I study it?',
                        'Start with descriptive statistics (mean, median, spread) using your own SQL results, then move to distributions and sampling. Ten minutes a day with a small dataset works better than long sessions. Your Statistics for Data Science course is a good next step.',
                    ]],
                ],
            ],
            [
                'slug' => 'sara', 'persona' => 'new learner: roadmap just started, almost empty states',
                'name' => 'Sara Malik', 'email' => 'sara.malik' . self::EMAIL_DOMAIN,
                'domain' => 'Design', 'target_role' => 'UI/UX Designer',
                'skills' => ['Figma', 'Sketching'],
                'location' => ['city' => 'Islamabad', 'country' => 'Pakistan', 'lat' => 33.6844, 'lng' => 73.0479],
                'stats' => ['xp' => 40, 'level' => 1, 'streak' => 1, 'badges' => []],
                'roadmaps' => [
                    ['role' => 'UI/UX Designer', 'description' => 'Learn to research, design and test user-friendly products.', 'done' => 0, 'started_days_ago' => 1, 'nodes' => [
                        ['UX Research', 'Understand your users', 'Interviews, surveys and personas.', '4 days', 'Beginner'],
                        ['Wireframing', 'Sketch page structure', 'Low-fidelity wireframes and user flows.', '3 days', 'Beginner'],
                        ['Visual Design', 'Design polished screens', 'Typography, colour and spacing.', '5 days', 'Beginner'],
                        ['Prototyping', 'Prototype and test', 'Interactive prototypes and usability tests.', '4 days', 'Intermediate'],
                    ]],
                ],
                'courses' => ['UI/UX Design Fundamentals' => 5],
                'chats' => [],
            ],
            [
                'slug' => 'usman', 'persona' => 'leaderboard leader: two certificates, a task that needs revision',
                'name' => 'Usman Tariq', 'email' => 'usman.tariq' . self::EMAIL_DOMAIN,
                'domain' => 'Cybersecurity', 'target_role' => 'Cybersecurity Analyst',
                'skills' => ['Networking', 'Linux', 'Python', 'Wireshark'],
                'location' => ['city' => 'Faisalabad', 'country' => 'Pakistan', 'lat' => 31.4504, 'lng' => 73.1350],
                'stats' => ['xp' => 1580, 'level' => 11, 'streak' => 34, 'badges' => ['Fast Starter', 'Weekly Learner', 'Roadmap Finisher', 'Quiz Master', 'Streak Legend', 'Double Certified']],
                'roadmaps' => [
                    ['role' => 'Cybersecurity Analyst', 'description' => 'Detect, investigate and respond to security threats.', 'done' => 4, 'started_days_ago' => 60, 'nodes' => [
                        ['Networking Basics', 'Understand networks', 'TCP/IP, ports and protocols.', '4 days', 'Beginner'],
                        ['Linux Security', 'Harden Linux systems', 'Permissions, services and logs.', '4 days', 'Beginner'],
                        ['Threat Detection', 'Spot suspicious activity', 'SIEM alerts and log analysis.', '5 days', 'Intermediate'],
                        ['Incident Response', 'Respond to incidents', 'Contain, eradicate and recover.', '4 days', 'Intermediate'],
                    ]],
                    ['role' => 'Cloud Security Engineer', 'description' => 'Secure cloud accounts, identities and workloads.', 'done' => 3, 'started_days_ago' => 30, 'nodes' => [
                        ['Cloud IAM', 'Control identities', 'Roles, policies and least privilege.', '4 days', 'Intermediate'],
                        ['Data Protection', 'Protect cloud data', 'Encryption and key management.', '3 days', 'Intermediate'],
                        ['Security Monitoring', 'Monitor cloud activity', 'Audit logs and alerts.', '4 days', 'Intermediate'],
                    ]],
                    ['role' => 'Penetration Tester', 'description' => 'Find and report vulnerabilities in a legal lab environment.', 'done' => 1, 'started_days_ago' => 6, 'task_states' => [0 => 'approved', 1 => 'needs_revision'], 'nodes' => [
                        ['Reconnaissance', 'Map the target', 'Enumerate hosts and services in a lab.', '3 days', 'Intermediate'],
                        ['Web Vulnerabilities', 'Test web apps', 'Injection, XSS and access control.', '5 days', 'Intermediate'],
                        ['Exploitation', 'Exploit safely', 'Validate findings in the lab.', '5 days', 'Advanced'],
                        ['Reporting', 'Write the report', 'Clear findings and remediation steps.', '3 days', 'Intermediate'],
                    ]],
                ],
                'quizzes' => [[self::VIDEO_A, 3], [self::VIDEO_B, 2]],
                'courses' => ['Cybersecurity Fundamentals' => 100, 'Ethical Hacking & Web Security' => 100, 'Network Security & Firewalls' => 50, 'Cloud Security Fundamentals' => 20],
                'resume' => ['level' => 'Junior', 'ats' => 90, 'job' => 'SOC Analyst Intern', 'degree' => 'BS Information Security', 'tools' => ['Wireshark', 'Splunk', 'Nmap'],
                    'summary' => 'Security analyst with hands-on lab experience in threat detection, incident response and cloud security.',
                    'achievements' => ['Triaged 200+ SIEM alerts during internship with clear escalation notes.', 'Wrote three incident response playbooks used by the team.'],
                    'project' => ['Home SOC Lab', 'A virtual lab that collects logs and alerts on simulated attacks.']],
                'analysis' => ['gaps' => ['Exploitation', 'Report Writing']],
                'assessment' => ['Networking', [
                    ['Which port does HTTPS use by default?', ['443', '80', '22', '25'], '443', 'HTTPS uses port 443 by default.'],
                    ['What does a firewall primarily do?', ['Filter network traffic', 'Store passwords', 'Encrypt disks', 'Back up files'], 'Filter network traffic', 'Firewalls allow or block traffic by rules.'],
                    ['Which protocol resolves domain names?', ['DNS', 'DHCP', 'FTP', 'SMTP'], 'DNS', 'DNS translates names into IP addresses.'],
                ], 3],
                'chats' => [
                    ['Fixing my penetration test report', [
                        'My Web Vulnerabilities task came back as needs revision. What should I change?',
                        'The reviewer asked for input validation and a clearer explanation of your design choices. Add a short section per finding: what you tested, the evidence, the risk, and the fix. Then resubmit the task from the roadmap page.',
                    ]],
                    ['Next certification to aim for', [
                        'I finished two roadmaps. What should I learn next?',
                        'You have strong defensive skills from the Cybersecurity Analyst and Cloud Security roadmaps. Finishing the Penetration Tester roadmap would round out your offensive skills, which is a common combination employers look for.',
                    ]],
                ],
            ],
            [
                'slug' => 'hina', 'persona' => 'returning learner: revoked certificate, lost streak, inactive for 18 days',
                'name' => 'Hina Raza', 'email' => 'hina.raza' . self::EMAIL_DOMAIN,
                'domain' => 'Mobile Development', 'target_role' => 'Mobile App Developer',
                'skills' => ['Java', 'Kotlin', 'Git'],
                'location' => ['city' => 'Peshawar', 'country' => 'Pakistan', 'lat' => 34.0151, 'lng' => 71.5249],
                'inactive_days' => 18,
                'stats' => ['xp' => 520, 'level' => 5, 'streak' => 0, 'badges' => ['Fast Starter', 'Roadmap Finisher']],
                'roadmaps' => [
                    ['role' => 'Android Developer', 'description' => 'Build native Android apps with Kotlin and Jetpack Compose.', 'done' => 3, 'started_days_ago' => 50, 'certificate' => ['revoked' => 'Demo data: issued in error and revoked to test the revoked certificate state.'], 'nodes' => [
                        ['Kotlin Basics', 'Learn Kotlin', 'Syntax, classes and null safety.', '4 days', 'Beginner'],
                        ['Jetpack Compose', 'Build Compose UIs', 'Composables, state and lists.', '5 days', 'Intermediate'],
                        ['App Architecture', 'Structure your app', 'ViewModels, repositories and navigation.', '5 days', 'Intermediate'],
                    ]],
                    ['role' => 'Flutter Developer', 'description' => 'Ship cross-platform apps with Flutter and Dart.', 'done' => 3, 'started_days_ago' => 25, 'nodes' => [
                        ['Dart Basics', 'Learn Dart', 'Types, async code and collections.', '3 days', 'Beginner'],
                        ['Widgets', 'Build layouts with widgets', 'Rows, columns and responsive UI.', '4 days', 'Beginner'],
                        ['State Management', 'Manage app state', 'Providers and app structure.', '4 days', 'Intermediate'],
                        ['Networking', 'Call APIs', 'Fetch and cache remote data.', '4 days', 'Intermediate'],
                        ['Publishing', 'Release your app', 'Store builds and signing.', '3 days', 'Intermediate'],
                    ]],
                ],
                'quizzes' => [[self::VIDEO_B, 2]],
                'courses' => ['Android Development with Kotlin' => 100, 'Cross-Platform Apps with Flutter' => 45],
                'resume' => ['level' => 'Entry Level', 'ats' => 78, 'job' => 'Mobile Developer Intern', 'degree' => 'BS Software Engineering', 'tools' => ['Android Studio', 'Firebase', 'Flutter'],
                    'summary' => 'Mobile developer building Android and Flutter apps with a focus on clean architecture.',
                    'achievements' => ['Published a habit-tracker app used by 300+ students.'],
                    'project' => ['Habit Tracker', 'An Android app with reminders and weekly progress charts.']],
                'analysis' => ['gaps' => ['Networking', 'App Publishing', 'Testing']],
                'chats' => [
                    ['Getting back on track', [
                        'I took a break for a few weeks. How do I restart?',
                        'Welcome back! Your Flutter roadmap is 3 of 5 steps done, so the next step is Networking. Start with a 20-minute session today to rebuild your streak, and revisit State Management notes first if anything feels rusty.',
                    ]],
                ],
            ],
        ];
    }
}
