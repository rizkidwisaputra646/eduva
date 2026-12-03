<?php

namespace App\Http\Controllers;

use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class RichContentMediaController extends Controller
{
    public function upload(Request $request, Course $course)
    {
        $user = Auth::user();
        abort_unless(
            $user && ($user->role === 'admin' || ($user->role === 'guru' && (int) $course->teacher_id === (int) $user->id)),
            403,
            'Anda tidak memiliki akses mengunggah media untuk kelas ini.'
        );

        $request->validate([
            'image' => ['required', 'file', 'image', 'mimes:jpeg,jpg,png,gif,webp', 'max:5120'],
        ], [
            'image.required' => 'File gambar wajib dipilih.',
            'image.image' => 'File harus berupa gambar yang valid.',
            'image.mimes' => 'Format gambar harus JPEG, PNG, GIF, atau WebP.',
            'image.max' => 'Ukuran gambar maksimal 5MB.',
        ]);

        $file = $request->file('image');
        $extension = strtolower($file->getClientOriginalExtension() ?: 'png');
        $filename = Str::uuid()->toString().'.'.$extension;
        $file->storeAs("rich-content-media/{$course->id}", $filename, 'local');

        return response()->json([
            'url' => route('courses.rich-content-media.show', [
                'course' => $course->id,
                'filename' => $filename,
            ], false),
            'filename' => $filename,
        ]);
    }

    public function show(Course $course, string $filename)
    {
        $user = Auth::user();
        abort_unless($user !== null, 403);

        $isAuthorized = $user->role === 'admin'
            || ($user->role === 'guru' && (int) $course->teacher_id === (int) $user->id)
            || ($user->role === 'siswa' && $course->students()->where('users.id', $user->id)->exists());

        abort_unless($isAuthorized, 403, 'Anda tidak memiliki izin mengakses media kelas ini.');

        $safeFilename = basename($filename);
        $relativePath = "rich-content-media/{$course->id}/{$safeFilename}";
        abort_unless(Storage::disk('local')->exists($relativePath), 404);

        return response()->file(Storage::disk('local')->path($relativePath), [
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }
}
