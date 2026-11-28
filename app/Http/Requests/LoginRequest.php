<?php

namespace App\Http\Requests;

//use Illuminate\Foundation\Http\FormRequest;
use Laravel\Fortify\Http\Requests\LoginRequest as FortifyLoginRequest;

class LoginRequest extends FortifyLoginRequest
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
        'email' => 'required|email',
        'password' => 'required|min:8'
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' =>'メールアドレスを入力してください',
            'password.required' =>'パスワードを入力してください',
            'password.min' => 'パスワードは、8文字以上で入力してください'
            ];
    }
}
