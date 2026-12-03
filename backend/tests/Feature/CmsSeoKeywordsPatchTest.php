<?php

use App\Domain\Catalog\Listing\SearchSynonyms;
use App\Models\Product;
use App\Support\SiteSettings;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

uses(DatabaseTransactions::class);

const SEO_KEYWORDS_PATCH = 'resources/cms-patch/2026-12-03-seo-keywords.json';

function seoKeywordItems(): array
{
    return json_decode(file_get_contents(base_path(SEO_KEYWORDS_PATCH)), true)['items'];
}

/** Puts every record in the state the manifest was reviewed in. */
function arrangeSeoKeywords(): void
{
    foreach (seoKeywordItems() as $item) {
        if ($item['type'] === 'setting') {
            DB::table('settings')->where('key', $item['key'])->delete();

            continue;
        }
        if (isset($item['page'])) {
            DB::table('seo_metas')->updateOrInsert(['page' => $item['page']], ['keywords' => $item['before']]);
        } elseif (isset($item['product_id'])) {
            DB::table('products')->where('slug', $item['slug'])->where('id', '<>', $item['product_id'])->delete();
            DB::table('products')->updateOrInsert(['id' => $item['product_id']], ['slug' => $item['slug'], 'name' => 'Sản phẩm '.$item['product_id'], 'code' => 'KW-'.$item['product_id']]);
            DB::table('seo_metas')->updateOrInsert(['owner_type' => Product::class, 'owner_id' => $item['product_id']], ['keywords' => $item['before']]);
        } else {
            $id = DB::table('categories')->where('slug', $item['category'])->whereNull('parent_id')->value('id')
                ?? DB::table('categories')->insertGetId(['slug' => $item['category'], 'name' => $item['category'], 'depth' => 0, 'created_at' => now(), 'updated_at' => now()]);
            DB::table('seo_metas')->updateOrInsert(['owner_type' => 'App\\Models\\Category', 'owner_id' => $id], ['keywords' => $item['before']]);
        }
    }
    app(SiteSettings::class)->clear();
}

function seoKeywordLists(): string
{
    return DB::table('seo_metas')->orderBy('id')->pluck('keywords', 'id')->toJson();
}

function seoKeywordState(): string
{
    return seoKeywordLists().json_encode(DB::table('settings')->where('key', SearchSynonyms::SETTING)->value('value'));
}

function variantsOf(string $keyword): array
{
    return collect(app(SearchSynonyms::class)->variants($keyword))->pluck(0)->all();
}

beforeEach(function () {
    File::deleteDirectory(storage_path('app/private/cms-field-patch'));
    arrangeSeoKeywords();
});

it('gives every page its own short list of proper Vietnamese topics, never a shared or shouting one', function () {
    $lists = collect(seoKeywordItems())->where('type', 'seo');
    expect($lists)->toHaveCount(17)
        ->and($lists->pluck('after')->unique())->toHaveCount(17);
    foreach ($lists as $item) {
        $terms = array_map('trim', explode(',', $item['after']));
        $plain = array_map(fn ($term) => mb_strtolower(Str::ascii($term)), $terms);
        expect(count($terms))->toBeGreaterThanOrEqual(3)->toBeLessThanOrEqual(8)
            // No unaccented or repeated copy of a term: Google reads the accented one, search aliases live elsewhere.
            ->and(count(array_unique($plain)))->toBe(count($terms));
        foreach ($terms as $term) {
            expect(mb_strlen($term))->toBeLessThanOrEqual(60)
                ->and(preg_match('/[A-ZÀ-Ỹ]{5,}/u', $term))->toBe(0);
        }
    }
});

it('keeps the synonym groups small enough to be fully used and free of look-alike swaps', function () {
    $item = collect(seoKeywordItems())->firstWhere('id', 'SEARCH-SYNONYMS');
    $groups = SearchSynonyms::parse($item['after']);
    expect($groups)->toHaveCount(count($item['after']))
        ->and(mb_strlen(implode("\n", $item['after'])))->toBeLessThanOrEqual(4000);
    // One group gives at most MAX_VARIANTS other words, so a longer group would leave its last words unreachable.
    foreach ($groups as $terms) {
        expect(count($terms))->toBeLessThanOrEqual(SearchSynonyms::MAX_VARIANTS + 1);
    }
    $all = collect($groups)->flatten();
    // Lead-acid is not LiFePO4, a pin lithium lamp is not a storage cabinet, a bare "d16" sits inside "LD160".
    foreach (['ắc quy', 'pin lithium', 'mppt', 'pwm', 'kích điện', 'd16', 'd25', '16mm', '25mm'] as $banned) {
        expect($all->contains($banned))->toBeFalse();
    }
});

it('previews, applies once, repeats as a no-op and rolls back, including the synonym setting', function () {
    $before = seoKeywordState();
    $listsBefore = seoKeywordLists();
    $manifest = base_path(SEO_KEYWORDS_PATCH);

    expect(Artisan::call('pts:cms-field-patch', ['--manifest' => $manifest]))->toBe(0)
        ->and(Artisan::output())->toContain('DRY-RUN: 18 thay đổi')
        ->and(seoKeywordState())->toBe($before);

    expect(Artisan::call('pts:cms-field-patch', ['--manifest' => $manifest, '--apply' => true]))->toBe(0);
    app(SiteSettings::class)->clear();
    $after = seoKeywordState();
    $saved = json_decode((string) DB::table('settings')->where('key', SearchSynonyms::SETTING)->value('value'), true);
    expect($after)->not->toBe($before)
        ->and($saved)->toBe(collect(seoKeywordItems())->firstWhere('id', 'SEARCH-SYNONYMS')['after'])
        ->and(DB::table('seo_metas')->where('page', 'home')->value('keywords'))->toStartWith('Phúc Thịnh Solar, thiết bị năng lượng mặt trời');

    expect(Artisan::call('pts:cms-field-patch', ['--manifest' => $manifest, '--apply' => true]))->toBe(0)
        ->and(Artisan::output())->toContain('APPLIED: 0 thay đổi')
        ->and(seoKeywordState())->toBe($after);

    $backup = collect(File::files(storage_path('app/private/cms-field-patch')))->first();
    expect(Artisan::call('pts:cms-field-patch', ['--rollback' => $backup->getPathname(), '--apply' => true]))->toBe(0);
    app(SiteSettings::class)->clear();
    // The setting is back to "not set" for the search, which then uses the starting groups again.
    expect(seoKeywordLists())->toBe($listsBefore)
        ->and(app(SiteSettings::class)->get(SearchSynonyms::SETTING))->toBeNull()
        ->and(app(SearchSynonyms::class)->groups())->toBe(SearchSynonyms::parse(SearchSynonyms::DEFAULTS));
});

it('writes nothing when one page moved since it was reviewed', function () {
    DB::table('seo_metas')->where('page', 'dai-ly')->update(['keywords' => 'Biên tập viên vừa sửa']);
    $before = seoKeywordState();

    expect(Artisan::call('pts:cms-field-patch', ['--manifest' => base_path(SEO_KEYWORDS_PATCH), '--apply' => true]))->not->toBe(0)
        ->and(seoKeywordState())->toBe($before);
});

it('searches under the other names customers type once the groups are applied', function () {
    Artisan::call('pts:cms-field-patch', ['--manifest' => base_path(SEO_KEYWORDS_PATCH), '--apply' => true]);
    app(SiteSettings::class)->clear();
    $tag = bin2hex(random_bytes(3));
    $make = fn (string $name) => Product::query()->create(['name' => $name.' '.$tag, 'slug' => Str::slug($name).'-'.$tag, 'regular_price' => 100000, 'is_visible' => true])->id;
    $inverter = $make('Inverter');
    $pump = $make('Máy bơm NLMT');
    $panel = $make('Tấm pin năng lượng mặt trời');
    $controller = $make('Bộ điều khiển sạc');
    $mppt = $make('Bộ sạc MPPT');
    $pwm = $make('Bộ sạc PWM');
    $foam = $make('Keo foarm');
    $ids = fn (string $keyword) => collect($this->getJson('/api/v1/search?keyword='.urlencode($keyword))->assertOk()->json('products'))->pluck('id')->all();

    expect($ids('inveter '.$tag))->toContain($inverter)
        ->and($ids('invertor '.$tag))->toContain($inverter)
        ->and($ids('bộ biến tần '.$tag))->toContain($inverter)
        ->and($ids('bo nghich luu '.$tag))->toContain($inverter)
        ->and($ids('solar pump '.$tag))->toContain($pump)
        ->and($ids('bơm solar '.$tag))->toContain($pump)
        ->and($ids('tấm solar '.$tag))->toContain($panel)
        ->and($ids('pin quang điện '.$tag))->toContain($panel)
        ->and($ids('điều khiển nlmt '.$tag))->toContain($controller)
        ->and($ids('keo foam '.$tag))->toContain($foam)
        ->and($ids('keo bọt nở '.$tag))->toContain($foam);
    // "mppt" is a kind of controller: it is not widened to every charge controller, so PWM stays out.
    expect($ids('mppt '.$tag))->toContain($mppt)->not->toContain($pwm)->not->toContain($controller)
        ->and(variantsOf('ắc quy'))->toBe([]);
});
