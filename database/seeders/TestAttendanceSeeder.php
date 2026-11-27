<?php

namespace Database\Seeders;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class TestAttendanceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $emails = [
            'user1@example.com',
            'user2@example.com',
            'user3@example.com',
        ];

        foreach ($emails as $email) {
            $user = User::where('email', $email)->firstOrFail();

            $date = Carbon::today()->subDays(1);
            $count = 0;

            while ($count < 10) {
                if ($date->isWeekday()) {
                    DB::table('attendance_records')
                    ->updateOrInsert(
                        [
                            'user_id' => $user->id,
                            'date' => $date->toDateString(),
                        ],
                        [
                            'clock_in' => '09:00:00',
                            'clock_out' => '18:00:00',
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]
                    );

                    $attendance = DB::table('attendance_records')
                    ->where('user_id', $user->id)
                    ->where('date', $date->toDateString())
                    ->first();

                    DB::table('breaks')->updateOrInsert(
                        [
                            'attendance_record_id' => $attendance->id,
                            'break_in' => '12:00:00',
                        ],
                        [
                            'break_out' => '13:00:00',
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]
                    );

                    $count++;
                }

                $date->subDay();
            }
        }
    }
}
