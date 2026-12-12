<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\ExamSession;
use App\Models\Submission;
use App\Services\BuildStudyGuide;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class StudyController extends Controller
{
    private function context(Request $request): array
    {
        $user = $request->user();
        abort_unless(($user->is_active ?? $user->fresh()?->is_active) && in_array($user->role, ['guru', 'siswa'], true), 403);
        abort_if(ExamSession::blocksStudy($user), 403, 'Belajar AI terkunci selama ujian.');
        $teacher = $user->role === 'guru';
        $courses = ($teacher ? Course::where('teacher_id', $user->id) : $user->enrolledCourses())
            ->where('courses.is_active', true)->orderBy('courses.title')->get();
        $course = $request->filled('course') ? $courses->find($request->integer('course')) : $courses->first();
        abort_if(!$course && ($request->filled('course') || $request->isMethod('post')), 403);
        $materials = $course?->materials()->where('is_visible', true)->orderBy('topic')->get() ?? collect();
        $material = $request->filled('material') ? $materials->find($request->integer('material')) : null;
        abort_if(!$material && ($request->filled('material') || $request->isMethod('post')), 403);

        $scores = $course ? Submission::join('quizzes', 'quizzes.id', '=', 'submissions.quiz_id')
            ->where('quizzes.course_id', $course->id)->where('quizzes.is_visible', true)
            ->whereNotNull('submissions.score')
            ->when(!$teacher, fn ($q) => $q->where('submissions.user_id', $user->id))
            ->groupBy('quizzes.topic')->selectRaw('quizzes.topic, AVG(submissions.score) as average, COUNT(*) as total')
            ->orderBy('average')->get()->map(fn ($row) => [
                'topic' => $row->topic ?: 'Umum', 'score' => round($row->average, 1), 'count' => $row->total,
            ])->all() : [];

        $key = 'study:'.hash('sha256', serialize([$user->id, $teacher, $course?->id, $material?->getAttributes(), $scores]));

        return compact('teacher', 'courses', 'course', 'materials', 'material', 'scores', 'key');
    }

    public function index(Request $request)
    {
        $context = $this->context($request);
        $result = Cache::get($context['key']);

        return response()->view('study', $context + compact('result'))->header('Cache-Control', 'private, no-store');
    }

    public function generate(Request $request)
    {
        $data = $this->context($request);
        $key = $data['key'];
        if (Cache::add($key, ['pending' => true], 240)) {
            dispatch(new BuildStudyGuide($key, $data['material'], $data['teacher'], $data['scores']))->afterResponse();
        }

        return redirect()->route('study.index', ['course' => $data['course']->id, 'material' => $data['material']->id]);
    }
}
