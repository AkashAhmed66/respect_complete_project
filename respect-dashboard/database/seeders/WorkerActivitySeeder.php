<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** One grievance ticket (with auto-reply and an admin reply) and unread badges for the demo worker. */
class WorkerActivitySeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $workerId = 4;
        $factoryId = 1;

        $ticketId = DB::table('tickets')->insertGetId([
            'topic' => 'WorkingHours', 'title' => 'Overtime not recorded', 'details' => 'My overtime hours from last week are missing from the attendance sheet.',
            'imageUrl' => 'ticket.jpg', 'factory_id' => $factoryId, 'status' => 'open', 'user_id' => $workerId, 'anonymus' => 0, 'ticket_number' => 'RES-000001',
        ]);

        DB::table('ticket_responses')->insert([
            ['from' => 'admin', 'response' => 'We are in the process of addressing your grievance, thank you.', 'time' => $now->copy()->subHours(2), 'ticket_id' => $ticketId, 'created_at' => $now, 'updated_at' => $now],
            ['from' => 'admin', 'response' => 'HR is checking the attendance records and will update you soon.', 'time' => $now->copy()->subHour(), 'ticket_id' => $ticketId, 'created_at' => $now, 'updated_at' => $now],
        ]);

        foreach ([4, 5] as $userId) {
            DB::table('notification_counts')->insert([
                'user_id' => $userId, 'factory_id' => $factoryId,
                'notice_count' => 2, 'tips_count' => 2, 'quiz_count' => 1, 'survey_count' => 1,
                'ticket_count' => $userId === $workerId ? 1 : 0, 'training_count' => 1, 'more_count' => 0,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }
}
