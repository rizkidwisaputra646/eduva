<?php

namespace App\Providers;

use App\Models\AiConversation;
use App\Models\AiEvaluation;
use App\Models\AiMessage;
use App\Models\Announcement;
use App\Models\Attendance;
use App\Models\AttendanceLog;
use App\Models\Course;
use App\Models\ExamAttemptWindow;
use App\Models\ExamLog;
use App\Models\ExamSession;
use App\Models\Material;
use App\Models\Option;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\SchoolClass;
use App\Models\StudentClassHistory;
use App\Models\Submission;
use App\Models\TeacherClassAssignment;
use App\Observers\DemoActivityObserver;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        foreach ([
            AiConversation::class,
            AiEvaluation::class,
            AiMessage::class,
            Announcement::class,
            Attendance::class,
            AttendanceLog::class,
            Course::class,
            ExamAttemptWindow::class,
            ExamLog::class,
            ExamSession::class,
            Material::class,
            Option::class,
            Question::class,
            Quiz::class,
            SchoolClass::class,
            StudentClassHistory::class,
            Submission::class,
            TeacherClassAssignment::class,
        ] as $model) {
            $model::observe(DemoActivityObserver::class);
        }
    }
}
