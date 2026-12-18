<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\Lesson;
use Illuminate\Database\Seeder;

/**
 * Seeds a catalogue of 20 published, free starter courses with lesson outlines.
 *
 * Idempotent: courses are matched by title and their lessons by (course, order),
 * so running it again updates content instead of creating duplicates.
 * Lessons have no video_url on purpose; admins can attach videos from the CMS.
 *
 *   php artisan db:seed --class=CourseCatalogSeeder
 */
class CourseCatalogSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->catalogue() as $data) {
            $lessons = $data['lessons'];
            unset($data['lessons']);

            $course = Course::updateOrCreate(
                ['title' => $data['title']],
                $data + [
                    'price' => 0,
                    'image_url' => null,
                    'is_published' => true,
                    'is_archived' => false,
                ]
            );

            foreach ($lessons as $index => [$title, $description, $minutes]) {
                Lesson::updateOrCreate(
                    ['course_id' => (string) $course->_id, 'order' => $index + 1],
                    [
                        'title' => $title,
                        'description' => $description,
                        'content' => $description,
                        'duration_minutes' => $minutes,
                        'is_published' => true,
                    ]
                );
            }
        }

        $this->command?->info('Course catalogue seeded: ' . count($this->catalogue()) . ' courses.');
    }

    private function catalogue(): array
    {
        return [
            [
                'title' => 'HTML & CSS Foundations',
                'description' => 'Build accessible, responsive web pages from scratch with semantic HTML, modern CSS layout and mobile-first design.',
                'category' => 'Web Development', 'level' => 'Beginner', 'duration_hours' => 8,
                'lessons' => [
                    ['How the web works', 'Browsers, servers, URLs and what happens when a page loads.', 20],
                    ['Semantic HTML', 'Structure pages with headings, landmarks, lists, links and forms that everyone can use.', 40],
                    ['CSS essentials', 'Selectors, the box model, colour, typography and the cascade.', 45],
                    ['Flexbox and Grid', 'Lay out real page sections with Flexbox and CSS Grid.', 50],
                    ['Responsive design project', 'Turn a design into a responsive landing page and publish it.', 60],
                ],
            ],
            [
                'title' => 'Modern JavaScript Essentials',
                'description' => 'Learn the JavaScript every developer needs: variables, functions, arrays, objects, the DOM and asynchronous code.',
                'category' => 'Web Development', 'level' => 'Beginner', 'duration_hours' => 10,
                'lessons' => [
                    ['Values, variables and types', 'let, const, primitives, objects and how JavaScript compares values.', 35],
                    ['Functions and scope', 'Declarations, arrow functions, closures and parameters.', 40],
                    ['Arrays and objects in practice', 'map, filter, reduce, destructuring and spread.', 45],
                    ['Working with the DOM', 'Select elements, handle events and update the page.', 45],
                    ['Async JavaScript', 'Promises, async/await and fetching data from an API.', 50],
                ],
            ],
            [
                'title' => 'React from Zero to Components',
                'description' => 'Create interactive interfaces with React components, props, state, effects and hooks, then ship a small app.',
                'category' => 'Web Development', 'level' => 'Intermediate', 'duration_hours' => 12,
                'lessons' => [
                    ['Thinking in components', 'Break a UI into reusable components and pass data with props.', 35],
                    ['State and events', 'useState, controlled inputs and lifting state up.', 45],
                    ['Effects and data loading', 'useEffect, loading states and error handling.', 45],
                    ['Routing and forms', 'Multi-page apps with React Router and form validation.', 50],
                    ['Build a task tracker', 'Combine everything into a small, deployable React app.', 60],
                ],
            ],
            [
                'title' => 'Backend APIs with Node.js and Express',
                'description' => 'Design and build REST APIs with Node.js and Express, including routing, validation, authentication and testing.',
                'category' => 'Backend Development', 'level' => 'Intermediate', 'duration_hours' => 12,
                'lessons' => [
                    ['Node.js runtime basics', 'Modules, npm and the event loop.', 30],
                    ['Express routing', 'Routes, middleware and request/response handling.', 45],
                    ['Validation and errors', 'Validate input and return consistent error responses.', 40],
                    ['Authentication with tokens', 'Sign-up, login and protecting routes with JWT.', 50],
                    ['Testing your API', 'Write automated tests for your endpoints.', 45],
                ],
            ],
            [
                'title' => 'PHP & Laravel for Web Apps',
                'description' => 'Build full web applications with Laravel: routing, controllers, Eloquent models, validation and authentication.',
                'category' => 'Backend Development', 'level' => 'Intermediate', 'duration_hours' => 14,
                'lessons' => [
                    ['Modern PHP refresher', 'Types, classes, namespaces and Composer.', 35],
                    ['Laravel routing and controllers', 'Requests, responses and resource controllers.', 45],
                    ['Eloquent and databases', 'Models, migrations and relationships.', 50],
                    ['Validation and authentication', 'Form requests, policies and API tokens.', 45],
                    ['Ship a CRUD app', 'Build and deploy a complete Laravel project.', 60],
                ],
            ],
            [
                'title' => 'SQL for Data Analysis',
                'description' => 'Query real datasets with SQL: filtering, joins, aggregation and window functions to answer business questions.',
                'category' => 'Data Analytics', 'level' => 'Beginner', 'duration_hours' => 8,
                'lessons' => [
                    ['Relational databases', 'Tables, keys and how data is related.', 25],
                    ['SELECT, WHERE and ORDER BY', 'Retrieve and filter exactly the rows you need.', 40],
                    ['Joins', 'Combine tables with inner, left and self joins.', 45],
                    ['GROUP BY and aggregates', 'Summarise data with COUNT, SUM, AVG and HAVING.', 40],
                    ['Window functions', 'Rankings, running totals and period comparisons.', 45],
                ],
            ],
            [
                'title' => 'Python for Data Analysis',
                'description' => 'Clean, analyse and visualise data with Python, pandas and Matplotlib through hands-on notebooks.',
                'category' => 'Data Analytics', 'level' => 'Beginner', 'duration_hours' => 12,
                'lessons' => [
                    ['Python basics for analysts', 'Variables, lists, dictionaries, loops and functions.', 40],
                    ['pandas DataFrames', 'Load, inspect and select data.', 45],
                    ['Cleaning messy data', 'Missing values, types, duplicates and text cleanup.', 45],
                    ['Grouping and merging', 'Aggregate and combine datasets.', 40],
                    ['Visualising insights', 'Charts with Matplotlib and telling a clear story.', 45],
                ],
            ],
            [
                'title' => 'Excel & Power BI Dashboards',
                'description' => 'Turn spreadsheets into interactive dashboards: formulas, pivot tables, Power Query and Power BI visuals.',
                'category' => 'Data Analytics', 'level' => 'Beginner', 'duration_hours' => 9,
                'lessons' => [
                    ['Excel formulas that matter', 'XLOOKUP, IF, SUMIFS and text functions.', 40],
                    ['Pivot tables', 'Summarise thousands of rows in seconds.', 35],
                    ['Power Query', 'Import and clean data repeatably.', 40],
                    ['Power BI data model', 'Relationships and simple DAX measures.', 45],
                    ['Design a KPI dashboard', 'Build and share a clear, interactive report.', 50],
                ],
            ],
            [
                'title' => 'Machine Learning Fundamentals',
                'description' => 'Understand and apply core machine learning: regression, classification, model evaluation and scikit-learn workflows.',
                'category' => 'AI & Machine Learning', 'level' => 'Intermediate', 'duration_hours' => 14,
                'lessons' => [
                    ['What machine learning is', 'Supervised vs unsupervised learning and typical use cases.', 30],
                    ['Preparing data', 'Features, splitting data and scaling.', 45],
                    ['Regression models', 'Linear regression and error metrics.', 45],
                    ['Classification models', 'Logistic regression, trees and accuracy pitfalls.', 50],
                    ['Evaluating and improving', 'Cross-validation, overfitting and tuning.', 50],
                ],
            ],
            [
                'title' => 'Generative AI & Prompt Engineering',
                'description' => 'Use large language models effectively and responsibly: prompting patterns, evaluation and building simple AI features.',
                'category' => 'AI & Machine Learning', 'level' => 'Beginner', 'duration_hours' => 6,
                'lessons' => [
                    ['How LLMs work', 'Tokens, context and why models make mistakes.', 30],
                    ['Prompting patterns', 'Clear instructions, examples and structured output.', 40],
                    ['Checking AI output', 'Evaluate answers and reduce hallucinations.', 35],
                    ['Calling an AI API', 'Send prompts from code and handle responses safely.', 45],
                    ['Responsible AI', 'Privacy, bias and when not to use AI.', 30],
                ],
            ],
            [
                'title' => 'Android Development with Kotlin',
                'description' => 'Build native Android apps with Kotlin and Jetpack Compose, from first screen to a published app.',
                'category' => 'Mobile Development', 'level' => 'Beginner', 'duration_hours' => 14,
                'lessons' => [
                    ['Kotlin basics', 'Variables, functions, classes and null safety.', 40],
                    ['Jetpack Compose UI', 'Build screens with composables and modifiers.', 50],
                    ['State and navigation', 'Manage state and move between screens.', 45],
                    ['Data and networking', 'Store data locally and call web APIs.', 50],
                    ['Publishing your app', 'Testing, signing and releasing to the Play Store.', 40],
                ],
            ],
            [
                'title' => 'Cross-Platform Apps with Flutter',
                'description' => 'Create beautiful iOS and Android apps from one codebase using Flutter and Dart.',
                'category' => 'Mobile Development', 'level' => 'Intermediate', 'duration_hours' => 12,
                'lessons' => [
                    ['Dart for Flutter', 'Syntax, async code and null safety.', 40],
                    ['Widgets and layout', 'Build responsive UIs with widgets.', 45],
                    ['State management', 'setState, providers and app structure.', 45],
                    ['APIs and persistence', 'Fetch remote data and cache it.', 45],
                    ['Polish and release', 'Animations, testing and store builds.', 45],
                ],
            ],
            [
                'title' => 'UI/UX Design Fundamentals',
                'description' => 'Learn user-centred design: research, wireframes, visual hierarchy, prototyping and usability testing in Figma.',
                'category' => 'Design', 'level' => 'Beginner', 'duration_hours' => 9,
                'lessons' => [
                    ['What UX really is', 'User needs, journeys and problem framing.', 30],
                    ['Research and personas', 'Interviews, surveys and turning findings into insight.', 40],
                    ['Wireframes and flows', 'Sketch structure before visuals.', 40],
                    ['Visual design in Figma', 'Typography, colour, spacing and components.', 50],
                    ['Prototype and test', 'Interactive prototypes and usability sessions.', 45],
                ],
            ],
            [
                'title' => 'Graphic Design for Digital Media',
                'description' => 'Design social posts, banners and brand assets using layout, colour and typography principles.',
                'category' => 'Design', 'level' => 'Beginner', 'duration_hours' => 7,
                'lessons' => [
                    ['Design principles', 'Contrast, alignment, repetition and proximity.', 30],
                    ['Colour and typography', 'Choose palettes and fonts that work together.', 40],
                    ['Layouts for social media', 'Templates for posts, stories and banners.', 40],
                    ['Brand consistency', 'Build a simple brand kit.', 35],
                    ['Portfolio piece', 'Create and present a mini campaign.', 45],
                ],
            ],
            [
                'title' => 'DevOps Essentials: Git, Docker & CI/CD',
                'description' => 'Ship software reliably with Git workflows, Docker containers and automated CI/CD pipelines.',
                'category' => 'DevOps & Cloud', 'level' => 'Intermediate', 'duration_hours' => 10,
                'lessons' => [
                    ['Git workflows', 'Branches, pull requests and resolving conflicts.', 40],
                    ['Containers with Docker', 'Images, containers and Dockerfiles.', 45],
                    ['Docker Compose', 'Run multi-service apps locally.', 40],
                    ['Continuous integration', 'Automated tests on every change.', 40],
                    ['Continuous delivery', 'Deploy automatically and roll back safely.', 45],
                ],
            ],
            [
                'title' => 'Cloud Computing with AWS',
                'description' => 'Understand core AWS services and deploy secure, scalable applications to the cloud.',
                'category' => 'DevOps & Cloud', 'level' => 'Beginner', 'duration_hours' => 10,
                'lessons' => [
                    ['Cloud concepts', 'Regions, pricing models and shared responsibility.', 30],
                    ['Compute and storage', 'EC2, S3 and choosing the right service.', 45],
                    ['Networking and security', 'VPCs, security groups and IAM.', 45],
                    ['Managed databases', 'RDS and DynamoDB basics.', 40],
                    ['Deploy a web app', 'Put a full application online.', 50],
                ],
            ],
            [
                'title' => 'Cybersecurity Fundamentals',
                'description' => 'Learn how attacks work and how to defend against them: networks, threats, secure configuration and incident basics.',
                'category' => 'Cybersecurity', 'level' => 'Beginner', 'duration_hours' => 10,
                'lessons' => [
                    ['The security mindset', 'Confidentiality, integrity, availability and risk.', 30],
                    ['Networking for security', 'TCP/IP, ports and common protocols.', 45],
                    ['Common attacks', 'Phishing, malware, injection and password attacks.', 45],
                    ['Defending systems', 'Patching, hardening, MFA and least privilege.', 40],
                    ['Incident response basics', 'Detect, contain and learn from incidents.', 40],
                ],
            ],
            [
                'title' => 'Ethical Hacking & Web Security',
                'description' => 'Find and fix web vulnerabilities legally in lab environments, following the OWASP Top 10.',
                'category' => 'Cybersecurity', 'level' => 'Intermediate', 'duration_hours' => 12,
                'lessons' => [
                    ['Ethics and lab setup', 'Rules of engagement and a safe practice lab.', 30],
                    ['Reconnaissance', 'Mapping an application and its attack surface.', 40],
                    ['Injection and XSS', 'How they work and how to prevent them.', 50],
                    ['Authentication flaws', 'Session issues, broken access control and fixes.', 45],
                    ['Reporting findings', 'Write clear, actionable security reports.', 35],
                ],
            ],
            [
                'title' => 'Digital Marketing & SEO',
                'description' => 'Grow an audience with SEO, content, social media and analytics, then measure what actually works.',
                'category' => 'Marketing', 'level' => 'Beginner', 'duration_hours' => 8,
                'lessons' => [
                    ['Marketing fundamentals', 'Audiences, positioning and the funnel.', 30],
                    ['Search engine optimisation', 'Keywords, on-page SEO and technical basics.', 45],
                    ['Content that converts', 'Plan and write content people want.', 40],
                    ['Social media strategy', 'Channels, calendars and community.', 35],
                    ['Analytics and reporting', 'Track goals and improve campaigns.', 40],
                ],
            ],
            [
                'title' => 'Project Management with Agile & Scrum',
                'description' => 'Plan and deliver projects with Agile and Scrum: user stories, sprints, estimation and stakeholder communication.',
                'category' => 'Product & Management', 'level' => 'Beginner', 'duration_hours' => 7,
                'lessons' => [
                    ['Why Agile', 'Agile values compared with traditional planning.', 25],
                    ['Scrum roles and events', 'Product owner, scrum master, sprints and reviews.', 40],
                    ['User stories and backlog', 'Write and prioritise valuable work.', 40],
                    ['Estimation and planning', 'Story points, velocity and roadmaps.', 35],
                    ['Leading the team', 'Communication, risks and retrospectives.', 35],
                ],
            ],
        ];
    }
}
