<?php

declare(strict_types=1);

namespace Modules\Wholesale\Models;

use Catch\Base\CatchModel as Model;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Wholesale\Enums\WhitelistStatus;

class MpUser extends Model
{
    protected $table = 'ws_mp_users';

    protected $fillable = [
        'id',
        'openid',
        'unionid',
        'nickname',
        'avatar',
        'contact_name',
        'mobile',
        'shop_name',
        'remark',
        'whitelist_status',
        'reject_reason',
        'applied_at',
        'audited_at',
        'auditor_id',
        'creator_id',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    protected array $fields = [
        'id',
        'openid',
        'nickname',
        'avatar',
        'contact_name',
        'mobile',
        'shop_name',
        'remark',
        'whitelist_status',
        'reject_reason',
        'applied_at',
        'audited_at',
        'created_at',
        'updated_at',
    ];

    protected array $form = [
        'openid',
        'unionid',
        'nickname',
        'avatar',
        'contact_name',
        'mobile',
        'shop_name',
        'remark',
        'whitelist_status',
        'reject_reason',
    ];

    public array $searchable = [
        'nickname' => 'like',
        'contact_name' => 'like',
        'mobile' => 'like',
        'shop_name' => 'like',
        'whitelist_status' => '=',
    ];

    protected $appends = ['whitelist_status_text'];

    public function whitelistStatusText(): Attribute
    {
        return Attribute::make(
            get: fn () => WhitelistStatus::tryFrom((int) $this->whitelist_status)?->name() ?? ''
        );
    }

    public function appliedAt(): Attribute
    {
        return Attribute::make(
            get: function ($value) {
                $ts = (int) $value;

                return $ts > 0 ? date('Y-m-d H:i', $ts) : '';
            }
        );
    }

    public function auditedAt(): Attribute
    {
        return Attribute::make(
            get: function ($value) {
                $ts = (int) $value;

                return $ts > 0 ? date('Y-m-d H:i', $ts) : '';
            }
        );
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class, 'mp_user_id', 'id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'mp_user_id', 'id');
    }
}
