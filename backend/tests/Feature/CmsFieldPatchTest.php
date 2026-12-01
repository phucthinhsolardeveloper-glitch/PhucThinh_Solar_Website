<?php

use App\Models\SeoMeta;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

const CMS_PATCH = 'resources/cms-patch/2026-11-30-seo-growth.json';

function cmsManifest(): array
{
    return json_decode(file_get_contents(base_path(CMS_PATCH)), true);
}

/** Puts every record of the reviewed manifest in the state it was reviewed in. */
function arrangeReviewedCms(): void
{
    $category = fn (string $slug) => DB::table('categories')->where('slug', $slug)->whereNull('parent_id')->value('id')
        ?? DB::table('categories')->insertGetId(['slug' => $slug, 'name' => $slug, 'depth' => 0, 'created_at' => now(), 'updated_at' => now()]);
    foreach (cmsManifest()['items'] as $item) {
        if (isset($item['product_id'])) {
            DB::table('products')->where('slug', $item['slug'])->where('id', '<>', $item['product_id'])->delete();
            DB::table('products')->updateOrInsert(['id' => $item['product_id']], ['slug' => $item['slug']]
                + (DB::table('products')->where('id', $item['product_id'])->exists() ? [] : ['name' => 'Sản phẩm '.$item['product_id'], 'code' => 'CMS-'.$item['product_id']]));
        }
        if ($item['type'] === 'product_name') {
            DB::table('products')->where('id', $item['product_id'])->update(['name' => $item['before']]);
        } elseif ($item['type'] === 'setting') {
            DB::table('settings')->updateOrInsert(['key' => $item['key']], ['value' => json_encode($item['before'])]);
        } elseif ($item['type'] === 'page_item') {
            DB::table('page_items')->updateOrInsert(['id' => $item['item_id']], ['section' => $item['section'],
                'summary' => '<p>Trước</p>'.$item['remove'].'<p>Sau</p>']);
        } else {
            $key = isset($item['page']) ? ['page' => $item['page']] : ['owner_type' => isset($item['product_id']) ? 'App\\Models\\Product' : 'App\\Models\\Category',
                'owner_id' => $item['product_id'] ?? $category($item['category'])];
            DB::table('seo_metas')->updateOrInsert($key, [$item['field'] => $item['before']]);
        }
    }
}

/** The dealer paragraph hashes cover the whole stored field, so the fixture gets its own. */
function cmsFixtureManifest(): string
{
    $manifest = cmsManifest();
    foreach ($manifest['items'] as &$item) {
        if ($item['type'] === 'page_item') {
            $item['before_sha256'] = hash('sha256', '<p>Trước</p>'.$item['remove'].'<p>Sau</p>');
            $item['after_sha256'] = hash('sha256', '<p>Trước</p><p>Sau</p>');
        }
    }
    $path = tempnam(sys_get_temp_dir(), 'cms-patch-');
    file_put_contents($path, json_encode($manifest));

    return $path;
}

function cmsState(): array
{
    return [
        DB::table('products')->whereIn('id', [321, 646, 647, 804])->orderBy('id')->get(['id', 'name', 'slug'])->toJson(),
        SeoMeta::query()->orderBy('id')->get(['id', 'title', 'description'])->toJson(),
        DB::table('page_items')->where('id', 139)->value('summary'),
        DB::table('settings')->where('key', 'youtube')->value('value'),
    ];
}

beforeEach(function () {
    File::deleteDirectory(storage_path('app/private/cms-field-patch'));
    arrangeReviewedCms();
});

it('holds exactly the thirteen ready fields and none that wait for a nameplate or the owner', function () {
    $audit = json_decode(file_get_contents(base_path(CMS_PATCH)), true)['items'];
    expect(collect($audit)->pluck('id')->sort()->values()->all())->toBe([
        'CAPS-ORIANA-FAN-118WS', 'CAPS-ORIANA-FAN-118WS-PRO', 'CAPS-SEO-ORIANA-FAN-118WS', 'CAPS-SEO-ORIANA-FAN-118WS-PRO',
        'DEALER-STALE-SENTENCE', 'DEALER-TITLE', 'LAMP-TITLE', 'MPPT-DESC', 'MPPT-TITLE', 'ORIANA40-DESC', 'PANEL-DESC', 'PANEL-TITLE', 'SAMEAS-YOUTUBE',
    ]);
});

it('previews, applies once, repeats as a no-op and rolls back to the reviewed values', function () {
    $manifest = cmsFixtureManifest();
    $before = cmsState();

    expect(Artisan::call('pts:cms-field-patch', ['--manifest' => $manifest]))->toBe(0)
        ->and(Artisan::output())->toContain('DRY-RUN: 11 thay đổi')
        ->and(cmsState())->toBe($before);

    expect(Artisan::call('pts:cms-field-patch', ['--manifest' => $manifest, '--apply' => true]))->toBe(0);
    $backups = File::files(storage_path('app/private/cms-field-patch'));
    expect($backups)->toHaveCount(1)
        ->and(DB::table('products')->where('id', 646)->value('name'))->toBe('Quạt quỳ Solar ORIANA')
        ->and(DB::table('products')->where('id', 646)->value('slug'))->toBe('quat-quy-solar-oriana')
        ->and(DB::table('page_items')->where('id', 139)->value('summary'))->toBe('<p>Trước</p><p>Sau</p>')
        ->and(json_decode(DB::table('settings')->where('key', 'youtube')->value('value')))->toBe('https://www.youtube.com/@phucthinhsolar');
    $applied = cmsState();

    expect(Artisan::call('pts:cms-field-patch', ['--manifest' => $manifest, '--apply' => true]))->toBe(0)
        ->and(Artisan::output())->toContain('APPLIED: 0 thay đổi')
        ->and(cmsState())->toBe($applied)
        ->and(File::files(storage_path('app/private/cms-field-patch')))->toHaveCount(1);

    $rollback = ['--rollback' => $backups[0]->getPathname(), '--apply' => true];
    expect(Artisan::call('pts:cms-field-patch', $rollback))->toBe(0)->and(cmsState())->toBe($before);
    expect(Artisan::call('pts:cms-field-patch', $rollback))->toBe(0)
        ->and(Artisan::output())->toContain('APPLIED: 0 thay đổi');
});

it('writes nothing when one field was edited after the review', function () {
    DB::table('products')->where('id', 647)->update(['name' => 'Tên biên tập viên vừa sửa']);
    $before = cmsState();

    expect(Artisan::call('pts:cms-field-patch', ['--manifest' => cmsFixtureManifest(), '--apply' => true]))->toBe(1)
        ->and(Artisan::output())->toContain('BLOCKED CAPS-ORIANA-FAN-118WS-PRO')
        ->and(cmsState())->toBe($before)
        ->and(File::isDirectory(storage_path('app/private/cms-field-patch')))->toBeFalse();
});

it('does not roll back over a later edit', function () {
    Artisan::call('pts:cms-field-patch', ['--manifest' => cmsFixtureManifest(), '--apply' => true]);
    $backup = File::files(storage_path('app/private/cms-field-patch'))[0]->getPathname();
    DB::table('products')->where('id', 646)->update(['name' => 'Sửa sau khi áp dụng']);
    $after = cmsState();

    expect(Artisan::call('pts:cms-field-patch', ['--rollback' => $backup, '--apply' => true]))->toBe(1)
        ->and(cmsState())->toBe($after);
});

it('refuses to write on production without an approval reference', function () {
    $before = cmsState();
    app()->detectEnvironment(fn () => 'production');

    $code = Artisan::call('pts:cms-field-patch', ['--manifest' => cmsFixtureManifest(), '--apply' => true]);
    app()->detectEnvironment(fn () => 'testing');

    expect($code)->toBe(1)->and(cmsState())->toBe($before);
});

it('clears the reviewed broken picture references and rolls them back', function () {
    $manifest = 'resources/cms-patch/2026-12-01-broken-media.json';
    $items = json_decode(file_get_contents(base_path($manifest)), true)['items'];
    foreach ($items as $item) {
        $item['type'] === 'banner'
            ? DB::table('banners')->updateOrInsert(['id' => $item['banner_id']], ['placement' => $item['placement'], 'image' => $item['before']])
            : DB::table('seo_metas')->updateOrInsert(['page' => $item['page']], ['image' => $item['before']]);
    }
    $state = fn () => [
        DB::table('banners')->whereIn('id', [1, 2])->orderBy('id')->pluck('image')->all(),
        DB::table('seo_metas')->whereIn('page', array_filter(array_column($items, 'page')))->orderBy('page')->pluck('image')->all(),
    ];
    $before = $state();

    expect(Artisan::call('pts:cms-field-patch', ['--manifest' => $manifest]))->toBe(0)
        ->and(Artisan::output())->toContain('DRY-RUN: 8 thay đổi')
        ->and($state())->toBe($before);
    expect(Artisan::call('pts:cms-field-patch', ['--manifest' => $manifest, '--apply' => true]))->toBe(0)
        ->and(array_filter(array_merge(...$state())))->toBe([]);
    $backup = File::files(storage_path('app/private/cms-field-patch'))[0]->getPathname();
    expect(Artisan::call('pts:cms-field-patch', ['--rollback' => $backup, '--apply' => true]))->toBe(0)
        ->and($state())->toBe($before);
});
