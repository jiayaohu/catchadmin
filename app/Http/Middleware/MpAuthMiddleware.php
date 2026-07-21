<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\Mp\AuthService;
use Catch\Enums\Code;
use Catch\Exceptions\FailedException;
use Closure;
use Illuminate\Http\Request;

/**
 * 小程序登录态校验
 */
class MpAuthMiddleware
{
    public function __construct(
        protected readonly AuthService $authService,
    ) {
    }

    public function handle(Request $request, Closure $next)
    {
        $token = $this->bearerToken($request);
        $user = $this->authService->userByToken($token);
        if (! $user) {
            throw new FailedException('请先登录', Code::LOST_LOGIN);
        }

        $request->attributes->set('mp_user', $user);
        $request->attributes->set('mp_user_id', (int) $user->id);

        return $next($request);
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
