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
use Illuminate\Support\Facades\Hash;

class FullApiSeeder extends Seeder
{
    /**
     * Seed all database collections for API testing.
     */
    public function run(): void
    {
        // 1. Create Users
        $admin = User::updateOrCreate(
            ['email' => 'admin@nextstep.ai'],
            [
                'name' => 'Admin User',
                'password' => Hash::make('password123'),
                'role' => 'admin',
            ]
        );

        $user = User::updateOrCreate(
            ['email' => 'demo@nextstep.ai'],
            [
                'name' => 'Demo Learner',
                'password' => Hash::make('password123'),
                'role' => 'user',
                'domain' => 'Software Development',
                'skills' => ['JavaScript', 'PHP', 'React', 'Laravel'],
                'location' => ['city' => 'San Francisco', 'country' => 'United States', 'lat' => 37.7749, 'lng' => -122.4194],
            ]
        );

        // 2. Create Resume for Demo User
        Resume::updateOrCreate(
            ['user_id' => (string) $user->_id],
            [
                'target_role' => 'Software Engineer',
                'industry' => 'Technology',
                'experience_level' => 'Mid-Level',
                'meta_data' => [
                    'recommended_template_id' => 'TEMPL_TECH_MINIMAL',
                    'ats_score_forecast' => '85',
                ],
                'resume_data' => [
                    'personal_info' => [
                        'full_name' => 'Demo Learner',
                        'professional_title' => 'Software Engineer',
                        'email' => 'demo@nextstep.ai',
                        'phone' => '+1234567890',
                        'location' => 'San Francisco, CA',
                    ],
                    'summary' => 'Passionate Software Engineer with 3 years of experience building web applications.',
                    'skills' => [
                        'hard_skills' => ['JavaScript', 'PHP', 'React', 'Laravel'],
                        'soft_skills' => ['Communication', 'Teamwork'],
                        'tools_technologies' => ['Git', 'Docker', 'MongoDB'],
                    ],
                    'work_experience' => [
                        [
                            'company' => 'Tech Corp',
                            'role' => 'Frontend Developer',
                            'location' => 'San Francisco, CA',
                            'duration' => '2021 - Present',
                            'achievements' => [
                                'Developed responsive web applications using React.',
                                'Improved page load speed by 20%.',
                            ],
                        ]
                    ],
                    'education' => [
                        [
                            'degree' => 'BSc Computer Science',
                            'institution' => 'University of Tech',
                            'year' => '2021',
                        ]
                    ],
                ]
            ]
        );

        // 3. Create Courses and Lessons
        $course1 = Course::updateOrCreate(
            ['title' => 'Fullstack React & Laravel Masterclass'],
            [
                'description' => 'Learn to build complete web applications from scratch.',
                'instructor_id' => (string) $admin->_id,
                'category' => 'Web Development',
                'level' => 'Intermediate',
                'duration_hours' => 25,
                'price' => 49.99,
                'image_url' => 'https://images.unsplash.com/photo-1633356122544-f134324a6cee?w=800&q=80',
                'is_published' => true,
            ]
        );

        Lesson::updateOrCreate(
            ['course_id' => (string) $course1->_id, 'title' => 'Introduction to React'],
            [
                'description' => 'Setting up the environment and creating your first component.',
                'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                'duration_minutes' => 15,
                'order' => 1,
            ]
        );

        Lesson::updateOrCreate(
            ['course_id' => (string) $course1->_id, 'title' => 'Laravel API Basics'],
            [
                'description' => 'Creating RESTful endpoints in Laravel.',
                'video_url' => 'https://www.youtube.com/watch?v=M7lc1UVf-VE',
                'duration_minutes' => 20,
                'order' => 2,
            ]
        );

        // 4. Enroll User in Course
        Enrollment::updateOrCreate(
            ['user_id' => (string) $user->_id, 'course_id' => (string) $course1->_id],
            [
                'enrolled_at' => now(),
                'progress_percentage' => 50,
                'status' => 'active',
            ]
        );

        // 5. Create Roadmaps
        $frontendRoadmap = Roadmap::updateOrCreate(
            [
                'user_id' => (string) $user->_id,
                'target_role' => 'Frontend Developer',
            ],
            [
                'description' => 'Become job-ready as a frontend developer with React.',
                'current_skills' => ['HTML', 'CSS', 'JavaScript'],
                'skill_gaps' => ['React', 'State Management'],
                'language' => 'English',
                'status' => 'active',
                'nodes' => [
                    ['id' => 1, 'skill_name' => 'React Fundamentals', 'title' => 'Learn React basics', 'description' => 'Components and props.', 'estimated_time' => '4 days', 'level' => 'Beginner', 'order' => 1],
                    ['id' => 2, 'skill_name' => 'State Management', 'title' => 'Handle app state', 'description' => 'Context and Redux.', 'estimated_time' => '5 days', 'level' => 'Intermediate', 'order' => 2],
                ],
            ]
        );

        // 6. Seed completed, active, and ready-to-certify roadmap states.
        Progress::updateOrCreate(
            [
                'user_id' => (string) $user->_id,
                'roadmap_id' => (string) $frontendRoadmap->_id,
            ],
            [
                'completed_nodes' => ['1', '2'],
                'videos_watched' => ['dQw4w9WgXcQ', 'M7lc1UVf-VE'],
                'passed_quizzes' => ['dQw4w9WgXcQ'],
                'node_activity' => [
                    [
                        'node_id' => '1',
                        'skill_name' => 'React Fundamentals',
                        'title' => 'Learn React basics',
                        'completed_at' => now()->subDays(4)->toIso8601String(),
                    ],
                    [
                        'node_id' => '2',
                        'skill_name' => 'State Management',
                        'title' => 'Handle app state',
                        'completed_at' => now()->subDays(2)->toIso8601String(),
                    ],
                ],
                'status' => 'completed',
                'started_at' => now()->subDays(12),
                'completed_at' => now()->subDays(2),
            ]
        );

        $backendRoadmap = Roadmap::updateOrCreate(
            [
                'user_id' => (string) $user->_id,
                'target_role' => 'Backend Developer',
            ],
            [
                'description' => 'Build production-ready APIs with Laravel, secure authentication, and database fundamentals.',
                'current_skills' => ['PHP', 'Git'],
                'skill_gaps' => ['Laravel APIs', 'Authentication', 'Database Design'],
                'language' => 'English',
                'status' => 'active',
                'nodes' => [
                    ['id' => 1, 'skill_name' => 'Laravel Routing', 'title' => 'Create maintainable routes', 'description' => 'Organize REST endpoints and route groups.', 'estimated_time' => '2 days', 'level' => 'Beginner', 'order' => 1],
                    ['id' => 2, 'skill_name' => 'REST API Design', 'title' => 'Design practical APIs', 'description' => 'Validation, resources, and consistent JSON responses.', 'estimated_time' => '4 days', 'level' => 'Intermediate', 'order' => 2],
                    ['id' => 3, 'skill_name' => 'Authentication', 'title' => 'Secure API access', 'description' => 'Protect routes with token-based authentication.', 'estimated_time' => '3 days', 'level' => 'Intermediate', 'order' => 3],
                ],
            ]
        );

        $practiceTasks = app(\App\Services\PracticeTaskService::class)->buildTasksFromRoadmap($backendRoadmap);
        $practiceTasks[0]['portfolio_url'] = 'https://github.com/demo-nextstep/laravel-api';
        $practiceTasks[0]['submission_notes'] = 'Implemented validated CRUD endpoints and added an API usage guide.';
        $practiceTasks[0]['mentor_review_status'] = 'submitted';

        Progress::updateOrCreate(
            [
                'user_id' => (string) $user->_id,
                'roadmap_id' => (string) $backendRoadmap->_id,
            ],
            [
                'completed_nodes' => ['1'],
                'videos_watched' => ['aqz-KE-bpKQ'],
                'passed_quizzes' => [],
                'node_activity' => [
                    [
                        'node_id' => '1',
                        'skill_name' => 'Laravel Routing',
                        'title' => 'Create maintainable routes',
                        'completed_at' => now()->subDay()->toIso8601String(),
                    ],
                ],
                'practice_tasks' => $practiceTasks,
                'status' => 'in_progress',
                'started_at' => now()->subDays(5),
                'completed_at' => null,
            ]
        );

        $certificationRoadmap = Roadmap::updateOrCreate(
            [
                'user_id' => (string) $user->_id,
                'target_role' => 'Product Designer',
            ],
            [
                'description' => 'Practice user research, interface design, and accessible prototyping.',
                'current_skills' => ['Visual Design'],
                'skill_gaps' => ['User Research', 'Prototyping'],
                'language' => 'English',
                'status' => 'completed',
                'nodes' => [
                    ['id' => 1, 'skill_name' => 'User Research', 'title' => 'Plan a user interview', 'description' => 'Create a research plan and synthesize findings.', 'estimated_time' => '2 days', 'level' => 'Beginner', 'order' => 1],
                    ['id' => 2, 'skill_name' => 'Prototyping', 'title' => 'Build an accessible prototype', 'description' => 'Prototype and evaluate a responsive user flow.', 'estimated_time' => '3 days', 'level' => 'Intermediate', 'order' => 2],
                ],
            ]
        );

        Progress::updateOrCreate(
            [
                'user_id' => (string) $user->_id,
                'roadmap_id' => (string) $certificationRoadmap->_id,
            ],
            [
                'completed_nodes' => ['1', '2'],
                'videos_watched' => ['ysz5S6PUM-U'],
                'passed_quizzes' => [],
                'node_activity' => [
                    ['node_id' => '1', 'skill_name' => 'User Research', 'title' => 'Plan a user interview', 'completed_at' => now()->subDays(7)->toIso8601String()],
                    ['node_id' => '2', 'skill_name' => 'Prototyping', 'title' => 'Build an accessible prototype', 'completed_at' => now()->subDays(5)->toIso8601String()],
                ],
                'status' => 'completed',
                'started_at' => now()->subDays(10),
                'completed_at' => now()->subDays(5),
            ]
        );

        // 7. Seed courses, lessons, and enrollments for the course hub.
        $this->seedCourseCatalog($admin, $user, $course1);

        // 8. Create Quizzes
        Quiz::updateOrCreate(
            ['video_id' => 'dQw4w9WgXcQ'],
            [
                'video_title' => 'Introduction to React',
                'skill_name' => 'React Fundamentals',
                'questions' => [
                    [
                        'question' => 'What is a component in React?',
                        'options' => ['A function or class that returns HTML', 'A database table', 'A CSS style', 'A server route'],
                        'correct_answer' => 'A function or class that returns HTML',
                        'explanation' => 'Components are the building blocks of React applications.',
                    ],
                    [
                        'question' => 'What is JSX?',
                        'options' => ['JavaScript XML', 'Java Syntax Extension', 'JSON X', 'JavaScript X'],
                        'correct_answer' => 'JavaScript XML',
                        'explanation' => 'JSX allows writing HTML in React.',
                    ]
                ]
            ]
        );

        // 9. Create User Stats
        UserStats::updateOrCreate(
            ['user_id' => (string) $user->_id],
            [
                'xp' => 500,
                'level' => 5,
                'streak' => 7,
                'last_active' => now(),
                'badges' => ['Fast Starter', 'React Beginner'],
            ]
        );

        // 10. Create a certificate for the completed React roadmap.
        Certificate::updateOrCreate(
            [
                'user_id' => (string) $user->_id,
                'roadmap_id' => (string) $frontendRoadmap->_id,
            ],
            [
                'issued_at' => now()->subHours(24),
            ]
        );

        $this->seedLeaderboardUsers();

        $this->command?->info('Demo data is ready. Login: demo@nextstep.ai / password123 | Admin: admin@nextstep.ai / password123');
    }

    private function seedCourseCatalog(User $admin, User $user, Course $firstCourse): void
    {
        $catalog = [
            [
                'title' => 'Practical Data Analytics with Python',
                'description' => 'Explore, clean, and visualize real-world datasets with Python and pandas.',
                'category' => 'Data Science',
                'level' => 'Beginner',
                'duration_hours' => 18,
                'price' => 0,
                'image_url' => 'https://images.unsplash.com/photo-1551288049-bebda4e38f71?w=800&q=80',
                'lessons' => [
                    ['title' => 'Python for Data Analysis', 'description' => 'Work with notebooks, data types, and pandas DataFrames.', 'video_url' => 'https://www.youtube.com/watch?v=vmEHCJofslg', 'duration_minutes' => 24],
                    ['title' => 'Cleaning Messy Datasets', 'description' => 'Handle missing values and prepare trustworthy datasets.', 'video_url' => 'https://www.youtube.com/watch?v=KdmPHEnPJPs', 'duration_minutes' => 31],
                    ['title' => 'Build Your First Data Story', 'description' => 'Create and communicate useful charts from your findings.', 'video_url' => 'https://www.youtube.com/watch?v=GPVsHOlRBBI', 'duration_minutes' => 28],
                ],
            ],
            [
                'title' => 'Product Design: Research to Prototype',
                'description' => 'Turn user needs into accessible, testable product experiences.',
                'category' => 'Product Design',
                'level' => 'Intermediate',
                'duration_hours' => 14,
                'price' => 19.99,
                'image_url' => 'https://images.unsplash.com/photo-1586717791821-3f44a563fa4c?w=800&q=80',
                'lessons' => [
                    ['title' => 'Interview Users with Confidence', 'description' => 'Prepare neutral questions and run useful discovery interviews.', 'video_url' => 'https://www.youtube.com/watch?v=1nq3v9QjKk4', 'duration_minutes' => 20],
                    ['title' => 'Map the Product Journey', 'description' => 'Turn observations into an actionable journey map.', 'video_url' => 'https://www.youtube.com/watch?v=2h4G7M6nQz0', 'duration_minutes' => 26],
                    ['title' => 'Prototype and Test', 'description' => 'Build a testable flow and learn from usability feedback.', 'video_url' => 'https://www.youtube.com/watch?v=3cS5m8LkWqA', 'duration_minutes' => 34],
                ],
            ],
        ];

        Enrollment::updateOrCreate(
            ['user_id' => (string) $user->_id, 'course_id' => (string) $firstCourse->_id],
            ['enrolled_at' => now()->subDays(8), 'progress_percentage' => 50, 'completed_lessons' => 1, 'status' => 'active']
        );

        foreach ($catalog as $courseData) {
            $lessons = $courseData['lessons'];
            unset($courseData['lessons']);

            $course = Course::updateOrCreate(
                ['title' => $courseData['title']],
                array_merge($courseData, [
                    'instructor_id' => (string) $admin->_id,
                    'is_published' => true,
                ])
            );

            foreach ($lessons as $index => $lessonData) {
                Lesson::updateOrCreate(
                    ['course_id' => (string) $course->_id, 'title' => $lessonData['title']],
                    array_merge($lessonData, [
                        'content' => $lessonData['description'],
                        'order' => $index + 1,
                        'is_published' => true,
                    ])
                );
            }

            Enrollment::updateOrCreate(
                ['user_id' => (string) $user->_id, 'course_id' => (string) $course->_id],
                ['enrolled_at' => now()->subDays(3), 'progress_percentage' => 25, 'completed_lessons' => 1, 'status' => 'active']
            );
        }
    }

    private function seedLeaderboardUsers(): void
    {
        $learners = [
            ['name' => 'Ayesha Khan', 'email' => 'ayesha.demo@nextstep.ai', 'domain' => 'Data Analytics', 'skills' => ['Python', 'Excel', 'SQL'], 'xp' => 860, 'level' => 9, 'streak' => 12, 'badges' => ['Consistent Learner', 'Data Explorer', '12-Day Streak']],
            ['name' => 'Bilal Ahmed', 'email' => 'bilal.demo@nextstep.ai', 'domain' => 'Product Design', 'skills' => ['Figma', 'User Research', 'Prototyping'], 'xp' => 620, 'level' => 7, 'streak' => 8, 'badges' => ['Design Thinker', 'Weekly Learner']],
            ['name' => 'Sara Malik', 'email' => 'sara.demo@nextstep.ai', 'domain' => 'Web Development', 'skills' => ['HTML', 'CSS', 'JavaScript'], 'xp' => 340, 'level' => 4, 'streak' => 4, 'badges' => ['Fast Starter']],
        ];

        foreach ($learners as $learner) {
            $stats = [
                'xp' => $learner['xp'],
                'level' => $learner['level'],
                'streak' => $learner['streak'],
                'badges' => $learner['badges'],
                'last_active' => now(),
            ];
            unset($learner['xp'], $learner['level'], $learner['streak'], $learner['badges']);

            $user = User::updateOrCreate(
                ['email' => $learner['email']],
                array_merge($learner, [
                    'password' => Hash::make('password123'),
                    'role' => 'user',
                ])
            );

            UserStats::updateOrCreate(['user_id' => (string) $user->_id], $stats);
        }
    }
}
