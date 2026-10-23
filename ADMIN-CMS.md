# NextStep AI Admin CMS

The CMS extends the existing Laravel 11 API and MongoDB collections. It uses the current learner models and does not introduce a second application database.

## Admin capabilities

- Dashboard totals and activity summaries for users, courses, lessons, quizzes, roadmaps, progress, and certificates.
- User search, role/status filtering, paginated listing, scoped profile summaries, user CSV export, account activation/suspension, role assignment, and password-reset requests through the existing recovery flow.
- Course and lesson authoring with draft/publication controls. Course deletion archives it; lesson deletion unpublishes it. Archived courses and unpublished content are excluded from learner-facing course APIs.
- Quiz creation and editing with server-side answer-key validation. Quiz submissions are scored on the server and recorded as immutable attempt records for reporting.
- Certificate listing and reasoned revocation. Revocation is honored by verification, download, and reissue checks.
- Career-role and skill catalogs, published roadmap templates, resume-analysis history, quiz-attempt reports, private media, announcements and notification templates, allowlisted platform settings, audit logs, and operational reports.
- Administrative changes are written to durable MongoDB audit records; select actions also use the Laravel application logger.

## Role access

Roles are stored on the existing user document: `super_admin`, `admin`, `content_manager`, `instructor`, `support_agent`, and `user`.

- `super_admin` and `admin` can access all CMS areas. Only a `super_admin` can assign administrator roles or modify an existing administrator's role/status.
- `content_manager` can manage courses/quizzes, career catalogs, roadmap templates, media, and reports.
- `instructor` can manage course/quiz content, review practice submissions, and view reports/quiz attempts.
- `support_agent` can list users, request password resets, review practice submissions, and read certificates. Private profiles, exports, account changes, and role changes are not available.
- Learner accounts cannot access the admin area. Admin permissions are checked in the API middleware; hiding controls in the frontend is not the security boundary.

Create the first administrator only through a secured MongoDB administrative session. The public API does not provide a role-promotion endpoint.

## Routes

All admin routes require a Sanctum-authenticated, active account and the permission for the requested area:

- `GET /api/admin/stats`
- `GET /api/admin/users`, `GET /api/admin/users/{id}`, `GET /api/admin/users/export`
- `PATCH /api/admin/users/{id}/status`, `PATCH /api/admin/users/{id}/role`, `POST /api/admin/users/{id}/password-reset`
- `GET|POST /api/admin/courses`, `GET|PUT|DELETE /api/admin/courses/{id}`
- `POST /api/admin/courses/{courseId}/lessons`, `PUT|DELETE /api/admin/lessons/{id}`
- `GET|POST /api/admin/quizzes`, `PUT /api/admin/quizzes/{id}`, `GET /api/admin/quiz-attempts`
- `GET /api/admin/certificates`, `DELETE /api/admin/certificates/{id}` with a revocation `reason`
- `GET|POST|PUT|DELETE /api/admin/career-roles` and `/api/admin/skills`
- `GET|POST|PUT|DELETE /api/admin/roadmap-templates`
- `GET|POST /api/admin/media`, `GET /api/admin/media/{id}/download`, `DELETE /api/admin/media/{id}`
- `GET|POST|PUT /api/admin/notification-templates`
- `POST /api/admin/announcements`, `GET|PUT /api/admin/settings`
- `GET /api/admin/resume-analyses`, `GET /api/admin/audit-logs`, `GET /api/admin/reports`
- Existing practice review routes remain available under `/api/admin/practice-reviews`.

Authenticated learners can read published announcements from `GET /api/announcements` and published roadmap templates from `GET /api/roadmap-templates`.

## Data and privacy

MongoDB collections include the existing application collections plus career roles, skills, resume analyses, roadmap templates, quiz attempts, media assets, notification templates, platform announcements, platform settings, and admin audit logs. No relational migrations are needed.

Media files are stored on Laravel's private `local` disk and are downloadable only through an authorized admin route. Uploads are restricted to PDF, DOCX, JPG/JPEG, PNG, and WebP files up to 10 MB. Resume-analysis history stores metadata and analysis outputs, not uploaded resume files or raw resume text. Review production log retention and access controls against the deployment's privacy requirements.

Announcements are durable in-app messages, not email or push notifications. Published roadmap templates are listed for learners but are not yet incorporated into personalized AI roadmap generation. Existing email/push delivery and certificate-template editing are outside the current CMS implementation.

## First administrator

1. Register the designated account using the normal registration flow and confirm sign-in works.
2. In a secured MongoDB administrative session, promote that account:

   ```javascript
   db.users.updateOne(
     { email: "admin@example.com" },
     { $set: { role: "super_admin", status: "active" } }
   )
   ```

3. Sign in again so the refreshed user profile contains the administrator role. Never place database credentials in source code or expose this promotion operation through a public endpoint.

Legacy user records without a `status` field are treated as active.

## Setup and deployment

No new environment variable is required. Keep the existing MongoDB, Sanctum, Laravel API, and React configuration. Install backend dependencies (including development dependencies when running tests), run backend tests with `vendor/bin/phpunit`, and build the frontend with `npm run build`. Deploy the backend and frontend together, verify MongoDB connectivity, and create the first administrator through the secured database procedure above.
