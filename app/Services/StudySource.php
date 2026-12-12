<?php

namespace App\Services;

use App\Models\Material;
use Illuminate\Support\Facades\Storage;

class StudySource
{
    public function read(Material $material): string
    {
        $text = html_entity_decode(strip_tags((string) $material->content));
        $disk = Storage::disk('public');
        if ($material->file_path && $disk->exists($material->file_path)) {
            $document = app(DocumentTextExtractor::class)->extract($disk->path($material->file_path));
            if ($document['success']) {
                $text .= "\n".$document['text'];
            }
        }

        return mb_substr(trim($text), 0, 16000);
    }
}
