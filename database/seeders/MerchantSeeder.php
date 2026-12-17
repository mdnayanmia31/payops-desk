<?php

namespace Database\Seeders;

use App\Models\Merchant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class MerchantSeeder extends Seeder
{
    public function run(): void
    {
        $merchants = [
            ['Dhaka Mart Commerce', 'dhakamart', 'live', 'growth', 'rakibul', '@rakibul_dmart', null],
            ['Chattogram Port Logistics', 'ctgport', 'live', 'enterprise', 'noman', '@noman_ctgport', null],
            ['Padma Diagnostics Ltd', 'padmadiag', 'live', 'enterprise', 'naimur', '@naimur_padma', null],
            ['Sylhet Tea Direct', 'sylhettea', 'sandbox', 'starter', 'mishba', '@mishba_tea', null],
            ['Deshi Meds Online', 'deshimeds', 'live', 'growth', 'mahmudul', '@mahmudul_dmo', null],
            ['Bengal Cloud Hosting', 'bengalcloud', 'live', 'enterprise', 'farzana', '@farzana_bcloud', 'cus_T8pYQs2bd71A'],
        ];

        foreach ($merchants as [$name, $domain, $environment, $tier, $contact, $telegram, $stripe]) {
            Merchant::create([
                'name' => $name,
                'slug' => Str::slug($name),
                'environment' => $environment,
                'plan_tier' => $tier,
                'stripe_customer_id' => $stripe,
                'webhook_secret' => 'demo-'.$domain.'-key',
                'contact_email' => $contact.'@'.$domain.'.com.bd.example',
                'telegram_handle' => $telegram,
            ]);
        }
    }
}
