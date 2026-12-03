<?php

use App\Domain\Catalog\Listing\SearchSynonyms;
use App\Domain\Catalog\Listing\SearchTerms;
use App\Support\SiteSettings;
use Illuminate\Support\Facades\DB;

// Every insert is rolled back after the test.
function searchProduct(string $name, string $summary = ''): int
{
    $base = (array) DB::table('products')->where('is_visible', true)->first();
    unset($base['id']);

    return (int) DB::table('products')->insertGetId(['name' => $name, 'code' => 'ZZT-'.uniqid(), 'slug' => 'zzt-'.uniqid(), 'summary' => $summary,
        'body' => null, 'additional_specs' => null, 'specs_html' => null, 'highlights' => null, 'applications' => null, 'installation' => null, 'is_visible' => true] + $base);
}

function searchIds(string $keyword): array
{
    return collect(test()->getJson('/api/v1/search?per_page=48&keyword='.urlencode($keyword))->assertOk()->json('products'))->pluck('id')->all();
}

it('reads a power typed with a space or a comma as one figure', function () {
    expect(SearchTerms::parse('Bơm Zzq 7,5 kW'))->toBe(['words' => ['bơm', 'zzq'], 'figures' => [['7.5', 'kw']]])
        ->and(SearchTerms::where('zzq'))->toBeNull();
});

it('finds words that are apart and matches the power exactly', function () {
    $panel = searchProduct('Tấm pin Zzqpanel 550W Mono');
    $small = searchProduct('Tấm pin Zzqpanel 50W Mono');
    $inverter = searchProduct('Inverter Zzqvolt X1 Hybrid 10kw');
    $battery = searchProduct('Pin Zzqvolt lưu trữ 10kWh');
    $pump = searchProduct('Biến tần Zzqdrive 4T7.5G', 'Biến tần bơm công suất 7,5kW, 3 pha.');
    $bigger = searchProduct('Biến tần Zzqdrive 4T17.5G', 'Biến tần bơm công suất 17,5kW, 3 pha.');
    $mention = searchProduct('Inverter Zzqvolt 5kw', 'Nhận tấm pin tối đa 10kW.');

    expect(searchIds('zzqpanel tấm pin 550w'))->toBe([$panel])
        ->and(searchIds('tấm zzqpanel 50 W'))->toBe([$small])
        ->and(searchIds('zzqvolt 10kw'))->toBe([$inverter])
        ->and(searchIds('zzqvolt 10kwh'))->toBe([$battery])
        ->and(searchIds('zzqdrive 7.5kw'))->toBe([$pump])
        ->and(searchIds('zzqdrive 7,5 kW'))->toBe([$pump])
        ->and(searchIds('zzqvolt 99kw'))->toBe([])
        ->and([$bigger, $mention])->not->toBeEmpty();
});

it('keeps the phrase results when the phrase already matches', function () {
    $exact = searchProduct('Zzqlamp sân vườn đỏ');
    searchProduct('Zzqlamp đỏ treo sân vườn');

    expect(searchIds('zzqlamp sân vườn'))->toBe([$exact]);
});

it('finds a model code however its spaces and hyphens are typed, without running into a longer code', function () {
    $panel = searchProduct('Tấm pin Zzqpanel 550W Mono | NU - JD 550 L');
    $other = searchProduct('Tấm pin Zzqpanel 540W | NU - JD 5500');

    expect(searchIds('zzqpanel nu-jd550'))->toBe([$panel])
        ->and(searchIds('zzqpanel NU-JD550L'))->toBe([$panel])
        ->and(searchIds('zzqpanel nu-jd551'))->toBe([])
        ->and($other)->toBeInt();
});

it('reads units written out in words as the same exact figure', function () {
    $panel = searchProduct('Tấm pin Zzqwatt 573W');
    $small = searchProduct('Tấm pin Zzqwatt 73W');
    $inverter = searchProduct('Inverter Zzqwatt 7.3kw');

    expect(searchIds('zzqwatt 573 watt'))->toBe([$panel])
        ->and(searchIds('zzqwatt 73 Watt'))->toBe([$small])
        ->and(searchIds('zzqwatt 7,3 kilowatt'))->toBe([$inverter])
        ->and(SearchTerms::where('573 watt'))->not->toBeNull()
        ->and(SearchTerms::parse('zzq 5 kilowatt giờ')['figures'])->toBe([['5', 'kwh']])
        ->and(SearchTerms::where('573w'))->toBeNull();
});

it('tries the other names word by word, and one name further, only when the typed words find nothing', function () {
    app(SiteSettings::class)->clear();
    DB::table('settings')->updateOrInsert(['key' => SearchSynonyms::SETTING], ['value' => json_encode([
        'zzqnghich, zzqbientan', 'zzqinverter solar, zzqbientan', 'zzqinveter, zzqinverter',
    ]), 'created_at' => now(), 'updated_at' => now()]);
    app(SiteSettings::class)->clear();
    $inverter = searchProduct('Zzqbientan Hybrid 10kw');

    expect(searchIds('zzqnghich 10kw'))->toBe([$inverter])
        ->and(searchIds('zzqinveter solar'))->toBe([$inverter])
        ->and(searchIds('zzqnghich 99kw'))->toBe([]);
});
