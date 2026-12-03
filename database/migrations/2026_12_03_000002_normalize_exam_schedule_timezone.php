<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('exam_attempt_windows')->where('is_active', true)->orderBy('id')->get()
            ->each(function ($window) {
                $updates = [];
                foreach (['start_time', 'deadline'] as $column) {
                    if ($window->{$column}) {
                        $updates[$column] = Carbon::parse($window->{$column}, 'UTC')
                            ->subHours(7)
                            ->format('Y-m-d H:i:s');
                    }
                }

                if ($updates) {
                    DB::table('exam_attempt_windows')->where('id', $window->id)->update($updates);
                }
            });
    }

    public function down(): void
    {
        DB::table('exam_attempt_windows')->where('is_active', true)->orderBy('id')->get()
            ->each(function ($window) {
                $updates = [];
                foreach (['start_time', 'deadline'] as $column) {
                    if ($window->{$column}) {
                        $updates[$column] = Carbon::parse($window->{$column}, 'UTC')
                            ->addHours(7)
                            ->format('Y-m-d H:i:s');
                    }
                }

                if ($updates) {
                    DB::table('exam_attempt_windows')->where('id', $window->id)->update($updates);
                }
            });
    }
};
