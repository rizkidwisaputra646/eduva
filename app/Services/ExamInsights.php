<?php

namespace App\Services;

use App\Models\Quiz;
use App\Models\Submission;
use Illuminate\Support\Collection;

class ExamInsights
{
    // Compare sets of consecutive word triples. Do not send answers to third parties.
    private function phrases(string $answer): array
    {
        $words = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower(strip_tags($answer)), -1, PREG_SPLIT_NO_EMPTY);
        if (count($words) < 20) {
            return [];
        }
        $set = [];
        for ($i = 2; $i < count($words); $i++) {
            $set[$words[$i-2].' '.$words[$i-1].' '.$words[$i]] = true;
        }

        return $set;
    }

    public function report(Quiz $quiz, Collection $sessions): array
    {
        $findings = [];
        $index = [];
        $durations = [];
        $selected = $sessions->keyBy('id');
        $records = Submission::where('quiz_id', $quiz->id)->whereNotNull('exam_session_id')
            ->with('examSession:id,started_at,submitted_at')->orderBy('id')->lazyById(100);
        foreach ($records as $record) {
            $session = $record->examSession;
            if (!$session?->submitted_at || !$session->started_at) {
                continue;
            }
            $durations[$session->id] = $session->started_at->diffInSeconds($session->submitted_at);
            foreach ($record->answers ?? [] as $answer) {
                if (($answer['type'] ?? null) !== 'essay' || empty($answer['question_id'])) {
                    continue;
                }
                $words = $this->phrases((string) ($answer['text_answer'] ?? ''));
                if (!$words) {
                    continue;
                }
                $question = $answer['question_id'];
                foreach ($index[$question] ?? [] as $id => [$student, $other]) {
                    if ($student === $record->user_id || (!$selected->has($id) && !$selected->has($session->id))) {
                        continue;
                    }
                    $common = count(array_intersect_key($words, $other));
                    $percent = 100 * $common / (count($words) + count($other) - $common);
                    if ($percent >= 75) {
                        foreach ([$id => $session->id, $session->id => $id] as $current => $peer) {
                            if ($selected->has($current)) {
                                $findings[$current][] = 'Soal #'.$question.' memiliki '.round($percent).'% kemiripan frasa dengan sesi #'.$peer.'.';
                            }
                        }
                    }
                }
                $index[$question][$session->id] = [$record->user_id, $words];
            }
        }
        if (count($durations) >= 5) {
            $median = collect($durations)->median();
            foreach ($durations as $id => $seconds) {
                if ($selected->has($id) && $seconds < $median / 4) {
                    $findings[$id][] = 'Durasi '.round($seconds).' detik. Median ujian '.round($median).' detik.';
                }
            }
        }

        return $findings;
    }
}
