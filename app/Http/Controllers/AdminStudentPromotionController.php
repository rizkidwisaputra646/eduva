<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\ActivityLog;
use App\Models\SchoolClass;
use App\Models\StudentClassHistory;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminStudentPromotionController extends Controller
{
    private function checkAdmin(): void
    {
        if (Auth::user()->role !== 'admin') {
            abort(403, 'Akses terbatas untuk Administrator.');
        }
    }

    public function index(Request $request)
    {
        $this->checkAdmin();

        $years = AcademicYear::orderBy('name', 'desc')
            ->orderBy('semester')
            ->get();
        $targetYears = $years->where('status', '!=', 'archived')->values();

        $sourceYear = $request->filled('source_year_id')
            ? AcademicYear::findOrFail($request->query('source_year_id'))
            : null;
        $targetYear = $request->filled('target_year_id')
            ? AcademicYear::findOrFail($request->query('target_year_id'))
            : null;
        $targetClasses = collect();
        $students = collect();
        $pageError = null;

        if ($sourceYear && $targetYear) {
            if ($sourceYear->is($targetYear)) {
                $pageError = 'Tahun ajaran asal dan tujuan harus berbeda.';
            } elseif ($targetYear->status === 'archived') {
                $pageError = 'Tahun ajaran tujuan sudah diarsipkan dan tidak dapat menerima penempatan baru.';
            } else {
                $targetClasses = SchoolClass::where('academic_year_id', $targetYear->id)
                    ->where('status', 'active')
                    ->orderBy('level')
                    ->orderBy('name')
                    ->get();

                $histories = StudentClassHistory::where('academic_year_id', $sourceYear->id)
                    ->where('status', 'active')
                    ->with(['user', 'schoolClass'])
                    ->get()
                    ->groupBy('user_id');

                $alreadyPlaced = StudentClassHistory::where('academic_year_id', $targetYear->id)
                    ->where('status', 'active')
                    ->pluck('user_id')
                    ->flip();
                $activeOutsideSource = StudentClassHistory::where('status', 'active')
                    ->where(function ($query) use ($sourceYear) {
                        $query->whereNull('academic_year_id')
                            ->orWhere('academic_year_id', '!=', $sourceYear->id);
                    })
                    ->pluck('user_id')
                    ->flip();

                $students = $histories->map(function (Collection $studentHistories, $userId) use ($targetClasses, $alreadyPlaced, $activeOutsideSource) {
                    $history = $studentHistories->first();
                    $sourceClass = $history->schoolClass;
                    $conflict = $studentHistories->count() !== 1
                        || $alreadyPlaced->has($userId)
                        || $activeOutsideSource->has($userId);
                    [$suggestedClass, $suggestionNote] = $sourceClass
                        ? $this->suggestTargetClass($sourceClass, $targetClasses)
                        : [null, 'Kelas asal tidak tersedia.'];

                    if ($conflict) {
                        $suggestedClass = null;
                        $suggestionNote = $studentHistories->count() !== 1
                            ? 'Siswa memiliki lebih dari satu penempatan aktif pada tahun asal.'
                            : ($alreadyPlaced->has($userId)
                                ? 'Siswa sudah memiliki penempatan aktif pada tahun tujuan.'
                                : 'Siswa memiliki penempatan aktif lain di luar tahun asal.');
                    }

                    return [
                        'user' => $history->user,
                        'history' => $history,
                        'source_class' => $sourceClass,
                        'suggested_class' => $suggestedClass,
                        'suggestion_note' => $suggestionNote,
                        'conflict' => $conflict,
                    ];
                })->filter(fn (array $row) => $row['user'] && $row['user']->role === 'siswa')
                    ->sortBy(fn (array $row) => $row['user']->name)
                    ->values();
            }
        }

        return view('admin.academic.promotions.index', compact(
            'years',
            'targetYears',
            'sourceYear',
            'targetYear',
            'targetClasses',
            'students',
            'pageError'
        ));
    }

    public function process(Request $request)
    {
        $this->checkAdmin();

        if ($request->exists('decisions_json')) {
            $encodedDecisions = $request->input('decisions_json');
            if (! is_string($encodedDecisions) || strlen($encodedDecisions) > 8 * 1024 * 1024) {
                throw ValidationException::withMessages([
                    'students' => 'Data keputusan kosong atau melebihi batas ukuran yang diizinkan.',
                ]);
            }

            try {
                $decodedDecisions = json_decode($encodedDecisions, true, 512, JSON_THROW_ON_ERROR);
            } catch (\JsonException) {
                throw ValidationException::withMessages([
                    'students' => 'Format data keputusan tidak valid. Muat ulang pratinjau.',
                ]);
            }

            if (! is_array($decodedDecisions) || $decodedDecisions === [] || array_is_list($decodedDecisions)) {
                throw ValidationException::withMessages([
                    'students' => 'Daftar keputusan siswa kosong atau tidak valid.',
                ]);
            }

            $request->merge(['students' => $decodedDecisions]);
        }

        $validated = $request->validate([
            'source_year_id' => 'required|exists:academic_years,id',
            'target_year_id' => 'required|different:source_year_id|exists:academic_years,id',
            'students' => 'required|array|min:1',
            'students.*.action' => 'required|in:promote,repeat,move,graduate,leave,skip',
            'students.*.target_class_id' => 'nullable|integer',
            'students.*.notes' => 'nullable|string|max:255',
        ]);

        $sourceYear = AcademicYear::findOrFail($validated['source_year_id']);
        $targetYear = AcademicYear::findOrFail($validated['target_year_id']);
        if ($targetYear->status === 'archived') {
            throw ValidationException::withMessages([
                'target_year_id' => 'Tahun ajaran tujuan sudah diarsipkan dan tidak dapat menerima penempatan baru.',
            ]);
        }
        $targetClasses = SchoolClass::where('academic_year_id', $targetYear->id)
            ->where('status', 'active')
            ->get()
            ->keyBy('id');
        $decisions = $validated['students'];
        $userIds = array_map('intval', array_keys($decisions));
        $students = User::whereIn('id', $userIds)
            ->where('role', 'siswa')
            ->get()
            ->keyBy('id');

        if ($students->count() !== count(array_unique($userIds))) {
            throw ValidationException::withMessages([
                'students' => 'Daftar berisi pengguna yang tidak ditemukan atau bukan siswa.',
            ]);
        }

        $counts = ['processed' => 0, 'promote' => 0, 'repeat' => 0, 'move' => 0, 'graduate' => 0, 'leave' => 0];

        DB::transaction(function () use ($decisions, $sourceYear, $targetYear, $targetClasses, &$counts) {
            $lockedTargetYear = AcademicYear::whereKey($targetYear->id)
                ->lockForUpdate()
                ->first();
            if (! $lockedTargetYear || $lockedTargetYear->status === 'archived') {
                throw ValidationException::withMessages([
                    'target_year_id' => 'Tahun ajaran tujuan tidak lagi tersedia. Muat ulang pratinjau.',
                ]);
            }

            foreach ($decisions as $userId => $decision) {
                $userId = (int) $userId;
                $action = $decision['action'];

                if ($action === 'skip') {
                    continue;
                }

                $lockedUser = User::whereKey($userId)->lockForUpdate()->first();
                if (! $lockedUser || $lockedUser->role !== 'siswa') {
                    throw ValidationException::withMessages([
                        "students.{$userId}.action" => 'Pengguna tidak lagi tersedia sebagai siswa. Muat ulang pratinjau.',
                    ]);
                }

                $activeHistories = StudentClassHistory::where('user_id', $userId)
                    ->where('status', 'active')
                    ->lockForUpdate()
                    ->get();

                if ($activeHistories->count() !== 1 || $activeHistories->first()->academic_year_id !== $sourceYear->id) {
                    throw ValidationException::withMessages([
                        "students.{$userId}.action" => 'Penempatan aktif siswa berubah atau tidak tunggal. Muat ulang pratinjau dan periksa riwayatnya.',
                    ]);
                }

                $oldHistory = $activeHistories->first();
                $sourceClass = SchoolClass::whereKey($oldHistory->school_class_id)
                    ->lockForUpdate()
                    ->first();
                if (! $sourceClass || $sourceClass->academic_year_id !== $sourceYear->id) {
                    throw ValidationException::withMessages([
                        "students.{$userId}.action" => 'Kelas asal siswa tidak sesuai dengan tahun ajaran yang dipilih.',
                    ]);
                }

                $targetHistoryExists = StudentClassHistory::where('user_id', $userId)
                    ->where('academic_year_id', $targetYear->id)
                    ->where('status', 'active')
                    ->lockForUpdate()
                    ->exists();
                if ($targetHistoryExists) {
                    throw ValidationException::withMessages([
                        "students.{$userId}.action" => 'Siswa sudah memiliki penempatan aktif pada tahun tujuan.',
                    ]);
                }

                $notes = trim((string) ($decision['notes'] ?? ''));
                if (in_array($action, ['graduate', 'leave'], true)) {
                    if ($action === 'leave' && $notes === '') {
                        throw ValidationException::withMessages([
                            "students.{$userId}.notes" => 'Alasan wajib diisi untuk siswa yang keluar dari rombel.',
                        ]);
                    }

                    $oldHistory->update([
                        'status' => $action === 'graduate' ? 'graduated' : 'moved',
                        'moved_at' => now(),
                        'notes' => $action === 'graduate'
                            ? ($notes !== '' ? "Lulus: {$notes}" : 'Lulus; ditetapkan Administrator')
                            : "Keluar dari rombel: {$notes}",
                    ]);
                } else {
                    $targetClassId = (int) ($decision['target_class_id'] ?? 0);
                    $targetClass = $targetClasses->has($targetClassId)
                        ? SchoolClass::whereKey($targetClassId)
                            ->where('academic_year_id', $targetYear->id)
                            ->where('status', 'active')
                            ->lockForUpdate()
                            ->first()
                        : null;
                    if (! $targetClass) {
                        throw ValidationException::withMessages([
                            "students.{$userId}.target_class_id" => 'Pilih kelas aktif pada tahun ajaran tujuan.',
                        ]);
                    }

                    if (in_array($action, ['promote', 'repeat'], true) && ! $this->targetLevelMatchesAction($sourceClass, $targetClass, $action)) {
                        throw ValidationException::withMessages([
                            "students.{$userId}.target_class_id" => 'Kelas tujuan tidak sesuai dengan tindakan kenaikan atau tinggal kelas.',
                        ]);
                    }

                    $actionLabel = match ($action) {
                        'promote' => 'Naik kelas',
                        'repeat' => 'Tinggal kelas',
                        default => 'Pindah kelas',
                    };
                    $oldHistory->update([
                        'status' => 'moved',
                        'moved_at' => now(),
                        'notes' => $notes !== ''
                            ? "{$actionLabel}: {$notes}"
                            : "{$actionLabel} ke {$targetClass->name}",
                    ]);

                    StudentClassHistory::create([
                        'user_id' => $userId,
                        'school_class_id' => $targetClass->id,
                        'academic_year_id' => $targetYear->id,
                        'status' => 'active',
                        'assigned_at' => now(),
                        'notes' => $notes !== ''
                            ? "{$actionLabel}: {$notes}"
                            : "{$actionLabel} dari {$sourceClass->name}",
                    ]);
                }

                $counts['processed']++;
                $counts[$action]++;
            }

            if ($counts['processed'] === 0) {
                throw ValidationException::withMessages([
                    'students' => 'Pilih setidaknya satu siswa untuk diproses.',
                ]);
            }

            ActivityLog::record(
                'student.promotion.process',
                'Admin '.Auth::user()->name." memproses {$counts['processed']} siswa dari {$sourceYear->name} ({$sourceYear->semester}) ke {$targetYear->name} ({$targetYear->semester})."
            );
        });

        return redirect()
            ->route('admin.academic.promotions.index', [
                'source_year_id' => $sourceYear->id,
                'target_year_id' => $targetYear->id,
            ])
            ->with('success', "Berhasil memproses {$counts['processed']} siswa: {$counts['promote']} naik kelas, {$counts['repeat']} tinggal kelas, {$counts['move']} pindah, {$counts['graduate']} lulus, {$counts['leave']} keluar.");
    }

    private function suggestTargetClass(SchoolClass $source, Collection $targetClasses): array
    {
        if (! is_numeric($source->level)) {
            return [null, 'Tingkat kelas belum terisi angka; pilih tujuan secara manual.'];
        }

        $expectedLevel = (string) ((int) $source->level + 1);
        $sourceDepartment = $this->normalizeMetadata($source->department);
        $sourceSection = $this->normalizeMetadata($source->section);

        $candidates = $targetClasses->filter(function (SchoolClass $target) use ($expectedLevel, $sourceDepartment, $sourceSection) {
            if (! is_numeric($target->level) || (int) $target->level !== (int) $expectedLevel) {
                return false;
            }

            if ($this->normalizeMetadata($target->department) !== $sourceDepartment) {
                return false;
            }

            return $sourceSection === '' || $this->normalizeMetadata($target->section) === $sourceSection;
        })->values();

        if ($candidates->count() === 1) {
            return [$candidates->first(), null];
        }

        return [
            null,
            $candidates->isEmpty()
                ? 'Pasangan kelas tujuan tidak ditemukan; pilih tujuan secara manual.'
                : 'Ada beberapa kelas tujuan yang cocok; pilih tujuan secara manual.',
        ];
    }

    private function targetLevelMatchesAction(SchoolClass $source, SchoolClass $target, string $action): bool
    {
        if (! is_numeric($source->level) || ! is_numeric($target->level)) {
            return false;
        }

        $expectedLevel = (int) $source->level + ($action === 'promote' ? 1 : 0);

        return (int) $target->level === $expectedLevel;
    }

    private function normalizeMetadata(?string $value): string
    {
        return mb_strtolower(trim((string) $value));
    }
}
