<?php

namespace App\Services;

use App\Models\ExamSession;
use App\Models\Option;
use App\Models\Question;
use App\Models\Quiz;
use Illuminate\Support\Collection;

class QuestionPacket
{
    public static function draw(Quiz $quiz, int $student, int $attempt): Collection
    {
        $seed = "{$quiz->id}:{$student}:{$attempt}";
        $rank = fn ($kind, $id) => hash_hmac('sha256', "$seed:$kind:$id", config('app.key'));
        $questions = $quiz->questions()->with('options')->get()
            ->sortBy(fn ($q) => $rank('question', $q->id))->values();
        if ($quiz->packet_size) {
            $size = min((int) $quiz->packet_size, $questions->count());
            if ($size > 0 && $size < $questions->count()) {
                $groups = $questions->groupBy(fn ($q) => json_encode([$q->bank_topic ?? $quiz->topic, $q->difficulty, $q->type]));
                $quotas = $groups->map(fn ($group) => $size * $group->count() / $questions->count());
                $counts = $quotas->map(fn ($quota) => (int) floor($quota));
                $remainders = $quotas->map(fn ($quota) => $quota - floor($quota))->sortDesc();
                foreach ($remainders->keys()->take($size - $counts->sum()) as $key) {
                    $counts->put($key, $counts[$key] + 1);
                }
                $ids = $groups->flatMap(fn ($group, $key) => $group->take($counts[$key])->pluck('id'));
                $questions = $questions->whereIn('id', $ids)->values();
            }
        }
        foreach ($questions as $q) {
            $q->setRelation('options', $q->options->sortBy(fn ($o) => $rank('option', $o->id))->values());
        }
        return $questions;
    }

    public static function forSession(ExamSession $session): Collection
    {
        if ($session->question_packet === null) {
            return $session->quiz->questions()->with('options')->get();
        }
        return collect($session->question_packet)->map(function ($item) {
            $options = $item['options'];
            unset($item['options']);
            return (new Question)->forceFill($item)->setRelation('options', collect($options)
                ->map(fn ($option) => (new Option)->forceFill($option)));
        });
    }
}
