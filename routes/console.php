<?php

use App\Models\ActivityLog;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Runs inside the scheduler. Schedule::command() starts another program, which Hostinger does not let PHP do.
Schedule::call(fn () => Artisan::call('model:prune', ['--model' => [ActivityLog::class]]))->name('prune-activity')->daily();
