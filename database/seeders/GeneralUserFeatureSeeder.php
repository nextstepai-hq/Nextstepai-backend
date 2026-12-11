<?php

namespace Database\Seeders;

use App\Models\Certificate;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\PlatformAnnouncement;
use App\Models\Progress;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Resume;
use App\Models\ResumeAnalysis;
use App\Models\Roadmap;
use App\Models\RoadmapTemplate;
use App\Models\SkillAssessment;
use App\Models\User;
use App\Models\UserStats;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Development fixture for exercising learner-facing features.
 *
 * Run: php artisan db:seed --class=GeneralUserFeatureSeeder
 * Demo credentials: learner@nextstep.ai / password123
 * Do not use this fixture account in production.
 */
class GeneralUserFeatureSeeder extends Seeder
{
    private const EMAIL = 'learner@nextstep.ai';
    private const PASSWORD = 'password123';
    private const VIDEO_ID = 'aqz-KE-bpKQ';

    public function run(): void
    {
        $user = User::updateOrCreate(
            ['email' => self::EMAIL],
            [
                'name' => 'General Test Learner',
                'password' => self::PASSWORD,
                'role' => 'user',
                'status' => 'active',
                'domain' => 'Software Development',
                'skills' => ['HTML', 'CSS', 'JavaScript', 'React', 'PHP', 'Laravel'],
                'location' => [
                    'city' => 'Lahore',
                    'country' => 'Pakistan',
                    'lat' => 31.5204,
                    'lng' => 74.3587,
                ],
            ]
        );
        $userId = (string) $user->_id;

        $this->seedLearningRecords($user, $userId);
        $this->seedCareerRecords($userId);

        $this->command?->info('General learner feature data seeded.');
        $this->command?->line('Login: '.self::EMAIL.' / '.self::PASSWORD);
    }

    private function seedLearningRecords(User $user, string $userId): void
    {
        $completedRoadmap = Roadmap::updateOrCreate(
            ['user_id' => $userId, 'target_role' => 'Frontend Developer'],
            [
                'description' => 'Build practical frontend skills with React and responsive UI projects.',
                'current_skills' => ['HTML', 'CSS', 'JavaScript'],
                'skill_gaps' => ['React', 'Responsive Design', 'Frontend Testing'],
                'language' => 'English',
                'status' => 'completed',
                'nodes' => [
                    ['id' => '1', 'skill_name' => 'React Fundamentals', 'title' => 'Build React interfaces', 'description' => 'Components, props, state, and events.', 'estimated_time' => '4 days', 'level' => 'Beginner', 'order' => 1],
                    ['id' => '2', 'skill_name' => 'Responsive Design', 'title' => 'Create responsive layouts', 'description' => 'Use mobile-first layouts and accessible breakpoints.', 'estimated_time' => '3 days', 'level' => 'Beginner', 'order' => 2],
                    ['id' => '3', 'skill_name' => 'Frontend Testing', 'title' => 'Test UI behavior', 'description' => 'Write component and integration tests.', 'estimated_time' => '4 days', 'level' => 'Intermediate', 'order' => 3],
                ],
            ]
        );

        $activeRoadmap = Roadmap::updateOrCreate(
            ['user_id' => $userId, 'target_role' => 'Backend Developer'],
            [
                'description' => 'Learn to build and validate production-ready Laravel APIs.',
                'current_skills' => ['PHP', 'Git'],
                'skill_gaps' => ['Laravel', 'REST APIs', 'API Testing'],
                'language' => 'English',
                'status' => 'active',
                'nodes' => [
                    ['id' => '1', 'skill_name' => 'Laravel Routing', 'title' => 'Create API routes', 'description' => 'Organize routes and controllers.', 'estimated_time' => '2 days', 'level' => 'Beginner', 'order' => 1],
                    ['id' => '2', 'skill_name' => 'REST API Design', 'title' => 'Design REST endpoints', 'description' => 'Validate requests and return consistent responses.', 'estimated_time' => '4 days', 'level' => 'Intermediate', 'order' => 2],
                    ['id' => '3', 'skill_name' => 'API Testing', 'title' => 'Test API behavior', 'description' => 'Cover successful and invalid requests.', 'estimated_time' => '3 days', 'level' => 'Intermediate', 'order' => 3],
                ],
            ]
        );

        $completedProgress = Progress::updateOrCreate(
            ['user_id' => $userId, 'roadmap_id' => (string) $completedRoadmap->_id],
            [
                'completed_nodes' => ['1', '2', '3'],
                'videos_watched' => [self::VIDEO_ID, 'M7lc1UVf-VE'],
                'passed_quizzes' => [self::VIDEO_ID],
                'node_activity' => [
                    ['node_id' => '1', 'skill_name' => 'React Fundamentals', 'title' => 'Build React interfaces', 'completed_at' => now()->subDays(12)->toIso8601String()],
                    ['node_id' => '2', 'skill_name' => 'Responsive Design', 'title' => 'Create responsive layouts', 'completed_at' => now()->subDays(8)->toIso8601String()],
                    ['node_id' => '3', 'skill_name' => 'Frontend Testing', 'title' => 'Test UI behavior', 'completed_at' => now()->subDays(2)->toIso8601String()],
                ],
                'practice_tasks' => [
                    $this->practiceTask('1', 'React Fundamentals', 'approved', true, 'https://github.com/example/react-project', 'Reusable React components with a responsive layout.'),
                    $this->practiceTask('2', 'Responsive Design', 'approved', true, 'https://github.com/example/responsive-site', 'Mobile-first portfolio project.'),
                    $this->practiceTask('3', 'Frontend Testing', 'approved', true, 'https://github.com/example/ui-tests', 'Component tests for key user flows.'),
                ],
                'status' => 'completed',
                'started_at' => now()->subDays(18),
                'completed_at' => now()->subDays(2),
            ]
        );

        Progress::updateOrCreate(
            ['user_id' => $userId, 'roadmap_id' => (string) $activeRoadmap->_id],
            [
                'completed_nodes' => ['1'],
                'videos_watched' => [self::VIDEO_ID],
                'passed_quizzes' => [],
                'node_activity' => [
                    ['node_id' => '1', 'skill_name' => 'Laravel Routing', 'title' => 'Create API routes', 'completed_at' => now()->subDays(1)->toIso8601String()],
                ],
                'practice_tasks' => [
                    $this->practiceTask('1', 'Laravel Routing', 'submitted', true, 'https://github.com/example/laravel-api', 'CRUD routes with validation.'),
                    $this->practiceTask('2', 'REST API Design', 'not_submitted', false, null, null),
                    $this->practiceTask('3', 'API Testing', 'not_submitted', false, null, null),
                ],
                'status' => 'in_progress',
                'started_at' => now()->subDays(3),
                'completed_at' => null,
            ]
        );

        Certificate::updateOrCreate(
            ['user_id' => $userId, 'roadmap_id' => (string) $completedRoadmap->_id],
            [
                'certificate_code' => 'NXTGENLEARNER01',
                'issued_at' => now()->subDays(2),
            ]
        );

        UserStats::updateOrCreate(
            ['user_id' => $userId],
            [
                'xp' => 425,
                'level' => 5,
                'streak' => 7,
                'last_active' => now(),
                'badges' => ['Fast Starter', 'Weekly Learner', 'Roadmap Finisher', 'Quiz Master'],
            ]
        );

        $this->seedQuizAttempt($userId, (string) $completedProgress->_id);
        $this->seedCourses($user, $userId);
        $this->seedResume($user, $userId);
    }

    private function practiceTask(string $nodeId, string $skill, string $status, bool $completed, ?string $url, ?string $notes): array
    {
        return [
            'task_id' => 'task-'.$nodeId,
            'node_id' => $nodeId,
            'skill_name' => $skill,
            'title' => 'Build a practical project for '.$skill,
            'deliverable' => 'Create a small portfolio-ready example using '.$skill.'.',
            'revision_step' => 'Review the implementation and explain your decisions.',
            'completed' => $completed,
            'completed_at' => $completed ? now()->subDay()->toIso8601String() : null,
            'portfolio_url' => $url,
            'submission_notes' => $notes,
            'submission_file_url' => null,
            'mentor_review_status' => $status,
            'mentor_feedback' => $status === 'approved' ? 'Clear implementation and useful project evidence. Approved.' : null,
        ];
    }

    private function seedQuizAttempt(string $userId, string $progressId): void
    {
        $questions = [
            [
                'question' => 'Which Laravel feature validates incoming request data?',
                'options' => ['Form Request', 'Blade component', 'Migration', 'Seeder'],
                'correct_answer' => 'Form Request',
                'explanation' => 'Form Request classes keep request validation organized.',
            ],
            [
                'question' => 'Which HTTP method is commonly used to partially update a resource?',
                'options' => ['PATCH', 'GET', 'HEAD', 'OPTIONS'],
                'correct_answer' => 'PATCH',
                'explanation' => 'PATCH describes a partial update to a resource.',
            ],
            [
                'question' => 'Which status code represents a validation error?',
                'options' => ['422', '201', '301', '503'],
                'correct_answer' => '422',
                'explanation' => '422 Unprocessable Entity is commonly used for validation failures.',
            ],
        ];

        $quiz = Quiz::firstOrCreate(
            ['video_id' => self::VIDEO_ID],
            [
                'video_title' => 'Laravel Routing & REST API Design',
                'skill_name' => 'Laravel APIs',
                'questions' => $questions,
            ]
        );
        if (empty($quiz->questions)) {
            $quiz->update(['video_title' => 'Laravel Routing & REST API Design', 'skill_name' => 'Laravel APIs', 'questions' => $questions]);
            $quiz->refresh();
        }

        $quizQuestions = $quiz->questions ?? [];
        $results = array_map(fn ($question) => [
            'question' => $question['question'] ?? '',
            'user_answer' => $question['correct_answer'] ?? '',
            'correct_answer' => $question['correct_answer'] ?? '',
            'explanation' => $question['explanation'] ?? '',
            'is_correct' => true,
        ], $quizQuestions);
        $total = count($results);

        if ($total === 0) {
            throw new \RuntimeException('The feature-test quiz must contain at least one question.');
        }

        QuizAttempt::updateOrCreate(
            [
                'quiz_id' => (string) $quiz->_id,
                'user_id' => $userId,
                'progress_id' => $progressId,
                'node_id' => '1',
            ],
            [
                'score' => $total,
                'total' => $total,
                'percentage' => 100,
                'passed' => true,
                'results' => $results,
                'completed_at' => now()->subDay(),
            ]
        );
    }

    private function seedCourses(User $user, string $userId): void
    {
        $instructor = User::whereIn('role', ['admin', 'super_admin', 'instructor'])->first();
        $instructorId = $instructor ? (string) $instructor->_id : $userId;
        $coursePlans = [
            [
                'title' => 'Feature Test: JavaScript Foundations',
                'category' => 'Programming',
                'level' => 'beginner',
                'duration_hours' => 12,
                'price' => 0,
                'progress' => 100,
                'completed_lessons' => 3,
                'status' => 'completed',
            ],
            [
                'title' => 'Feature Test: React in Practice',
                'category' => 'Frontend',
                'level' => 'intermediate',
                'duration_hours' => 18,
                'price' => 0,
                'progress' => 40,
                'completed_lessons' => 1,
                'status' => 'in_progress',
            ],
        ];

        foreach ($coursePlans as $plan) {
            $course = Course::updateOrCreate(
                ['title' => $plan['title']],
                [
                    'description' => 'Local fixture course for validating learner browsing, lessons, and enrollment progress.',
                    'instructor_id' => $instructorId,
                    'category' => $plan['category'],
                    'level' => $plan['level'],
                    'duration_hours' => $plan['duration_hours'],
                    'price' => $plan['price'],
                    'image_url' => 'https://images.unsplash.com/photo-1633356122544-f134324a6cee?w=800&q=80',
                    'is_published' => true,
                    'is_archived' => false,
                ]
            );

            $lessonTitles = ['Course overview', 'Hands-on practice', 'Portfolio project'];
            foreach ($lessonTitles as $index => $title) {
                Lesson::updateOrCreate(
                    ['course_id' => (string) $course->_id, 'title' => $title],
                    [
                        'description' => 'Practice core concepts and check your understanding.',
                        'content' => 'This fixture lesson includes the course content area and a practical task for testing.',
                        'video_url' => 'https://www.youtube.com/watch?v='.self::VIDEO_ID,
                        'duration_minutes' => 15 + ($index * 10),
                        'order' => $index + 1,
                        'is_published' => true,
                    ]
                );
            }

            Enrollment::updateOrCreate(
                ['user_id' => $userId, 'course_id' => (string) $course->_id],
                [
                    'progress_percentage' => $plan['progress'],
                    'completed_lessons' => $plan['completed_lessons'],
                    'status' => $plan['status'],
                    'enrolled_at' => now()->subDays(6),
                    'completed_at' => $plan['status'] === 'completed' ? now()->subDay() : null,
                ]
            );
        }
    }

    private function seedResume(User $user, string $userId): void
    {
        Resume::updateOrCreate(
            ['user_id' => $userId, 'target_role' => 'Frontend Developer'],
            [
                'title' => 'General Learner Frontend Resume',
                'industry' => 'Technology',
                'experience_level' => 'Entry Level',
                'raw_prompt' => 'Create a frontend developer resume focused on React and accessibility.',
                'raw_input' => 'Computer science graduate with two web projects and an internship.',
                'photo_url' => null,
                'meta_data' => [
                    'template_id' => 'TEMPL_TECH_MINIMAL',
                    'ats_score_forecast' => 82,
                    'ats_breakdown' => ['keywords' => 84, 'structure' => 88, 'impact' => 74],
                ],
                'resume_data' => [
                    'personal_info' => [
                        'full_name' => $user->name,
                        'professional_title' => 'Frontend Developer',
                        'email' => self::EMAIL,
                        'phone' => '+92 300 0000000',
                        'location' => 'Lahore, Pakistan',
                    ],
                    'summary' => 'Entry-level frontend developer focused on accessible, responsive React applications.',
                    'skills' => [
                        'hard_skills' => ['HTML', 'CSS', 'JavaScript', 'React'],
                        'soft_skills' => ['Communication', 'Problem solving'],
                        'tools_technologies' => ['Git', 'Vite', 'Figma'],
                    ],
                    'work_experience' => [[
                        'company' => 'Example Studio',
                        'role' => 'Frontend Intern',
                        'location' => 'Lahore, Pakistan',
                        'duration' => '2025 - 2026',
                        'achievements' => ['Built responsive React views and improved keyboard accessibility.'],
                    ]],
                    'education' => [[
                        'degree' => 'BS Computer Science',
                        'institution' => 'Example University',
                        'year' => '2025',
                    ]],
                    'projects' => [[
                        'name' => 'Learning Dashboard',
                        'description' => 'A responsive React dashboard with progress tracking.',
                        'technologies' => ['React', 'JavaScript', 'CSS'],
                    ]],
                ],
            ]
        );

        ResumeAnalysis::updateOrCreate(
            ['user_id' => $userId, 'target_role' => 'Frontend Developer'],
            [
                'language' => 'English',
                'status' => 'completed',
                'has_resume' => true,
                'current_skills' => ['HTML', 'CSS', 'JavaScript'],
                'required_skills' => ['React', 'Accessibility', 'Testing'],
                'skill_gaps' => ['Accessibility', 'Frontend Testing'],
                'industry' => 'Technology',
                'experience_level' => 'Entry Level',
                'skill_importance' => [
                    ['skill' => 'React', 'market_usage_percent' => 88, 'interview_importance' => 'High', 'reason' => 'Common frontend framework in current job listings.'],
                    ['skill' => 'Accessibility', 'market_usage_percent' => 64, 'interview_importance' => 'Medium', 'reason' => 'Improves usability and product quality.'],
                ],
                'started_at' => now()->subDays(2),
                'completed_at' => now()->subDays(2)->addMinutes(2),
            ]
        );

        $questionIds = [Str::uuid()->toString(), Str::uuid()->toString()];
        $assessmentQuestions = [
            [
                'id' => $questionIds[0],
                'skill_name' => 'React',
                'question' => 'Which hook stores component state?',
                'options' => ['useState', 'useEffect', 'useMemo', 'useRef'],
                'correct_answer' => 'useState',
                'explanation' => 'useState creates and updates local component state.',
                'difficulty' => 'Beginner',
            ],
            [
                'id' => $questionIds[1],
                'skill_name' => 'Accessibility',
                'question' => 'What should an icon-only button include?',
                'options' => ['An accessible name', 'A larger shadow', 'A tooltip only', 'A background image'],
                'correct_answer' => 'An accessible name',
                'explanation' => 'Assistive technology needs a programmatic label for the control.',
                'difficulty' => 'Beginner',
            ],
        ];

        SkillAssessment::updateOrCreate(
            ['user_id' => $userId, 'target_role' => 'Frontend Developer'],
            [
                'industry' => 'Technology',
                'experience_level' => 'Entry Level',
                'language' => 'English',
                'skills' => [
                    ['skill_name' => 'React', 'market_usage_percent' => 88, 'interview_importance' => 'High', 'importance_reason' => 'Frequently requested for frontend work.'],
                    ['skill_name' => 'Accessibility', 'market_usage_percent' => 64, 'interview_importance' => 'Medium', 'importance_reason' => 'Essential for inclusive interfaces.'],
                ],
                'questions' => $assessmentQuestions,
                'status' => 'completed',
                'result' => [
                    'score' => 2,
                    'total' => 2,
                    'percentage' => 100,
                    'passed' => true,
                    'skills' => [
                        ['skill_name' => 'React', 'score' => 1, 'total' => 1, 'percentage' => 100, 'level' => 'Professional', 'market_usage_percent' => 88, 'interview_importance' => 'High', 'importance_reason' => 'Frequently requested for frontend work.'],
                        ['skill_name' => 'Accessibility', 'score' => 1, 'total' => 1, 'percentage' => 100, 'level' => 'Professional', 'market_usage_percent' => 64, 'interview_importance' => 'Medium', 'importance_reason' => 'Essential for inclusive interfaces.'],
                    ],
                    'questions' => array_map(fn ($question) => [
                        'id' => $question['id'],
                        'skill_name' => $question['skill_name'],
                        'question' => $question['question'],
                        'selected_answer' => $question['correct_answer'],
                        'correct_answer' => $question['correct_answer'],
                        'explanation' => $question['explanation'],
                        'difficulty' => $question['difficulty'],
                        'is_correct' => true,
                    ], $assessmentQuestions),
                    'xp_awarded' => 25,
                ],
                'completed_at' => now()->subDay(),
            ]
        );
    }

    private function seedCareerRecords(string $userId): void
    {
        $course = Course::where('title', 'Feature Test: React in Practice')->first();
        $courseId = $course ? (string) $course->_id : '';

        RoadmapTemplate::updateOrCreate(
            ['title' => 'Feature Test: Frontend Developer Roadmap'],
            [
                'target_role' => 'Frontend Developer',
                'description' => 'Published template for testing roadmap discovery.',
                'experience_level' => 'entry',
                'stages' => [
                    ['id' => 'stage-1', 'title' => 'Web foundations', 'description' => 'HTML, CSS, and JavaScript basics.', 'skill_names' => ['HTML', 'CSS', 'JavaScript'], 'course_ids' => $courseId ? [$courseId] : [], 'prerequisite_stage_ids' => []],
                    ['id' => 'stage-2', 'title' => 'React projects', 'description' => 'Build accessible React applications.', 'skill_names' => ['React', 'Accessibility'], 'course_ids' => $courseId ? [$courseId] : [], 'prerequisite_stage_ids' => ['stage-1']],
                ],
                'status' => 'published',
            ]
        );

        PlatformAnnouncement::updateOrCreate(
            ['title' => 'Feature Test: Welcome Learner'],
            [
                'message' => 'This private-to-the-test-account announcement confirms the in-app announcements feed is working.',
                'audience' => 'selected',
                'user_ids' => [$userId],
                'status' => 'published',
                'created_by' => $userId,
                'published_at' => now()->subHours(3),
            ]
        );
    }
}
