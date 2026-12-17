<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Merchant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use LogicException;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new LogicException('The demo accounts are only available locally and in tests.');
        }

        if (Merchant::where('slug', 'dhaka-mart-commerce')->exists()) {
            return;
        }

        DB::transaction(function () {
            $password = Hash::make('password');
            foreach ([
                ['Md Nayan Mia', 'nayan', UserRole::Lead],
                ['Kazi Neyamul Hasan', 'neyamul', UserRole::Engineer],
            ] as [$name, $username, $role]) {
                User::create([
                    'name' => $name,
                    'email' => $username.'@payopsdesk.local',
                    'email_verified_at' => now(),
                    'password' => $password,
                    'role' => $role,
                ]);
            }

            $this->call([
                MerchantSeeder::class,
                WebhookEventSeeder::class,
                TriageRuleSeeder::class,
                TicketSeeder::class,
            ]);
        });
    }
}
