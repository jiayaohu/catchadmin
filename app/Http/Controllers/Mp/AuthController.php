<?php

declare(strict_types=1);

namespace App\Http\Controllers\Mp;

use App\Http\Controllers\Controller;
use App\Services\Mp\AuthService;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(
        protected readonly AuthService $authService,
    ) {
    }

    /**
     * 微信小程序登录（对齐家和集 /api/wxlogin）
     *
     * POST /api/mp/login 或 /api/mp/wxlogin
     * body:
     * - code: wx.login 返回的 code
     * - js_code: getPhoneNumber 返回的手机号 code
     * - nickname / avatar: 可选
     */
    public function login(Request $request): array
    {
        return $this->authService->wxLogin(
            (string) $request->input('code', ''),
            (string) $request->input('js_code', ''),
            [
                'nickname' => (string) $request->input('nickname', ''),
                'avatar' => (string) $request->input('avatar', ''),
            ]
        );
    }

    /**
     * 当前用户
     */
    public function profile(Request $request): array
    {
        /** @var \Modules\Wholesale\Models\MpUser $user */
        $user = $request->attributes->get('mp_user');

        return $this->authService->formatUser($user);
    }

    /**
     * 退出登录
     */
    public function logout(Request $request): array
    {
        $this->authService->logout($this->bearerToken($request));

        return [];
    }

    protected function bearerToken(Request $request): string
    {
        $header = (string) $request->header('Authorization', '');
        if (str_starts_with($header, 'Bearer ')) {
            return trim(substr($header, 7));
        }

        return (string) $request->input('token', '');
    }
}
