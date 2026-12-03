<?php

namespace App\Console\Commands;

use App\Services\DemoDataTracker;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use LogicException;

class DemoClearCommand extends Command
{
    protected $signature = 'demo:clear {--force : Skip the confirmation prompt}';

    protected $description = 'Safely remove records created by the EDUVA demo generator';

    public function handle(DemoDataTracker $tracker): int
    {
        if ($this->laravel->environment('production')) {
            $this->error('Perintah demo dinonaktifkan pada environment production.');

            return self::FAILURE;
        }

        if (! Schema::hasTable(DemoDataTracker::REGISTRY_TABLE)) {
            $this->error('Tabel pelacakan demo belum tersedia. Tidak ada data yang dihapus.');

            return self::FAILURE;
        }

        $plan = $tracker->clearPlan();
        $this->table(
            ['Jenis data', 'Akan dihapus'],
            $plan['counts']
                ->map(fn ($total, $table) => [$table, $total])
                ->values()
                ->all()
        );
        $this->info('Total record demo yang akan dihapus: '.$plan['records']->count());

        if ($plan['blockers']->isNotEmpty()) {
            $this->showBlockers($plan['blockers']);

            return self::FAILURE;
        }

        if ($plan['records']->isEmpty()) {
            $this->info('Tidak ada data demo yang perlu dihapus.');

            return self::SUCCESS;
        }

        if (! $this->option('force') && ! $this->confirm('Hapus seluruh record yang tercatat sebagai data demo?', false)) {
            $this->comment('Penghapusan dibatalkan. Tidak ada data yang diubah.');

            return self::SUCCESS;
        }

        try {
            $deleted = $tracker->clear();
        } catch (LogicException $exception) {
            $this->error($exception->getMessage());
            $updatedPlan = $tracker->clearPlan();
            if ($updatedPlan['blockers']->isNotEmpty()) {
                $this->showBlockers($updatedPlan['blockers']);
            }

            return self::FAILURE;
        }

        $this->info("Selesai. {$deleted} record demo berhasil dihapus.");

        return self::SUCCESS;
    }

    private function showBlockers(Collection $blockers): void
    {
        $this->error('Penghapusan dibatalkan karena data demo memiliki relasi yang tidak aman; tidak ada record yang dihapus.');
        $this->table(
            ['Record demo', 'Tabel terkait', 'Kolom FK', 'ID record terkait'],
            $blockers->take(10)
                ->map(fn ($blocker) => [
                    $blocker['record'],
                    $blocker['referenced_by'],
                    $blocker['foreign_key'],
                    $blocker['child_id'] ?? '-',
                ])
                ->all()
        );
        $this->line('Periksa relasi tersebut. Data non-demo tidak akan dihapus, termasuk saat --force digunakan.');
    }
}
