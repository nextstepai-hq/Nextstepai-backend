<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\Lesson;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Seeds a catalogue of 50 published, free courses with lesson outlines and
 * illustrated cover images (served by the frontend from /course-covers/).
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
        $catalogue = $this->catalogue();

        foreach ($catalogue as $data) {
            $lessons = $data['lessons'];
            unset($data['lessons']);

            $course = Course::updateOrCreate(
                ['title' => $data['title']],
                $data + [
                    'price' => 0,
                    'image_url' => self::coverUrl($data['title']),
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

        $this->command?->info('Course catalogue seeded: ' . count($catalogue) . ' courses.');
    }

    /** Cover image path; files are generated into frontend/public/course-covers. */
    public static function coverUrl(string $title): string
    {
        return '/course-covers/' . Str::slug($title) . '.svg';
    }

    public function catalogue(): array
    {
        return array_merge($this->coreCourses(), $this->moreCourses());
    }

    private function coreCourses(): array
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

    private function moreCourses(): array
    {
        $c = fn (string $title, string $description, string $category, string $level, int $hours, array $lessons) => [
            'title' => $title, 'description' => $description, 'category' => $category,
            'level' => $level, 'duration_hours' => $hours, 'lessons' => $lessons,
        ];

        return [
            $c('TypeScript for JavaScript Developers', 'Add static types to your JavaScript: interfaces, generics, narrowing and typing real React and Node projects.', 'Web Development', 'Intermediate', 8, [
                ['Why TypeScript', 'How types catch bugs early and set up the compiler.', 30],
                ['Types, interfaces and unions', 'Model data shapes and handle several possible values safely.', 45],
                ['Generics and utility types', 'Write reusable, type-safe functions and components.', 45],
                ['Migrating a JavaScript project', 'Convert an existing project step by step.', 50],
            ]),
            $c('Next.js Full-Stack Web Apps', 'Build fast, SEO-friendly full-stack apps with Next.js routing, server components, data fetching and deployment.', 'Web Development', 'Intermediate', 12, [
                ['The Next.js app router', 'Pages, layouts and nested routes.', 40],
                ['Server and client components', 'Choose where code runs and why it matters.', 45],
                ['Data fetching and caching', 'Load data on the server and keep it fresh.', 50],
                ['Ship a full-stack app', 'API routes, authentication and deployment.', 60],
            ]),
            $c('Vue.js Essentials', 'Create reactive user interfaces with Vue 3: components, the Composition API, routing and state.', 'Web Development', 'Beginner', 9, [
                ['Vue fundamentals', 'Templates, directives and reactive data.', 40],
                ['Components and props', 'Split an interface into reusable pieces.', 40],
                ['The Composition API', 'Organise logic with composables.', 45],
                ['Routing and state with Pinia', 'Build a multi-page Vue application.', 50],
            ]),
            $c('Python Django Web Development', 'Build secure, database-backed web applications with Django models, views, templates and the admin.', 'Backend Development', 'Intermediate', 12, [
                ['Django project structure', 'Apps, settings and the request cycle.', 35],
                ['Models and the ORM', 'Define data and query it without raw SQL.', 50],
                ['Views, templates and forms', 'Render pages and handle user input safely.', 50],
                ['Authentication and deployment', 'Users, permissions and going live.', 50],
            ]),
            $c('Java & Spring Boot Microservices', 'Design and build production-grade microservices with Java, Spring Boot, REST, data access and testing.', 'Backend Development', 'Advanced', 16, [
                ['Spring Boot foundations', 'Dependency injection, configuration and starters.', 45],
                ['REST controllers and validation', 'Expose clean, validated APIs.', 50],
                ['Data access with Spring Data JPA', 'Repositories, transactions and queries.', 55],
                ['Microservice patterns', 'Service communication, resilience and testing.', 60],
            ]),
            $c('Go Programming for Backend Services', 'Write fast, simple backend services in Go: syntax, concurrency, HTTP servers and testing.', 'Backend Development', 'Intermediate', 10, [
                ['Go syntax and tooling', 'Packages, modules and the standard toolchain.', 40],
                ['Structs, interfaces and errors', 'Idiomatic Go design and error handling.', 45],
                ['Concurrency with goroutines', 'Channels, wait groups and safe sharing.', 50],
                ['Build an HTTP service', 'Routing, JSON and tests for a small API.', 55],
            ]),
            $c('Git & GitHub for Teams', 'Collaborate confidently with Git: commits, branching, pull requests, code review and resolving conflicts.', 'Software Engineering', 'Beginner', 5, [
                ['Version control basics', 'Repositories, commits and history.', 30],
                ['Branching and merging', 'Work on features without breaking main.', 35],
                ['Pull requests and reviews', 'Propose changes and give useful feedback.', 35],
                ['Fixing mistakes', 'Undo, revert and resolve merge conflicts.', 40],
            ]),
            $c('Software Testing & QA Automation', 'Plan and automate software testing: test design, unit and end-to-end tests, and bug reporting.', 'Software Engineering', 'Intermediate', 10, [
                ['Testing fundamentals', 'Test levels, types and the testing pyramid.', 35],
                ['Designing test cases', 'Equivalence classes, boundaries and edge cases.', 40],
                ['Automated UI testing', 'Write reliable end-to-end tests.', 50],
                ['Reporting and tracking bugs', 'Clear bug reports and quality metrics.', 35],
            ]),
            $c('Data Structures & Algorithms for Interviews', 'Master the data structures and problem-solving patterns that technical interviews test most.', 'Software Engineering', 'Intermediate', 14, [
                ['Big-O and problem solving', 'Measure efficiency and approach new problems.', 40],
                ['Arrays, hash maps and strings', 'Common patterns like two pointers and sliding windows.', 55],
                ['Trees and graphs', 'Traversals, BFS, DFS and shortest paths.', 60],
                ['Dynamic programming', 'Break problems into overlapping subproblems.', 60],
            ]),
            $c('Statistics for Data Science', 'Understand the statistics behind data work: distributions, sampling, hypothesis tests and regression.', 'Data Analytics', 'Beginner', 9, [
                ['Describing data', 'Averages, spread and visual summaries.', 35],
                ['Probability and distributions', 'Normal, binomial and why they matter.', 45],
                ['Sampling and hypothesis tests', 'Confidence intervals and p-values in practice.', 50],
                ['Correlation and regression', 'Measure relationships and make predictions.', 45],
            ]),
            $c('Tableau Data Visualization', 'Design clear, interactive dashboards in Tableau that help people make decisions.', 'Data Analytics', 'Beginner', 7, [
                ['Connecting and preparing data', 'Data sources, joins and cleaning.', 35],
                ['Choosing the right chart', 'Match visuals to the question being asked.', 40],
                ['Calculations and filters', 'Calculated fields, parameters and interactivity.', 45],
                ['Building a dashboard story', 'Combine views into a clear narrative.', 45],
            ]),
            $c('Big Data with Apache Spark', 'Process large datasets with Apache Spark: DataFrames, Spark SQL, performance tuning and pipelines.', 'Data Analytics', 'Advanced', 12, [
                ['Distributed computing basics', 'Clusters, partitions and lazy evaluation.', 40],
                ['Spark DataFrames and SQL', 'Transform data at scale.', 50],
                ['Performance tuning', 'Caching, shuffles and partitioning strategies.', 50],
                ['Building a data pipeline', 'Ingest, transform and store data end to end.', 55],
            ]),
            $c('Deep Learning with PyTorch', 'Build and train neural networks with PyTorch, from tensors to convolutional and sequence models.', 'AI & Machine Learning', 'Advanced', 16, [
                ['Tensors and autograd', 'The building blocks of PyTorch.', 45],
                ['Training neural networks', 'Loss functions, optimisers and training loops.', 55],
                ['Convolutional networks', 'Image models and transfer learning.', 55],
                ['Sequence models', 'RNNs and an introduction to transformers.', 60],
            ]),
            $c('Natural Language Processing Essentials', 'Teach computers to work with text: tokenisation, embeddings, classification and transformer models.', 'AI & Machine Learning', 'Intermediate', 12, [
                ['Working with text data', 'Cleaning, tokenisation and representation.', 40],
                ['Word embeddings', 'Turn words into meaningful vectors.', 45],
                ['Text classification', 'Sentiment analysis and topic labelling.', 50],
                ['Transformers in practice', 'Fine-tune a pre-trained language model.', 55],
            ]),
            $c('Computer Vision with OpenCV', 'Analyse images and video with OpenCV and deep learning: filtering, detection and recognition.', 'AI & Machine Learning', 'Intermediate', 11, [
                ['Images as data', 'Pixels, colour spaces and basic operations.', 35],
                ['Filtering and edge detection', 'Blur, sharpen and find shapes.', 45],
                ['Object detection', 'Detect faces and objects in images.', 50],
                ['Video processing project', 'Track motion in a live video stream.', 55],
            ]),
            $c('MLOps: Deploying Machine Learning Models', 'Take models from notebook to production: packaging, serving, monitoring and retraining.', 'AI & Machine Learning', 'Advanced', 10, [
                ['The ML lifecycle', 'From experiment to production system.', 35],
                ['Packaging and serving models', 'Expose a model behind an API.', 50],
                ['Experiment tracking and CI', 'Version data, code and models.', 45],
                ['Monitoring in production', 'Detect drift and plan retraining.', 45],
            ]),
            $c('iOS App Development with Swift', 'Build native iPhone apps with Swift and SwiftUI, from first screen to App Store submission.', 'Mobile Development', 'Beginner', 14, [
                ['Swift fundamentals', 'Types, optionals, structs and closures.', 45],
                ['SwiftUI layouts', 'Stacks, lists and reusable views.', 50],
                ['State and navigation', 'Bindings, observable data and navigation.', 50],
                ['Data, networking and release', 'Fetch data and prepare for the App Store.', 55],
            ]),
            $c('React Native Mobile Apps', 'Use your React skills to build iOS and Android apps with React Native and Expo.', 'Mobile Development', 'Intermediate', 12, [
                ['React Native basics', 'Core components and styling.', 40],
                ['Navigation and screens', 'Stack and tab navigation patterns.', 45],
                ['Device features and APIs', 'Camera, storage and remote data.', 50],
                ['Build and publish', 'Testing, builds and store releases.', 45],
            ]),
            $c('Design Systems in Figma', 'Create scalable design systems in Figma: tokens, components, variants and documentation.', 'Design', 'Intermediate', 8, [
                ['What a design system is', 'Principles, tokens and shared language.', 30],
                ['Foundations: colour and type', 'Build accessible colour and type scales.', 45],
                ['Components and variants', 'Auto layout, properties and variants.', 50],
                ['Documenting and handing off', 'Guidelines that developers can follow.', 40],
            ]),
            $c('Motion Design for Interfaces', 'Use animation to make interfaces clearer and more delightful, without hurting usability.', 'Design', 'Intermediate', 6, [
                ['Why motion matters', 'Feedback, continuity and attention.', 30],
                ['Timing and easing', 'Durations and curves that feel natural.', 40],
                ['Micro-interactions', 'Buttons, toggles and loading states.', 40],
                ['Accessible motion', 'Respect reduced-motion preferences.', 30],
            ]),
            $c('Kubernetes for Developers', 'Deploy and run containerised applications on Kubernetes: pods, deployments, services and scaling.', 'DevOps & Cloud', 'Intermediate', 12, [
                ['Kubernetes architecture', 'Clusters, nodes and the control plane.', 40],
                ['Pods and deployments', 'Run and update applications safely.', 50],
                ['Services and configuration', 'Networking, ConfigMaps and Secrets.', 50],
                ['Scaling and troubleshooting', 'Autoscaling, logs and debugging.', 50],
            ]),
            $c('Linux Command Line & Shell Scripting', 'Work confidently in the Linux terminal and automate everyday tasks with shell scripts.', 'DevOps & Cloud', 'Beginner', 7, [
                ['Navigating the file system', 'Paths, files and permissions.', 35],
                ['Processes and packages', 'Manage running programs and software.', 35],
                ['Text processing', 'grep, sed, awk and pipes.', 45],
                ['Writing shell scripts', 'Variables, loops and automation.', 50],
            ]),
            $c('Infrastructure as Code with Terraform', 'Define and manage cloud infrastructure in code with Terraform, safely and repeatably.', 'DevOps & Cloud', 'Intermediate', 9, [
                ['Infrastructure as code', 'Why declarative infrastructure helps teams.', 30],
                ['Terraform basics', 'Providers, resources and state.', 45],
                ['Modules and variables', 'Reusable, configurable infrastructure.', 45],
                ['Team workflows', 'Remote state, plans and reviews.', 45],
            ]),
            $c('Network Security & Firewalls', 'Protect networks with firewalls, segmentation, VPNs and monitoring of suspicious traffic.', 'Cybersecurity', 'Intermediate', 10, [
                ['Network threats', 'Scanning, spoofing and man-in-the-middle attacks.', 40],
                ['Firewalls and segmentation', 'Design rules that limit attack paths.', 45],
                ['VPNs and secure remote access', 'Encrypt traffic between sites and users.', 40],
                ['Monitoring and detection', 'Logs, IDS alerts and investigation.', 45],
            ]),
            $c('Cloud Security Fundamentals', 'Secure cloud workloads: identity, encryption, network controls and compliance basics.', 'Cybersecurity', 'Intermediate', 9, [
                ['Shared responsibility', 'What the provider secures and what you secure.', 30],
                ['Identity and access management', 'Least privilege, roles and MFA.', 45],
                ['Protecting data', 'Encryption at rest and in transit, key management.', 45],
                ['Detecting misconfigurations', 'Audits, alerts and security posture.', 45],
            ]),
            $c('Social Media Marketing Strategy', 'Plan, create and measure social media campaigns that grow an engaged audience.', 'Marketing', 'Beginner', 6, [
                ['Choosing platforms and audiences', 'Match channels to your goals.', 30],
                ['Content planning', 'Pillars, calendars and formats that work.', 40],
                ['Paid social basics', 'Targeting, budgets and creative testing.', 40],
                ['Measuring results', 'Metrics that show real impact.', 35],
            ]),
            $c('Copywriting & Content Writing', 'Write clear, persuasive copy for websites, emails and social media that people actually read.', 'Marketing', 'Beginner', 6, [
                ['Know your reader', 'Research audiences and their problems.', 30],
                ['Headlines and hooks', 'Earn attention in the first line.', 35],
                ['Persuasive structure', 'Benefits, proof and calls to action.', 40],
                ['Editing for clarity', 'Cut, simplify and polish your writing.', 35],
            ]),
            $c('Product Management Essentials', 'Learn how product managers discover problems, prioritise work and ship products users love.', 'Product & Management', 'Beginner', 8, [
                ['The product manager role', 'Responsibilities and key partners.', 30],
                ['Product discovery', 'Find real user problems worth solving.', 45],
                ['Prioritisation and roadmaps', 'Decide what to build next and why.', 45],
                ['Launch and measure', 'Ship, track metrics and iterate.', 40],
            ]),
            $c('Business Analysis & Requirements', 'Gather, document and validate requirements that connect business goals with technical solutions.', 'Product & Management', 'Beginner', 8, [
                ['The business analyst role', 'Stakeholders, goals and scope.', 30],
                ['Eliciting requirements', 'Interviews, workshops and observation.', 45],
                ['Documenting requirements', 'User stories, use cases and process maps.', 45],
                ['Validating solutions', 'Acceptance criteria and sign-off.', 35],
            ]),
            $c('Freelancing & Personal Branding for Tech', 'Win clients and grow a freelance tech career with a strong portfolio, profile and pricing.', 'Career Skills', 'Beginner', 5, [
                ['Building a portfolio that sells', 'Show results, not just screenshots.', 35],
                ['Profiles that get noticed', 'Write a clear headline and service offer.', 30],
                ['Proposals and pricing', 'Scope work and price it with confidence.', 40],
                ['Keeping clients happy', 'Communication, delivery and repeat work.', 35],
            ]),
        ];
    }
}
