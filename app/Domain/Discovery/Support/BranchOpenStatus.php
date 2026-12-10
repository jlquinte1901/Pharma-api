<?php

declare(strict_types=1);

namespace App\Domain\Discovery\Support;

use App\Domain\Tenancy\Models\Branch;

final class BranchOpenStatus
{
    public function isOpenNow(Branch $branch): ?bool
    {
        $hours = $branch->hours;

        if ($hours->isEmpty()) {
            return null;
        }

        $now = now((string) config('public.timezone', 'Asia/Manila'));
        $today = $hours->where('day_of_week', $now->isoWeekday());
        $time = $now->format('H:i:s');

        foreach ($today as $hour) {
            if ($hour->is_closed || $hour->opens_at === null || $hour->closes_at === null) {
                continue;
            }

            if ($time >= $hour->opens_at && $time < $hour->closes_at) {
                return true;
            }
        }

        return false;
    }
}
