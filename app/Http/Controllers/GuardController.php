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
    private const SCREEN_EVENTS = [
        'screenshot' => 'GUARD_SHOT_HINT',
        'recording' => 'GUARD_RECORD_HINT',
        'capture_menu' => 'GUARD_CAPTURE_MENU',
        'print' => 'GUARD_PRINT',
    ];

    private const WEB_APPS = [
        'chatgpt.com' => 'ChatGPT', 'chat.openai.com' => 'ChatGPT',
        'gemini.google.com' => 'Gemini', 'claude.ai' => 'Claude',
        'copilot.microsoft.com' => 'Copilot', 'perplexity.ai' => 'Perplexity',
        'web.whatsapp.com' => 'WhatsApp Web', 'web.telegram.org' => 'Telegram Web',
        'discord.com' => 'Discord Web', 'meet.google.com' => 'Google Meet',
    ];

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

    public static function requireStartProof(Quiz $quiz): void
    {
        if (!config('exam.guard')) {
            return;
        }
        self::enforce($quiz);
        $key = self::key($quiz).':start';
        $proof = request()->header('X-Guard-Start', '');
        $accepted = Cache::lock($key.':lock', 3)->get(function () use ($key, $proof) {
            if (!$proof || !hash_equals(Cache::get($key, ''), $proof)) {
                return false;
            }

            return Cache::forget($key);
        });
        abort_unless($accepted, 428, 'Konfirmasi EDUVA Guard diperlukan. Sambungkan ulang lalu coba lagi.');
    }

    public function disconnect(Quiz $quiz)
    {
        $key = self::key($quiz);
        Cache::lock($key.':grant', 3)->block(2, function () use ($key) {
            Cache::put($key.':epoch', bin2hex(random_bytes(16)), 60);
            Cache::forget($key.':start');
            $id = Cache::pull($key);
            if ($id) {
                Cache::forget('guard-live:'.$id);
                $session = ExamSession::find($id);
                if ($session && !$session->submitted_at && !$session->isExpired(0)) {
                    Cache::put('guard-off:'.$id, now()->timestamp, 86400);
                    app(ExamMonitoringService::class)->log($session, 'GUARD_OFF');
                }
            }
        });

        return response()->noContent();
    }

    public function download(Request $request)
    {
        $origin = $request->getSchemeAndHttpHost();
        abort_unless($request->isSecure() || in_array($request->getHost(), ['localhost', '127.0.0.1'], true), 403, 'Gunakan HTTPS.');
        $dir = base_path('extensions/eduva-guard/');
        $manifest = json_decode(file_get_contents($dir.'manifest.json'), true, flags: JSON_THROW_ON_ERROR);
        $hosts = in_array($request->getHost(), ['localhost', '127.0.0.1'], true)
            ? ['localhost', '127.0.0.1'] : [$request->getHost()];
        $patterns = fn ($path) => array_map(fn ($host) => $request->getScheme().'://'.$host.$path, $hosts);
        $manifest['externally_connectable']['matches'] = $patterns('/*');
        $manifest['host_permissions'] = $patterns('/*');
        $manifest['content_scripts'][0]['matches'] = $patterns('/kuis/*/kerjakan');
        $file = tempnam(sys_get_temp_dir(), 'guard');
        $zip = new ZipArchive;
        abort_unless($zip->open($file, ZipArchive::OVERWRITE) === true, 500);
        $zip->addFromString('manifest.json', json_encode($manifest, JSON_THROW_ON_ERROR));
        foreach (['sites.js', 'shield.js', 'bridge.js', 'worker.js', 'popup.html', 'popup.js'] as $name) {
            $zip->addFromString($name, str_replace('http://127.0.0.1:8000', $origin, file_get_contents($dir.$name)));
        }
        foreach (array_unique(['eduva.png', ...$manifest['icons'], ...$manifest['action']['default_icon']]) as $name) {
            abort_unless($zip->addFile($dir.$name, $name), 500);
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
        $key = self::key($quiz);
        Cache::put('challenge:'.$nonce, [$key, $active ? $session->id : 0, Cache::get($key.':epoch')], 8);

        return response()->json(['nonce' => $nonce, 'active' => $active, 'exam' => [
            'title' => $quiz->title,
            'remaining' => $active ? $session->remaining_seconds : null,
            'count' => $active ? (int) $session->violation_count : 0,
            'limit' => ExamMonitoringService::policy($quiz)['threshold'],
            'version' => '1.4.1',
            'reference' => $active ? $session->guardReference() : null,
        ]])->header('Cache-Control', 'no-store');
    }

    public function verify(Request $request, ExamMonitoringService $service)
    {
        abort_unless($request->header('Origin') === 'chrome-extension://okdcoekcjjjopclhibeoeelkgefmjckn', 403);
        $data = $request->validate([
            'nonce' => ['required', 'regex:/^[a-f0-9]{64}$/'],
            'start' => ['sometimes', 'boolean'],
            'domain' => ['nullable', 'string', 'max:253', 'regex:/^[a-z0-9.-]+$/'],
            'screen' => ['sometimes', 'array', 'list', 'max:4'],
            'screen.*' => ['required', 'string', 'distinct', \Illuminate\Validation\Rule::in(array_keys(self::SCREEN_EVENTS))],
        ]);
        $nonce = 'challenge:'.$data['nonce'];
        $grant = Cache::lock($nonce.':lock', 3)->get(fn () => Cache::pull($nonce));
        abort_unless($grant, 403);
        [$key, $id, $epoch] = $grant;
        $proof = !empty($data['start']) ? bin2hex(random_bytes(32)) : null;
        Cache::lock($key.':grant', 3)->block(2, function () use ($key, $epoch, $id, $proof, $service, $data) {
            abort_unless(Cache::get($key.':epoch') === $epoch, 409);
            if ($id) {
                DB::transaction(function () use ($id, $service, $data) {
                    $session = ExamSession::lockForUpdate()->findOrFail($id);
                    abort_if($session->submitted_at || $session->status !== 'in_progress' || $session->isExpired(0), 409);
                    $disconnected = Cache::get('guard-off:'.$id);
                    if (!Cache::has('guard-live:'.$id)) {
                        $service->log($session, 'GUARD_ON', [
                            'duration_ms' => $disconnected ? max(0, now()->timestamp - $disconnected) * 1000 : null,
                        ]);
                    }
                    if (!empty($data['domain'])) {
                        $domain = $data['domain'];
                        $app = self::WEB_APPS[preg_replace('/^www\./', '', $domain)] ?? null;
                        $service->log($session, 'GUARD_DOMAIN', [
                            'event_metadata' => array_filter(['domain' => $domain, 'app' => $app], fn ($v) => $v !== null),
                            'counted' => false,
                        ]);
                    }
                    foreach ($data['screen'] ?? [] as $signal) {
                        // A browser shortcut cannot prove an OS-level capture. No extra strike.
                        $service->log($session, self::SCREEN_EVENTS[$signal], ['counted' => false]);
                    }
                });
                Cache::forget('guard-off:'.$id);
                Cache::put('guard-live:'.$id, true, 8);
            }
            Cache::put($key, $id, 8);
            if ($proof) {
                Cache::put($key.':start', $proof, 5);
            }
        });

        return response()->json(['active' => (bool) $id, 'proof' => $proof])->header('Cache-Control', 'no-store');
    }
}
