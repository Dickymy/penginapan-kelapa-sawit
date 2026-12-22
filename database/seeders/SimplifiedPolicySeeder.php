<?php

namespace Database\Seeders;

use App\Models\Faq;
use App\Models\PolicyVersion;
use App\Models\Setting;
use App\Support\PolicyFormatter;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SimplifiedPolicySeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            PolicyVersion::where('policy_key', 'guest_policy')
                ->where('version', '!=', '4.0')
                ->update(['is_current' => false]);

            PolicyVersion::updateOrCreate(
                [
                    'policy_key' => 'guest_policy',
                    'version' => '4.0',
                ],
                [
                    'title' => 'Aturan Menginap',
                    'content' => PolicyFormatter::defaultTemplate(),
                    'is_current' => true,
                    'published_at' => now(),
                ]
            );
        });

        Setting::set('booking', 'check_in_time', '', null, 'time', true);
        Setting::set('booking', 'check_out_time', '13:00', null, 'time', true);

        Faq::where('question', 'Jam berapa waktu check-in dan check-out?')
            ->update([
                'answer' => 'Check-in bebas, bisa datang kapan saja asal kamar sudah siap (kabari kami lewat WhatsApp sebelum tiba). Check-out paling lambat jam 13.00 WITA. Jika perlu pulang lebih sore, tanyakan dulu ke kami.',
            ]);
    }
}
