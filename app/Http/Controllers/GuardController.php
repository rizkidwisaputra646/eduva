<?php

namespace App\Http\Controllers;

use App\Models\ExamSession;
use App\Models\Quiz;
use App\Services\ExamMonitoringService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use ZipArchive;

class GuardController extends Controller
{
    public static function key(Quiz $quiz): string
    {
        return 'guard:'.hash('sha256', session()->getId().':'.auth()->id().':'.$quiz->id);
    }

    public static function ready(Quiz $quiz): bool
    {
        return ! config('exam.guard') || Cache::has(self::key($quiz));
    }

    public static function enforce(Quiz $quiz): void
    {
        abort_unless(self::ready($quiz), 428, 'Hubungkan kembali EDUVA Guard di Chrome dan muat ulang halaman.');
    }

    public function download(Request $request)
    {
        $origin = $request->getSchemeAndHttpHost();
        abort_unless($request->isSecure() || in_array($request->getHost(), ['localhost', '127.0.0.1'], true), 403, 'Gunakan HTTPS.');
        $dir = base_path('extensions/eduva-guard/');
        $manifest = json_decode(file_get_contents($dir.'manifest.json'), true, flags: JSON_THROW_ON_ERROR);
        $host = $request->getScheme().'://'.$request->getHost();
        $manifest['host_permissions'] = [$host.'/*'];
        $manifest['content_scripts'][0]['matches'] = [$host.'/kuis/*/kerjakan'];
        $file = tempnam(sys_get_temp_dir(), 'guard');
        $zip = new ZipArchive;
        abort_unless($zip->open($file, ZipArchive::OVERWRITE) === true, 500);
        $zip->addFromString('manifest.json', json_encode($manifest, JSON_THROW_ON_ERROR));
        foreach (['bridge.js', 'worker.js', 'popup.html', 'popup.js'] as $name) {
            $zip->addFromString($name, str_replace('http://127.0.0.1:8000', $origin, file_get_contents($dir.$name)));
        }
        abort_unless($zip->close(), 500);

        return response()->download($file, 'EDUVA-Guard.zip')->deleteFileAfterSend();
    }

    public function challenge(Request $request, Quiz $quiz, ExamMonitoringService $service)
    {
        $service->eligible($quiz);
        abort_unless(($request->user()->is_active ?? $request->user()->fresh()?->is_active) && preg_match('/Chrome\/\d+/', $request->userAgent())
            && !preg_match('/Mobile|Android|Edg\/|OPR\//', $request->userAgent()), 403);
        $nonce = bin2hex(random_bytes(32));
        $session = $quiz->examSessions()->where('user_id', auth()->id())->latest('id')->first();
        $active = $session && !$session->submitted_at && $session->status === 'in_progress' && !$session->isExpired(0);
        Cache::put('challenge:'.$nonce, [self::key($quiz), $active ? $session->id : null], 10);

        return response()->json(['nonce' => $nonce, 'active' => $active])->header('Cache-Control', 'no-store');
    }

    public function verify(Request $request, ExamMonitoringService $service)
    {
        abort_unless($request->header('Origin') === 'chrome-extension://okdcoekcjjjopclhibeoeelkgefmjckn', 403);
        $data = $request->validate([
            'nonce' => ['required', 'regex:/^[a-f0-9]{64}$/'],
            'domain' => ['nullable', 'string', 'max:253', 'regex:/^[a-z0-9.-]+$/'],
        ]);
        $nonce = 'challenge:'.$data['nonce'];
        $grant = Cache::lock($nonce.':lock', 3)->get(fn () => Cache::pull($nonce));
        abort_unless($grant, 403);
        [$key, $id] = $grant;
        if ($id) {
            DB::transaction(function () use ($id, $service, $data) {
                $s = ExamSession::lockForUpdate()->findOrFail($id);
                abort_if($s->submitted_at || $s->status !== 'in_progress' || $s->isExpired(0), 409);
                if (!empty($data['domain'])) {
                    $service->log($s, 'GUARD_DOMAIN', ['event_metadata' => ['domain' => $data['domain']], 'counted' => false]);
                }
            });
            Cache::put('guard-live:'.$id, true, 16);
        }
        Cache::put($key, true, 16);

        return response()->json(['active' => (bool) $id]);
    }
}
