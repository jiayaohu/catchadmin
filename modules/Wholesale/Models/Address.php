<?php

declare(strict_types=1);

namespace Modules\Wholesale\Models;

use Catch\Base\CatchModel as Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Address extends Model
{
    protected $table = 'ws_addresses';

    protected $fillable = [
        'id',
        'mp_user_id',
        'receiver',
        'mobile',
        'province',
        'city',
        'district',
        'detail',
        'is_default',
        'creator_id',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    protected array $fields = [
        'id',
        'mp_user_id',
        'receiver',
        'mobile',
        'province',
        'city',
        'district',
        'detail',
        'is_default',
        'created_at',
        'updated_at',
    ];

    protected array $form = [
        'mp_user_id',
        'receiver',
        'mobile',
        'province',
        'city',
        'district',
        'detail',
        'is_default',
    ];

    public array $searchable = [
        'mp_user_id' => '=',
        'receiver' => 'like',
        'mobile' => 'like',
    ];

    public function mpUser(): BelongsTo
    {
        return $this->belongsTo(MpUser::class, 'mp_user_id', 'id');
    }
}
