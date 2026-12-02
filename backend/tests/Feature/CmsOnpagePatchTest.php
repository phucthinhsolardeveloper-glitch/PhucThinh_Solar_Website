<?php

use App\Models\Product;
use App\Models\SeoMeta;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

uses(DatabaseTransactions::class);

const ONPAGE_PATCH = 'resources/cms-patch/2026-12-02-pts-onpage.json';

function onpageItems(): array
{
    return json_decode(file_get_contents(base_path(ONPAGE_PATCH)), true)['items'];
}

/** The two records in the state the manifest was reviewed in. */
function arrangeOnpage(): void
{
    foreach (onpageItems() as $item) {
        if (isset($item['product_id'])) {
            DB::table('products')->where('slug', $item['slug'])->where('id', '<>', $item['product_id'])->delete();
            DB::table('products')->updateOrInsert(['id' => $item['product_id']], ['slug' => $item['slug'], 'name' => 'Sharp thử', 'code' => 'JD-550L']);
            $key = ['owner_type' => Product::class, 'owner_id' => $item['product_id']];
        } else {
            DB::table('post_categories')->where('slug', $item['slug'])->where('id', '<>', $item['post_category_id'])->delete();
            DB::table('post_categories')->updateOrInsert(['id' => $item['post_category_id']], ['slug' => $item['slug'], 'name' => 'Hộ gia đình', 'kind' => 'solution', 'is_visible' => true]);
            $key = ['owner_type' => 'App\\Models\\PostCategory', 'owner_id' => $item['post_category_id']];
        }
        DB::table('seo_metas')->updateOrInsert($key, [$item['field'] => $item['before']]);
    }
}

beforeEach(function () {
    File::deleteDirectory(storage_path('app/private/cms-field-patch'));
    arrangeOnpage();
});

it('keeps the on-page copy inside the search-result limits and uses only figures that are on the page', function () {
    $by = collect(onpageItems())->keyBy('id');
    expect(mb_strlen($by['SHARP550-TITLE']['after']))->toBeLessThanOrEqual(60)
        ->and(mb_strlen($by['HOGIADINH-TITLE']['after']))->toBeLessThanOrEqual(60)
        ->and(mb_strlen($by['SHARP550-DESC']['after']))->toBeLessThanOrEqual(160)
        ->and(mb_strlen($by['HOGIADINH-DESC']['after']))->toBeLessThanOrEqual(160)
        ->and($by['SHARP550-DESC']['after'])->toContain('2.278×1.134×35 mm', '21,29%', '10 năm')
        ->and($by['HOGIADINH-DESC']['after'])->not->toContain('mất điện');
});

it('previews, applies once and rolls back the on-page copy', function () {
    $seo = fn () => SeoMeta::query()->whereIn('owner_type', [Product::class, 'App\\Models\\PostCategory'])->whereIn('owner_id', [359, 3])->orderBy('id')->get(['title', 'description'])->toJson();
    $before = $seo();
    $manifest = base_path(ONPAGE_PATCH);

    expect(Artisan::call('pts:cms-field-patch', ['--manifest' => $manifest]))->toBe(0)->and($seo())->toBe($before);
    expect(Artisan::call('pts:cms-field-patch', ['--manifest' => $manifest, '--apply' => true]))->toBe(0);
    $after = SeoMeta::query()->where('owner_type', 'App\\Models\\PostCategory')->where('owner_id', 3)->first();
    expect($after->title)->toBe('Điện mặt trời cho hộ gia đình | Phúc Thịnh Solar');
    expect(Artisan::call('pts:cms-field-patch', ['--manifest' => $manifest, '--apply' => true]))->toBe(0);

    $backup = collect(File::files(storage_path('app/private/cms-field-patch')))->first();
    expect(Artisan::call('pts:cms-field-patch', ['--rollback' => $backup->getPathname(), '--apply' => true]))->toBe(0)->and($seo())->toBe($before);
});

it('refuses to write when a field moved since it was reviewed', function () {
    SeoMeta::query()->where('owner_type', 'App\\Models\\PostCategory')->where('owner_id', 3)->update(['title' => 'Đã sửa tay']);

    expect(Artisan::call('pts:cms-field-patch', ['--manifest' => base_path(ONPAGE_PATCH), '--apply' => true]))->not->toBe(0);
    expect(SeoMeta::query()->where('owner_type', Product::class)->where('owner_id', 359)->value('title'))->not->toBe('Tấm pin Sharp 550W NU-JD550L: kích thước, thông số, giá');
});
