<?php

namespace App\Http\Controllers;

use App\Models\BankQuestion;
use App\Models\Quiz;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class QuestionBankController extends Controller
{
    private function authorizeQuiz(Quiz $quiz): void
    {
        $user = auth()->user();
        abort_unless($quiz->type === 'quiz' && ($user->role === 'admin' ||
            ($user->role === 'guru' && $quiz->course->teacher_id == $user->id)), 403);
    }

    public function index(Request $request, Quiz $quiz)
    {
        $this->authorizeQuiz($quiz);
        $entries = BankQuestion::where('course_id', $quiz->course_id)
            ->when($request->filled('topic'), fn ($q) => $q->where('topic', $request->string('topic')->toString()))
            ->when($request->filled('difficulty'), fn ($q) => $q->where('difficulty', $request->string('difficulty')->toString()))
            ->orderBy('topic')->orderBy('id')->paginate(25)->withQueryString();
        return view('kuis.bank', compact('quiz', 'entries'));
    }

    public function save(Request $request, Quiz $quiz)
    {
        $this->authorizeQuiz($quiz);
        $data = $request->validate(['ids' => 'required|array|min:1|max:500', 'ids.*' => 'integer|distinct',
            'topic' => 'required|string|max:255', 'difficulty' => 'required|in:mudah,sedang,sulit']);
        $questions = $quiz->questions()->whereKey($data['ids'])->with('options')->get();
        abort_unless($questions->count() === count($data['ids']), 422);
        DB::transaction(function () use ($questions, $quiz, $data) {
            foreach ($questions as $question) {
                $content = $question->only(['question_text', 'explanation', 'type', 'points']);
                $content['question_text'] = $this->preserveImages($quiz, $content['question_text']);
                $content['explanation'] = $this->preserveImages($quiz, $content['explanation']);
                $content['options'] = $question->options->map(fn ($o) => [
                    'option_text' => $this->preserveImages($quiz, $o->option_text), 'is_correct' => $o->is_correct,
                ])->all();
                $question->forceFill(['bank_topic' => $data['topic'], 'difficulty' => $data['difficulty']])->save();
                BankQuestion::updateOrCreate(['course_id' => $quiz->course_id, 'source_question_id' => $question->id],
                    ['content' => $content, 'topic' => $data['topic'], 'difficulty' => $data['difficulty']]);
            }
        });
        return back()->with('success', 'Soal tersimpan di bank kelas.');
    }

    private function preserveImages(Quiz $quiz, ?string $html): ?string
    {
        if ($html === null) return null;
        return preg_replace_callback('~/quiz-media/(\d+)/([\w.-]+)~', function ($match) use ($quiz) {
            $disk = Storage::disk('local');
            $source = ltrim($match[0], '/');
            if ((int) $match[1] !== (int) $quiz->id || !$disk->exists($source)) {
                throw ValidationException::withMessages(['ids' => 'Ada gambar soal yang tidak tersedia pada kuis sumber.']);
            }
            $destination = "rich-content-media/{$quiz->course_id}/bank-{$quiz->id}-{$match[2]}";
            if (!$disk->exists($destination) && !$disk->copy($source, $destination)) {
                throw ValidationException::withMessages(['ids' => 'Gambar belum berhasil disalin.']);
            }
            return '/'.$destination;
        }, $html);
    }

    public function import(Request $request, Quiz $quiz)
    {
        $this->authorizeQuiz($quiz);
        $ids = $request->validate(['ids' => 'required|array|min:1|max:500', 'ids.*' => 'integer|distinct'])['ids'];
        $entries = BankQuestion::where('course_id', $quiz->course_id)->whereKey($ids)->get();
        abort_unless($entries->count() === count($ids), 422);
        DB::transaction(function () use ($entries, $quiz) {
            Quiz::whereKey($quiz->id)->lockForUpdate()->firstOrFail();
            foreach ($entries as $entry) {
                if ($quiz->questions()->where(fn ($q) => $q->where('bank_question_id', $entry->id)
                    ->orWhere('id', $entry->source_question_id))->exists()) {
                    continue;
                }
                $question = $quiz->questions()->make(collect($entry->content)->except('options')->all());
                $question->forceFill(['bank_question_id' => $entry->id, 'bank_topic' => $entry->topic, 'difficulty' => $entry->difficulty])->save();
                $question->options()->createMany($entry->content['options']);
            }
        });
        return back()->with('success', 'Soal terpilih tersedia di kuis.');
    }

    public function configure(Request $request, Quiz $quiz)
    {
        $this->authorizeQuiz($quiz);
        $data = $request->validate(['packet_size' => ['present', 'nullable', 'integer', 'min:1', 'max:'.$quiz->questions()->count()]]);
        $quiz->forceFill($data + ['forward_only' => $request->boolean('forward_only')])->save();
        return back()->with('success', 'Jumlah soal untuk percobaan baru disimpan.');
    }
}
