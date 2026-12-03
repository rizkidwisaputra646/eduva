<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quizzes', function (Blueprint $table) {
            $table->unsignedInteger('max_attempts')->nullable()->after('duration');
            $table->boolean('allow_retake')->default(false)->after('max_attempts');
            $table->string('grade_policy')->default('highest')->after('allow_retake');
        });

        Schema::table('exam_sessions', function (Blueprint $table) {
            $table->unsignedInteger('attempt_number')->default(1)->after('user_id');
            $table->boolean('is_retake')->default(false)->after('attempt_number');
        });

        Schema::table('submissions', function (Blueprint $table) {
            $table->foreignId('exam_session_id')->nullable()->after('user_id')->constrained('exam_sessions')->nullOnDelete();
            $table->unsignedInteger('attempt_number')->default(1)->after('exam_session_id');
            $table->boolean('is_retake')->default(false)->after('attempt_number');
        });

        try {
            Schema::table('exam_sessions', function (Blueprint $table) {
                $table->dropUnique(['quiz_id', 'user_id']);
            });
        } catch (\Throwable $e) {
            // SQLite and older databases can already have the uniqueness constraint migrated differently.
        }

        DB::table('exam_sessions')->orderBy('id')->get()->groupBy(fn ($row) => $row->quiz_id . ':' . $row->user_id)
            ->each(function ($rows) {
                $number = 1;
                foreach ($rows as $row) {
                    DB::table('exam_sessions')->where('id', $row->id)->update([
                        'attempt_number' => $number++,
                        'is_retake' => $number > 2,
                    ]);
                }
            });

        DB::table('submissions')->orderBy('id')->get()->groupBy(fn ($row) => $row->quiz_id . ':' . $row->user_id)
            ->each(function ($rows) {
                $number = 1;
                foreach ($rows as $row) {
                    DB::table('submissions')->where('id', $row->id)->update([
                        'attempt_number' => $number++,
                        'is_retake' => $number > 2,
                    ]);
                }
            });

        Schema::create('exam_attempt_windows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->unsignedInteger('attempt_limit')->nullable();
            $table->boolean('allow_retake')->default(true);
            $table->string('grade_policy')->default('highest');
            $table->timestamp('start_time')->nullable();
            $table->timestamp('deadline')->nullable();
            $table->unsignedInteger('duration')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['quiz_id', 'user_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_attempt_windows');
        Schema::table('submissions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('exam_session_id');
            $table->dropColumn(['attempt_number', 'is_retake']);
        });
        Schema::table('exam_sessions', function (Blueprint $table) {
            $table->dropColumn(['attempt_number', 'is_retake']);
            $table->unique(['quiz_id', 'user_id']);
        });
        Schema::table('quizzes', function (Blueprint $table) {
            $table->dropColumn(['max_attempts', 'allow_retake', 'grade_policy']);
        });
    }
};
