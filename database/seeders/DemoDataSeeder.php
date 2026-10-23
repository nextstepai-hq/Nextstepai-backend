<?php

namespace Database\Seeders;

use App\Models\Certificate;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\Progress;
use App\Models\Quiz;
use App\Models\Resume;
use App\Models\Roadmap;
use App\Models\User;
use App\Models\UserStats;
use Illuminate\Database\Seeder;

/**
 * Rich, realistic demo data covering every NextStep AI feature.
 *
 * Run:  php artisan db:seed --class=DemoDataSeeder
 *
 * Idempotent: every write is an updateOrCreate, so it is safe to re-run.
 */
class DemoDataSeeder extends Seeder
{
    /** Password used by every demo account. */
    private const DEMO_PASSWORD = 'password123';

    public function run(): void
    {
        $this->command->info('Seeding NextStep AI demo data...');

        $users = $this->seedUsers();
        $roadmaps = $this->seedRoadmaps($users);
        $this->seedProgress($users, $roadmaps);
        $this->seedQuizzes();
        $this->seedCertificates($users, $roadmaps);
        $this->seedResumes($users);
        $this->seedCourses($users);
        $this->seedEnrollments($users);

        $this->command->newLine();
        $this->command->info('Demo data seeded successfully.');
        $this->printCredentials();
    }

    // ------------------------------------------------------------------
    // Users + gamification stats
    // ------------------------------------------------------------------

    private function seedUsers(): array
    {
        $this->command->info('  -> Users & leaderboard stats');

        $definitions = [
            [
                'email' => 'admin@nextstep.ai',
                'name'  => 'Sara Admin',
                'role'  => 'admin',
                'password' => 'admin123',
                'xp' => 980, 'streak' => 21,
                'badges' => ['Certified: Frontend Developer', 'Roadmap Champion', 'Early Adopter'],
                'domain' => 'Engineering Leadership',
                'skills' => ['Laravel', 'MongoDB', 'React', 'System Design'],
            ],
            [
                'email' => 'demo@nextstep.ai',
                'name'  => 'Demo Learner',
                'role'  => 'user',
                'password' => 'demo123',
                'xp' => 240, 'streak' => 5,
                'badges' => ['Fast Starter', 'Weekly Learner'],
                'domain' => 'Frontend Engineering',
                'skills' => ['HTML', 'CSS', 'JavaScript', 'React', 'Git'],
            ],
            [
                'email' => 'amina.khan@example.com',
                'name'  => 'Amina Khan',
                'role'  => 'user',
                'password' => self::DEMO_PASSWORD,
                'xp' => 1450, 'streak' => 34,
                'badges' => ['Certified: Full Stack Developer', 'Roadmap Champion', 'Quiz Master', 'Top 10'],
                'domain' => 'Full Stack Engineering',
                'skills' => ['JavaScript', 'TypeScript', 'React', 'Node.js', 'PostgreSQL', 'AWS'],
            ],
            [
                'email' => 'bilal.raza@example.com',
                'name'  => 'Bilal Raza',
                'role'  => 'user',
                'password' => self::DEMO_PASSWORD,
                'xp' => 720, 'streak' => 12,
                'badges' => ['Certified: React Native Developer', 'Quiz Master'],
                'domain' => 'Mobile Engineering',
                'skills' => ['React', 'React Native', 'TypeScript', 'Firebase'],
            ],
            [
                'email' => 'hina.shah@example.com',
                'name'  => 'Hina Shah',
                'role'  => 'user',
                'password' => self::DEMO_PASSWORD,
                'xp' => 310, 'streak' => 3,
                'badges' => ['Fast Starter'],
                'domain' => 'Product Design',
                'skills' => ['Figma', 'Prototyping', 'User Research'],
            ],
            [
                'email' => 'osama.ali@example.com',
                'name'  => 'Osama Ali',
                'role'  => 'user',
                'password' => self::DEMO_PASSWORD,
                'xp' => 90, 'streak' => 1,
                'badges' => [],
                'domain' => 'Automation',
                'skills' => ['Python'],
            ],
        ];

        $users = [];

        foreach ($definitions as $def) {
            $user = User::updateOrCreate(
                ['email' => $def['email']],
                [
                    'name'     => $def['name'],
                    'password' => $def['password'],
                    'role'     => $def['role'],
                    'domain'   => $def['domain'],
                    'skills'   => $def['skills'],
                ]
            );

            UserStats::updateOrCreate(
                ['user_id' => (string) $user->_id],
                [
                    'xp'          => $def['xp'],
                    'level'       => (int) floor($def['xp'] / 100) + 1,
                    'streak'      => $def['streak'],
                    'last_active' => now()->subHours(random_int(1, 40)),
                    'badges'      => $def['badges'],
                ]
            );

            $users[$def['email']] = $user;
        }

        return $users;
    }

    // ------------------------------------------------------------------
    // Roadmaps
    // ------------------------------------------------------------------

    private function seedRoadmaps(array $users): array
    {
        $this->command->info('  -> Roadmaps');

        $definitions = [
            // --- Demo learner: three roadmaps in three different states ---
            [
                'user' => 'demo@nextstep.ai',
                'target_role' => 'Frontend Developer',
                'description' => 'Become job-ready as a frontend developer with React, modern UI patterns and testing.',
                'current_skills' => ['HTML', 'CSS', 'JavaScript Basics'],
                'skill_gaps' => ['React', 'State Management', 'Testing', 'Responsive Design'],
                'language' => 'English',
                'status' => 'completed',
                'nodes' => [
                    ['id' => 1, 'skill_name' => 'React Fundamentals', 'title' => 'Learn React basics', 'description' => 'Components, props, state and events.', 'estimated_time' => '4 days', 'level' => 'Beginner', 'order' => 1],
                    ['id' => 2, 'skill_name' => 'Responsive Design', 'title' => 'Build responsive layouts', 'description' => 'Mobile-first layout, breakpoints and adaptive patterns.', 'estimated_time' => '3 days', 'level' => 'Beginner', 'order' => 2],
                    ['id' => 3, 'skill_name' => 'State Management', 'title' => 'Handle app state', 'description' => 'Context, stores and predictable state flow.', 'estimated_time' => '5 days', 'level' => 'Intermediate', 'order' => 3],
                    ['id' => 4, 'skill_name' => 'Frontend Testing', 'title' => 'Test UI behavior', 'description' => 'Unit and integration testing for components.', 'estimated_time' => '4 days', 'level' => 'Intermediate', 'order' => 4],
                ],
            ],
            [
                'user' => 'demo@nextstep.ai',
                'target_role' => 'Backend Developer',
                'description' => 'Strengthen Laravel backend skills and API design for production work.',
                'current_skills' => ['PHP Basics', 'Git'],
                'skill_gaps' => ['Laravel APIs', 'Authentication', 'Caching', 'Testing'],
                'language' => 'English',
                'status' => 'active',
                'nodes' => [
                    ['id' => 1, 'skill_name' => 'Laravel Routing', 'title' => 'Create maintainable routes', 'description' => 'Build clean web and API routes.', 'estimated_time' => '2 days', 'level' => 'Beginner', 'order' => 1],
                    ['id' => 2, 'skill_name' => 'REST API Design', 'title' => 'Design practical APIs', 'description' => 'Resource design, validation and JSON responses.', 'estimated_time' => '4 days', 'level' => 'Intermediate', 'order' => 2],
                    ['id' => 3, 'skill_name' => 'Sanctum Authentication', 'title' => 'Secure API access', 'description' => 'Token auth and protected endpoints.', 'estimated_time' => '3 days', 'level' => 'Intermediate', 'order' => 3],
                    ['id' => 4, 'skill_name' => 'API Testing', 'title' => 'Test APIs end to end', 'description' => 'Feature tests and factory patterns for Laravel.', 'estimated_time' => '3 days', 'level' => 'Intermediate', 'order' => 4],
                ],
            ],
            [
                'user' => 'demo@nextstep.ai',
                'target_role' => 'Data Analyst',
                'description' => 'Learn SQL, spreadsheets and data storytelling for analytics roles.',
                'current_skills' => ['Excel', 'Basic Math'],
                'skill_gaps' => ['SQL', 'Data Cleaning', 'Data Visualisation'],
                'language' => 'English',
                'status' => 'active',
                'nodes' => [
                    ['id' => 1, 'skill_name' => 'SQL Fundamentals', 'title' => 'Query relational data', 'description' => 'SELECT, JOIN, GROUP BY and subqueries.', 'estimated_time' => '5 days', 'level' => 'Beginner', 'order' => 1],
                    ['id' => 2, 'skill_name' => 'Data Cleaning', 'title' => 'Clean messy datasets', 'description' => 'Handling missing values, duplicates and outliers.', 'estimated_time' => '4 days', 'level' => 'Beginner', 'order' => 2],
                    ['id' => 3, 'skill_name' => 'Data Visualisation', 'title' => 'Tell a story with data', 'description' => 'Chart selection and narrative structure.', 'estimated_time' => '5 days', 'level' => 'Intermediate', 'order' => 3],
                ],
            ],
            // --- Other users: leaderboard + admin stats realism ---
            [
                'user' => 'amina.khan@example.com',
                'target_role' => 'Full Stack Developer',
                'description' => 'Ship production web apps with React, Node and PostgreSQL.',
                'current_skills' => ['JavaScript', 'HTML', 'CSS'],
                'skill_gaps' => ['React', 'Node.js', 'PostgreSQL', 'Docker'],
                'language' => 'English',
                'status' => 'completed',
                'nodes' => [
                    ['id' => 1, 'skill_name' => 'React Advanced Patterns', 'title' => 'Master advanced React', 'description' => 'Composition, custom hooks and performance.', 'estimated_time' => '1 week', 'level' => 'Advanced', 'order' => 1],
                    ['id' => 2, 'skill_name' => 'Node.js APIs', 'title' => 'Build fast APIs', 'description' => 'Express, middleware and validation.', 'estimated_time' => '1 week', 'level' => 'Intermediate', 'order' => 2],
                    ['id' => 3, 'skill_name' => 'PostgreSQL', 'title' => 'Model relational data', 'description' => 'Schema design, indexing and migrations.', 'estimated_time' => '6 days', 'level' => 'Intermediate', 'order' => 3],
                    ['id' => 4, 'skill_name' => 'Docker', 'title' => 'Containerise your stack', 'description' => 'Dockerfiles, compose and CI.', 'estimated_time' => '4 days', 'level' => 'Intermediate', 'order' => 4],
                ],
            ],
            [
                'user' => 'bilal.raza@example.com',
                'target_role' => 'React Native Developer',
                'description' => 'Build cross-platform mobile apps with React Native.',
                'current_skills' => ['React', 'JavaScript'],
                'skill_gaps' => ['React Native', 'Expo', 'Mobile State'],
                'language' => 'English',
                'status' => 'active',
                'nodes' => [
                    ['id' => 1, 'skill_name' => 'React Native Setup', 'title' => 'Set up the toolchain', 'description' => 'Expo, emulators and native folders.', 'estimated_time' => '3 days', 'level' => 'Beginner', 'order' => 1],
                    ['id' => 2, 'skill_name' => 'Native Navigation', 'title' => 'Navigate between screens', 'description' => 'Stack and tab navigation patterns.', 'estimated_time' => '4 days', 'level' => 'Intermediate', 'order' => 2],
                    ['id' => 3, 'skill_name' => 'Device APIs', 'title' => 'Use camera and location', 'description' => 'Permissions and native modules.', 'estimated_time' => '5 days', 'level' => 'Advanced', 'order' => 3],
                ],
            ],
            [
                'user' => 'hina.shah@example.com',
                'target_role' => 'UI/UX Designer',
                'description' => 'Design user-centred products from research to high-fidelity UI.',
                'current_skills' => ['Figma'],
                'skill_gaps' => ['User Research', 'Prototyping', 'Design Systems'],
                'language' => 'English',
                'status' => 'active',
                'nodes' => [
                    ['id' => 1, 'skill_name' => 'User Research', 'title' => 'Run real user interviews', 'description' => 'Recruiting, interviewing and synthesis.', 'estimated_time' => '1 week', 'level' => 'Beginner', 'order' => 1],
                    ['id' => 2, 'skill_name' => 'Prototyping', 'title' => 'Prototype interactions', 'description' => 'Figma prototyping and usability loops.', 'estimated_time' => '5 days', 'level' => 'Intermediate', 'order' => 2],
                ],
            ],
            [
                'user' => 'osama.ali@example.com',
                'target_role' => 'Python Automation Engineer',
                'description' => 'Automate repetitive work with Python, scripting and cron jobs.',
                'current_skills' => ['Python'],
                'skill_gaps' => ['Web Scraping', 'Workflow Automation'],
                'language' => 'English',
                'status' => 'active',
                'nodes' => [
                    ['id' => 1, 'skill_name' => 'Web Scraping', 'title' => 'Scrape structured data', 'description' => 'Requests, BeautifulSoup and rate limiting.', 'estimated_time' => '4 days', 'level' => 'Beginner', 'order' => 1],
                    ['id' => 2, 'skill_name' => 'Workflow Automation', 'title' => 'Automate recurring work', 'description' => 'Task queues, scheduling and alerts.', 'estimated_time' => '5 days', 'level' => 'Intermediate', 'order' => 2],
                ],
            ],
        ];

        $roadmaps = [];

        foreach ($definitions as $def) {
            $user = $users[$def['user']];

            $roadmap = Roadmap::updateOrCreate(
                [
                    'user_id'     => (string) $user->_id,
                    'target_role' => $def['target_role'],
                ],
                [
                    'description'    => $def['description'],
                    'current_skills' => $def['current_skills'],
                    'skill_gaps'     => $def['skill_gaps'],
                    'language'       => $def['language'],
                    'status'         => $def['status'],
                    'nodes'          => $def['nodes'],
                ]
            );

            $roadmaps[$def['user'] . '|' . $def['target_role']] = $roadmap;
        }

        return $roadmaps;
    }

    // ------------------------------------------------------------------
    // Progress + practice tasks
    // ------------------------------------------------------------------

    private function seedProgress(array $users, array $roadmaps): void
    {
        $this->command->info('  -> Progress, practice tasks & weekly activity');

        $weekStart = now()->startOfWeek();

        // Demo learner — Frontend Developer: fully completed + certificate
        $this->makeProgress(
            $users['demo@nextstep.ai'],
            $roadmaps['demo@nextstep.ai|Frontend Developer'],
            [
                'completed_nodes' => ['1', '2', '3', '4'],
                'videos_watched'  => ['dQw4w9WgXcQ', 'M7lc1UVf-VE', 'ysz5S6PUM-U', 'aqz-KE-bpKQ'],
                'passed_quizzes'  => ['dQw4w9WgXcQ', 'M7lc1UVf-VE', 'ysz5S6PUM-U', 'aqz-KE-bpKQ'],
                'node_activity'   => [
                    ['node_id' => '1', 'skill_name' => 'React Fundamentals', 'title' => 'Learn React basics', 'completed_at' => now()->subDays(21)->toIso8601String()],
                    ['node_id' => '2', 'skill_name' => 'Responsive Design', 'title' => 'Build responsive layouts', 'completed_at' => now()->subDays(18)->toIso8601String()],
                    ['node_id' => '3', 'skill_name' => 'State Management', 'title' => 'Handle app state', 'completed_at' => now()->subDays(12)->toIso8601String()],
                    ['node_id' => '4', 'skill_name' => 'Frontend Testing', 'title' => 'Test UI behavior', 'completed_at' => $weekStart->copy()->addHours(6)->toIso8601String()],
                ],
                'status'     => 'completed',
                'started_at' => now()->subDays(24),
                'completed_at' => now()->subDays(2),
            ],
            $this->practiceTasks(
                $roadmaps['demo@nextstep.ai|Frontend Developer'],
                [
                    '1' => ['completed' => true, 'portfolio_url' => 'https://github.com/demo/react-todo-app', 'notes' => 'Built a reusable component library with tests.', 'status' => 'approved', 'feedback' => 'Clean component boundaries and good test coverage. Approved as portfolio work.'],
                    '2' => ['completed' => true, 'portfolio_url' => 'https://github.com/demo/responsive-portfolio', 'notes' => 'Mobile-first layouts down to 320px.', 'status' => 'approved', 'feedback' => 'Solid responsive work. Try container queries next time.'],
                    '3' => ['completed' => true, 'portfolio_url' => 'https://github.com/demo/store-app', 'notes' => 'Context + reducer state management.', 'status' => 'approved', 'feedback' => 'Good use of selectors. Approved.'],
                    '4' => ['completed' => true, 'portfolio_url' => 'https://github.com/demo/tested-checkout', 'notes' => 'Unit and integration tests for a checkout flow.', 'status' => 'approved', 'feedback' => 'Excellent test design. Approved with distinction.'],
                ]
            )
        );

        // Demo learner — Backend Developer: mid-progress, mentor review queue populated
        $this->makeProgress(
            $users['demo@nextstep.ai'],
            $roadmaps['demo@nextstep.ai|Backend Developer'],
            [
                'completed_nodes' => ['1', '2'],
                'videos_watched'  => ['aqz-KE-bpKQ', 'M7lc1UVf-VE', 'Y6shV7S6WpU'],
                'passed_quizzes'  => ['aqz-KE-bpKQ', 'M7lc1UVf-VE'],
                'node_activity'   => [
                    ['node_id' => '1', 'skill_name' => 'Laravel Routing', 'title' => 'Create maintainable routes', 'completed_at' => now()->subDays(9)->toIso8601String()],
                    ['node_id' => '2', 'skill_name' => 'REST API Design', 'title' => 'Design practical APIs', 'completed_at' => $weekStart->copy()->addHours(9)->toIso8601String()],
                ],
                'status'     => 'in_progress',
                'started_at' => now()->subDays(10),
                'completed_at' => null,
            ],
            $this->practiceTasks(
                $roadmaps['demo@nextstep.ai|Backend Developer'],
                [
                    '1' => ['completed' => true, 'portfolio_url' => 'https://github.com/demo/laravel-blog-api', 'notes' => 'CRUD API with Form Requests and API resources.', 'status' => 'approved', 'feedback' => 'Good validation layer and consistent resource formatting. Approved.'],
                    '2' => ['completed' => true, 'portfolio_url' => 'https://github.com/demo/inventory-api', 'notes' => 'Paginated inventory API with filters.', 'status' => 'submitted', 'feedback' => null],
                    '3' => ['completed' => false, 'portfolio_url' => 'https://github.com/demo/token-demo', 'notes' => 'Sanctum token flow demo — still needs tests.', 'status' => 'needs_revision', 'feedback' => 'Good start, but the token refresh path is untested. Please add feature tests for expiry and revocation, then resubmit.'],
                    '4' => ['completed' => false, 'portfolio_url' => null, 'notes' => null, 'status' => 'not_submitted', 'feedback' => null],
                ]
            )
        );

        // Demo learner — Data Analyst: just started (drives "weak points" + weekly assignments)
        $this->makeProgress(
            $users['demo@nextstep.ai'],
            $roadmaps['demo@nextstep.ai|Data Analyst'],
            [
                'completed_nodes' => [],
                'videos_watched'  => [],
                'passed_quizzes'  => [],
                'node_activity'   => [],
                'status'     => 'in_progress',
                'started_at' => now()->subDays(2),
                'completed_at' => null,
            ],
            $this->practiceTasks($roadmaps['demo@nextstep.ai|Data Analyst'], [])
        );

        // Amina — completed roadmap, rich portfolio
        $this->makeProgress(
            $users['amina.khan@example.com'],
            $roadmaps['amina.khan@example.com|Full Stack Developer'],
            [
                'completed_nodes' => ['1', '2', '3', '4'],
                'videos_watched'  => ['dQw4w9WgXcQ', 'M7lc1UVf-VE', 'ysz5S6PUM-U', 'aqz-KE-bpKQ', 'Y6shV7S6WpU'],
                'passed_quizzes'  => ['dQw4w9WgXcQ', 'M7lc1UVf-VE', 'ysz5S6PUM-U', 'aqz-KE-bpKQ', 'Y6shV7S6WpU'],
                'node_activity'   => [
                    ['node_id' => '1', 'skill_name' => 'React Advanced Patterns', 'title' => 'Master advanced React', 'completed_at' => now()->subDays(30)->toIso8601String()],
                    ['node_id' => '2', 'skill_name' => 'Node.js APIs', 'title' => 'Build fast APIs', 'completed_at' => now()->subDays(22)->toIso8601String()],
                    ['node_id' => '3', 'skill_name' => 'PostgreSQL', 'title' => 'Model relational data', 'completed_at' => now()->subDays(14)->toIso8601String()],
                    ['node_id' => '4', 'skill_name' => 'Docker', 'title' => 'Containerise your stack', 'completed_at' => now()->subDays(5)->toIso8601String()],
                ],
                'status'     => 'completed',
                'started_at' => now()->subDays(32),
                'completed_at' => now()->subDays(5),
            ],
            $this->practiceTasks(
                $roadmaps['amina.khan@example.com|Full Stack Developer'],
                [
                    '1' => ['completed' => true, 'portfolio_url' => 'https://github.com/amina/react-commerce', 'notes' => 'Headless storefront with performance budgets.', 'status' => 'approved', 'feedback' => 'Excellent composition and profiling results. Approved.'],
                    '2' => ['completed' => true, 'portfolio_url' => 'https://github.com/amina/node-microservice', 'notes' => 'Node service with queue and rate limiting.', 'status' => 'approved', 'feedback' => 'Great middleware design. Approved.'],
                    '3' => ['completed' => true, 'portfolio_url' => 'https://github.com/amina/analytics-schema', 'notes' => 'Indexed Postgres schema for an analytics workload.', 'status' => 'approved', 'feedback' => 'Solid indexing strategy. Approved.'],
                    '4' => ['completed' => true, 'portfolio_url' => 'https://github.com/amina/docker-stack', 'notes' => 'Multi-stage Dockerfiles and compose stack.', 'status' => 'approved', 'feedback' => 'Clean image hygiene. Approved.'],
                ]
            )
        );

        // Bilal — in progress
        $this->makeProgress(
            $users['bilal.raza@example.com'],
            $roadmaps['bilal.raza@example.com|React Native Developer'],
            [
                'completed_nodes' => ['1'],
                'videos_watched'  => ['dQw4w9WgXcQ'],
                'passed_quizzes'  => ['dQw4w9WgXcQ'],
                'node_activity'   => [
                    ['node_id' => '1', 'skill_name' => 'React Native Setup', 'title' => 'Set up the toolchain', 'completed_at' => $weekStart->copy()->addHours(12)->toIso8601String()],
                ],
                'status'     => 'in_progress',
                'started_at' => now()->subDays(6),
                'completed_at' => null,
            ],
            $this->practiceTasks(
                $roadmaps['bilal.raza@example.com|React Native Developer'],
                [
                    '1' => ['completed' => true, 'portfolio_url' => 'https://github.com/bilal/rn-starter', 'notes' => 'Expo app with typed navigation.', 'status' => 'submitted', 'feedback' => null],
                    '2' => ['completed' => false, 'portfolio_url' => null, 'notes' => null, 'status' => 'not_submitted', 'feedback' => null],
                    '3' => ['completed' => false, 'portfolio_url' => null, 'notes' => null, 'status' => 'not_submitted', 'feedback' => null],
                ]
            )
        );

        // Hina — in progress
        $this->makeProgress(
            $users['hina.shah@example.com'],
            $roadmaps['hina.shah@example.com|UI/UX Designer'],
            [
                'completed_nodes' => ['1'],
                'videos_watched'  => ['M7lc1UVf-VE'],
                'passed_quizzes'  => ['M7lc1UVf-VE'],
                'node_activity'   => [
                    ['node_id' => '1', 'skill_name' => 'User Research', 'title' => 'Run real user interviews', 'completed_at' => now()->subDays(4)->toIso8601String()],
                ],
                'status'     => 'in_progress',
                'started_at' => now()->subDays(8),
                'completed_at' => null,
            ],
            $this->practiceTasks(
                $roadmaps['hina.shah@example.com|UI/UX Designer'],
                [
                    '1' => ['completed' => true, 'portfolio_url' => 'https://www.behance.net/hina/research', 'notes' => 'Full research plan and 6 interview transcripts.', 'status' => 'approved', 'feedback' => 'Thorough synthesis. Approved.'],
                    '2' => ['completed' => false, 'portfolio_url' => null, 'notes' => null, 'status' => 'not_submitted', 'feedback' => null],
                ]
            )
        );
    }

    /**
     * Create/refresh a Progress record for a user+roadmap pair.
     */
    private function makeProgress(User $user, Roadmap $roadmap, array $attributes, array $practiceTasks): void
    {
        Progress::updateOrCreate(
            [
                'user_id'    => (string) $user->_id,
                'roadmap_id' => (string) $roadmap->_id,
            ],
            array_merge($attributes, [
                'practice_tasks' => $practiceTasks,
            ])
        );
    }

    /**
     * Build practice tasks for every node of a roadmap, applying the given overrides.
     *
     * Overrides accept: completed, portfolio_url, notes, status (mentor review), feedback.
     */
    private function practiceTasks(Roadmap $roadmap, array $overrides): array
    {
        $tasks = [];

        foreach (($roadmap->nodes ?? []) as $node) {
            $nodeId = (string) ($node['id'] ?? '');
            $skill = $node['skill_name'] ?? ($node['title'] ?? 'Skill');
            $o = $overrides[$nodeId] ?? [];

            $completed = (bool) ($o['completed'] ?? false);
            $status = $o['status'] ?? 'not_submitted';

            $tasks[] = [
                'task_id'        => "task-{$nodeId}",
                'node_id'        => $nodeId,
                'skill_name'     => $skill,
                'title'          => "Build one mini project for {$skill}",
                'deliverable'    => "Create one small practical task or portfolio-ready example using {$skill}.",
                'revision_step'  => "Revise the concept once and explain the solution in your own words.",
                'completed'      => $completed,
                'completed_at'   => $completed ? now()->subDays(3)->toIso8601String() : null,
                'portfolio_url'  => $o['portfolio_url'] ?? null,
                'submission_notes' => $o['notes'] ?? null,
                'submission_file_url' => null,
                'mentor_review_status' => $status,
                'mentor_feedback' => $o['feedback'] ?? null,
            ];
        }

        return $tasks;
    }

    // ------------------------------------------------------------------
    // Quizzes (so the quiz flow works without calling Gemini)
    // ------------------------------------------------------------------

    private function seedQuizzes(): void
    {
        $this->command->info('  -> Quizzes');

        $definitions = [
            [
                'video_id' => 'dQw4w9WgXcQ',
                'video_title' => 'React Fundamentals - Components & Props',
                'skill_name' => 'React Fundamentals',
                'questions' => [
                    ['question' => 'What is a React component?', 'options' => ['A function that returns UI markup', 'A CSS class', 'A database table', 'A Node.js module'], 'correct_answer' => 'A function that returns UI markup', 'explanation' => 'React components are functions (or classes) that return React elements describing what should be rendered.'],
                    ['question' => 'How do you pass data from a parent to a child component?', 'options' => ['Using props', 'Using global variables', 'Using CSS', 'Using cookies'], 'correct_answer' => 'Using props', 'explanation' => 'Props are the mechanism for passing data down the component tree.'],
                    ['question' => 'What hook is used for component state?', 'options' => ['useState', 'useEffect', 'useMemo', 'useRef'], 'correct_answer' => 'useState', 'explanation' => 'useState returns a stateful value and a setter to update it.'],
                    ['question' => 'What does JSX stand for?', 'options' => ['JavaScript XML', 'Java Syntax Extension', 'JSON Style Extension', 'JavaScript Xtra'], 'correct_answer' => 'JavaScript XML', 'explanation' => 'JSX is a syntax extension that lets you write HTML-like markup inside JavaScript.'],
                    ['question' => 'Which is a valid React hook naming rule?', 'options' => ['Must start with "use"', 'Must be uppercase', 'Must end with "State"', 'Must be a class method'], 'correct_answer' => 'Must start with "use"', 'explanation' => 'React identifies hooks by the "use" prefix, which also enables the rules of hooks linting.'],
                    ['question' => 'What is the correct way to conditionally render in JSX?', 'options' => ['{condition && <Component />}', '{if(condition) <Component />}', '<Component condition />', '{condition ? <Component /> : null} only'], 'correct_answer' => '{condition && <Component />}', 'explanation' => 'Both && and ternaries work, but && with a boolean is the most common pattern.'],
                    ['question' => 'What is "state lifting" in React?', 'options' => ['Moving state up to a common parent', 'Storing state in the DOM', 'Using a database', 'Importing state from a file'], 'correct_answer' => 'Moving state up to a common parent', 'explanation' => 'Lifting state keeps related data in one place and avoids duplicate sources of truth.'],
                    ['question' => 'Which hook runs after every render?', 'options' => ['useEffect', 'useMemo', 'useCallback', 'useLayoutEffect only'], 'correct_answer' => 'useEffect', 'explanation' => 'useEffect runs after the component is painted, and with no dependency array it runs after every render.'],
                    ['question' => 'What is a controlled component?', 'options' => ['A component whose value is driven by React state', 'A component with no inputs', 'A component using refs', 'A server component'], 'correct_answer' => 'A component whose value is driven by React state', 'explanation' => 'Controlled inputs take their value from state and report changes via callbacks.'],
                    ['question' => 'What does React use to compare elements for updates?', 'options' => ['Object.is()', '=== operator', 'JSON.stringify', 'Deep clone'], 'correct_answer' => 'Object.is()', 'explanation' => 'React relies on Object.is to determine whether a value changed between renders.'],
                ],
            ],
            [
                'video_id' => 'M7lc1UVf-VE',
                'video_title' => 'State Management with Context & Reducer',
                'skill_name' => 'State Management',
                'questions' => [
                    ['question' => 'What problem does React Context solve?', 'options' => ['Prop drilling through deep trees', 'CSS styling', 'API calls', 'Routing'], 'correct_answer' => 'Prop drilling through deep trees', 'explanation' => 'Context lets you share a value without passing it through every intermediate component.'],
                    ['question' => 'What is a reducer?', 'options' => ['A pure function returning the next state', 'A class component', 'An API endpoint', 'A CSS reducer'], 'correct_answer' => 'A pure function returning the next state', 'explanation' => 'Reducers take (state, action) and return new state without side effects.'],
                    ['question' => 'Which hook pairs with a reducer?', 'options' => ['useReducer', 'useState only', 'useRef', 'useMemo'], 'correct_answer' => 'useReducer', 'explanation' => 'useReducer manages complex state transitions with a dispatch function.'],
                    ['question' => 'What is the dispatch function used for?', 'options' => ['Sending actions to the reducer', 'Fetching data', 'Rendering components', 'Reading the URL'], 'correct_answer' => 'Sending actions to the reducer', 'explanation' => 'dispatch triggers the reducer with an action describing what changed.'],
                    ['question' => 'When should you NOT use Context?', 'options' => ['For high-frequency rapidly changing values', 'For theme selection', 'For user auth', 'For locale'], 'correct_answer' => 'For high-frequency rapidly changing values', 'explanation' => 'Context re-renders all consumers, so high-frequency values are better in local state or an external store.'],
                    ['question' => 'What is the Provider used for?', 'options' => ['Supplying the value to consumers', 'Fetching remote data', 'Defining routes', 'Registering middleware'], 'correct_answer' => 'Supplying the value to consumers', 'explanation' => 'The Provider holds the value and broadcasts it to descendant consumers.'],
                    ['question' => 'How do you consume a Context value?', 'options' => ['useContext(MyContext)', 'this.context', 'props.context', 'Angular DI'], 'correct_answer' => 'useContext(MyContext)', 'explanation' => 'useContext subscribes a component to the nearest provider value.'],
                    ['question' => 'What is a common performance mistake with Context?', 'options' => ['One provider value change re-rendering all consumers', 'Using too many files', 'Naming the provider badly', 'Using arrow functions'], 'correct_answer' => 'One provider value change re-rendering all consumers', 'explanation' => 'Splitting contexts or memoising children limits unnecessary re-renders.'],
                    ['question' => 'What does useMemo actually cache?', 'options' => ['A computed value between renders', 'Component state', 'Network requests', 'DOM nodes'], 'correct_answer' => 'A computed value between renders', 'explanation' => 'useMemo returns the memoised result of a calculation when dependencies do not change.'],
                    ['question' => 'What is an "action" in Redux terms?', 'options' => ['A plain object describing a state change', 'A class instance', 'A database row', 'A CSS rule'], 'correct_answer' => 'A plain object describing a state change', 'explanation' => 'Actions are serialisable objects with a type and optional payload.'],
                ],
            ],
            [
                'video_id' => 'ysz5S6PUM-U',
                'video_title' => 'Responsive Design - Mobile First Layouts',
                'skill_name' => 'Responsive Design',
                'questions' => [
                    ['question' => 'What does "mobile first" mean?', 'options' => ['Design for small screens, then scale up', 'Design for desktop first', 'Build separate mobile apps', 'Hide content on mobile'], 'correct_answer' => 'Design for small screens, then scale up', 'explanation' => 'Mobile-first means base styles target the smallest viewport and use min-width media queries to enhance.'],
                    ['question' => 'Which unit is relative to the root font size?', 'options' => ['rem', 'px', 'pt', 'cm'], 'correct_answer' => 'rem', 'explanation' => 'rem scales with the root element font size, which respects user preferences.'],
                    ['question' => 'What does the "mobile first" media query pattern look like?', 'options' => ['min-width', 'max-width', 'orientation', 'aspect-ratio'], 'correct_answer' => 'min-width', 'explanation' => 'min-width queries progressively enhance from the base (mobile) styles.'],
                    ['question' => 'Which CSS feature creates a responsive grid without media queries?', 'options' => ['CSS Grid with auto-fit', 'Position absolute', 'float left', 'z-index'], 'correct_answer' => 'CSS Grid with auto-fit', 'explanation' => 'Grid with repeat(auto-fit, minmax(...)) adapts automatically.'],
                    ['question' => 'What is the viewport meta tag used for?', 'options' => ['Telling mobile browsers the real viewport width', 'Setting the theme colour', 'Loading fonts', 'Caching assets'], 'correct_answer' => 'Telling mobile browsers the real viewport width', 'explanation' => 'Without width=device-width, mobile browsers render at a desktop width and scale down.'],
                    ['question' => 'What is intrinsic sizing in CSS Grid?', 'options' => ['min-content / max-content / fit-content', 'px', 'em', 'vh'], 'correct_answer' => 'min-content / max-content / fit-content', 'explanation' => 'Intrinsic keywords let content determine track size naturally.'],
                    ['question' => 'Why avoid fixed px font sizes?', 'options' => ['They ignore user font-size preferences', 'They are slower', 'They break colors', 'They disable flexbox'], 'correct_answer' => 'They ignore user font-size preferences', 'explanation' => 'Relative units respect accessibility zoom and browser text settings.'],
                    ['question' => 'What is a container query?', 'options' => ['A query based on the ancestor container size', 'A query for screen width only', 'A database query', 'A print query'], 'correct_answer' => 'A query based on the ancestor container size', 'explanation' => 'Container queries let components respond to their own container rather than the viewport.'],
                    ['question' => 'What does clamp() do?', 'options' => ['Sets a value between a min and max with fluid scaling', 'Clips overflow', 'Closes a tag', 'Creates a layer'], 'correct_answer' => 'Sets a value between a min and max with fluid scaling', 'explanation' => 'clamp(min, preferred, max) enables fluid typography and spacing.'],
                    ['question' => 'Which improves touch usability most?', 'options' => ['Adequate tap target size (~44px)', 'Animating on hover', 'Using hover-only menus', 'Fixed layout'], 'correct_answer' => 'Adequate tap target size (~44px)', 'explanation' => 'Small tap targets are the most common mobile usability failure.'],
                ],
            ],
            [
                'video_id' => 'aqz-KE-bpKQ',
                'video_title' => 'Laravel Routing & REST API Design',
                'skill_name' => 'Laravel Routing',
                'questions' => [
                    ['question' => 'Which command lists all registered routes?', 'options' => ['php artisan route:list', 'php artisan serve:list', 'php artisan list:routes', 'php artisan routes'], 'correct_answer' => 'php artisan route:list', 'explanation' => 'route:list prints every route with its method, URI, name and middleware.'],
                    ['question' => 'What does Route::apiResource() register?', 'options' => ['A full REST resource controller', 'A view route', 'A console command', 'A middleware group'], 'correct_answer' => 'A full REST resource controller', 'explanation' => 'apiResource registers index, store, show, update and destroy routes for an API.'],
                    ['question' => 'How do you name a route?', 'options' => ['->name("profile.show")', '->title("profile")', '->label("profile")', '->slug("profile")'], 'correct_answer' => '->name("profile.show")', 'explanation' => 'The name() method sets the route name used by route() and URL generation.'],
                    ['question' => 'Which constraint restricts a route parameter?', 'options' => ['->whereNumber("id")', '->validate("id")', '->limit("id")', '->type("id")'], 'correct_answer' => '->whereNumber("id")', 'explanation' => 'whereNumber restricts the parameter to digits, improving route matching.'],
                    ['question' => 'What does API Resource do?', 'options' => ['Transforms models into a consistent JSON shape', 'Creates a database row', 'Validates input', 'Authenticates the user'], 'correct_answer' => 'Transforms models into a consistent JSON shape', 'explanation' => 'Resources decouple your API output from the model and control exactly what is exposed.'],
                    ['question' => 'What HTTP status should a validation failure return?', 'options' => ['422', '200', '500', '301'], 'correct_answer' => '422', 'explanation' => '422 Unprocessable Entity is the standard for validation errors.'],
                    ['question' => 'Which class validates incoming API data?', 'options' => ['FormRequest', 'Controller', 'Middleware', 'Resource'], 'correct_answer' => 'FormRequest', 'explanation' => 'FormRequest encapsulates validation and authorisation for controller methods.'],
                    ['question' => 'What is the purpose of rate limiting?', 'options' => ['Preventing abuse by limiting request frequency', 'Speeding up responses', 'Caching responses', 'Validating schemas'], 'correct_answer' => 'Preventing abuse by limiting request frequency', 'explanation' => 'Rate limiters throttle a client to a defined number of requests per period.'],
                    ['question' => 'Which middleware version of Laravel handles CORS?', 'options' => ['HandleCors', 'Cors', 'CrossOrigin', 'AllowOrigin'], 'correct_answer' => 'HandleCors', 'explanation' => 'Laravel ships HandleCors which reads the config/cors.php settings.'],
                    ['question' => 'What does Route::fallback() do?', 'options' => ['Handles any unmatched URL', 'Sets a default controller', 'Creates a redirect loop', 'Defines a fallback model'], 'correct_answer' => 'Handles any unmatched URL', 'explanation' => 'fallback catches every request that did not match another route, useful for custom 404 pages.'],
                ],
            ],
            [
                'video_id' => 'Y6shV7S6WpU',
                'video_title' => 'REST API Fundamentals',
                'skill_name' => 'API Fundamentals',
                'questions' => [
                    ['question' => 'What does REST stand for?', 'options' => ['Representational State Transfer', 'Rapid Endpoint Service Transport', 'Request Execution Standard Technology', 'Remote Execution State Transfer'], 'correct_answer' => 'Representational State Transfer', 'explanation' => 'REST is an architectural style for stateless, resource-oriented services.'],
                    ['question' => 'Which HTTP method is used to partially update a resource?', 'options' => ['PATCH', 'GET', 'DELETE', 'HEAD'], 'correct_answer' => 'PATCH', 'explanation' => 'PATCH applies a partial modification; PUT replaces the whole resource.'],
                    ['question' => 'Which status code means "Created"?', 'options' => ['201', '200', '204', '404'], 'correct_answer' => '201', 'explanation' => '201 Created is returned with a Location header for a newly created resource.'],
                    ['question' => 'What does a 204 response mean?', 'options' => ['Success with no content', 'Bad request', 'Server error', 'Redirect'], 'correct_answer' => 'Success with no content', 'explanation' => '204 No Content indicates a successful request with an empty body.'],
                    ['question' => 'Which header carries the client identity in a stateless API?', 'options' => ['Authorization', 'Accept-Encoding', 'Cache-Control', 'Connection'], 'correct_answer' => 'Authorization', 'explanation' => 'The Authorization header carries the bearer token for token-based auth.'],
                    ['question' => 'What is idempotency?', 'options' => ['The same request repeated has the same effect as one request', 'Every request creates a new record', 'Requests cannot be retried', 'The server never caches'], 'correct_answer' => 'The same request repeated has the same effect as one request', 'explanation' => 'GET, PUT and DELETE should be idempotent, which makes retries safe.'],
                    ['question' => 'Which response code indicates unauthorized?', 'options' => ['401', '403', '404', '422'], 'correct_answer' => '401', 'explanation' => '401 means unauthenticated; 403 means authenticated but not permitted.'],
                    ['question' => 'What problem does pagination solve?', 'options' => ['Returning large result sets efficiently', 'Encrypting responses', 'Caching the database', 'Validating input'], 'correct_answer' => 'Returning large result sets efficiently', 'explanation' => 'Pagination returns bounded page sizes and improves client performance.'],
                    ['question' => 'What is a JSON Web Token used for?', 'options' => ['Stateless authentication', 'File uploads', 'Database migrations', 'Caching responses'], 'correct_answer' => 'Stateless authentication', 'explanation' => 'A JWT carries signed claims so the server can authenticate without session storage.'],
                    ['question' => 'Which header tells the client the media type of the response?', 'options' => ['Content-Type', 'Content-Length', 'Server', 'Date'], 'correct_answer' => 'Content-Type', 'explanation' => 'Content-Type declares the media type, for example application/json.'],
                ],
            ],
        ];

        foreach ($definitions as $def) {
            Quiz::updateOrCreate(
                ['video_id' => $def['video_id']],
                [
                    'video_title' => $def['video_title'],
                    'skill_name'  => $def['skill_name'],
                    'questions'   => $def['questions'],
                ]
            );
        }
    }

    // ------------------------------------------------------------------
    // Certificates
    // ------------------------------------------------------------------

    private function seedCertificates(array $users, array $roadmaps): void
    {
        $this->command->info('  -> Certificates');

        Certificate::updateOrCreate(
            [
                'user_id'    => (string) $users['demo@nextstep.ai']->_id,
                'roadmap_id' => (string) $roadmaps['demo@nextstep.ai|Frontend Developer']->_id,
            ],
            [
                'certificate_code' => 'NEXTSTEP7KD2M',
                'issued_at'         => now()->subDays(2),
            ]
        );

        Certificate::updateOrCreate(
            [
                'user_id'    => (string) $users['amina.khan@example.com']->_id,
                'roadmap_id' => (string) $roadmaps['amina.khan@example.com|Full Stack Developer']->_id,
            ],
            [
                'certificate_code' => 'NEXTSTEP9XA4Q',
                'issued_at'         => now()->subDays(5),
            ]
        );
    }

    // ------------------------------------------------------------------
    // Resumes
    // ------------------------------------------------------------------

    private function seedResumes(array $users): void
    {
        $this->command->info('  -> Resumes');

        $demo = $users['demo@nextstep.ai'];

        Resume::updateOrCreate(
            [
                'user_id'    => (string) $demo->_id,
                'target_role' => 'Frontend Developer',
            ],
            [
                'title'            => 'Frontend Developer Resume',
                'industry'         => 'Software',
                'experience_level' => 'Entry Level',
                'raw_prompt'       => 'Create a frontend developer resume focused on React and modern UI engineering.',
                'raw_input'        => 'Final year CS student, built 3 university web projects, interned 2 months at a startup.',
                'photo_url'        => null,
                'meta_data'        => [
                    'template_id' => 'TEMPL_TECH_MINIMAL',
                    'ats_score_forecast' => 84,
                    'ats_breakdown' => [
                        'keywords' => 88,
                        'structure' => 90,
                        'experience' => 72,
                        'skills' => 86,
                    ],
                ],
                'resume_data' => [
                    'personal_info' => [
                        'full_name'         => 'Demo Learner',
                        'professional_title' => 'Frontend Developer',
                        'email'              => 'demo@nextstep.ai',
                        'phone'              => '+92 300 1234567',
                        'linkedin_url'       => 'https://linkedin.com/in/demo-learner',
                        'location'           => 'Lahore, Pakistan',
                    ],
                    'summary' => 'Frontend developer focused on building accessible, performant React interfaces. Comfortable owning a feature end to end, from component design through API integration and testing. Completed a certified Frontend Developer roadmap with reviewed portfolio work in React, state management and component testing.',
                    'skills' => [
                        'hard_skills'       => ['React', 'JavaScript (ES6+)', 'HTML5', 'CSS3', 'Tailwind CSS', 'Git', 'REST APIs'],
                        'tools_technologies' => ['VS Code', 'Postman', 'Figma', 'MongoDB', 'Chrome DevTools'],
                        'soft_skills'        => ['Collaboration', 'Time Management', 'Problem Solving', 'Documentation'],
                    ],
                    'work_experience' => [
                        [
                            'role'         => 'Frontend Engineering Intern',
                            'company'      => 'Startup Labs',
                            'location'     => 'Lahore, Pakistan',
                            'duration'     => 'Jun 2025 - Aug 2025',
                            'achievements' => [
                                'Built 12 reusable React components that cut new feature build time by roughly 40%.',
                                'Reduced Lighthouse performance score issues on the checkout page from 72 to 94.',
                                'Wrote 35 component tests covering 80% of the shared UI library.',
                            ],
                        ],
                        [
                            'role'         => 'Freelance Web Developer',
                            'company'      => 'Self-employed',
                            'location'     => 'Remote',
                            'duration'     => 'Jan 2025 - Present',
                            'achievements' => [
                                'Delivered 6 responsive marketing sites for small businesses, all client-accepted on first delivery.',
                                'Set up CI-style deploy scripts that cut publish time from 20 minutes to 3.',
                            ],
                        ],
                    ],
                    'education' => [
                        [
                            'degree'       => 'BS Computer Science',
                            'institution'  => 'University of Central Punjab',
                            'year'         => '2022 - 2026',
                            'gpa_or_honors' => 'CGPA 3.6/4.0, Dean’s List 2024',
                        ],
                    ],
                    'languages'   => ['English (Fluent)', 'Urdu (Native)'],
                    'certifications' => [
                        ['name' => 'NextStep AI Certified: Frontend Developer', 'issuer' => 'NextStep AI', 'date' => now()->subDays(2)->toDateString()],
                    ],
                ],
            ]
        );

        Resume::updateOrCreate(
            [
                'user_id'    => (string) $demo->_id,
                'target_role' => 'Backend Developer',
            ],
            [
                'title'            => 'Backend Developer Resume',
                'industry'         => 'Software',
                'experience_level' => 'Entry Level',
                'raw_prompt'       => 'Create a Laravel backend developer resume emphasising API design and authentication.',
                'raw_input'        => 'Comfortable with PHP, MySQL and Git. Built REST APIs for university projects.',
                'photo_url'        => null,
                'meta_data'        => [
                    'template_id' => 'TEMPL_GLOBAL_PRO',
                    'ats_score_forecast' => 76,
                    'ats_breakdown' => [
                        'keywords' => 79,
                        'structure' => 85,
                        'experience' => 66,
                        'skills' => 80,
                    ],
                ],
                'resume_data' => [
                    'personal_info' => [
                        'full_name'         => 'Demo Learner',
                        'professional_title' => 'Backend Developer (Laravel / PHP)',
                        'email'              => 'demo@nextstep.ai',
                        'phone'              => '+92 300 1234567',
                        'linkedin_url'       => 'https://linkedin.com/in/demo-learner',
                        'location'           => 'Lahore, Pakistan',
                    ],
                    'summary' => 'Backend developer with hands-on Laravel and MongoDB experience building validated REST APIs with token authentication. Focused on clean data models, predictable API contracts and testable service layers.',
                    'skills' => [
                        'hard_skills'       => ['PHP', 'Laravel', 'MongoDB', 'MySQL', 'REST API Design', 'Git'],
                        'tools_technologies' => ['Postman', 'Composer', 'VS Code', 'Docker', 'Linux'],
                        'soft_skills'        => ['Analytical Thinking', 'Documentation', 'Team Collaboration'],
                    ],
                    'work_experience' => [
                        [
                            'role'         => 'Backend Developer Intern',
                            'company'      => 'FinTech Edge',
                            'location'     => 'Lahore, Pakistan',
                            'duration'     => 'Mar 2025 - May 2025',
                            'achievements' => [
                                'Built 18 API endpoints with Form Request validation and consistent resource responses.',
                                'Implemented Sanctum token authentication covering register, login, logout and profile flows.',
                                'Cut average endpoint response time from 480ms to 210ms by adding targeted indexes.',
                            ],
                        ],
                    ],
                    'education' => [
                        [
                            'degree'       => 'BS Computer Science',
                            'institution'  => 'University of Central Punjab',
                            'year'         => '2022 - 2026',
                            'gpa_or_honors' => 'CGPA 3.6/4.0',
                        ],
                    ],
                    'languages'   => ['English (Fluent)', 'Urdu (Native)'],
                    'certifications' => [],
                ],
            ]
        );
    }

    // ------------------------------------------------------------------
    // Courses + lessons
    // ------------------------------------------------------------------

    private function seedCourses(array $users): void
    {
        $this->command->info('  -> Courses & lessons');

        $instructor = (string) $users['admin@nextstep.ai']->_id;

        $courses = [
            [
                'title' => 'Modern JavaScript: From Zero to Job-Ready',
                'description' => 'Master the language fundamentals that every front-end role assumes you already know: closures, destructuring, async patterns and the DOM.',
                'category' => 'Programming', 'level' => 'beginner', 'duration_hours' => 24, 'price' => 0.0,
                'image_url' => 'https://images.unsplash.com/photo-1628303297983-e2d1d7e1f6d8?w=600',
            ],
            [
                'title' => 'React & State Management in Production',
                'description' => 'Build real React applications with hooks, context, reducers, routing and performance profiling techniques used in production codebases.',
                'category' => 'Frontend', 'level' => 'intermediate', 'duration_hours' => 32, 'price' => 49.0,
                'image_url' => 'https://images.unsplash.com/photo-1633356122544-f134324a6cee?w=600',
            ],
            [
                'title' => 'Laravel APIs from Scratch',
                'description' => 'Build secure, validated REST APIs with Laravel, Sanctum authentication, Form Requests, API resources and automated tests.',
                'category' => 'Backend', 'level' => 'intermediate', 'duration_hours' => 30, 'price' => 59.0,
                'image_url' => 'https://images.unsplash.com/photo-1555949963-ff9fe0c870eb?w=600',
            ],
            [
                'title' => 'Data Analysis with SQL and Python',
                'description' => 'Query relational data confidently, clean real datasets, and turn analysis into decisions with practical visualisations.',
                'category' => 'Data', 'level' => 'beginner', 'duration_hours' => 28, 'price' => 0.0,
                'image_url' => 'https://images.unsplash.com/photo-1551288049-bebda4e38f71?w=600',
            ],
            [
                'title' => 'UI/UX Design Fundamentals',
                'description' => 'Design interfaces people can use: research, wireframing, prototyping and building a reusable design system in Figma.',
                'category' => 'Design', 'level' => 'beginner', 'duration_hours' => 22, 'price' => 39.0,
                'image_url' => 'https://images.unsplash.com/photo-1561070791-2526d30994b5?w=600',
            ],
            [
                'title' => 'Docker & DevOps for Developers',
                'description' => 'Containerise your applications, orchestrate services with Docker Compose, and set up a CI pipeline that deploys on every push.',
                'category' => 'DevOps', 'level' => 'intermediate', 'duration_hours' => 18, 'price' => 45.0,
                'image_url' => 'https://images.unsplash.com/photo-1605745341112-85968b19335b?w=600',
            ],
        ];

        $lessonLibrary = [
            ['Welcome & Course Roadmap', 'What you will build and how the course is structured.', 12],
            ['Core Concepts', 'The essential mental model behind this topic.', 38],
            ['Hands-On Practice', 'Live coding walkthrough with a working example.', 52],
            ['Common Pitfalls', 'Mistakes that cost beginners the most time.', 24],
            ['Portfolio Project', 'Build a portfolio-ready project to prove the skill.', 75],
        ];

        foreach ($courses as $courseData) {
            $course = Course::updateOrCreate(
                ['title' => $courseData['title']],
                array_merge($courseData, [
                    'instructor_id' => $instructor,
                    'is_published'  => true,
                ])
            );

            foreach ($lessonLibrary as $index => $lesson) {
                Lesson::updateOrCreate(
                    [
                        'course_id' => (string) $course->_id,
                        'title'     => $lesson[0],
                    ],
                    [
                        'description'      => $lesson[1],
                        'content'          => $lesson[1] . ' This lesson covers the theory, the practical steps and the checklist you need before moving to the next topic.',
                        'video_url'        => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                        'duration_minutes' => $lesson[2],
                        'order'            => $index + 1,
                        'is_published'     => true,
                    ]
                );
            }
        }
    }

    // ------------------------------------------------------------------
    // Enrollments
    // ------------------------------------------------------------------

    private function seedEnrollments(array $users): void
    {
        $this->command->info('  -> Enrollments');

        $courses = Course::all();

        $plan = [
            ['email' => 'demo@nextstep.ai', 'course_index' => 0, 'progress_percentage' => 80, 'completed_lessons' => 4, 'status' => 'in_progress'],
            ['email' => 'demo@nextstep.ai', 'course_index' => 2, 'progress_percentage' => 40, 'completed_lessons' => 2, 'status' => 'in_progress'],
            ['email' => 'demo@nextstep.ai', 'course_index' => 5, 'progress_percentage' => 20, 'completed_lessons' => 1, 'status' => 'in_progress'],
            ['email' => 'amina.khan@example.com', 'course_index' => 1, 'progress_percentage' => 100, 'completed_lessons' => 5, 'status' => 'completed'],
            ['email' => 'bilal.raza@example.com', 'course_index' => 1, 'progress_percentage' => 60, 'completed_lessons' => 3, 'status' => 'in_progress'],
            ['email' => 'hina.shah@example.com', 'course_index' => 4, 'progress_percentage' => 20, 'completed_lessons' => 1, 'status' => 'in_progress'],
        ];

        foreach ($plan as $row) {
            if (!isset($courses[$row['course_index']])) {
                continue;
            }

            $course = $courses[$row['course_index']];

            Enrollment::updateOrCreate(
                [
                    'user_id'   => (string) $users[$row['email']]->_id,
                    'course_id' => (string) $course->_id,
                ],
                [
                    'progress_percentage' => $row['progress_percentage'],
                    'completed_lessons'   => $row['completed_lessons'],
                    'status'              => $row['status'],
                    'enrolled_at'         => now()->subDays(random_int(5, 30)),
                    'completed_at'        => $row['status'] === 'completed' ? now()->subDays(3) : null,
                ]
            );
        }
    }

    // ------------------------------------------------------------------
    // Output
    // ------------------------------------------------------------------

    private function printCredentials(): void
    {
        $this->command->newLine();
        $this->command->info('Demo login credentials:');
        $this->command->table(
            ['Role', 'Email', 'Password'],
            [
                ['Admin  ', 'admin@nextstep.ai', 'admin123'],
                ['Learner', 'demo@nextstep.ai', 'demo123'],
                ['Learner', 'amina.khan@example.com', 'password123'],
                ['Learner', 'bilal.raza@example.com', 'password123'],
                ['Learner', 'hina.shah@example.com', 'password123'],
                ['Learner', 'osama.ali@example.com', 'password123'],
            ]
        );
        $this->command->info('Certificates (public verification):');
        $this->command->line('  NEXTSTEP7KD2M  ->  /api/certificates/verify/NEXTSTEP7KD2M');
        $this->command->line('  NEXTSTEP9XA4Q  ->  /api/certificates/verify/NEXTSTEP9XA4Q');
        $this->command->newLine();
    }
}
