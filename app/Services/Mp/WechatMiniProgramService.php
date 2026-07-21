<?php

declare(strict_types=1);

namespace App\Services\Mp;

use Catch\Exceptions\FailedException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * 微信小程序能力（对齐家和集 AuthorityController::wxlogin）
 * - jscode2session 换 openid
 * - access_token + getuserphonenumber 换手机号
 */
class WechatMiniProgramService
{
    private const ACCESS_TOKEN_CACHE = 'mp_wechat_access_token';

    public function appId(): string
    {
        return (string) (config('mp.wechat.app_id') ?: '');
    }

    public function appSecret(): string
    {
        return (string) (config('mp.wechat.app_secret') ?: '');
    }

    public function isConfigured(): bool
    {
        return $this->appId() !== '' && $this->appSecret() !== '';
    }

    /**
     * wx.login 的 code → openid / session_key / unionid
     */
    public function code2Session(string $jsCode): array
    {
        if (! $this->isConfigured()) {
            return $this->devSession($jsCode);
        }

        $response = Http::get('https://api.weixin.qq.com/sns/jscode2session', [
            'appid' => $this->appId(),
            'secret' => $this->appSecret(),
            'js_code' => $jsCode,
            'grant_type' => 'authorization_code',
        ]);

        $data = $response->json() ?: [];
        if (empty($data['openid'])) {
            Log::warning('wechat code2session failed', $data);
            throw new FailedException((string) ($data['errmsg'] ?? '微信登录失败'));
        }

        return [
            'openid' => (string) $data['openid'],
            'session_key' => (string) ($data['session_key'] ?? ''),
            'unionid' => (string) ($data['unionid'] ?? ''),
        ];
    }

    /**
     * 获取小程序全局 access_token（带缓存）
     */
    public function getAccessToken(): string
    {
        if (! $this->isConfigured()) {
            throw new FailedException('未配置小程序 AppID / AppSecret');
        }

        $cached = Cache::get(self::ACCESS_TOKEN_CACHE);
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $response = Http::get('https://api.weixin.qq.com/cgi-bin/token', [
            'grant_type' => 'client_credential',
            'appid' => $this->appId(),
            'secret' => $this->appSecret(),
        ]);

        $data = $response->json() ?: [];
        $token = (string) ($data['access_token'] ?? '');
        if ($token === '') {
            Log::warning('wechat access_token failed', $data);
            throw new FailedException((string) ($data['errmsg'] ?? '获取 access_token 失败'));
        }

        $expires = max(60, ((int) ($data['expires_in'] ?? 7200)) - 200);
        Cache::put(self::ACCESS_TOKEN_CACHE, $token, $expires);

        return $token;
    }

    /**
     * 手机号快速验证组件 code → 手机号
     * @see https://developers.weixin.qq.com/miniprogram/dev/OpenApiDoc/user-info/phone-number/getPhoneNumber.html
     */
    public function getPhoneNumber(string $phoneCode): string
    {
        if (! $this->isConfigured()) {
            // 本地未配置：用 phoneCode 派生稳定假号码，便于联调 UI
            return '1' . substr(preg_replace('/\D/', '', md5($phoneCode)) . '0000000000', 0, 10);
        }

        $accessToken = $this->getAccessToken();
        $response = Http::post(
            'https://api.weixin.qq.com/wxa/business/getuserphonenumber?access_token=' . $accessToken,
            ['code' => $phoneCode]
        );

        $data = $response->json() ?: [];
        $phone = (string) ($data['phone_info']['phoneNumber'] ?? '');
        if ($phone === '') {
            Log::warning('wechat getPhoneNumber failed', $data);
            throw new FailedException((string) ($data['errmsg'] ?? '手机号获取失败'));
        }

        return $phone;
    }

    protected function devSession(string $jsCode): array
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new FailedException('未配置小程序 AppID / AppSecret');
        }

        return [
            'openid' => 'dev_' . substr(md5($jsCode), 0, 28),
            'session_key' => '',
            'unionid' => '',
        ];
    }
}
