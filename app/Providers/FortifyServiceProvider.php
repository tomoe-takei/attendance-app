<?php

namespace App\Providers;

use App\Http\Requests\LoginRequest;
use Laravel\Fortify\Http\Requests\LoginRequest as FortifyLoginRequest;
use Laravel\Fortify\Contracts\LogoutResponse;
use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Actions\Fortify\UpdateUserProfileInformation;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Actions\RedirectIfTwoFactorAuthenticatable;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
        $this->app->instance(LogoutResponse::class, new class implements LogoutResponse {
        public function toResponse($request)
        {
            // ログアウト後のリダイレクト先を指定
            return redirect('/login');
        }
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        

        Fortify::registerView(function () { // ユーザー登録画面の表示処理
                    return view('user.register');
           });

           
        // ★ Fortifyが内部で使うログインリクエストを、あなたが作ったリクエストクラスに差し替える
        $this->app->bind(FortifyLoginRequest::class, LoginRequest::class);

        // ログイン画面のビュー指定
        Fortify::loginView(function () {
            return view('user.user-login');
        });

        $this->app->singleton(
            \Laravel\Fortify\Contracts\LoginResponse::class,
            function () {
                return new class implements \Laravel\Fortify\Contracts\LoginResponse {
                    public function toResponse($request)
                    {
                        if ($request->user()->admin_status) {
                            return redirect('/admin/attendance/list');
                        }

                        return redirect('/attendance');
                    }
                };
            }
        );
        
        // 認証処理（メールとパスワードの一致確認はFortifyの仕組みで行う）
        Fortify::authenticateUsing(function (Request $request) {
            $isAdminLogin = $request->is('admin/login');

            $user = \App\Models\User::where('email', $request->email)->first();

            if (!$user || !\Illuminate\Support\Facades\Hash::check($request->password, $user->password)) {
                return null;
            }

            if ($isAdminLogin && !$user->admin_status) {
                return null;
            }

            if (!$isAdminLogin && $user->admin_status) {
                return null;
            }
            
            return $user;
            });
        

        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::updateUserProfileInformationUsing(UpdateUserProfileInformation::class);
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::redirectUserForTwoFactorAuthenticationUsing(RedirectIfTwoFactorAuthenticatable::class);

        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(Str::lower($request->input(Fortify::username())).'|'.$request->ip());

            return Limit::perMinute(5)->by($throttleKey);
        });

        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });
    }
}
