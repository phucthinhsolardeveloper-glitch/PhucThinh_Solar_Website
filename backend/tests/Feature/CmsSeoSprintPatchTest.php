<?php

use App\Models\SeoMeta;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

uses(DatabaseTransactions::class);

const SEO_SPRINT_PATCH = 'resources/cms-patch/2026-12-02-seo-sprint.json';

function seoSprintItems(): array
{
    return json_decode(file_get_contents(base_path(SEO_SPRINT_PATCH)), true)['items'];
}

/** Puts the records in the state the manifest was reviewed in. */
function arrangeSeoSprint(): void
{
    foreach (seoSprintItems() as $item) {
        if ($item['type'] === 'product_name') {
            DB::table('products')->where('slug', $item['slug'])->where('id', '<>', $item['product_id'])->delete();
            DB::table('products')->updateOrInsert(['id' => $item['product_id']], ['slug' => $item['slug'], 'name' => $item['before'], 'code' => 'SPRINT-'.$item['product_id']]);

            continue;
        }
        $id = DB::table('categories')->where('slug', $item['category'])->whereNull('parent_id')->value('id')
            ?? DB::table('categories')->insertGetId(['slug' => $item['category'], 'name' => $item['category'], 'depth' => 0, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('seo_metas')->updateOrInsert(['owner_type' => 'App\\Models\\Category', 'owner_id' => $id], [$item['field'] => $item['before']]);
    }
}

function seoSprintState(): string
{
    $ids = collect(seoSprintItems())->where('type', 'product_name')->pluck('product_id')->all();

    return DB::table('products')->whereIn('id', $ids)->orderBy('id')->get(['id', 'name', 'slug'])->toJson()
        .SeoMeta::query()->where('owner_type', 'App\\Models\\Category')->orderBy('id')->get(['id', 'title'])->toJson();
}

beforeEach(function () {
    File::deleteDirectory(storage_path('app/private/cms-field-patch'));
    arrangeSeoSprint();
});

it('replaces shouting titles with sentence case and keeps every figure and brand of the original', function () {
    $items = collect(seoSprintItems());
    expect($items)->toHaveCount(13);
    foreach ($items->where('type', 'seo') as $item) {
        expect(mb_strlen($item['after']))->toBeLessThanOrEqual(60)
            ->and($item['after'])->not->toBe(mb_strtoupper($item['after']))
            ->and(preg_match('/[A-ZÀ-Ỹ]{4,}/u', $item['after']))->toBe(0);
    }
    foreach ($items->where('type', 'product_name') as $item) {
        expect($item['after'])->not->toContain('MẶT KÍNH')->not->toContain('TRÀN VIỀN')
            ->and(preg_replace('/\s+/u', '', mb_strtolower(str_replace('WP', 'Wp', $item['before']))))
            ->toBe(preg_replace('/\s+/u', '', mb_strtolower($item['after'])));
    }
});

it('previews, applies once, repeats as a no-op and rolls back', function () {
    $before = seoSprintState();
    $manifest = base_path(SEO_SPRINT_PATCH);

    expect(Artisan::call('pts:cms-field-patch', ['--manifest' => $manifest]))->toBe(0)->and(seoSprintState())->toBe($before);
    expect(Artisan::call('pts:cms-field-patch', ['--manifest' => $manifest, '--apply' => true]))->toBe(0);
    $after = seoSprintState();
    expect($after)->not->toBe($before)->and(DB::table('products')->where('id', 740)->value('name'))->toBe('Tấm pin năng lượng mặt trời LONGi 540Wp - 2 mặt kính')
        ->and(DB::table('products')->where('id', 740)->value('slug'))->toBe('tam-pin-nang-luong-mat-troi-longi-540wp-2-mat-kinh');
    expect(Artisan::call('pts:cms-field-patch', ['--manifest' => $manifest, '--apply' => true]))->toBe(0)->and(seoSprintState())->toBe($after);

    $backup = collect(File::files(storage_path('app/private/cms-field-patch')))->first();
    expect(Artisan::call('pts:cms-field-patch', ['--rollback' => $backup->getPathname(), '--apply' => true]))->toBe(0)->and(seoSprintState())->toBe($before);
});

it('writes nothing when one field moved since it was reviewed', function () {
    DB::table('products')->where('id', 741)->update(['name' => 'Đã sửa tay']);
    $before = seoSprintState();

    expect(Artisan::call('pts:cms-field-patch', ['--manifest' => base_path(SEO_SPRINT_PATCH), '--apply' => true]))->not->toBe(0)
        ->and(seoSprintState())->toBe($before);
});
