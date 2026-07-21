<?php

declare(strict_types=1);

namespace App\Services\Mp;

use Catch\Exceptions\FailedException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Modules\Wholesale\Enums\WhitelistStatus;
use Modules\Wholesale\Models\MpUser;

/**
 * 小程序登录（对齐家和集 wxlogin）
 *
 * 入参约定：
 * - code：wx.login 返回的登录 code
 * - js_code：getPhoneNumber 返回的手机号动态令牌 code
 */
class AuthService
{
    private const TOKEN_PREFIX = 'mp_token:';
    private const TOKEN_TTL = 86400 * 30;

    public function __construct(
        protected readonly WechatMiniProgramService $wechat,
    ) {
    }

    /**
     * 微信小程序登录：手机号授权 + wx.login
     */
    public function wxLogin(string $loginCode, string $phoneCode, array $profile = []): array
    {
        $loginCode = trim($loginCode);
        $phoneCode = trim($phoneCode);

        if ($loginCode === '') {
            throw new FailedException('code不能为空');
        }
        if ($phoneCode === '') {
            throw new FailedException('js_code不能为空');
        }

        // 1) 手机号
        $phone = $this->wechat->getPhoneNumber($phoneCode);

        // 2) openid
        $wechatInfo = $this->wechat->code2Session($loginCode);
        $openid = (string) ($wechatInfo['openid'] ?? '');
        if ($openid === '') {
            throw new FailedException('微信登录失败：未获取到 openid');
        }

        $now = time();
        $isNew = false;

        /** @var MpUser|null $user */
        $user = MpUser::query()->where('openid', $openid)->first();
        if (! $user && $phone !== '') {
            // 同手机号已存在则绑定 openid
            $user = MpUser::query()->where('mobile', $phone)->first();
        }

        if (! $user) {
            $isNew = true;
            $user = new MpUser();
            $user->openid = $openid;
            $user->unionid = (string) ($wechatInfo['unionid'] ?? '');
            $user->mobile = $phone;
            $user->nickname = (string) ($profile['nickname'] ?: '微信用户');
            $user->avatar = (string) ($profile['avatar'] ?? '');
            $user->whitelist_status = WhitelistStatus::Pending->value();
            $user->creator_id = 0;
            $user->created_at = $now;
            $user->deleted_at = 0;
            $user->applied_at = 0;
            $user->audited_at = 0;
            $user->auditor_id = 0;
            $user->contact_name = '';
            $user->shop_name = '';
            $user->remark = '';
            $user->reject_reason = '';
        }

        if (($user->openid ?? '') === '') {
            $user->openid = $openid;
        }
        if (($user->unionid ?? '') === '' && ! empty($wechatInfo['unionid'])) {
            $user->unionid = (string) $wechatInfo['unionid'];
        }
        if ($phone !== '') {
            $user->mobile = $phone;
        }
        if (! empty($profile['nickname'])) {
            $user->nickname = (string) $profile['nickname'];
        }
        if (! empty($profile['avatar'])) {
            $user->avatar = (string) $profile['avatar'];
        }

        $user->updated_at = $now;
        $user->save();

        $token = $this->issueToken((int) $user->id);
        $userinfo = $this->formatUser($user->fresh());

        // 返回结构对齐家和集，方便前端统一处理
        return [
            'uid' => (int) $user->id,
            'access_token' => $token,
            'token' => $token,
            'token_type' => 'bearer',
            'userinfo' => $userinfo,
            'user' => $userinfo,
            'new_user_id' => $isNew ? (int) $user->id : 0,
        ];
    }

    public function userByToken(?string $token): ?MpUser
    {
        $token = trim((string) $token);
        if ($token === '') {
            return null;
        }

        $userId = (int) Cache::get(self::TOKEN_PREFIX . $token, 0);
        if ($userId <= 0) {
            return null;
        }

        return MpUser::query()->find($userId);
    }

    public function logout(?string $token): void
    {
        $token = trim((string) $token);
        if ($token !== '') {
            Cache::forget(self::TOKEN_PREFIX . $token);
        }
    }

    public function formatUser(?MpUser $user): array
    {
        if (! $user) {
            return [];
        }

        return [
            'id' => (int) $user->id,
            'uid' => (int) $user->id,
            'nickname' => (string) ($user->nickname ?: '微信用户'),
            'avatar' => (string) ($user->avatar ?? ''),
            'phone' => (string) ($user->mobile ?? ''),
            'mobile' => (string) ($user->mobile ?? ''),
            'contact_name' => (string) ($user->contact_name ?? ''),
            'shop_name' => (string) ($user->shop_name ?? ''),
            'whitelist_status' => (int) ($user->whitelist_status ?? 0),
            'whitelist_status_text' => (string) ($user->whitelist_status_text ?? ''),
            'reject_reason' => (string) ($user->reject_reason ?? ''),
        ];
    }

    protected function issueToken(int $userId): string
    {
        $token = Str::random(48);
        Cache::put(self::TOKEN_PREFIX . $token, $userId, self::TOKEN_TTL);

        return $token;
    }
}
