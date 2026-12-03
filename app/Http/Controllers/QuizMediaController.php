<?php

namespace App\Http\Controllers;

use App\Models\Quiz;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class QuizMediaController extends Controller
{
    /**
     * Teacher / Admin uploads an image for a question or option.
     */
    public function uploadForTeacher(Request $request, Quiz $quiz)
    {
        $user = Auth::user();
        abort_unless(
            $user && ($user->role === 'admin' || ($user->role === 'guru' && (int) $quiz->course->teacher_id === (int) $user->id)),
            403,
            'Anda tidak memiliki akses mengunggah gambar untuk kuis ini.'
        );

        return $this->storeImage($request, $quiz);
    }

    /**
     * Enrolled student uploads an image for an essay answer during an exam.
     */
    public function uploadForStudent(Request $request, Quiz $quiz)
    {
        $user = Auth::user();
        abort_unless($user && $user->role === 'siswa', 403);

        $isEnrolled = $quiz->course->students()->where('users.id', $user->id)->exists();
        abort_unless($isEnrolled, 403, 'Anda tidak terdaftar pada kelas ini.');

        return $this->storeImage($request, $quiz);
    }

    /**
     * Serve stored quiz/answer media only to authorized users (admin, course teacher, or enrolled students).
     */
    public function show(Quiz $quiz, string $filename)
    {
        $user = Auth::user();
        abort_unless($user !== null, 403);

        $isAuthorized = $user->role === 'admin'
            || ($user->role === 'guru' && (int) $quiz->course->teacher_id === (int) $user->id)
            || ($user->role === 'siswa' && $quiz->course->students()->where('users.id', $user->id)->exists());

        abort_unless($isAuthorized, 403, 'Anda tidak memiliki izin mengakses media ujian ini.');

        $safeFilename = basename($filename);
        $relativePath = "quiz-media/{$quiz->id}/{$safeFilename}";

        if (! Storage::disk('local')->exists($relativePath)) {
            abort(404);
        }

        $fullPath = Storage::disk('local')->path($relativePath);

        return response()->file($fullPath, [
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }

    private function storeImage(Request $request, Quiz $quiz)
    {
        $request->validate([
            'image' => ['required', 'file', 'image', 'mimes:jpeg,jpg,png,gif,webp', 'max:5120'],
        ], [
            'image.required' => 'File gambar wajib dipilih.',
            'image.image' => 'File harus berupa gambar yang valid.',
            'image.mimes' => 'Format gambar harus JPEG, PNG, GIF, atau WebP.',
            'image.max' => 'Ukuran gambar maksimal 5MB.',
        ]);

        $file = $request->file('image');
        $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
        $filename = Str::uuid()->toString() . '.' . $ext;

        $file->storeAs("quiz-media/{$quiz->id}", $filename, 'local');

        return response()->json([
            'url' => route('quizzes.media.show', ['quiz' => $quiz->id, 'filename' => $filename], false),
            'filename' => $filename,
        ]);
    }
}
