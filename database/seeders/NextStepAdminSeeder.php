<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class NextStepAdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = 'nextstepai.hq@gmail.com';
        $user = User::where('email', $email)->first();

        if ($user) {
            $user->role = 'admin';
            $user->save();
            $this->command?->info("Promoted {$email} to admin. Existing password was preserved.");

            return;
        }

        $password = getenv('NEXTSTEP_ADMIN_PASSWORD') ?: env('NEXTSTEP_ADMIN_PASSWORD');
        if (!is_string($password) || strlen($password) < 12) {
            throw new RuntimeException('Set NEXTSTEP_ADMIN_PASSWORD to a password of at least 12 characters before creating this account.');
        }

        User::create([
            'name' => 'NextStep Admin',
            'email' => $email,
            'password' => Hash::make($password),
            'role' => 'admin',
            'status' => 'active',
        ]);

        $this->command?->info("Created admin account for {$email}.");
    }
}
