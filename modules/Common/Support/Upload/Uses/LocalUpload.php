<?php

namespace Modules\Common\Support\Upload\Uses;

use Illuminate\Support\Facades\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * local upload
 */
class LocalUpload extends Upload
{
    /**
     * upload
     */
    public function upload(): array
    {
        $info = $this->addUrl($this->getUploadPath());
        $info['driver'] = 'local';

        return $info;
    }

    /**
     * app url
     */
    protected function addUrl(array $path): mixed
    {
        // $path['path'] 已经是相对路径，如：2026-02-05/attachments/xxx.png
        // 需要转换为 /uploads/2026-02-05/attachments/xxx.png
        $relativePath = '/uploads/' . $path['path'];
        
        // 生成完整URL
        $fullUrl = url($relativePath);
        
        // 将 path 设置为完整 URL，这样前端可以直接使用 path 字段显示图片
        // 注意：保存到数据库时会通过模型的 set 方法（remove_app_url）自动转换为相对路径
        $path['path'] = $fullUrl;
        // 同时保留 url 字段，保持兼容性
        $path['url'] = $fullUrl;

        return $path;
    }

    /**
     * 是否是私有
     *
     * @return bool
     */
    protected function isPrivate(): bool
    {
        return config('filesystems.disks.' . $this->getDisk() . '.visibility') == 'private';
    }

    /**
     * local upload
     */
    protected function localUpload(): string
    {
        $this->checkSize();

        $filename = date('Y-m-d') . '/' . $this->getPath() . '/' . $this->generateName($this->getUploadedFileExt());

        Storage::disk($this->getDisk())->put($filename, $this->file->getContent());

        return $filename;
    }

    protected function getDisk(): mixed
    {
        return Request::get('disk', 'uploads');
    }

    protected function getPath(): mixed
    {
        return Request::get('path', 'attachments');
    }
}
