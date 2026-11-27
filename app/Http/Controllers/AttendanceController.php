<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Models\AttendanceRecord;
use App\Models\BreakTime;
use App\Models\CorrectionRequest;
use App\Http\Requests\CorrectionRequestRequest;
use Illuminate\Support\Facades\DB;

class AttendanceController extends Controller
{
    //
    public function index()
    {
        $user = auth()->user();
        // 現在の日付を取得
        $now = Carbon::now();

        $formattedDate = Carbon::now()->format('Y年m月d日');

        $formattedTime = Carbon::now()->format('H時i分');

        $attendanceRecord = AttendanceRecord::where('user_id', $user->id)
            ->whereDate('date', $now->toDateString())
            ->first();

        // 3. レコードの有無や値に応じてステータスを判定
        $user->attendance_status = '勤務外';

        if ($attendanceRecord ) {
            if (is_null($attendanceRecord->clock_out)) {
                if ($attendanceRecord->breakTimes()
                ->whereNull('break_out')
                ->exists()) {
                $user->attendance_status = '休憩中';
                } else {
                $user->attendance_status = '出勤中';
                }
            }
            else {
                $user->attendance_status = '退勤済';
            }
        }
        return view('user.attendance-register', compact('user','now','formattedDate','formattedTime','attendanceRecord'));
    }

    public function store(Request $request)
    {
        $user = auth()->user();
        $action = $request->input('action');
        $now = Carbon::now();
        $date = $now->toDateString();
        $time = $now->toTimeString();
        $attendanceRecord = AttendanceRecord::where('user_id', $user->id)
            ->whereDate('date', $now->toDateString())
            ->first();
        
        if ($action === 'clock_in') {
        // 出勤の処理
            if (!$attendanceRecord) {
                AttendanceRecord::create([
                'user_id' => $user->id,
                'date' => $date,
                'clock_in' => $time,
                ]);
            }
        }
        
        if ($action === 'break_in') {
        // 休憩開始の処理
        
            if ($attendanceRecord) {
                // ここに休憩中ではないことを確認するif文を追加
                if (is_null($attendanceRecord->clock_out)){
                    if (!$attendanceRecord->breakTimes()
                    ->whereNull('break_out')
                    ->exists()) {

                    BreakTime::create([
                    'attendance_record_id' => $attendanceRecord->id,
                    'break_in' => $time,
                    ]);
                    }
                }
            }
        }
    

        if ($action === 'break_out') {
        // 休憩終了の処理
            if ($attendanceRecord) {
                if (is_null($attendanceRecord->clock_out)){
                    $breakTime = $attendanceRecord->breakTimes()
                    ->whereNull('break_out')
                    ->first();

                    if ($breakTime) {
                    // 更新処理
                        $breakTime->update([
                        'break_out' => $time,
                        ]);
                    }
                }
            }
        }

        if ($action === 'clock_out') {
            if ($attendanceRecord) {
            // 退勤時刻が未登録の場合だけ保存する
                if (is_null($attendanceRecord->clock_out)) {
                    if (!$attendanceRecord->breakTimes()
                        ->whereNull('break_out')
                        ->exists()) {
                    // 退勤処理
                    $attendanceRecord->update([
                    'clock_out' => $time,
                    ]);
                    }
                }
            }
        }
        return redirect('/attendance');
    }

    public function show(Request $request)
    {
        $requestedDate = $request->query('date');

        if ($requestedDate === null) {
            $date = Carbon::now();
        } else {
            $date =Carbon::parse($requestedDate);
        }

        $previousMonth = $date->copy()->subMonth()->format('Y-m');
        $nextMonth = $date->copy()->addMonth()->format('Y-m');

        $user = auth()->user();

        $attendanceRecords = AttendanceRecord::where('user_id', $user->id)->whereYear('date', $date->year)->whereMonth('date', $date->month)->get();

        $formattedAttendanceRecords = [];

        foreach ($attendanceRecords as $attendanceRecord) {
        $breakTimes = $attendanceRecord->breakTimes;

        $totalBreakMinutes = 0;

        foreach ($breakTimes as $breakTime) {
            if (!is_null($breakTime->break_out)) {
                $breakMinutes = Carbon::parse($breakTime->break_in)
                ->diffInMinutes(Carbon::parse($breakTime->break_out));
              
            $totalBreakMinutes += $breakMinutes ;
            }
        }
        $breakHours = intdiv($totalBreakMinutes, 60);
        $breakMinutesRemainder = $totalBreakMinutes % 60;
        $totalBreakTime = sprintf('%02d:%02d', $breakHours, $breakMinutesRemainder);
            // 1件分の処理

        $totalTime = null;

        if ( !is_null($attendanceRecord->clock_out) ) {
                // ここで勤務時間を計算する
            $totalMinutes = Carbon::parse($attendanceRecord->clock_in)
            ->diffInMinutes(Carbon::parse($attendanceRecord->clock_out));

            $totalTime = $totalMinutes - $totalBreakMinutes;
            $attendanceHours = intdiv($totalTime, 60);
            $attendanceMinutesRemainder = $totalTime % 60;
            $totalTime = sprintf('%02d:%02d', $attendanceHours, $attendanceMinutesRemainder);
        }
        
        $formattedAttendanceRecords[] = [
            'id' => $attendanceRecord->id,
            'date' => $attendanceRecord->date,
            'clock_in' => Carbon::parse($attendanceRecord->clock_in)->format('H:i'),
            'clock_out' => !is_null($attendanceRecord->clock_out)
            ? Carbon::parse($attendanceRecord->clock_out)->format('H:i')
            : '',
            'total_break_time' => $totalBreakTime,
            'total_time' => $totalTime,
        ];
        }
        return view('user.user-attendance-list',compact('date','previousMonth','nextMonth','formattedAttendanceRecords'));
    }

    public function detail($id)
    {
        if (auth()->user()->admin_status) {
            return redirect('/admin/attendance/' . $id);
        }

        $user = auth()->user();
        $attendanceRecord = AttendanceRecord::where('user_id', $user->id)
        ->where('id', $id)
        ->firstOrFail();

        $breakTimes = $attendanceRecord->breakTimes()
        ->orderBy('id')
        ->get();
        
        $formattedBreaks = [];

        foreach ($breakTimes as $breakTime) {
            $formattedBreaks[] = [
            'break_in' => Carbon::parse($breakTime->break_in)->format('H:i'),
            'break_out' =>!is_null($breakTime->break_out)
            ? Carbon::parse($breakTime->break_out)->format('H:i'):'',
            ];
            }

        $application = CorrectionRequest::where('attendance_record_id', $attendanceRecord->id)
        ->where('status', '承認待ち')
        ->first();

        $data = [
        'id' => $attendanceRecord->id,
        'year' => Carbon::parse($attendanceRecord->date)->format('Y'),
        'date' => Carbon::parse($attendanceRecord->date)->format('m/d'),
        'clock_in' => Carbon::parse($attendanceRecord->clock_in)->format('H:i'),
        'clock_out' => !is_null($attendanceRecord->clock_out)
        ? Carbon::parse($attendanceRecord->clock_out)->format('H:i')
        : '',
        'breaks' => $formattedBreaks,
        'comment' => $attendanceRecord->comment,
        'application' => $application,
        ];

        return view('user.user-detail', compact('user', 'data'));
    }

    public function requestCorrection(CorrectionRequestRequest $request, $id)
    {
        $user = auth()->user();

        $attendanceRecord = AttendanceRecord::where('user_id', $user->id)
        ->where('id', $id)
        ->firstOrFail();

        $hasPendingRequest = CorrectionRequest::where('attendance_record_id', $attendanceRecord->id)
        ->where('status', '承認待ち')
        ->exists();

        if ($hasPendingRequest) {
            return redirect('/attendance/' . $id);
        }

        $newClockIn = $request->input('new_clock_in');
        $newClockOut = $request->input('new_clock_out');
        $newComment = $request->input('comment');
        $newBreakIns = $request->input('new_break_in', []);
        $newBreakOuts = $request->input('new_break_out', []);

        $existingBreaks = $attendanceRecord->breakTimes()
        ->orderBy('id')
        ->get();

        DB::transaction(function () use ($attendanceRecord, $newClockIn, $newClockOut, $newComment, $newBreakIns, $newBreakOuts, $existingBreaks) {
            // 修正申請と休憩修正の保存処理
            $correctionRequest = CorrectionRequest::create([
            'attendance_record_id' => $attendanceRecord->id,
            'proposed_clock_in' => $newClockIn,
            'proposed_clock_out' => $newClockOut,
            'proposed_comment' => $newComment,
            'status' => '承認待ち',
            ]);

            foreach ($newBreakIns as $index => $breakIn) {
            // 休憩を1件ずつ処理する
            $breakOut = $newBreakOuts[$index] ?? null;

            if (empty($breakIn) && empty($breakOut)) {
                continue;
            }

            $breakId = $existingBreaks[$index]->id ?? null;

            $correctionRequest->correctionRequestBreaks()->create([
                    'break_id' => $breakId,
                    'proposed_break_in' => $breakIn,
                    'proposed_break_out' => $breakOut,
                    ]);
            }
        });
        return redirect('/attendance/' . $id);
    }

    public function correctionList()
    {
        $user = auth()->user();

        // 管理者の場合
        if ($user->admin_status) {
            $correctionRequests = CorrectionRequest::with('attendanceRecord.user')
                ->whereHas('attendanceRecord.user', function ($query) {
                    $query->where('admin_status', 0);
                })
                ->get();

            $applications = $correctionRequests->map(function ($request) {
                return collect([
                    'id' => $request->id,
                    'approval_status' => $request->status,
                    'user' => $request->attendanceRecord->user,
                    'AttendanceRecord' => $request->attendanceRecord,
                    'comment' => $request->proposed_comment,
                    'application_date' => $request->created_at,
                ]);
            })->map(function ($application) {
                return new \Illuminate\Support\Fluent($application->all());
            });

        return view('admin.admin-application-list', compact('applications'));
    }

        $correctionRequests = CorrectionRequest::whereHas('attendanceRecord', function ($query) use ($user) {
        $query->where('user_id', $user->id);
        })->get();

        $formattedApplications = $correctionRequests->map(function ($request) {
            return [
                'id' => $request->id,
                'attendance_record_id' => $request->attendance_record_id,
                'approval_status' => $request->status,
                'date' => $request->attendanceRecord->date,
                'comment' => $request->proposed_comment,
                'application_date' => $request->created_at->format('Y/m/d'),
            ];
        });

        return view('user.user-application-list', compact('formattedApplications', 'user'));
    }

    public function applicationDetail($id)
    {
        $user = auth()->user();

        $correctionRequest = CorrectionRequest::where('id', $id)
            ->whereHas('attendanceRecord', function ($query) use ($user) {
            $query->where('user_id', $user->id);
            })
            ->firstOrFail();

        return redirect('/attendance/' . $correctionRequest->attendance_record_id);
    }
}

