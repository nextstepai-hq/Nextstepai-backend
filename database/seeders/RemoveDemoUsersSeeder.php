<?php

namespace Database\Seeders;

use App\Models\Certificate;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\Enrollment;
use App\Models\PersonalAccessToken;
use App\Models\PlatformAnnouncement;
use App\Models\Progress;
use App\Models\QuizAttempt;
use App\Models\Resume;
use App\Models\ResumeAnalysis;
use App\Models\Roadmap;
use App\Models\SkillAssessment;
use App\Models\User;
use App\Models\UserStats;
use Illuminate\Database\Seeder;

/**
 * Deletes the demo accounts created by DemoUsersSeeder and everything they own.
 * Only accounts on the reserved demo domain are touched. Shared data such as
 * courses and quizzes is left in place.
 *
 *   php artisan db:seed --class=RemoveDemoUsersSeeder
 */
class RemoveDemoUsersSeeder extends Seeder
{
    public function run(): void
    {
        $emails = array_column((new DemoUsersSeeder())->people(), 'email');
        $users = User::whereIn('email', $emails)->get();
        $ids = $users->map(fn ($u) => (string) $u->_id)->all();

        if ($ids) {
            $conversationIds = ChatConversation::whereIn('user_id', $ids)->get()->map(fn ($c) => (string) $c->_id)->all();
            ChatMessage::whereIn('conversation_id', $conversationIds)->delete();
            foreach ([ChatConversation::class, Roadmap::class, Progress::class, Certificate::class, UserStats::class, Enrollment::class,
                QuizAttempt::class, Resume::class, ResumeAnalysis::class, SkillAssessment::class] as $model) {
                $model::whereIn('user_id', $ids)->delete();
            }
            PersonalAccessToken::whereIn('tokenable_id', $ids)->delete();
            User::whereIn('_id', $users->map(fn ($u) => $u->_id)->all())->delete();
        }
        PlatformAnnouncement::where('title', DemoUsersSeeder::ANNOUNCEMENT_TITLE)->delete();

        $this->command?->info('Removed demo users: ' . count($ids));
    }
}
