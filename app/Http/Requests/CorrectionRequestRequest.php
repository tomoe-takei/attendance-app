<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CorrectionRequestRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
        'new_clock_in' => ['required', 'date_format:H:i'],
        'new_clock_out' => ['required', 'date_format:H:i', 'after:new_clock_in'],
        'comment' => ['required', 'max:255'],
        'new_break_in.*' => ['nullable', 'date_format:H:i','after:new_clock_in'],
        'new_break_out.*' => ['nullable', 'date_format:H:i',],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $breakIns = $this->input('new_break_in', []);
            $breakOuts = $this->input('new_break_out', []);

            foreach ($breakIns as $index => $breakIn) {
                $breakOut = $breakOuts[$index] ?? null;

                if ($validator->errors()->has('new_clock_out') ||
                    $validator->errors()->has("new_break_in.$index") ||
                    $validator->errors()->has("new_break_out.$index")) {
                    continue;
                }

                if ($breakIn && $breakIn >= $this->new_clock_out) {
                    $validator->errors()->add(
                    "new_break_in.$index",
                    '休憩時間が不適切な値です'
                    );
                    continue;
                }

                if ($breakOut && $breakOut >= $this->new_clock_out) {
                    $validator->errors()->add(
                    "new_break_out.$index",
                    '休憩時間もしくは退勤時間が不適切な値です'
                    );
                    continue;
                }

                if ($breakIn && $breakOut && $breakOut <= $breakIn) {
                    $validator->errors()->add(
                    "new_break_out.$index",
                    '休憩時間が不適切な値です'
                    );
                }

                if (empty($breakIn) && !empty($breakOut)) {
                   $validator->errors()->add(
                       "new_break_in.$index",
                       '休憩時間が不適切な値です'
                    );
                }

                if (!empty($breakIn) && empty($breakOut)) {
                    $validator->errors()->add(
                        "new_break_out.$index",
                        '休憩時間が不適切な値です'
                    );
                }
            }
        });
    }

    public function messages(): array
    {
        return [
        'comment.required' => '備考を記入してください',
        'new_clock_out.after' => '出勤時間が不適切な値です',
        'new_break_in.*.after' => '休憩時間が不適切な値です',
        ];
    }
}
