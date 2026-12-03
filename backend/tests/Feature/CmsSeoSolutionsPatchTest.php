<?php

use App\Models\Post;
use App\Models\Product;
use App\Models\SeoMeta;
use App\Support\SiteSettings;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

uses(DatabaseTransactions::class);

const SOLUTIONS_PATCH = 'resources/cms-patch/2026-12-03-seo-solutions.json';

function solutionItems(string $manifest = SOLUTIONS_PATCH): array
{
    return json_decode(file_get_contents(base_path($manifest)), true)['items'];
}

/** @return array<int, array{description: ?string, keywords: ?string}> */
function solutionSeo(): array
{
    return collect(solutionItems())->pluck('post_id')->unique()->mapWithKeys(function (int $id) {
        $seo = SeoMeta::query()->where('owner_type', Post::class)->where('owner_id', $id)->first();

        return [$id => ['description' => $seo?->description, 'keywords' => $seo?->keywords]];
    })->all();
}

beforeEach(function () {
    File::deleteDirectory(storage_path('app/private/cms-field-patch'));
    foreach (collect(solutionItems())->unique('post_id') as $item) {
        DB::table('posts')->where('slug', $item['slug'])->where('id', '<>', $item['post_id'])->delete();
        DB::table('posts')->updateOrInsert(['id' => $item['post_id']], ['slug' => $item['slug'], 'kind' => 'solution', 'title' => 'Bài '.$item['post_id'], 'is_visible' => true]);
        DB::table('seo_metas')->where('owner_type', Post::class)->where('owner_id', $item['post_id'])->delete();
    }
    // One of the pages already has an empty SEO row on production; the others have none.
    DB::table('seo_metas')->insert(['owner_type' => Post::class, 'owner_id' => 61]);
});

it('keeps every description inside the search-result limit', function () {
    foreach (collect(solutionItems())->where('field', 'description') as $item) {
        expect(mb_strlen($item['after']))->toBeGreaterThanOrEqual(110)->toBeLessThanOrEqual(160);
    }
});

it('creates the missing SEO rows of solution pages, once, and rolls them back to empty', function () {
    $manifest = base_path(SOLUTIONS_PATCH);
    $before = solutionSeo();

    expect(Artisan::call('pts:cms-field-patch', ['--manifest' => $manifest]))->toBe(0)
        ->and(Artisan::output())->toContain('DRY-RUN: 9 thay đổi')
        ->and(solutionSeo())->toBe($before)
        ->and(SeoMeta::query()->where('owner_type', Post::class)->where('owner_id', 132)->exists())->toBeFalse();

    expect(Artisan::call('pts:cms-field-patch', ['--manifest' => $manifest, '--apply' => true]))->toBe(0);
    $after = solutionSeo();
    foreach (solutionItems() as $item) {
        expect($after[$item['post_id']][$item['field']])->toBe($item['after']);
    }
    expect(SeoMeta::query()->where('owner_type', Post::class)->where('owner_id', 132)->count())->toBe(1)
        ->and(Artisan::call('pts:cms-field-patch', ['--manifest' => $manifest, '--apply' => true]))->toBe(0)
        ->and(Artisan::output())->toContain('APPLIED: 0 thay đổi');

    $backup = collect(File::files(storage_path('app/private/cms-field-patch')))->first();
    expect(Artisan::call('pts:cms-field-patch', ['--rollback' => $backup->getPathname(), '--apply' => true]))->toBe(0)
        ->and(solutionSeo())->toBe($before);
});

it('adds the English names of storage batteries on top of the applied groups', function () {
    $added = base_path('resources/cms-patch/2026-12-03-search-synonyms-2.json');
    $item = solutionItems('resources/cms-patch/2026-12-03-search-synonyms-2.json')[0];
    DB::table('settings')->updateOrInsert(['key' => $item['key']], ['value' => json_encode($item['before'], JSON_UNESCAPED_UNICODE), 'created_at' => now(), 'updated_at' => now()]);
    app(SiteSettings::class)->clear();

    expect(Artisan::call('pts:cms-field-patch', ['--manifest' => $added, '--apply' => true]))->toBe(0);
    app(SiteSettings::class)->clear();
    $tag = bin2hex(random_bytes(3));
    $battery = Product::query()->create(['name' => 'Pin lưu trữ '.$tag, 'slug' => 'pin-luu-tru-'.$tag, 'regular_price' => 100000, 'is_visible' => true])->id;
    foreach (['storage battery ', 'battery pack ', 'solar battery '] as $typed) {
        expect(collect($this->getJson('/api/v1/search?keyword='.urlencode($typed.$tag))->assertOk()->json('products'))->pluck('id'))->toContain($battery);
    }
});
