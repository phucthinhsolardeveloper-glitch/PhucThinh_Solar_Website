<?php

namespace App\Console\Commands;

use App\Domain\Audit\Audit;
use App\Models\Banner;
use App\Models\PageItem;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Product;
use App\Models\SeoMeta;
use App\Support\SiteSettings;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;

/**
 * Writes a reviewed list of single CMS fields. A field is written only while it still holds the value that was
 * reviewed; one field that moved blocks the whole list. Every apply keeps a backup that --rollback reads.
 */
final class CmsFieldPatchCommand extends Command
{
    protected $signature = 'pts:cms-field-patch
        {--manifest= : Reviewed manifest (JSON), absolute or relative to the application}
        {--rollback= : Backup file written by an apply; restores the values it replaced}
        {--apply : Write; without it nothing changes}
        {--allow-production : Required to write in production}
        {--approval-ref= : Human approval reference, required to write in production}';

    protected $description = 'Preview, apply or roll back a reviewed list of CMS field changes.';

    private const BACKUP_DIR = 'app/private/cms-field-patch';

    public function handle(): int
    {
        $apply = (bool) $this->option('apply');
        $approval = trim((string) $this->option('approval-ref'));
        if ($apply && app()->environment('production') && (! $this->option('allow-production') || $approval === '')) {
            $this->error('Ghi trên production cần --allow-production và --approval-ref=<mã duyệt của người thật>.');

            return self::FAILURE;
        }
        $rollback = (string) $this->option('rollback');
        $source = $rollback !== '' ? $rollback : (string) $this->option('manifest');
        $path = str_starts_with($source, '/') ? $source : base_path($source);
        $data = $source !== '' && is_file($path) ? json_decode((string) file_get_contents($path), true) : null;
        if (! is_array($data) || ($data['schema_version'] ?? null) !== 1 || ! is_array($data['items'] ?? null) || $data['items'] === []) {
            $this->error('Cần --manifest hoặc --rollback trỏ tới file JSON schema_version=1 có items.');

            return self::FAILURE;
        }

        try {
            return DB::transaction(function () use ($data, $rollback, $apply, $approval): int {
                $changes = [];
                $blocked = 0;
                foreach ($data['items'] as $item) {
                    [$model, $current] = $this->read($item, $apply);
                    $target = $this->target($item, $current, $rollback !== '');
                    if ($target === false) {
                        $blocked++;
                        $this->warn('BLOCKED '.$item['id'].': giá trị hiện tại khác bản đã duyệt');
                    } elseif ($target === null) {
                        $this->line('NOOP '.$item['id']);
                    } else {
                        $this->line(($apply ? 'UPDATE ' : 'WOULD UPDATE ').$item['id']);
                        $changes[] = ['item' => $item, 'model' => $model, 'before' => $current, 'after' => $target[0]];
                    }
                }
                if ($blocked > 0) {
                    $this->error("Dừng: {$blocked} trường bị chặn, không ghi trường nào.");

                    return self::FAILURE;
                }
                if (! $apply || $changes === []) {
                    $this->info(($apply ? 'APPLIED' : 'DRY-RUN').': '.count($changes).' thay đổi.');

                    return self::SUCCESS;
                }
                $backup = $rollback === '' ? $this->backup($changes, $approval) : null;
                foreach ($changes as $change) {
                    $this->write($change['item'], $change['model'], $change['before'], $change['after']);
                }
                $this->info('APPLIED: '.count($changes).' thay đổi.'.($backup ? ' Backup: '.$backup : ''));

                return self::SUCCESS;
            });
        } catch (RuntimeException $e) {
            $this->error('Dừng, đã hoàn tác giao dịch: '.$e->getMessage());

            return self::FAILURE;
        } finally {
            app(SiteSettings::class)->clear();
        }
    }

    /** @return array{0: ?Model, 1: ?string} the record holding the field and its stored value */
    private function read(array $item, bool $lock): array
    {
        $type = $item['type'] ?? '';
        if ($type === 'setting') {
            $raw = DB::table('settings')->where('key', $item['key'])->when($lock, fn ($q) => $q->lockForUpdate())->value('value');

            $decoded = $raw === null ? null : json_decode((string) $raw, true);

            // A setting kept as a list (the search synonym groups) is compared as its canonical JSON text.
            return [null, is_array($decoded) ? $this->canonical($decoded) : ($decoded === null ? null : (string) $decoded)];
        }
        $query = match ($type) {
            'seo' => $this->seoQuery($item),
            'product_name' => Product::query()->whereKey($item['product_id'])->where('slug', $item['slug']),
            'page_item' => PageItem::query()->whereKey($item['item_id'])->where('section', $item['section']),
            'banner' => $item['field'] === 'image' ? Banner::query()->whereKey($item['banner_id'])->where('placement', $item['placement'])
                : throw new RuntimeException($item['id'].': trường banner không hỗ trợ'),
            default => throw new RuntimeException($item['id'].': loại trường không hỗ trợ'),
        };
        $model = $query->when($lock, fn ($q) => $q->lockForUpdate())->first()
            ?? $this->emptySeoRow($item)
            ?? throw new RuntimeException($item['id'].': không tìm thấy bản ghi (hoặc slug đã đổi)');
        $value = $model->getAttribute($type === 'product_name' ? 'name' : $item['field']);

        return [$model, $value === null ? null : (string) $value];
    }

    private function seoQuery(array $item): mixed
    {
        // The share picture is only patched on page rows, never on a product or category.
        // "keywords" is the topic list of the page (meta keywords, product suggestions for articles), never a ranking lever.
        $fields = isset($item['page']) ? ['title', 'description', 'keywords', 'image'] : ['title', 'description', 'keywords'];
        if (! in_array($item['field'], $fields, true)) {
            throw new RuntimeException($item['id'].': trường SEO không hỗ trợ');
        }
        if (isset($item['page'])) {
            return SeoMeta::query()->where('page', $item['page']);
        }
        [$class, $id] = $this->seoOwner($item);

        return SeoMeta::query()->where('owner_type', $class)->where('owner_id', $id);
    }

    /** @return array{0: string, 1: int} the record a non-page SEO row belongs to, found by id and address together */
    private function seoOwner(array $item): array
    {
        // A solution group ("Hộ gia đình", "Doanh nghiệp") keeps its SEO on the post category row.
        [$table, $class, $where] = match (true) {
            isset($item['product_id']) => ['products', Product::class, ['id' => $item['product_id'], 'slug' => $item['slug']]],
            isset($item['post_id']) => ['posts', Post::class, ['id' => $item['post_id'], 'slug' => $item['slug']]],
            isset($item['post_category_id']) => ['post_categories', PostCategory::class, ['id' => $item['post_category_id'], 'slug' => $item['slug'], 'kind' => 'solution']],
            default => ['categories', 'App\\Models\\Category', ['slug' => $item['category'], 'parent_id' => null]],
        };
        $id = DB::table($table)->where($where)->value('id') ?? throw new RuntimeException($item['id'].': không tìm thấy chủ sở hữu SEO');

        return [$class, (int) $id];
    }

    /** An article saved without SEO fields has no row yet; one is made when the reviewed value was empty. */
    private function emptySeoRow(array $item): ?SeoMeta
    {
        if (($item['type'] ?? '') !== 'seo' || ! isset($item['post_id']) || (string) ($item['before'] ?? '') !== '') {
            return null;
        }
        [$class, $id] = $this->seoOwner($item);

        return new SeoMeta(['owner_type' => $class, 'owner_id' => $id]);
    }

    /**
     * What to write: null when the field already holds the wanted value, false when it holds something else
     * than the reviewed one, otherwise a one-element list with the new value (which may itself be null).
     *
     * @return array{0: ?string}|false|null
     */
    private function target(array $item, ?string $current, bool $rollback): array|false|null
    {
        foreach (['before', 'after'] as $side) {
            if (is_array($item[$side] ?? null)) {
                $item[$side] = $this->canonical($item[$side]);
            }
        }
        // An empty box is stored as NULL or '' depending on how it was last saved.
        $same = fn (?string $a, ?string $b): bool => (string) $a === (string) $b;
        if ($rollback) {
            return $same($current, $item['before']) ? null : ($same($current, $item['after']) ? [$item['before']] : false);
        }
        if (array_key_exists('remove', $item)) {
            $hash = hash('sha256', (string) $current);
            if ($hash === $item['after_sha256']) {
                return null;
            }
            $next = str_replace($item['remove'], '', (string) $current);

            return $hash === $item['before_sha256'] && hash('sha256', $next) === $item['after_sha256'] ? [$next] : false;
        }
        if ($same($current, $item['after'])) {
            return null;
        }

        return $same($current, $item['before']) ? [$item['after']] : false;
    }

    private function write(array $item, ?Model $model, ?string $before, ?string $after): void
    {
        if ($item['type'] === 'setting') {
            $value = ($item['format'] ?? '') === 'json' && $after !== null ? json_decode($after, true) : $after;
            $row = DB::table('settings')->where('key', $item['key']);
            $row->exists()
                ? $row->update(['value' => json_encode($value, JSON_UNESCAPED_UNICODE), 'updated_at' => now()])
                : DB::table('settings')->insert(['key' => $item['key'], 'value' => json_encode($value, JSON_UNESCAPED_UNICODE), 'created_at' => now(), 'updated_at' => now()]);
            Audit::record('settings.update', 'Settings', null, [$item['key'] => $before], [$item['key'] => $after]);

            return;
        }
        // Two fields of one article without a row yet: the first write made it.
        if ($model !== null && ! $model->exists && $model instanceof SeoMeta) {
            $model = SeoMeta::query()->where('owner_type', $model->owner_type)->where('owner_id', $model->owner_id)->first() ?? $model;
        }
        $field = $item['type'] === 'product_name' ? 'name' : $item['field'];
        $slug = $model->getAttribute('slug');
        $model->setAttribute($field, $after);
        $model->save();
        $stored = $model->fresh();
        // Model hooks may rewrite what was typed; the reviewed value is the only acceptable result.
        if ((string) $stored->getAttribute($field) !== (string) $after || $stored->getAttribute('slug') !== $slug) {
            throw new RuntimeException($item['id'].': giá trị lưu khác bản đã duyệt');
        }
    }

    /** @param array<mixed> $value */
    private function canonical(array $value): string
    {
        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    /** @param list<array{item: array, before: ?string, after: ?string}> $changes */
    private function backup(array $changes, string $approval): string
    {
        $directory = storage_path(self::BACKUP_DIR);
        File::ensureDirectoryExists($directory, 0700);
        $path = $directory.'/'.now()->format('Ymd-His').'-'.bin2hex(random_bytes(3)).'.json';
        $items = array_map(fn (array $c): array => array_merge(array_diff_key($c['item'], array_flip(['remove', 'before_sha256', 'after_sha256'])),
            ['before' => $c['before'], 'after' => $c['after']]), $changes);
        $json = json_encode(['schema_version' => 1, 'created_at' => now()->toIso8601String(), 'approval_ref' => $approval, 'items' => $items],
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        if (File::put($path, $json, true) === false) {
            throw new RuntimeException('không ghi được backup');
        }
        chmod($path, 0600);

        return $path;
    }
}
