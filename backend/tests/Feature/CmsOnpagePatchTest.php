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

/** The record in the state the manifest was reviewed in. */
function arrangeOnpage(): void
{
    foreach (onpageItems() as $item) {
        DB::table('products')->where('slug', $item['slug'])->where('id', '<>', $item['product_id'])->delete();
        DB::table('products')->updateOrInsert(['id' => $item['product_id']], ['slug' => $item['slug'], 'name' => 'Sharp thử', 'code' => 'JD-550L']);
        DB::table('seo_metas')->updateOrInsert(['owner_type' => Product::class, 'owner_id' => $item['product_id']], [$item['field'] => $item['before']]);
    }
}

beforeEach(function () {
    File::deleteDirectory(storage_path('app/private/cms-field-patch'));
    arrangeOnpage();
});

it('keeps the on-page copy inside the search-result limits and uses only figures that are on the page', function () {
    $by = collect(onpageItems())->keyBy('id');
    expect(mb_strlen($by['SHARP550-TITLE']['after']))->toBeLessThanOrEqual(60)
        ->and(mb_strlen($by['SHARP550-DESC']['after']))->toBeLessThanOrEqual(160)
        ->and($by['SHARP550-DESC']['after'])->toContain('2.278×1.134×35 mm', '21,29%', '10 năm');
});

it('previews, applies once and rolls back the on-page copy', function () {
    $seo = fn () => SeoMeta::query()->where('owner_type', Product::class)->where('owner_id', 359)->get(['title', 'description'])->toJson();
    $before = $seo();
    $manifest = base_path(ONPAGE_PATCH);

    expect(Artisan::call('pts:cms-field-patch', ['--manifest' => $manifest]))->toBe(0)->and($seo())->toBe($before);
    expect(Artisan::call('pts:cms-field-patch', ['--manifest' => $manifest, '--apply' => true]))->toBe(0);
    expect(SeoMeta::query()->where('owner_type', Product::class)->where('owner_id', 359)->value('title'))->toBe('Tấm pin Sharp 550W NU-JD550L: kích thước, thông số, giá');
    expect(Artisan::call('pts:cms-field-patch', ['--manifest' => $manifest, '--apply' => true]))->toBe(0);

    $backup = collect(File::files(storage_path('app/private/cms-field-patch')))->first();
    expect(Artisan::call('pts:cms-field-patch', ['--rollback' => $backup->getPathname(), '--apply' => true]))->toBe(0)->and($seo())->toBe($before);
});

it('refuses to write when a field moved since it was reviewed', function () {
    SeoMeta::query()->where('owner_type', Product::class)->where('owner_id', 359)->update(['description' => 'Đã sửa tay']);

    expect(Artisan::call('pts:cms-field-patch', ['--manifest' => base_path(ONPAGE_PATCH), '--apply' => true]))->not->toBe(0);
    expect(SeoMeta::query()->where('owner_type', Product::class)->where('owner_id', 359)->value('title'))->not->toBe('Tấm pin Sharp 550W NU-JD550L: kích thước, thông số, giá');
});
