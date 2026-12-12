<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\ExamAttemptWindow;
use App\Models\ExamSession;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\Submission;
use App\Services\ExamLockdownService;
use App\Services\ExamMonitoringService;
use App\Services\ExamSubmissionService;
use App\Services\HtmlSanitizer;
use App\Services\QuestionPacket;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class QuizController extends Controller
{
    private function localDateTimeToUtc(?string $value): ?Carbon
    {
        return $value ? Carbon::parse($value, 'Asia/Jakarta')->utc() : null;
    }

    private function authorizeManagement(Quiz $quiz): void
    {
        abort_unless(auth()->user()->role === 'admin' || (auth()->user()->role === 'guru' && (int) $quiz->course->teacher_id === auth()->id()), 403);
    }

    public function store(Request $request, Course $course)
    {
        $user = Auth::user();
        if ($user && ($user->role === 'siswa' || ($user->role === 'guru' && $course->teacher_id !== $user->id))) {
            abort(403, 'Anda tidak memiliki akses untuk menambahkan aktivitas pada kelas ini.');
        }

        if (! $request->filled('topic') && $request->filled('meeting_id')) {
            $request->merge(['topic' => $request->input('meeting_id')]);
        }

        $rules = [
            'topic' => 'required|string|max:255',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'type' => 'required|in:quiz,assignment',
            'duration_hours' => 'nullable|integer|min:0|max:24',
            'duration_minutes' => 'nullable|integer|min:0|max:59',
            'duration' => 'nullable|integer|min:0',
            'start_time' => 'nullable|date',
            'deadline' => $request->filled('start_time') ? 'nullable|date|after_or_equal:start_time' : 'nullable|date',
            'detect_tab_switch' => 'nullable|boolean',
            'tab_switch_threshold' => 'nullable|integer|min:1|max:100',
            'threshold_action' => 'nullable|in:warning,flag_review,lock_exam,auto_submit,close_exam',
            'allow_resume_after_threshold' => 'nullable|boolean',
        ];

        $request->validate($rules, [
            'deadline.after_or_equal' => 'Batas waktu tidak boleh lebih awal dari waktu mulai.',
        ]);

        $hours = (int) $request->input('duration_hours', 0);
        $minutes = (int) $request->input('duration_minutes', 0);
        $duration = ($hours * 60) + $minutes;
        if ($duration <= 0 && $request->filled('duration')) {
            $duration = (int) $request->input('duration');
        }
        $duration = $duration > 0 ? $duration : null;

        $detectTabSwitch = config('exam.guard') ? $request->type === 'quiz' : $request->boolean('detect_tab_switch');
        $policy = null;
        if ($request->type === 'quiz') {
            $threshold = max(1, min(100, (int) $request->input('tab_switch_threshold', 3)));
            $action = $request->input('threshold_action', 'warning');
            if ($action === 'flag_review') {
                $action = 'warning';
            }
            $policy = config('exam.guard') ? ExamMonitoringService::policy(new Quiz) : array_replace(ExamMonitoringService::policy(new Quiz(['detect_tab_switch' => $detectTabSwitch])), [
                'enabled' => $detectTabSwitch,
                'threshold' => $threshold,
                'threshold_action' => in_array($action, ['warning', 'lock_exam', 'auto_submit', 'close_exam'], true) ? $action : 'warning',
                'auto_submit' => $action === 'auto_submit',
                'allow_resume_after_threshold' => $request->boolean('allow_resume_after_threshold'),
            ]);
        }

        $course->quizzes()->create([
            'topic' => $request->topic,
            'title' => $request->title,
            'description' => HtmlSanitizer::sanitize($request->input('description')),
            'type' => $request->type,
            'duration' => $duration,
            'detect_tab_switch' => $detectTabSwitch,
            'monitoring_policy' => $policy,
            'start_time' => $this->localDateTimeToUtc($request->input('start_time')),
            'deadline' => $this->localDateTimeToUtc($request->input('deadline')),
            'is_visible' => true,
        ]);

        return back()->with('success', ucfirst($request->type).' berhasil ditambahkan!');
    }

    public function update(Request $request, Quiz $quiz)
    {
        $this->authorizeManagement($quiz);
        abort_unless(auth()->user()->role === 'admin' || (auth()->user()->role === 'guru' && (int) $quiz->course->teacher_id === auth()->id()), 403);
        $request->validate([
            'topic' => 'required|string|max:255',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'duration_hours' => 'nullable|integer|min:0|max:24',
            'duration_minutes' => 'nullable|integer|min:0|max:59',
            'duration' => 'nullable|integer|min:0',
            'start_time' => 'nullable|date',
            'deadline' => $request->filled('start_time') ? 'nullable|date|after_or_equal:start_time' : 'nullable|date',
            'detect_tab_switch' => 'nullable|boolean',
        ], [
            'deadline.after_or_equal' => 'Batas waktu tidak boleh lebih awal dari waktu mulai.',
        ]);

        $hours = (int) $request->input('duration_hours', 0);
        $minutes = (int) $request->input('duration_minutes', 0);
        $duration = ($hours * 60) + $minutes;
        if ($duration <= 0 && $request->filled('duration')) {
            $duration = (int) $request->input('duration');
        }
        $duration = $duration > 0 ? $duration : null;

        // Validasi: Durasi hanya dapat diubah selama belum ada siswa yang sedang aktif ujian
        $hasActiveSession = $quiz->examSessions()->where('status', 'in_progress')->exists();
        if ($duration !== $quiz->duration && $hasActiveSession) {
            return back()->with('error', 'Durasi tidak dapat diubah karena ada siswa yang sedang aktif mengerjakan ujian ini.');
        }

        $quiz->update([
            'topic' => $request->topic,
            'title' => $request->title,
            'description' => HtmlSanitizer::sanitize($request->input('description')),
            'duration' => $duration,
            'detect_tab_switch' => config('exam.guard') ? $quiz->type === 'quiz' : $request->boolean('detect_tab_switch'),
            'start_time' => $this->localDateTimeToUtc($request->input('start_time')),
            'deadline' => $this->localDateTimeToUtc($request->input('deadline')),
        ]);

        return back()->with('success', ucfirst($quiz->type).' berhasil diperbarui!');
    }

    public function updateAttemptSettings(Request $request, Quiz $quiz)
    {
        $this->authorizeManagement($quiz);
        $validated = $request->validate([
            'max_attempts' => 'nullable|integer|min:1|max:100',
            'allow_retake' => 'required|boolean',
            'grade_policy' => 'required|in:highest,latest,all',
            'duration_hours' => 'nullable|integer|min:0|max:24',
            'duration_minutes' => 'nullable|integer|min:0|max:59',
            'start_time' => 'nullable|date',
            'deadline' => 'nullable|date|after_or_equal:start_time',
        ]);

        $duration = ((int) ($validated['duration_hours'] ?? 0) * 60) + (int) ($validated['duration_minutes'] ?? 0);
        $startTime = $this->localDateTimeToUtc($validated['start_time'] ?? null);
        $deadline = $this->localDateTimeToUtc($validated['deadline'] ?? null);
        $quiz->update([
            'max_attempts' => $validated['max_attempts'] ?: null,
            'allow_retake' => $request->boolean('allow_retake'),
            'grade_policy' => $validated['grade_policy'],
            'duration' => $duration > 0 ? $duration : null,
            'start_time' => $startTime,
            'deadline' => $deadline,
        ]);

        return back()->with('success', 'Pengaturan percobaan ujian berhasil disimpan.');
    }

    public function reopen(Request $request, Quiz $quiz)
    {
        $this->authorizeManagement($quiz);
        $validated = $request->validate([
            'participant_scope' => 'required|in:all,selected',
            'student_ids' => 'required_if:participant_scope,selected|array',
            'student_ids.*' => 'integer|exists:users,id',
            'attempt_limit' => 'nullable|integer|min:1|max:100',
            'allow_retake' => 'required|boolean',
            'grade_policy' => 'required|in:highest,latest,all',
            'start_time' => 'required|date',
            'deadline' => 'required|date|after_or_equal:start_time',
            'duration_hours' => 'nullable|integer|min:0|max:24',
            'duration_minutes' => 'nullable|integer|min:0|max:59',
        ]);

        $duration = ((int) ($validated['duration_hours'] ?? 0) * 60) + (int) ($validated['duration_minutes'] ?? 0);
        $startTime = $this->localDateTimeToUtc($validated['start_time']);
        $deadline = $this->localDateTimeToUtc($validated['deadline']);
        $studentIds = $validated['participant_scope'] === 'all'
            ? $quiz->course->students()->pluck('users.id')->all()
            : $validated['student_ids'];

        DB::transaction(function () use ($request, $quiz, $studentIds, $validated, $duration, $startTime, $deadline) {
            ExamAttemptWindow::where('quiz_id', $quiz->id)->update(['is_active' => false]);

            if ($validated['participant_scope'] === 'all') {
                $quiz->update([
                    'is_visible' => true,
                    'max_attempts' => $validated['attempt_limit'] ?: null,
                    'allow_retake' => $request->boolean('allow_retake'),
                    'grade_policy' => $validated['grade_policy'],
                    'start_time' => $startTime,
                    'deadline' => $deadline,
                    'duration' => $duration > 0 ? $duration : null,
                ]);
            } else {
                $quiz->update(['is_visible' => true]);
            }

            foreach ($studentIds as $studentId) {
                abort_unless($quiz->course->students()->where('users.id', (int) $studentId)->exists(), 422, 'Siswa tidak terdaftar dalam kelas ujian.');
                ExamAttemptWindow::create([
                    'quiz_id' => $quiz->id,
                    'user_id' => (int) $studentId,
                    'attempt_limit' => $validated['attempt_limit'] ?: null,
                    'allow_retake' => $request->boolean('allow_retake'),
                    'grade_policy' => $validated['grade_policy'],
                    'start_time' => $startTime,
                    'deadline' => $deadline,
                    'duration' => $duration > 0 ? $duration : null,
                    'is_active' => true,
                ]);
            }

            if ($validated['participant_scope'] === 'all') {
                ExamAttemptWindow::create([
                    'quiz_id' => $quiz->id,
                    'user_id' => null,
                    'attempt_limit' => $validated['attempt_limit'] ?: null,
                    'allow_retake' => $request->boolean('allow_retake'),
                    'grade_policy' => $validated['grade_policy'],
                    'start_time' => $startTime,
                    'deadline' => $deadline,
                    'duration' => $duration > 0 ? $duration : null,
                    'is_active' => true,
                ]);
            }
        });

        return back()->with('success', 'Ujian berhasil dibuka kembali sesuai pengaturan percobaan.');
    }

    public function toggleVisibility(Quiz $quiz)
    {
        $this->authorizeManagement($quiz);
        $quiz->update([
            'is_visible' => ! $quiz->is_visible,
        ]);

        return back()->with('success', 'Status visibilitas berhasil diubah!');
    }

    public function destroy(Quiz $quiz)
    {
        $this->authorizeManagement($quiz);
        $type = $quiz->type;
        $quiz->delete();

        return back()->with('success', ucfirst($type).' berhasil dihapus!');
    }

    public function show(Quiz $quiz)
    {
        $this->authorizeManagement($quiz);
        $quiz->load('questions.options', 'course');

        return view('kuis.show', compact('quiz'));
    }

    public function storeQuestion(Request $request, Quiz $quiz)
    {
        $this->authorizeManagement($quiz);
        $request->validate([
            'question_text' => 'required|string',
            'type' => 'required|in:multiple_choice,essay',
            'points' => 'required|integer|min:1',
        ]);

        $sanitizedQuestion = HtmlSanitizer::sanitize($request->question_text);
        if (! HtmlSanitizer::hasVisibleContent($sanitizedQuestion)) {
            return back()->withErrors(['question_text' => 'Pertanyaan tidak boleh kosong (isi teks atau gambar).'])->withInput();
        }

        if ($request->type === 'multiple_choice') {
            $request->validate([
                'options' => 'required|array|min:2',
                'options.*' => 'required|string',
                'correct_option' => 'required|integer',
            ]);

            foreach ($request->options as $idx => $optHtml) {
                $cleanOpt = HtmlSanitizer::sanitize($optHtml);
                if (! HtmlSanitizer::hasVisibleContent($cleanOpt)) {
                    return back()->withErrors(["options.{$idx}" => 'Pilihan jawaban tidak boleh kosong.'])->withInput();
                }
            }
        }

        $question = $quiz->questions()->create([
            'question_text' => $sanitizedQuestion,
            'type' => $request->type,
            'points' => $request->points,
            'explanation' => HtmlSanitizer::sanitize($request->explanation),
        ]);

        if ($request->type === 'multiple_choice') {
            foreach ($request->options as $index => $optionText) {
                $question->options()->create([
                    'option_text' => HtmlSanitizer::sanitize($optionText),
                    'is_correct' => ($index == $request->correct_option),
                ]);
            }
        }

        return back()->with('success', 'Soal berhasil ditambahkan!');
    }

    public function updateQuestion(Request $request, Question $question)
    {
        $this->authorizeManagement($question->quiz);
        $request->validate([
            'question_text' => 'required|string',
            'points' => 'required|integer|min:1',
            'explanation' => 'nullable|string',
        ]);

        $sanitizedQuestion = HtmlSanitizer::sanitize($request->question_text);
        if (! HtmlSanitizer::hasVisibleContent($sanitizedQuestion)) {
            return back()->withErrors(['question_text' => 'Pertanyaan tidak boleh kosong (isi teks atau gambar).'])->withInput();
        }

        $question->update([
            'question_text' => $sanitizedQuestion,
            'points' => $request->points,
            'explanation' => HtmlSanitizer::sanitize($request->explanation),
        ]);

        if ($question->type === 'multiple_choice') {
            $request->validate([
                'options' => 'required|array|min:2',
                'correct_option' => 'required',
            ]);

            $question->options()->delete();

            $correctIndex = $request->input('correct_option');
            foreach ($request->options as $index => $optionText) {
                $cleanOption = HtmlSanitizer::sanitize($optionText);
                if (! HtmlSanitizer::hasVisibleContent($cleanOption)) {
                    continue;
                }

                $question->options()->create([
                    'option_text' => $cleanOption,
                    'is_correct' => ($index == $correctIndex),
                ]);
            }
        }

        return back()->with('success', 'Soal berhasil diperbarui!');
    }

    public function destroyQuestion(Question $question)
    {
        $this->authorizeManagement($question->quiz);
        $question->options()->delete();
        $question->delete();

        return back()->with('success', 'Soal berhasil dihapus!');
    }

    public function attempt(Quiz $quiz)
    {
        app(ExamMonitoringService::class)->eligible($quiz);
        if (! GuardController::ready($quiz)) {
            return response()->view('kuis.guard', compact('quiz'))->header('Cache-Control', 'private, no-store');
        }
        $existingPolicy = config('exam.guard') ? null : $quiz->examSessions()->where('user_id', auth()->id())->latest('attempt_number')->latest('id')->value('policy_snapshot');
        app(ExamLockdownService::class)->verify(request(), is_string($existingPolicy) ? json_decode($existingPolicy, true) : ($existingPolicy ?? ExamMonitoringService::policy($quiz)));
        $userId = Auth::id();
        $settings = $quiz->effectiveAttemptSettings($userId);

        $examSession = ExamSession::where('quiz_id', $quiz->id)
            ->where('user_id', $userId)
            ->where('status', 'in_progress')
            ->latest('attempt_number')->latest('id')->first();
        $usedAttempts = ExamSession::where('quiz_id', $quiz->id)->where('user_id', $userId)->count();
        $submissionHistory = Submission::where('quiz_id', $quiz->id)->where('user_id', $userId)->orderByDesc('attempt_number')->get();
        $canStartRetake = ($usedAttempts === 0 || $settings['allow_retake'])
            && ($settings['max_attempts'] === null || $usedAttempts < (int) $settings['max_attempts']);

        $quiz->setRelation('questions', $examSession
            ? QuestionPacket::forSession($examSession)
            : QuestionPacket::draw($quiz, $userId, $usedAttempts + 1));

        $isStarted = false;
        $remainingSeconds = -1; // -1 berarti unlimited
        $isTimedOut = false;

        if ($examSession) {
            // Jika durasi diatur, hitung sisa detik waktu server
            if (($settings['duration'] ?? null) > 0 && $examSession->expires_at) {
                $remainingSeconds = $examSession->remaining_seconds;
                if ($remainingSeconds <= 0) {
                    $isTimedOut = true;
                    $examSession->update(['status' => 'time_out']);
                }
            }

            $isStarted = true;
        }

        return view('kuis.kerjakan', compact('quiz', 'examSession', 'isStarted', 'remainingSeconds', 'isTimedOut', 'settings', 'usedAttempts', 'submissionHistory', 'canStartRetake'));
    }

    public function questionPage(Request $request, Quiz $quiz, int $index, ExamMonitoringService $service)
    {
        GuardController::enforce($quiz);
        $service->eligible($quiz);
        $session = $service->session($quiz);
        $service->active($session);
        $service->validateClient($session, $request->header('X-Exam-Instance'));
        $questions = QuestionPacket::forSession($session);
        abort_unless($q = $questions->get($index), 404);
        if ($session->policy_snapshot['forward_only'] ?? false) {
            DB::transaction(function () use ($session, $index, $service) {
                $locked = ExamSession::lockForUpdate()->findOrFail($session->id);
                $service->active($locked);
                $cursor = (int) $locked->question_cursor;
                abort_unless($index === $cursor || $index === $cursor + 1, 409);
                $locked->forceFill(['question_cursor' => $index])->save();
            });
        }
        return response()->json(['html' => view('kuis.partials.attempt-question', [
            'index' => $index, 'q' => $q, 'total' => $questions->count(),
            'draftAnswers' => $session->draft_answers ?? [],
            'essayUploadUrl' => route('kuis.essay-media.upload', $quiz),
        ])->render()])->header('Cache-Control', 'private, no-store');
    }

    public function startSession(Quiz $quiz)
    {
        GuardController::requireStartProof($quiz);
        app(ExamMonitoringService::class)->eligible($quiz);
        app(ExamLockdownService::class)->verify(request(), ExamMonitoringService::policy($quiz));
        abort_unless(auth()->user()->role === 'siswa' && $quiz->course->students()->where('users.id', auth()->id())->exists(), 403);
        $userId = Auth::id();
        $settings = $quiz->effectiveAttemptSettings($userId);

        $examSession = DB::transaction(function () use ($quiz, $userId, $settings) {
            // Serialize starts even when no attempt row exists yet.
            \App\Models\User::whereKey($userId)->lockForUpdate()->firstOrFail();
            $active = ExamSession::where('quiz_id', $quiz->id)
                ->where('user_id', $userId)
                ->where('status', 'in_progress')
                ->whereNull('submitted_at')
                ->lockForUpdate()
                ->latest('attempt_number')
                ->first();
            if ($active) {
                return $active;
            }

            $used = (int) ExamSession::where('quiz_id', $quiz->id)
                ->where('user_id', $userId)
                ->lockForUpdate()
                ->count();
            $max = $settings['max_attempts'];
            abort_if($max !== null && $used >= (int) $max, 400, 'Batas maksimal percobaan ujian telah tercapai.');
            abort_if($used > 0 && ! $settings['allow_retake'], 400, 'Ujian ulang tidak diizinkan untuk akun ini.');

            $now = now();
            $duration = $settings['duration'];
            $expiresAt = $duration && $duration > 0 ? $now->copy()->addMinutes($duration) : null;
            $attemptNumber = $used + 1;

            $packet = QuestionPacket::draw($quiz, $userId, $attemptNumber);
            abort_if($quiz->packet_size && $packet->count() < $quiz->packet_size, 422,
                'Jumlah soal kuis belum mencukupi ukuran paket. Hubungi guru.');
            return ExamSession::create([
                'quiz_id' => $quiz->id,
                'user_id' => $userId,
                'attempt_number' => $attemptNumber,
                'question_packet' => $packet->toArray(),
                'is_retake' => $attemptNumber > 1,
                'started_at' => $now,
                'policy_snapshot' => array_merge(ExamMonitoringService::policy($quiz), ['forward_only' => (bool) $quiz->forward_only]),
                'expires_at' => $expiresAt,
                'status' => 'in_progress',
            ]);
        });

        return response()->json([
            'status' => 'success',
            'session_id' => $examSession->id,
            'question_ids' => QuestionPacket::forSession($examSession)->pluck('id')->values(),
            'started_at' => $examSession->started_at->toIso8601String(),
            'expires_at' => $examSession->expires_at?->toIso8601String(),
            'remaining_seconds' => $examSession->remaining_seconds,
            'duration_minutes' => $quiz->duration,
        ]);
    }

    public function logEvent(Request $request, Quiz $quiz)
    {
        abort_unless($request->user()->role === 'siswa' && $quiz->course->students()->where('users.id', $request->user()->id)->exists(), 403);
        $request->validate(['event_type' => 'required|in:tab_switch', 'details' => 'nullable|string|max:500', 'instance_id' => 'nullable|uuid', 'event_uuid' => 'nullable|uuid']);
        if (! $quiz->detect_tab_switch) {
            return response()->json([
                'status' => 'disabled',
                'logged' => false,
                'message' => 'Deteksi pindah tab dinonaktifkan untuk ujian ini.',
            ]);
        }

        $result = app(ExamMonitoringService::class)->event($quiz, [
            'event_uuid' => $request->input('event_uuid') ?? (string) Str::uuid(),
            'event_type' => 'PAGE_HIDDEN',
            'instance_id' => $request->input('instance_id'),
            'client_timestamp' => now()->toIso8601String(),
        ]);

        return response()->json([
            'status' => 'success',
            'logged' => true,
            'total_violations' => $result['count'],
            'timestamp' => now()->format('H:i:s'),
            'action' => $result['action'] ?? null,
            'access_restriction' => $result['access_restriction'] ?? null,
        ]);
    }

    public function autosave(Request $request, Quiz $quiz)
    {
        $user = Auth::user();
        abort_unless($user && $user->role === 'siswa' && $quiz->course->students()->where('users.id', $user->id)->exists(), 403);

        $session = ExamSession::where('quiz_id', $quiz->id)
            ->where('user_id', $user->id)
            ->where('status', 'in_progress')
            ->latest('attempt_number')->latest('id')->first();

        if (! $session || $session->submitted_at || $session->status !== 'in_progress') {
            return response()->json(['status' => 'closed', 'saved' => false], 409);
        }
        if ($session->access_restriction) {
            return response()->json(['status' => 'restricted', 'saved' => false, 'restriction' => $session->access_restriction], 423);
        }

        if ($session->expires_at && now()->gt($session->expires_at)) {
            return response()->json(['status' => 'expired', 'saved' => false], 409);
        }

        $validated = $request->validate([
            'answers' => 'sometimes|array|max:500',
            'answers.*' => 'nullable|string|max:50000',
            'flagged' => 'sometimes|array|max:500',
            'flagged.*' => 'integer',
        ]);

        app(ExamMonitoringService::class)->validateClient($session, $request->input('instance_id'));
        app(ExamLockdownService::class)->verify($request, $session->policy_snapshot ?? []);
        $draft = is_array($session->draft_answers) ? $session->draft_answers : [];
        $questionTypes = QuestionPacket::forSession($session)->pluck('type', 'id');

        foreach ($validated['answers'] ?? [] as $qId => $val) {
            if (! $questionTypes->has((int) $qId)) {
                continue;
            }
            if ($questionTypes->get((int) $qId) === 'essay') {
                $draft[$qId] = HtmlSanitizer::sanitize($val);
            } else {
                $draft[$qId] = is_scalar($val) ? (string) $val : null;
            }
        }

        if (array_key_exists('flagged', $validated)) {
            $draft['_flagged'] = array_values(array_unique(array_map('intval', $validated['flagged'])));
        }

        $session->forceFill(['draft_answers' => $draft])->save();

        return response()->json([
            'status' => 'saved',
            'saved' => true,
            'saved_at' => now()->format('H:i:s'),
        ]);
    }

    public function submit(Request $request, Quiz $quiz)
    {
        GuardController::enforce($quiz);
        app(ExamMonitoringService::class)->eligible($quiz);
        if (is_array($request->input('answers'))) {
            $request->merge(['answers' => array_map(fn ($v) => is_int($v) ? (string) $v : $v, $request->input('answers'))]);
        }
        $service = app(ExamMonitoringService::class);
        abort_unless(auth()->user()->role === 'siswa' && $quiz->course->students()->where('users.id', auth()->id())->exists(), 403);
        $request->validate(['answers' => 'sometimes|array|max:500', 'answers.*' => 'nullable|string|max:50000', 'files' => 'sometimes|array', 'files.*' => 'nullable|file|max:10240|mimes:pdf,doc,docx,zip,rar,png,jpg,jpeg,txt', 'instance_id' => 'nullable|uuid']);
        $s = ExamSession::where('quiz_id', $quiz->id)
            ->where('user_id', auth()->id())
            ->whereNull('submitted_at')
            ->latest('attempt_number')->latest('id')
            ->first();
        if (! $s) {
            $completed = ExamSession::where('quiz_id', $quiz->id)
                ->where('user_id', auth()->id())
                ->latest('attempt_number')->latest('id')->first();
            if ($completed?->submitted_at) {
                return redirect()->route('kelas.show', $quiz->course_id)->with('info', 'Ujian telah dikumpulkan.');
            }
            abort(400, 'Sesi percobaan aktif tidak ditemukan. Mulai ujian terlebih dahulu.');
        }
        abort_if($s->access_restriction, 423, 'Akses ujian dibatasi karena batas perpindahan tab telah tercapai.');
        if ($s->submitted_at) {
            return redirect()->route('kelas.show', $quiz->course_id)->with('info', 'Ujian telah dikumpulkan.');
        }
        $service->validateClient($s, $request->input('instance_id'));
        app(ExamLockdownService::class)->verify($request, $s->policy_snapshot ?? []);
        $expired = $s->expires_at && now()->gt($s->expires_at);
        $files = $s->draft_files ?? [];
        if (! $expired) {
            foreach ($request->file('files', []) as $id => $file) {
                abort_unless(QuestionPacket::forSession($s)->where('type', 'essay')->contains('id', $id), 422);
                $files[$id] = $file->store('submissions', 'public');
            }
        }

        $submittedAnswers = $expired ? null : array_replace($s->draft_answers ?? [], $request->input('answers', []));
        if (is_array($submittedAnswers)) {
            $questionTypes = QuestionPacket::forSession($s)->pluck('type', 'id');
            foreach ($submittedAnswers as $qId => $val) {
                if ($questionTypes->get((int) $qId) === 'essay') {
                    $submittedAnswers[$qId] = HtmlSanitizer::sanitize($val);
                }
            }
        }

        $reason = ($expired || $request->boolean('is_timeout')) ? 'timeout' : 'submitted';
        app(ExamSubmissionService::class)->finish($s, $reason, $submittedAnswers, $files);

        return redirect()->route('kelas.show', $quiz->course_id)->with('success', 'Jawaban ujian telah dikumpulkan.');
    }
}
