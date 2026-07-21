<?php

declare(strict_types=1);

namespace Modules\Wholesale\Http\Controllers;

use Catch\Base\CatchController as Controller;
use Catch\Exceptions\FailedException;
use Illuminate\Http\Request;
use Modules\Wholesale\Enums\WhitelistStatus;
use Modules\Wholesale\Models\MpUser;

class MpUserController extends Controller
{
    public function __construct(
        protected readonly MpUser $model,
    ) {
    }

    public function index(): mixed
    {
        return $this->model->setBeforeGetList(function ($query) {
            return $query->withCount('addresses');
        })->getList();
    }

    public function show(mixed $id): mixed
    {
        return $this->model->newQuery()->with(['addresses'])->findOrFail($id);
    }

    public function approve(mixed $id): mixed
    {
        return $this->setWhitelist($id, true);
    }

    public function reject(mixed $id, Request $request): mixed
    {
        /** @var MpUser|null $user */
        $user = $this->model->newQuery()->find($id);
        if (! $user) {
            throw new FailedException('客户不存在');
        }

        $reason = (string) $request->input('reject_reason', '');
        $user->whitelist_status = WhitelistStatus::Rejected->value();
        $user->reject_reason = $reason;
        $user->audited_at = time();
        $user->auditor_id = auth()->id() ?? 0;
        $user->updated_at = time();
        $user->save();

        return $user->fresh();
    }

    /**
     * 白名单开关：开启=可订货，关闭=不可订货
     */
    public function whitelist(mixed $id, Request $request): mixed
    {
        $enabled = $request->boolean('enabled');

        return $this->setWhitelist($id, $enabled);
    }

    protected function setWhitelist(mixed $id, bool $enabled): mixed
    {
        /** @var MpUser|null $user */
        $user = $this->model->newQuery()->find($id);
        if (! $user) {
            throw new FailedException('客户不存在');
        }

        $user->whitelist_status = $enabled
            ? WhitelistStatus::Approved->value()
            : WhitelistStatus::Rejected->value();
        if ($enabled) {
            $user->reject_reason = '';
        }
        $user->audited_at = time();
        $user->auditor_id = auth()->id() ?? 0;
        $user->updated_at = time();
        $user->save();

        return $user->fresh();
    }
}
