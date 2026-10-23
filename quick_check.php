<?php
require '/app/vendor/autoload.php';
$app = require '/app/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "users=" . App\Models\User::count() . "\n";
echo "roadmaps=" . App\Models\Roadmap::count() . "\n";
echo "certificates=" . App\Models\Certificate::count() . "\n";
echo "resumes=" . App\Models\Resume::count() . "\n";
echo "courses=" . App\Models\Course::count() . "\n";
echo "quizzes=" . App\Models\Quiz::count() . "\n";
echo "progress=" . App\Models\Progress::count() . "\n";
echo "user_stats=" . App\Models\UserStats::count() . "\n";
echo "MAIL_MAILER=" . config('mail.default') . "\n";
echo "MAIL_HOST=" . config('mail.mailers.smtp.host') . "\n";
echo "MAIL_SCHEME=" . (config('mail.mailers.smtp.scheme') ?? 'null') . "\n";
echo "MAIL_USERNAME=" . config('mail.mailers.smtp.username') . "\n";
