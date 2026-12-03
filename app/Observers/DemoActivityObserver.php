<?php

namespace App\Observers;

use App\Services\DemoDataTracker;
use Illuminate\Database\Eloquent\Model;

class DemoActivityObserver
{
    public function created(Model $model): void
    {
        app(DemoDataTracker::class)->trackAuthenticatedActivity($model);
    }
}
