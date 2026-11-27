<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\AttendanceRecord;
use App\Models\CorrectionRequest;
use Illuminate\Support\Fluent;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class AttendanceController extends Controller
{
    public function index(Request $request)
    {
        $date = Carbon::parse($request->query('date', today()->toDateString()));

        $previousDay = $date->copy()->subDay()->toDateString();
        $nextDay = $date->copy()->addDay()->toDateString();

        $users = User::where('admin_status', 0)->get();

        $attendanceRecords = AttendanceRecord::with('breakTimes')
            ->whereDate('date', $date->toDateString())
            ->get();

        foreach ($attendanceRecords as $attendance) {
            $totalBreakMinutes = 0;

            foreach ($attendance->breakTimes as $break) {
                if ($break->break_in && $break->break_out) {
                    $totalBreakMinutes += Carbon::parse($break->break_in)
                        ->diffInMinutes(Carbon::parse($break->break_out));
                }
            }

            $attendance->total_break_time = sprintf(
                '%02d:%02d',
                intdiv($totalBreakMinutes, 60),
                $totalBreakMinutes % 60
            );

            $attendance->total_time = null;

            if ($attendance->clock_in && $attendance->clock_out) {
                $workMinutes = Carbon::parse($attendance->clock_in)
                    ->diffInMinutes(Carbon::parse($attendance->clock_out))
                    - $totalBreakMinutes;

                $workMinutes = max(0, $workMinutes);

                $attendance->total_time = sprintf(
                    '%02d:%02d',
                    intdiv($workMinutes, 60),
                    $workMinutes % 60
                );
            }
        }

        return view('admin.admin-attendance-list', compact(
            'date',
            'previousDay',
            'nextDay',
            'users',
            'attendanceRecords'
        ));
    }

    public function detail($id)
    {
        $attendance = AttendanceRecord::with(['user', 'breakTimes'])
            ->findOrFail($id);

        $user = $attendance->user;

        $attendanceRecord = [
            'id' => $attendance->id,
            'year' => Carbon::parse($attendance->date)->format('Y年'),
            'date' => Carbon::parse($attendance->date)->format('n月j日'),
            'clock_in' => $attendance->clock_in
                ? Carbon::parse($attendance->clock_in)->format('H:i')
                : '',
            'clock_out' => $attendance->clock_out
                ? Carbon::parse($attendance->clock_out)->format('H:i')
                : '',
            'comment' => $attendance->comment ?? '',
            'breaks' => $attendance->breakTimes->map(function ($break) {
                return [
                    'break_in' => $break->break_in
                        ? Carbon::parse($break->break_in)->format('H:i')
                        : '',
                    'break_out' => $break->break_out
                        ? Carbon::parse($break->break_out)->format('H:i')
                        : '',
                ];
            })->toArray(),
        ];

        return view('admin.admin-detail', compact('user', 'attendanceRecord'));
    }

    public function update(Request $request, $id)
    {
        $attendance = AttendanceRecord::with('breakTimes')->findOrFail($id);

        // ① 入力内容をチェック
        $validator = Validator::make($request->all(), [
            'new_clock_in' => ['required', 'date_format:H:i'],
            'new_clock_out' => ['required', 'date_format:H:i', 'after:new_clock_in'],
            'comment' => ['required', 'max:255'],
            'new_break_in' => ['nullable', 'array'],
            'new_break_out' => ['nullable', 'array'],
            'new_break_in.*' => ['nullable', 'date_format:H:i'],
            'new_break_out.*' => ['nullable', 'date_format:H:i'],
        ], [
            'new_clock_in.required' => '出勤時間を入力してください',
            'new_clock_out.required' => '退勤時間を入力してください',
            'new_clock_out.after' => '出勤時間もしくは退勤時間が不適切な値です',
            'comment.required' => '備考を記入してください',
            'comment.max' => '備考は255文字以内で入力してください',
            'new_break_in.*.date_format' => '休憩時間が不適切な値です',
            'new_break_out.*.date_format' => '休憩時間が不適切な値です',
        ]);

        $validator->validate();

        $breakIns = $request->input('new_break_in', []);
        $breakOuts = $request->input('new_break_out', []);

        $breakIndexes = array_unique(array_merge(
            array_keys($breakIns),
            array_keys($breakOuts)
        ));

        // ② 休憩時間の整合性をチェック
        foreach ($breakIndexes as $index) {
            $breakIn = $breakIns[$index] ?? null;
            $breakOut = $breakOuts[$index] ?? null;

            // 両方空欄なら、休憩記録なし
            if (!$breakIn && !$breakOut) {
                continue;
            }

            if (!$breakIn || !$breakOut) {
                throw ValidationException::withMessages([
                    "new_break_in.$index" => '休憩開始時間と終了時間を入力してください',
                ]);
            }

            // 休憩開始が出勤前、または休憩終了以降の場合
            if (
                $breakIn < $request->new_clock_in ||
                $breakIn >= $breakOut
            ) {
                throw ValidationException::withMessages([
                    "new_break_in.$index" => '休憩時間が不適切な値です',
                ]);
            }

            // 休憩開始が退勤より後の場合
            if ($breakIn > $request->new_clock_out) {
                throw ValidationException::withMessages([
                "new_break_in.$index" => '休憩時間が不適切な値です',
                ]);
            }

            // 休憩終了が退勤より後の場合
            if ($breakOut > $request->new_clock_out) {
                throw ValidationException::withMessages([
                        "new_break_out.$index" =>
                        '休憩時間もしくは退勤時間が不適切な値です',
                ]);
            }
        }

        // ③ 勤怠と休憩をまとめて保存
        DB::transaction(function () use (
            $attendance,
            $request,
            $breakIns,
            $breakOuts,
            $breakIndexes
        ) {
            $attendance->update([
                'clock_in' => $request->new_clock_in,
                'clock_out' => $request->new_clock_out,
                'comment' => $request->comment,
            ]);

            $existingBreaks = $attendance->breakTimes()
                ->orderBy('id')
                ->get();

            foreach ($breakIndexes as $index) {
                $breakIn = $breakIns[$index] ?? null;
                $breakOut = $breakOuts[$index] ?? null;

                $existingBreak = $existingBreaks->get($index);

                // 空欄になった既存の休憩は削除
                if (!$breakIn && !$breakOut) {
                    if ($existingBreak) {
                        $existingBreak->delete();
                    }
                    continue;
                }

                if ($existingBreak) {
                     // 既存の休憩を更新
                    $existingBreak->update([
                        'break_in' => $breakIn,
                        'break_out' => $breakOut,
                    ]);
                } else {
                    // 新しい休憩を追加
                    $attendance->breakTimes()->create([
                        'break_in' => $breakIn,
                        'break_out' => $breakOut,
                    ]);
                }
            }
        });

        return redirect('/admin/attendance/' . $attendance->id);
    }

    public function staffList()
    {
        $users = User::where('admin_status', 0)->get();

        return view('admin.staff-list', compact('users'));
    }

    public function staffAttendance(Request $request, $id)
    {
        // ① 選択した一般ユーザーを取得
        $user = User::where('admin_status', 0)->findOrFail($id);

        // ② 表示する月を取得
        $date = Carbon::parse(
            $request->query('date', today()->toDateString())
        )->startOfMonth();

        $previousMonth = $date->copy()->subMonth()->format('Y-m');
        $nextMonth = $date->copy()->addMonth()->format('Y-m');

        // ③ 選択したスタッフの1か月分の勤怠を取得
        $attendanceRecords = AttendanceRecord::with('breakTimes')
            ->where('user_id', $user->id)
            ->whereBetween('date', [
                $date->copy()->startOfMonth()->toDateString(),
                $date->copy()->endOfMonth()->toDateString(),
            ])
            ->orderBy('date')
            ->get()
            ->keyBy(function ($attendance) {
                return Carbon::parse($attendance->date)->toDateString();
            });

        // ④ Bladeに表示する形式に整える
        $formattedAttendanceRecords = [];

        for ($day = 1; $day <= $date->daysInMonth; $day++) {

            $currentDate = $date->copy()->day($day);

            $attendance = $attendanceRecords->get(
                $currentDate->toDateString()
            );

            // 勤怠記録がない場合
            if (!$attendance) {
                $formattedAttendanceRecords[] = [
                    'id' => null,
                    'date' => $currentDate->format('m/d'),
                    'clock_in' => '',
                    'clock_out' => '',
                    'total_break_time' => '',
                    'total_time' => '',
                ];

                continue;
            }

            $totalBreakMinutes = 0;

            foreach ($attendance->breakTimes as $break) {
                if ($break->break_in && $break->break_out) {
                    $totalBreakMinutes += Carbon::parse($break->break_in)
                        ->diffInMinutes(Carbon::parse($break->break_out));
                }
            }

            $totalTime = '';

            if ($attendance->clock_in && $attendance->clock_out) {
                $workMinutes = Carbon::parse($attendance->clock_in)
                    ->diffInMinutes(Carbon::parse($attendance->clock_out));

                $workMinutes = max(0, $workMinutes - $totalBreakMinutes);

                $totalTime = sprintf(
                    '%02d:%02d',
                    intdiv($workMinutes, 60),
                    $workMinutes % 60
                );
            }

            $formattedAttendanceRecords[] = [
                'id' => $attendance->id,
                'date' => Carbon::parse($attendance->date)->format('m/d'),
                'clock_in' => $attendance->clock_in
                    ? Carbon::parse  ($attendance->clock_in)->format('H:i')
                    : '',
                'clock_out' => $attendance->clock_out
                    ? Carbon::parse($attendance->clock_out)->format('H:i')
                    : '',
                'total_break_time' => sprintf(
                    '%02d:%02d',
                    intdiv($totalBreakMinutes, 60),
                    $totalBreakMinutes % 60
                ),
                'total_time' => $totalTime,
            ];
        }

        // ⑤ Bladeにデータを渡す
        return view('admin.staff-attendance-list', compact(
            'user',
            'date',
            'previousMonth',
            'nextMonth',
            'formattedAttendanceRecords'
        ));
    }

    public function correctionDetail($id)
    {
        $correctionRequest = CorrectionRequest::with([
            'attendanceRecord.user',
            'correctionRequestBreaks',
        ])->findOrFail($id);

        $user = $correctionRequest->attendanceRecord->user;

        $proposalBreaks = $correctionRequest->correctionRequestBreaks->map(function ($break) {
            return new Fluent([
                'break_in' => $break->proposed_break_in,
                'break_out' => $break->proposed_break_out,
            ]);
        });

        $application = new Fluent([
            'id' => $correctionRequest->id,
            'new_date' => Carbon::parse($correctionRequest->attendanceRecord->date),
            'new_clock_in' => $correctionRequest->proposed_clock_in
                ? Carbon::parse($correctionRequest->proposed_clock_in)->format('H:i') : '',
            'new_clock_out' => $correctionRequest->proposed_clock_out
                ? Carbon::parse($correctionRequest->proposed_clock_out)->format('H:i') : '',
            'proposalBreaks' => $proposalBreaks,
            'comment' => $correctionRequest->proposed_comment,
            'approval_status' => $correctionRequest->status,
        ]);

        return view('admin.admin-application-detail', compact('user', 'application'));
    }

    public function approve($id)
    {
            DB::transaction(function () use ($id) {
            $correctionRequest = CorrectionRequest::with([
                'attendanceRecord',
                'correctionRequestBreaks',
            ])->lockForUpdate()->findOrFail($id);

            if ($correctionRequest->status !== '承認待ち') {
                return;
            }

            $attendance = $correctionRequest->attendanceRecord;

            $attendance->update([
                'clock_in' => $correctionRequest->proposed_clock_in,
                'clock_out' => $correctionRequest->proposed_clock_out,
                'comment' => $correctionRequest->proposed_comment,
            ]);

            foreach ($correctionRequest->correctionRequestBreaks as $break) {
                if ($break->break_id !== null) {
                    $existingBreak = $attendance->breakTimes()
                        ->findOrFail($break->break_id);

                    $existingBreak->update([
                        'break_in' => $break->proposed_break_in,
                        'break_out' => $break->proposed_break_out,
                    ]);
                } else {
                    $attendance->breakTimes()->create([
                        'break_in' => $break->proposed_break_in,
                        'break_out' => $break->proposed_break_out,
                    ]);
                }
            }

            $correctionRequest->update([
                'status' => '承認済み',
            ]);
        });

        return redirect('/stamp_correction_request/approve/' . $id);
    }
}