<?php

namespace App\Services;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use LogicException;

class DemoDataTracker
{
    public const REGISTRY_TABLE = 'demo_generated_records';

    private const TRACKABLE_TABLES = [
        'academic_years',
        'users',
        'school_classes',
        'student_class_histories',
        'courses',
        'teacher_class_assignments',
        'course_user',
        'materials',
        'announcements',
        'attendances',
        'attendance_logs',
        'quizzes',
        'questions',
        'options',
        'exam_sessions',
        'submissions',
        'exam_logs',
        'exam_client_instances',
        'exam_attempt_windows',
        'exam_monitoring_reviews',
        'ai_conversations',
        'ai_messages',
        'ai_evaluations',
    ];

    /**
     * @param  class-string<Model>  $modelClass
     */
    public function model(string $key, string $modelClass, Closure $create): Model
    {
        $expectedTable = (new $modelClass)->getTable();
        $this->assertTrackable($expectedTable);
        $tracked = DB::table(self::REGISTRY_TABLE)->where('record_key', $key)->first();

        if ($tracked) {
            $this->assertTrackable($tracked->table_name);
            if ($tracked->table_name !== $expectedTable) {
                throw new LogicException("Demo record key [{$key}] points to an unexpected table.");
            }

            $model = $modelClass::query()->find($tracked->record_id);

            if ($model) {
                return $model;
            }

            DB::table(self::REGISTRY_TABLE)->where('id', $tracked->id)->delete();
        }

        $model = $create();

        if (! $model instanceof $modelClass) {
            throw new LogicException("Factory for demo record [{$key}] returned an unexpected model.");
        }

        $this->track($key, $model);

        return $model;
    }

    public function track(string $key, Model $model): void
    {
        $table = $model->getTable();
        $this->assertTrackable($table);

        $this->register($key, $table, $model->getKey());
    }

    public function trackAuthenticatedRecord(string $key, string $table, int|string $recordId): void
    {
        $this->assertTrackable($table);
        $actorId = Auth::id();
        if (! $actorId || ! $this->isDemoRecord('users', $actorId)) {
            return;
        }

        if (! Schema::hasTable($table) || ! DB::table($table)->where('id', $recordId)->exists()) {
            throw new LogicException("Cannot track missing demo activity [{$table}:{$recordId}].");
        }

        $this->register($key, $table, $recordId);
    }

    private function register(string $key, string $table, int|string $recordId): void
    {
        $existing = DB::table(self::REGISTRY_TABLE)->where('record_key', $key)->first();
        if ($existing) {
            if ($existing->table_name === $table && (int) $existing->record_id === (int) $recordId) {
                return;
            }

            throw new LogicException("Demo record key [{$key}] is already assigned.");
        }

        if (DB::table(self::REGISTRY_TABLE)->where('table_name', $table)->where('record_id', $recordId)->exists()) {
            return;
        }

        DB::table(self::REGISTRY_TABLE)->insert([
            'record_key' => $key,
            'table_name' => $table,
            'record_id' => $recordId,
            'created_at' => now(),
        ]);
    }

    public function trackAuthenticatedActivity(Model $model): void
    {
        $table = $model->getTable();
        if (! in_array($table, self::TRACKABLE_TABLES, true) || ! Schema::hasTable(self::REGISTRY_TABLE)) {
            return;
        }

        $actorId = Auth::id();
        if (! $actorId || ! $this->isDemoRecord('users', $actorId)) {
            return;
        }

        $this->track("demo:activity:{$table}:{$model->getKey()}", $model);
    }

    public function pivot(string $key, string $table, array $attributes): void
    {
        $this->assertTrackable($table);
        $tracked = DB::table(self::REGISTRY_TABLE)->where('record_key', $key)->first();

        if ($tracked) {
            if ($tracked->table_name !== $table) {
                throw new LogicException("Demo pivot key [{$key}] points to an unexpected table.");
            }

            if (DB::table($table)->where('id', $tracked->record_id)->exists()) {
                return;
            }
        }

        if ($tracked) {
            DB::table(self::REGISTRY_TABLE)->where('id', $tracked->id)->delete();
        }

        $now = now();
        $id = DB::table($table)->insertGetId(array_merge($attributes, [
            'created_at' => $now,
            'updated_at' => $now,
        ]));

        DB::table(self::REGISTRY_TABLE)->insert([
            'record_key' => $key,
            'table_name' => $table,
            'record_id' => $id,
            'created_at' => $now,
        ]);
    }

    /**
     * @return array{records: Collection, blockers: Collection, counts: Collection}
     */
    public function clearPlan(): array
    {
        $records = $this->existingRecords();
        $records = $this->discoverOwnedActivities($records);
        $registered = $records->keyBy(fn ($record) => $this->identity($record->table_name, $record->record_id));
        $foreignKeys = $this->foreignKeysByParent();
        $blockers = collect();

        foreach ($records as $record) {
            foreach ($foreignKeys[$record->table_name] ?? [] as $foreignKey) {
                $foreignIndex = array_search('id', $foreignKey['foreign_columns'], true);

                if ($foreignIndex === false || ! isset($foreignKey['columns'][$foreignIndex])) {
                    continue;
                }

                $childTable = $foreignKey['table'];
                $childColumn = $foreignKey['columns'][$foreignIndex];
                $childHasId = Schema::hasColumn($childTable, 'id');
                $columns = $childHasId ? ['id'] : [$childColumn];
                $children = DB::table($childTable)
                    ->where($childColumn, $record->record_id)
                    ->get($columns);

                foreach ($children as $child) {
                    $childIsTracked = $childHasId
                        && $registered->has($this->identity($childTable, $child->id));
                    $willNullOnDelete = strtolower($foreignKey['on_delete'] ?? '') === 'set null';

                    if (! $childIsTracked && ! $willNullOnDelete) {
                        $blockers->push([
                            'record' => $this->identity($record->table_name, $record->record_id),
                            'referenced_by' => $childTable,
                            'foreign_key' => $childColumn,
                            'child_id' => $childHasId ? $child->id : null,
                        ]);
                    }
                }
            }
        }

        return [
            'records' => $records,
            'blockers' => $blockers->unique(fn ($item) => $item['record'].'|'.$item['referenced_by'].'|'.$item['child_id'].'|'.$item['foreign_key'])->values(),
            'counts' => $records->countBy('table_name')->sortKeys(),
        ];
    }

    public function clear(): int
    {
        return DB::transaction(function () {
            $plan = $this->clearPlan();

            if ($plan['blockers']->isNotEmpty()) {
                throw new LogicException('Data demo terhubung dengan data non-demo. Tidak ada data yang dihapus.');
            }

            $this->registerDiscoveredActivities($plan['records']);
            $plan = $this->clearPlan();

            if ($plan['blockers']->isNotEmpty()) {
                throw new LogicException('Relasi data berubah saat penghapusan disiapkan. Tidak ada data yang dihapus.');
            }

            $records = $plan['records']->keyBy(fn ($record) => $this->identity($record->table_name, $record->record_id));
            $foreignKeys = $this->foreignKeysByParent();
            $deleted = 0;

            while ($records->isNotEmpty()) {
                $leaves = collect();

                foreach ($records as $identity => $record) {
                    $hasTrackedChildren = false;

                    foreach ($foreignKeys[$record->table_name] ?? [] as $foreignKey) {
                        $foreignIndex = array_search('id', $foreignKey['foreign_columns'], true);

                        if ($foreignIndex === false || ! isset($foreignKey['columns'][$foreignIndex])) {
                            continue;
                        }

                        $childTable = $foreignKey['table'];
                        $childColumn = $foreignKey['columns'][$foreignIndex];

                        if (! Schema::hasColumn($childTable, 'id')) {
                            continue;
                        }

                        foreach (DB::table($childTable)->where($childColumn, $record->record_id)->pluck('id') as $childId) {
                            if ($records->has($this->identity($childTable, $childId))) {
                                $hasTrackedChildren = true;
                                break 2;
                            }
                        }
                    }

                    if (! $hasTrackedChildren) {
                        $leaves->put($identity, $record);
                    }
                }

                if ($leaves->isEmpty()) {
                    throw new LogicException('Relasi demo membentuk siklus; penghapusan dibatalkan demi keamanan.');
                }

                foreach ($leaves as $identity => $record) {
                    DB::table($record->table_name)->where('id', $record->record_id)->delete();
                    DB::table(self::REGISTRY_TABLE)->where('table_name', $record->table_name)->where('record_id', $record->record_id)->delete();
                    $records->forget($identity);
                    $deleted++;
                }
            }

            DB::table(self::REGISTRY_TABLE)->whereNotIn('id', $plan['records']->pluck('id'))->delete();

            return $deleted;
        });
    }

    public function countByTable(): Collection
    {
        return $this->existingRecords()->countBy('table_name')->sortKeys();
    }

    private function existingRecords(): Collection
    {
        return DB::table(self::REGISTRY_TABLE)->orderByDesc('id')->get()
            ->filter(function ($record) {
                $this->assertTrackable($record->table_name);

                return Schema::hasTable($record->table_name)
                    && Schema::hasColumn($record->table_name, 'id')
                    && DB::table($record->table_name)->where('id', $record->record_id)->exists();
            })
            ->values();
    }

    private function foreignKeysByParent(): array
    {
        $foreignKeys = [];

        foreach (Schema::getTables() as $table) {
            $childTable = $table['name'];

            if ($childTable === self::REGISTRY_TABLE) {
                continue;
            }

            foreach (Schema::getForeignKeys($childTable) as $foreignKey) {
                $foreignKeys[$foreignKey['foreign_table']][] = array_merge($foreignKey, ['table' => $childTable]);
            }
        }

        return $foreignKeys;
    }

    private function discoverOwnedActivities(Collection $records): Collection
    {
        $ids = $records->groupBy('table_name')
            ->map(fn (Collection $tableRecords) => $tableRecords->pluck('record_id')->map(fn ($id) => (int) $id)->all())
            ->all();
        $discovered = collect();

        $add = function (string $table, Closure $filter) use (&$ids, $discovered): void {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'id')) {
                return;
            }

            $query = DB::table($table);
            $filter($query, $ids);

            foreach ($query->pluck('id') as $id) {
                $id = (int) $id;
                if (in_array($id, $ids[$table] ?? [], true)) {
                    continue;
                }

                $ids[$table][] = $id;
                $discovered->push((object) [
                    'id' => null,
                    'record_key' => "demo:activity:{$table}:{$id}",
                    'table_name' => $table,
                    'record_id' => $id,
                    'created_at' => now(),
                ]);
            }
        };
        $hasDemoIds = function (string $table) use (&$ids): bool {
            return ! empty($ids[$table] ?? []);
        };
        $whereDemo = function (Builder $query, string $table, string $column) use (&$ids): void {
            if (! empty($ids[$table] ?? []) && Schema::hasColumn($query->from, $column)) {
                $query->whereIn($column, $ids[$table]);
            } else {
                $query->whereRaw('1 = 0');
            }
        };

        // Backfill only rows whose user_id is the explicit owner of an interaction.
        $add('announcements', function (Builder $query) use ($whereDemo): void {
            $whereDemo($query, 'users', 'user_id');
        });
        $add('exam_sessions', function (Builder $query) use ($whereDemo): void {
            $whereDemo($query, 'users', 'user_id');
        });
        $add('submissions', function (Builder $query) use ($whereDemo): void {
            $whereDemo($query, 'users', 'user_id');
        });
        $add('exam_logs', function (Builder $query) use ($whereDemo): void {
            $whereDemo($query, 'users', 'user_id');
        });
        $add('ai_conversations', function (Builder $query) use ($whereDemo): void {
            $whereDemo($query, 'users', 'user_id');
        });
        $add('ai_messages', function (Builder $query) use ($whereDemo): void {
            $whereDemo($query, 'ai_conversations', 'conversation_id');
        });
        $add('ai_evaluations', function (Builder $query) use ($whereDemo): void {
            $whereDemo($query, 'users', 'user_id');
            $whereDemo($query, 'ai_conversations', 'conversation_id');
        });
        $add('exam_client_instances', function (Builder $query) use ($whereDemo): void {
            $whereDemo($query, 'exam_sessions', 'exam_session_id');
        });
        $add('exam_monitoring_reviews', function (Builder $query) use ($whereDemo, $hasDemoIds, &$ids): void {
            $hasReviewer = $hasDemoIds('users') && Schema::hasColumn($query->from, 'reviewed_by');
            $hasRelatedLog = $hasDemoIds('exam_logs') && Schema::hasColumn($query->from, 'exam_log_id');
            if (! $hasReviewer && ! $hasRelatedLog) {
                $query->whereRaw('1 = 0');

                return;
            }

            $query->where(function (Builder $related) use ($whereDemo, $hasReviewer, $hasRelatedLog, &$ids): void {
                if ($hasReviewer) {
                    $whereDemo($related, 'users', 'reviewed_by');
                }
                if ($hasRelatedLog) {
                    $method = $hasReviewer ? 'orWhereIn' : 'whereIn';
                    $related->{$method}('exam_log_id', $ids['exam_logs']);
                }
            });
        });

        return $discovered->isEmpty() ? $records : $records->concat($discovered)->values();
    }

    private function registerDiscoveredActivities(Collection $records): void
    {
        foreach ($records->whereNull('id') as $record) {
            $existing = DB::table(self::REGISTRY_TABLE)
                ->where('table_name', $record->table_name)
                ->where('record_id', $record->record_id)
                ->exists();
            if ($existing) {
                continue;
            }

            DB::table(self::REGISTRY_TABLE)->insert([
                'record_key' => $record->record_key,
                'table_name' => $record->table_name,
                'record_id' => $record->record_id,
                'created_at' => now(),
            ]);
        }
    }

    private function isDemoRecord(string $table, mixed $id): bool
    {
        return $id !== null
            && Schema::hasTable(self::REGISTRY_TABLE)
            && DB::table(self::REGISTRY_TABLE)
                ->where('table_name', $table)
                ->where('record_id', $id)
                ->exists();
    }

    private function assertTrackable(string $table): void
    {
        if (! in_array($table, self::TRACKABLE_TABLES, true)) {
            throw new LogicException("Table [{$table}] is not allowed in the demo data registry.");
        }
    }

    private function identity(string $table, int|string $id): string
    {
        return "{$table}:{$id}";
    }
}
