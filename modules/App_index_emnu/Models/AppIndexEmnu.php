<?php

declare(strict_types=1);

namespace Modules\App_index_emnu\Models;

use Catch\Base\CatchModel as Model;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id ID
 * @property string $name 菜单名称
 * @property string $logo logo
 * @property string $desc 简介
 * @property string $link 链接地址
 * @property int $type 类型
 * @property string $platform 平台
 * @property int $status 状态:1=启用,2=禁用
 * @property int $creator_id 创建人ID
 * @property int $created_at 创建时间
 * @property int $updated_at 更新时间
 * @property int $deleted_at 软删除
 */
class AppIndexEmnu extends Model
{
    /** 表名 */
    protected $table = 'app_index_emnu';

    /** 允许填充字段 */
    protected $fillable = [
        'id',
        'name',
        'logo',
        'desc',
        'link',
        'type',
        'platform',
        'status',
        'creator_id',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    /** 列表显示字段 */
    protected array $fields = [
        'id',
        'name',
        'logo',
        'desc',
        'link',
        'type',
        'platform',
        'status',
        'created_at',
        'updated_at',
    ];

    /** 表单填充字段 */
    protected array $form = ['name', 'logo', 'desc', 'link', 'type', 'platform', 'status'];

    /** 追加字段 */
    protected $appends = ['link_text', 'type_text', 'platform_text', 'status_text'];

    /**
     * link 字段转换器
     *
     * @return Attribute
     */
    public function linkText(): Attribute
    {
        $text = [2 => '外链', 1 => '内链'];

        return Attribute::make(get: fn ($value) => $text[$this->link] ?? '');
    }

    /**
     * type 字段转换器
     *
     * @return Attribute
     */
    public function typeText(): Attribute
    {
        $text = [2 => '禁用', 1 => '启用'];

        return Attribute::make(get: fn ($value) => $text[$this->type] ?? '');
    }

    /**
     * platform 字段转换器
     *
     * @return Attribute
     */
    public function platformText(): Attribute
    {
        $text = ['wxmini' => '微信小程序', 'ios' => 'IOS', 'h5' => 'H5', 'android' => '安卓'];

        return Attribute::make(get: fn ($value) => $text[$this->platform] ?? '');
    }

    /**
     * status 字段转换器
     *
     * @return Attribute
     */
    public function statusText(): Attribute
    {
        $text = [2 => '禁用', 1 => '启用'];

        return Attribute::make(get: fn ($value) => $text[$this->status] ?? '');
    }

    /**
     * logo 图片转换
     *
     * @return Attribute
     */
    public function logo(): Attribute
    {
        return Attribute::make(
        get: fn ($value) => $value ? url($value) : '',
        set: fn ($value) => remove_app_url($value)
        );
    }
}
