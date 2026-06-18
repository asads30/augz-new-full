<?php

namespace Database\Seeders;

use App\Models\Complaint;
use Illuminate\Database\Seeder;

class ComplaintSeeder extends Seeder
{
    public function run(): void
    {
        $statuses = Complaint::$statuses;

        for ($i = 1; $i <= 25; $i++) {
            $anonymous = $i % 4 === 0;

            Complaint::create([
                'track_code'      => Complaint::generateTrackCode(),
                'organization'    => "Тест Организация {$i}",
                'tender_number'   => 'T-' . str_pad((string) $i, 5, '0', STR_PAD_LEFT),
                'violation_date'  => now()->subDays(25 - $i),
                'description'     => "Тестовая жалоба №{$i} для проверки пагинации в админ-панели.",
                'anonymous'       => $anonymous,
                'name'            => $anonymous ? null : "Тестовый Заявитель {$i}",
                'sender_org'      => $anonymous ? null : "ООО Заявитель {$i}",
                'phone'           => $anonymous ? null : '+998901234567',
                'email'           => $anonymous ? null : "test{$i}@example.com",
                'status'          => $statuses[$i % count($statuses)],
                'created_at'      => now()->subDays(25 - $i),
            ]);
        }
    }
}
