<?php

use App\Domain\Catalog\Bulk\BulkApplier;
use App\Domain\Catalog\Bulk\BulkCatalog;
use App\Domain\Catalog\Bulk\BulkColumns;
use App\Domain\Catalog\Bulk\BulkExporter;
use App\Domain\Catalog\Bulk\BulkImages;
use App\Domain\Catalog\Bulk\BulkPlanner;
use App\Domain\Catalog\Bulk\BulkReader;
use App\Domain\Catalog\Bulk\BulkText;
use App\Domain\Catalog\MerchantFeed;
use App\Domain\Catalog\MerchantIdentifier;
use App\Domain\Catalog\MerchantReadinessReport;
use App\Filament\Pages\ProductBulkPage;
use App\Filament\Support\Options;
use App\Models\Brand;
use App\Models\Product;
use App\Models\User;
use App\Support\SiteSettings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

function bulkRow(array $cells, int $row = 2): array
{
    return ['_row' => (string) $row] + $cells;
}

function bulkPlan(array $rows, array $baseline = [], array $choices = [], bool $strict = false): array
{
    return (new BulkPlanner(new BulkCatalog, $choices, $strict))->plan($rows, $baseline);
}

function sampleProduct(): Product
{
    return Product::query()->where('is_visible', true)->whereNotNull('code')->where('code', '!=', '')->where('regular_price', '>', 0)->firstOrFail();
}

function leafCategory(): string
{
    return (new BulkCatalog(collect()))->categoryPaths[Product::query()->value('category_id')];
}

function exportedBook(): string
{
    $response = (new BulkExporter)->xlsx(new BulkCatalog(Product::query()->with(['seo', 'images', 'contentSection'])->limit(5)->get()), 'x');
    $path = tempnam(sys_get_temp_dir(), 'book').'.xlsx';
    copy($response->getFile()->getPathname(), $path);

    return $path;
}

it('exports every column with pick lists, a locked ID, a guide and a hidden snapshot', function () {
    $book = IOFactory::load(exportedBook());
    $sheet = $book->getSheetByName('SanPham');
    $gtinColumn = Coordinate::stringFromColumnIndex((int) array_search('merchant_gtin', array_keys(BulkColumns::exported()), true) + 1);
    expect($book->getSheetNames())->toBe(['SanPham', 'DanhMuc', 'HuongDan', '_HeThong'])
        ->and($book->getSheetByName('_HeThong')->getSheetState())->toBe('veryHidden')
        ->and(count($sheet->toArray()[0]))->toBe(count(BulkColumns::exported()))
        ->and(count(BulkColumns::exported()))->toBeGreaterThan(45)
        ->and($sheet->getProtection()->getSheet())->toBeTrue()
        ->and($sheet->getDataValidationCollection())->not->toBeEmpty()
        ->and($sheet->getStyle($gtinColumn.'2')->getNumberFormat()->getFormatCode())->toBe('@');
});

it('exports and imports Merchant attributes without losing a GTIN leading zero', function () {
    $product = sampleProduct();
    $product->update(['merchant_gtin' => '042100005264', 'merchant_mpn' => '00012345', 'merchant_availability' => 'in_stock', 'merchant_identifiers_absent' => false]);
    $catalog = new BulkCatalog(Product::query()->with(['seo', 'images', 'contentSection'])->whereKey($product->id)->get());
    $xlsxResponse = (new BulkExporter)->xlsx($catalog, 'merchant');
    $xlsx = (new BulkReader)->read($xlsxResponse->getFile()->getPathname(), 'merchant.xlsx');
    expect($xlsx['rows'][0])->toMatchArray([
        'merchant_gtin' => '042100005264',
        'merchant_mpn' => '00012345',
        'merchant_availability' => 'in_stock',
        'merchant_identifiers_absent' => '0',
    ]);

    $csvResponse = (new BulkExporter)->csv($catalog, 'merchant');
    ob_start();
    $csvResponse->sendContent();
    $csvPath = tempnam(sys_get_temp_dir(), 'merchant-csv-');
    file_put_contents($csvPath, (string) ob_get_clean());
    $csv = (new BulkReader)->read($csvPath, 'merchant.csv');
    unlink($csvPath);
    expect($csv['rows'][0]['merchant_gtin'])->toBe("'042100005264")
        ->and($csv['rows'][0]['merchant_mpn'])->toBe("'00012345");

    $product->update(['merchant_gtin' => null]);
    $plan = bulkPlan([bulkRow(['id' => (string) $product->id, 'merchant_gtin' => "'042100005264"])]);
    expect($plan['errors'])->toBe(0)
        ->and($plan['rows'][0]['columns'])->toBe(['merchant_gtin' => '042100005264']);

    $product->update(['merchant_mpn' => null]);
    $mpnPlan = bulkPlan([bulkRow(['id' => (string) $product->id, 'merchant_mpn' => "'00012345"])]);
    expect($mpnPlan['errors'])->toBe(0)->and($mpnPlan['rows'][0]['columns'])->toBe(['merchant_mpn' => '00012345']);

    $invalid = bulkPlan([bulkRow(['id' => (string) $product->id, 'merchant_gtin' => '042100005265'])]);
    expect($invalid['errors'])->toBe(1)->and($invalid['rows'][0]['columns'])->toBe([]);

    $invalidAvailability = bulkPlan([bulkRow(['id' => (string) $product->id, 'merchant_availability' => 'out_of_stock'])]);
    expect($invalidAvailability['errors'])->toBe(1)->and($invalidAvailability['rows'][0]['columns'])->toBe([]);

    $product->update(['merchant_mpn' => '00012345']);
    $contradiction = bulkPlan([bulkRow(['id' => (string) $product->id, 'merchant_identifiers_absent' => '1'])]);
    expect($contradiction['errors'])->toBe(1)->and($contradiction['rows'][0]['columns'])->toBe(['merchant_identifiers_absent' => true]);
});

it('rejects numeric Excel identifier cells that can lose leading zeroes', function () {
    $sourcePath = exportedBook();
    $book = IOFactory::load($sourcePath);
    $sheet = $book->getSheetByName('SanPham');
    $keys = array_keys(BulkColumns::exported());
    $gtinColumn = Coordinate::stringFromColumnIndex((int) array_search('merchant_gtin', $keys, true) + 1);
    $mpnColumn = Coordinate::stringFromColumnIndex((int) array_search('merchant_mpn', $keys, true) + 1);
    $sheet->setCellValueExplicit($gtinColumn.'2', 42100005264, DataType::TYPE_NUMERIC);
    $sheet->setCellValueExplicit($mpnColumn.'2', 12345, DataType::TYPE_NUMERIC);
    $path = tempnam(sys_get_temp_dir(), 'numeric-ids-').'.xlsx';
    (new Xlsx($book))->save($path);
    $book->disconnectWorksheets();

    $read = (new BulkReader)->read($path, 'numeric-ids.xlsx');
    $plan = bulkPlan([$read['rows'][0]]);
    unlink($path);

    expect($plan['errors'])->toBeGreaterThan(0)
        ->and(collect($plan['rows'][0]['errors'])->join(' '))->toContain('GTIN nhà sản xuất vượt quá 32 ký tự')
        ->and(collect($plan['rows'][0]['errors'])->join(' '))->toContain('MPN nhà sản xuất vượt quá 70 ký tự')
        ->and($plan['rows'][0]['columns'])->toBe([]);
});

it('adds nullable Merchant columns under a unique migration name without backfilling legacy products', function () {
    $product = sampleProduct();
    $product->update(['merchant_availability' => null, 'merchant_gtin' => null, 'merchant_mpn' => null]);
    $migrationNames = array_map('basename', glob(database_path('migrations/2026_11_19_*.php') ?: []));

    expect(Schema::hasColumn('products', 'merchant_availability'))->toBeTrue()
        ->and(Schema::hasColumn('products', 'merchant_gtin'))->toBeTrue()
        ->and(Schema::hasColumn('products', 'merchant_mpn'))->toBeTrue()
        ->and(Schema::hasColumn('products', 'warehouse_id'))->toBeTrue()
        ->and($product->fresh()->merchant_availability)->toBeNull()
        ->and($migrationNames)->toContain('2026_11_19_000100_add_warehouses.php', '2026_11_19_000300_add_merchant_product_attributes.php')
        ->and(count(array_filter($migrationNames, fn (string $name) => str_starts_with($name, '2026_11_19_000100_'))))->toBe(1);
});

it('finds nothing to change when an exported file comes straight back', function () {
    $read = (new BulkReader)->read(exportedBook(), 'san-pham.xlsx');
    $plan = bulkPlan($read['rows'], $read['baseline']);
    $noisy = collect($plan['rows'])->filter(fn ($r) => $r['errors'] !== [] || $r['changes'] !== [])->map(fn ($r) => [$r['row'], $r['errors'], array_keys($r['changes'])])->values()->all();
    expect($noisy)->toBe([])->and($plan['counts']['unchanged'])->toBe(5);
});

it('reads files issued by the old site, including its headers', function () {
    $file = UploadedFile::fake()->createWithContent('cu.csv', "\xEF\xBB\xBFID sản phẩm;Giá gốc;Bán chạy (1/0);Thông số khác (Tên | Giá trị)\n5;\"1.235.000\";1;A | B\n");
    $rows = (new BulkReader)->read($file->getPathname(), 'cu.csv')['rows'];
    expect($rows[0])->toMatchArray(['id' => '5', 'regular_price' => '1.235.000', 'is_bestseller' => '1', 'additional_specs' => 'A | B']);

    $bad = UploadedFile::fake()->createWithContent('x.csv', "ID sản phẩm,Cột lạ\n1,2\n");
    expect(fn () => (new BulkReader)->read($bad->getPathname(), 'x.csv'))->toThrow(ValidationException::class, 'Cột không được hỗ trợ');
});

it('reads quoted CSV headers after a UTF-8 BOM', function () {
    $file = UploadedFile::fake()->createWithContent('quoted.csv', "\xEF\xBB\xBF\"Thao tác\",\"ID sản phẩm\",\"GTIN nhà sản xuất\"\nupdate,42,042100005264\n");
    $rows = (new BulkReader)->read($file->getPathname(), 'quoted.csv')['rows'];

    expect($rows[0])->toMatchArray(['action' => 'update', 'id' => '42', 'merchant_gtin' => '042100005264']);
});

it('keeps blanks, clears on request and drops values that did not change', function () {
    $p = sampleProduct();
    $p->update(['warranty' => '24 tháng', 'material' => 'Nhôm']);
    $plan = bulkPlan([bulkRow(['id' => (string) $p->id, 'material' => '', 'warranty' => BulkColumns::CLEAR, 'regular_price' => number_format((float) $p->regular_price, 0, ',', '.').' đ'])]);
    expect($plan['errors'])->toBe(0)->and($plan['rows'][0]['columns'])->toBe(['warranty' => null])
        ->and(bulkPlan([bulkRow(['id' => (string) $p->id, 'code' => BulkColumns::CLEAR])])['errors'])->toBe(1);
});

it('reports a conflict when the site changed after export and overwrites only on request', function () {
    $p = sampleProduct();
    $p->update(['warranty' => 'Trên website']);
    $row = [bulkRow(['id' => (string) $p->id, 'warranty' => 'Trong Excel'])];
    $base = [$p->id => ['id' => (string) $p->id, 'warranty' => 'Lúc xuất']];

    $plan = bulkPlan($row, $base);
    expect($plan['conflicts'])->toBe(1)->and($plan['rows'][0]['columns'])->toBe([]);
    $key = $plan['rows'][0]['conflicts'][0]['key'];
    expect(bulkPlan($row, $base, ['overwrite' => [$key => true]])['rows'][0]['columns'])->toBe(['warranty' => 'Trong Excel'])
        ->and(bulkPlan([bulkRow(['id' => (string) $p->id, 'warranty' => 'Lúc xuất'])], $base)['rows'][0]['columns'])->toBe([]);
});

it('creates a product with a new brand only after a choice, and rolls everything back on failure', function () {
    Storage::fake('upload_product');
    $row = [bulkRow(['code' => 'XL-NEW-1', 'name' => 'Đèn Excel Mới', 'category' => leafCategory(), 'brand' => 'Hãng Chưa Có', 'regular_price' => '1000000', 'sale_price' => '900000', 'highlights' => 'Sáng | Rất sáng', 'sections' => "## Giới thiệu\n\n[faq] Bảo hành? | 2 năm", 'seo_title' => 'SEO mới'])];
    expect(fn () => (new BulkApplier)->apply($row, [], [], false))->toThrow(ValidationException::class, 'Chưa chọn');
    expect(Product::query()->where('code', 'XL-NEW-1')->exists())->toBeFalse();

    $key = array_key_first(bulkPlan($row)['new_brands']);
    $counts = (new BulkApplier)->apply($row, [], ['brands' => [$key => 'create']], false);
    $made = Product::query()->where('code', 'XL-NEW-1')->firstOrFail();
    expect($counts['create'])->toBe(1)->and($counts['brand_create'])->toBe(1)
        ->and($made->slug)->toBe('den-excel-moi')->and(Brand::query()->find($made->brand_id)?->name)->toBe('Hãng Chưa Có')
        ->and($made->seo->title)->toBe('SEO mới')
        ->and(json_decode(DB::table('content_sections')->where('owner_id', $made->id)->where('owner_type', Product::class)->value('blocks'), true)[1]['type'])->toBe('faq');
    // No picture in the file: the product is imported but kept off the site, with the reason.
    expect($counts['held_back'])->toBe(1)->and($made->is_visible)->toBeFalse();
});

it('blocks bad data row by row and suggests the right picture name', function () {
    Storage::fake('upload_product');
    Storage::disk('upload_product')->put('den-pha-100w.png', 'x');
    $p = sampleProduct();
    $other = Product::query()->where('is_visible', true)->whereNotNull('code')->where('code', '!=', '')->whereKeyNot($p->id)->firstOrFail();
    $errors = fn (array $cells) => bulkPlan([bulkRow($cells)])['rows'][0]['errors'];

    expect($errors(['id' => (string) $p->id, 'image' => 'den-pha-100w.jpg'])[0])->toContain('den-pha-100w.png')
        ->and($errors(['id' => (string) $p->id, 'regular_price' => '100', 'sale_price' => '200'])[0])->toContain('khuyến mãi')
        ->and($errors(['id' => (string) $p->id, 'video_url' => 'https://evil.test/x'])[0])->toContain('YouTube')
        ->and($errors(['id' => (string) $p->id, 'code' => $other->code])[0])->toContain('khác nhau')
        ->and($errors(['action' => 'update', 'code' => $p->code])[0])->toContain('bắt buộc có ID')
        ->and($errors(['id' => (string) $p->id, 'additional_specs' => 'Hãng công bố | 5 năm'])[0])->toContain('không nhận nhãn')
        ->and($errors(['code' => 'NEW-2', 'name' => 'Thiếu danh mục'])[0])->toContain('Danh mục');
    expect(bulkPlan([bulkRow(['id' => (string) $p->id]), bulkRow(['id' => (string) $p->id], 3)])['errors'])->toBe(1);
});

it('asks what to do when a new row has the slug of an existing product', function () {
    $p = sampleProduct();
    $row = [bulkRow(['code' => 'XL-DUP', 'name' => 'Khác', 'slug' => $p->slug, 'category' => leafCategory()])];
    $plan = bulkPlan($row);
    $key = array_key_first($plan['slug_matches']);
    expect($plan['errors'])->toBe(0)
        ->and(bulkPlan($row, [], ['products' => [$key => 'update:'.$p->id]])['rows'][0]['id'])->toBe($p->id)
        ->and(bulkPlan($row, [], ['products' => [$key => 'create']])['rows'][0]['columns']['slug'])->toBe($p->slug.'-2')
        ->and(bulkPlan($row, [], ['products' => [$key => 'skip']])['counts']['skip'])->toBe(1)
        ->and(bulkPlan($row, strict: true)['errors'])->toBeGreaterThan(0);
});

it('needs a separate confirmation before hiding products', function () {
    $p = sampleProduct();
    $row = [bulkRow(['id' => (string) $p->id, 'action' => 'ẩn'])];
    expect(fn () => (new BulkApplier)->apply($row, [], [], false))->toThrow(ValidationException::class, 'sẽ bị ẩn');
    (new BulkApplier)->apply($row, [], [], true);
    expect($p->fresh()->is_visible)->toBeFalse()->and(Product::query()->whereKey($p->id)->exists())->toBeTrue();
});

it('round-trips descriptions and specs without losing a separator', function () {
    $md = "## Tiêu đề\n\nĐoạn văn\n\n- Một\n- Hai\n\n[faq] Hỏi? | Đáp\n\n![Ảnh](a.jpg)";
    expect(BulkText::blocksToMarkdown(BulkText::markdownToBlocks($md)))->toBe($md);
    $specs = json_encode([['key' => 'ac', 'label' => 'Điện áp', 'value' => '110 | 220V'], ['key' => '', 'label' => 'Cân', 'value' => '<105 kg']], JSON_UNESCAPED_UNICODE);
    $parsed = BulkText::parseSpecs(BulkText::specsFrom($specs), false);
    expect($parsed['errors'])->toBe([])->and($parsed['specs'][0]['value'])->toBe('110 | 220V')->and($parsed['specs'][1]['value'])->toBe('<105 kg')
        ->and(BulkText::money('1.235.000 đ'))->toBe(1235000)->and(BulkText::money('abc'))->toBeNull();
});

function bulkOwner(array $permissions = []): User
{
    return User::query()->create(['name' => 'Thử', 'username' => 'wb-'.bin2hex(random_bytes(4)), 'password' => 'test-password',
        'role' => $permissions === [] ? User::ROLE_OWNER : User::ROLE_EDITOR, 'permissions' => $permissions, 'is_active' => true]);
}

it('previews and applies a file on the admin page, and keeps it from people without the bulk permission', function () {
    Storage::fake('local');
    $this->actingAs(bulkOwner(), 'admin');
    $p = sampleProduct();
    Storage::disk('local')->put('bulk-uploads/a.csv', "ID sản phẩm,Bảo hành\n{$p->id},36 tháng thử\n");

    $page = Livewire\Livewire::test(ProductBulkPage::class)
        ->callAction('previewFile', ['file' => ['bulk-uploads/a.csv'], 'file_name' => 'a.csv']);
    expect($page->get('token'))->not->toBeNull()->and($p->fresh()->warranty)->not->toBe('36 tháng thử');
    $page->assertSee('Xem trước')->call('showRows', 'changes')->assertSee('36 tháng thử')
        ->callAction('apply')->assertHasNoActionErrors();
    expect($p->fresh()->warranty)->toBe('36 tháng thử')->and($page->get('token'))->toBeNull()
        ->and(DB::table('admin_audit_events')->where('action', 'product.bulk_import')->exists())->toBeTrue();

    $this->flushSession();
    $this->actingAs(bulkOwner(['catalog']), 'admin');
    $this->get('/admin/nhap-xuat-san-pham')->assertForbidden();
});

it('adds pictures from a zip named by product code and never replaces a main picture', function () {
    Storage::fake('local');
    Storage::fake('upload_product');
    $p = sampleProduct();
    $p->update(['code' => 'ZIP-A1', 'image' => 'co-san.jpg']);
    $empty = Product::query()->whereKeyNot($p->id)->firstOrFail();
    $empty->update(['code' => 'ZIP-B2', 'image' => null]);
    $jpg = UploadedFile::fake()->image('x.jpg', 2400, 1200)->get();
    $zipPath = tempnam(sys_get_temp_dir(), 'z');
    $zip = new ZipArchive;
    $zip->open($zipPath, ZipArchive::OVERWRITE);
    foreach (['ZIP-A1-01.jpg', 'ZIP-A1-02.jpg', 'ZIP-B2-01.jpg', 'KHONG-CO-01.jpg'] as $name) {
        $zip->addFromString($name, $jpg);
    }
    $zip->close();

    $images = app(BulkImages::class);
    $preview = $images->preview($zipPath, 'anh.zip');
    expect($preview['counts'])->toMatchArray(['ready' => 2, 'ready_main' => 1, 'ready_gallery' => 1, 'existing' => 1, 'missing_product' => 1, 'error' => 0]);
    expect($images->apply($preview))->toBe(2)
        ->and($p->fresh()->image)->toBe('co-san.jpg')->and($empty->fresh()->image)->toBe('ZIP-B2-01.jpg')
        ->and($p->images()->where('path', 'ZIP-A1-02.jpg')->exists())->toBeTrue()
        ->and(max(getimagesize(Storage::disk('upload_product')->path('ZIP-B2-01.jpg'))[0], 0))->toBe(1920);
});

it('sends Google only products that meet every condition', function () {
    Storage::fake('upload_product');
    Storage::disk('upload_product')->put('sach.jpg', UploadedFile::fake()->image('s.jpg', 800, 800)->get());
    Storage::disk('upload_product')->put('nho.jpg', UploadedFile::fake()->image('n.jpg', 200, 200)->get());
    DB::table('products')->update(['feed_image' => null]);
    $ok = sampleProduct();
    $ok->update(['code' => 'FEED-1', 'feed_image' => 'sach.jpg', 'regular_price' => 1_000_000, 'sale_price' => 900_000, 'quote_only' => false]);
    $small = Product::query()->where('is_visible', true)->whereKeyNot($ok->id)->firstOrFail();
    $small->update(['code' => 'FEED-2', 'feed_image' => 'nho.jpg', 'regular_price' => 500_000]);
    $quote = Product::query()->where('is_visible', true)->whereNotIn('id', [$ok->id, $small->id])->firstOrFail();
    $quote->update(['code' => 'FEED-3', 'feed_image' => 'sach.jpg', 'regular_price' => 500_000, 'quote_only' => true]);

    // No clean Shopping picture: the main picture stands in when it is big enough, and a too-small one does not.
    Storage::disk('upload_product')->put('chinh.jpg', UploadedFile::fake()->image('c.jpg', 900, 900)->get());
    $main = Product::query()->where('is_visible', true)->whereNotIn('id', [$ok->id, $small->id, $quote->id])->firstOrFail();
    $main->update(['code' => 'FEED-4', 'feed_image' => null, 'image' => 'chinh.jpg', 'regular_price' => 700_000, 'sale_price' => null, 'quote_only' => false]);
    $tiny = Product::query()->where('is_visible', true)->whereNotIn('id', [$ok->id, $small->id, $quote->id, $main->id])->firstOrFail();
    $tiny->update(['code' => 'FEED-5', 'feed_image' => null, 'image' => 'nho.jpg', 'regular_price' => 700_000, 'sale_price' => null, 'quote_only' => false]);

    $rows = app(MerchantFeed::class)->build('https://phucthinhsolar.com')['rows'];
    $byCode = collect($rows)->keyBy(0);
    expect($rows)->toHaveCount(2)->and($byCode['FEED-4'][4])->toBe('https://phucthinhsolar.com/upload/product/chinh.jpg')->and($byCode->has('FEED-5'))->toBeFalse();
    $rows = [$byCode['FEED-1']];
    expect($rows)->toHaveCount(1)->and($rows[0][0])->toBe('FEED-1')->and($rows[0][4])->toBe('https://phucthinhsolar.com/upload/product/sach.jpg')
        ->and($rows[0][6])->toBe('1000000 VND')->and($rows[0][7])->toBe('900000 VND');
});

it('serves the Merchant Center feed as RSS at /google-shopping.xml, and nothing while prices are hidden', function () {
    Storage::fake('upload_product');
    Storage::disk('upload_product')->put('sach.jpg', UploadedFile::fake()->image('s.jpg', 800, 800)->get());
    DB::table('products')->update(['feed_image' => null]);
    sampleProduct()->update(['code' => 'FEED-X1', 'name' => 'Đèn pha & bộ "A"', 'feed_image' => 'sach.jpg', 'regular_price' => 1_000_000, 'sale_price' => null, 'quote_only' => false]);
    Cache::forget('merchant-feed-xml');

    DB::table('settings')->updateOrInsert(['key' => 'public_product_prices'], ['value' => json_encode('0')]);
    app(SiteSettings::class)->clear();
    $this->get('/google-shopping.xml')->assertNotFound();

    DB::table('settings')->updateOrInsert(['key' => 'public_product_prices'], ['value' => json_encode('1')]);
    app(SiteSettings::class)->clear();
    $xml = $this->get('/google-shopping.xml')->assertOk()->assertHeader('X-Robots-Tag', 'noindex')->getContent();
    $feed = simplexml_load_string($xml);
    $items = $feed->channel->item;
    expect($items)->toHaveCount(1)
        ->and((string) $items[0]->children('g', true)->id)->toBe('FEED-X1')
        ->and((string) $items[0]->children('g', true)->title)->toBe('Đèn pha & bộ "A"')
        ->and((string) $items[0]->children('g', true)->price)->toBe('1000000 VND')
        ->and(isset($items[0]->children('g', true)->sale_price))->toBeFalse();
});

it('keeps the existing public feed until verified availability is explicitly released', function () {
    config(['services.merchant_feed.verified_enabled' => false]);
    Storage::fake('upload_product');
    Storage::disk('upload_product')->put('merchant-old.jpg', UploadedFile::fake()->image('merchant-old.jpg', 800, 800)->get());
    DB::table('products')->update(['feed_image' => null]);
    $brandId = DB::table('brands')->insertGetId(['name' => '<b>Legacy & Solar</b>', 'slug' => 'merchant-legacy-brand', 'is_visible' => true, 'created_at' => now(), 'updated_at' => now()]);
    $product = sampleProduct();
    $product->update(['code' => 'FEED-LEGACY-NULL', 'brand_id' => $brandId, 'feed_image' => 'merchant-old.jpg', 'merchant_availability' => null, 'regular_price' => 100000]);
    DB::table('settings')->updateOrInsert(['key' => 'public_product_prices'], ['value' => json_encode('1')]);
    app(SiteSettings::class)->clear();
    Cache::forget('merchant-feed-xml');

    $response = $this->get('/google-shopping.xml')->assertOk()->assertHeader('X-Feed-Mode', 'legacy');
    $items = simplexml_load_string($response->getContent())->channel->item;
    expect($items)->toHaveCount(1)
        ->and((string) $items[0]->children('g', true)->id)->toBe('FEED-LEGACY-NULL')
        ->and((string) $items[0]->children('g', true)->availability)->toBe('in_stock')
        ->and((string) $items[0]->children('g', true)->brand)->toBe('Legacy & Solar');

    config(['services.merchant_feed.verified_enabled' => true, 'services.merchant_feed.verified_minimum_items' => 286]);
    Cache::forget('merchant-feed-xml-verified-v1');
    $fallback = $this->get('/google-shopping.xml')->assertOk()->assertHeader('X-Feed-Mode', 'legacy-fallback');
    $fallbackItems = simplexml_load_string($fallback->getContent())->channel->item;
    expect($fallbackItems)->toHaveCount(1)
        ->and((string) $fallbackItems[0]->children('g', true)->id)->toBe('FEED-LEGACY-NULL')
        ->and((string) $fallbackItems[0]->children('g', true)->availability)->toBe('in_stock')
        ->and((string) $fallbackItems[0]->children('g', true)->brand)->toBe((string) $items[0]->children('g', true)->brand);
});

it('requires verified availability before replacing the legacy feed and does not cache an empty verified result', function () {
    config(['services.merchant_feed.verified_enabled' => true]);
    Storage::fake('upload_product');
    Storage::disk('upload_product')->put('merchant-verified.jpg', UploadedFile::fake()->image('merchant-verified.jpg', 800, 800)->get());
    DB::table('products')->update(['feed_image' => null]);
    DB::table('products')->update(['merchant_availability' => null, 'merchant_gtin' => null, 'merchant_mpn' => null, 'merchant_identifiers_absent' => false]);
    $product = sampleProduct();
    $product->update(['code' => 'FEED-VERIFIED', 'feed_image' => 'merchant-verified.jpg', 'merchant_availability' => null,
        'merchant_gtin' => '042100005264', 'regular_price' => 100000, 'sale_price' => null, 'quote_only' => false, 'is_visible' => true]);
    DB::table('settings')->updateOrInsert(['key' => 'public_product_prices'], ['value' => json_encode('1')]);
    app(SiteSettings::class)->clear();
    Cache::forget('merchant-feed-xml-verified-v1');
    Cache::forget('merchant-feed-xml');

    $legacyFallback = $this->get('/google-shopping.xml')->assertOk()->assertHeader('X-Feed-Mode', 'legacy-fallback');
    $fallbackXml = simplexml_load_string($legacyFallback->getContent());
    $fallbackItems = $fallbackXml->channel->item;
    expect($fallbackItems)->not->toBeEmpty()->and(Cache::has('merchant-feed-xml-verified-v1'))->toBeFalse();
    $product->update(['merchant_availability' => 'in_stock']);
    $otherProducts = Product::query()->where('is_visible', true)->whereKeyNot($product->id)->orderBy('id')->limit(5)->get();
    $brandId = DB::table('brands')->insertGetId(['name' => 'Merchant MPN brand', 'slug' => 'merchant-mpn-brand', 'is_visible' => true, 'created_at' => now(), 'updated_at' => now()]);
    $otherProducts[0]->update(['code' => 'FEED-MPN', 'brand_id' => $brandId, 'merchant_availability' => 'in_stock', 'merchant_mpn' => 'MPN-22', 'feed_image' => 'merchant-verified.jpg', 'regular_price' => 120000, 'sale_price' => null, 'quote_only' => false, 'is_visible' => true]);
    $otherProducts[1]->update(['code' => 'FEED-NO-UPI', 'merchant_availability' => 'in_stock', 'merchant_identifiers_absent' => true, 'feed_image' => 'merchant-verified.jpg', 'regular_price' => 130000, 'sale_price' => null, 'quote_only' => false, 'is_visible' => true]);
    $otherProducts[2]->update(['code' => 'FEED-OUT', 'merchant_availability' => 'out_of_stock', 'feed_image' => 'merchant-verified.jpg', 'regular_price' => 140000, 'sale_price' => null, 'quote_only' => false, 'is_visible' => true]);
    $otherProducts[3]->update(['code' => 'FEED-QUOTE', 'merchant_availability' => 'in_stock', 'feed_image' => 'merchant-verified.jpg', 'regular_price' => 150000, 'sale_price' => null, 'quote_only' => true, 'is_visible' => true]);

    config(['services.merchant_feed.verified_minimum_items' => 4]);
    $this->get('/google-shopping.xml')->assertOk()->assertHeader('X-Feed-Mode', 'legacy-fallback');
    config(['services.merchant_feed.verified_minimum_items' => 3]);
    $response = $this->get('/google-shopping.xml')->assertOk()->assertHeader('X-Feed-Mode', 'verified');
    $items = simplexml_load_string($response->getContent())->channel->item;
    $byId = [];
    foreach ($items as $item) {
        $merchantItem = $item->children('g', true);
        $byId[(string) $merchantItem->id] = $merchantItem;
    }
    // Feed rows are ordered by database product ID, not by fixture update order.
    $feedIds = array_keys($byId);
    sort($feedIds);
    expect($feedIds)->toBe(['FEED-MPN', 'FEED-NO-UPI', 'FEED-VERIFIED'])
        ->and((string) $byId['FEED-VERIFIED']->availability)->toBe('in_stock')
        ->and((string) $byId['FEED-VERIFIED']->gtin)->toBe('042100005264')
        ->and((string) $byId['FEED-VERIFIED']->identifier_exists)->toBe('yes')
        ->and((string) $byId['FEED-MPN']->mpn)->toBe('MPN-22')
        ->and((string) $byId['FEED-MPN']->identifier_exists)->toBe('yes')
        ->and((string) $byId['FEED-NO-UPI']->identifier_exists)->toBe('no')
        ->and(Cache::has(MerchantFeed::VERIFIED_CACHE_KEY))->toBeTrue();

    // An availability change must reach the next fetch, not wait for the hourly cache.
    $product->update(['merchant_availability' => null]);
    expect(Cache::has(MerchantFeed::VERIFIED_CACHE_KEY))->toBeFalse();
    $this->get('/google-shopping.xml')->assertOk()->assertHeader('X-Feed-Mode', 'legacy-fallback');
    // The failed gate is remembered, but a product change clears it so the next fetch rebuilds.
    expect(Cache::get(MerchantFeed::VERIFIED_BELOW_CACHE_KEY))->toBe(2);
    $product->update(['merchant_availability' => 'in_stock']);
    expect(Cache::has(MerchantFeed::VERIFIED_BELOW_CACHE_KEY))->toBeFalse();
    $this->get('/google-shopping.xml')->assertOk()->assertHeader('X-Feed-Mode', 'verified');

    $csvResponse = app(MerchantFeed::class)->download([array_values(array_combine(MerchantFeed::VERIFIED_HEADERS, [
        'FEED-VERIFIED', 'Feed', 'Description', 'https://example.test/p', 'https://example.test/i.jpg', 'in_stock', '100000 VND', '', 'Brand', 'new', 'yes', '042100005264', '', '', '',
    ]))], true);
    ob_start();
    $csvResponse->sendContent();
    $csv = (string) ob_get_clean();
    $lines = array_map(fn (string $line) => str_getcsv($line, ',', '"', ''), array_values(array_filter(explode("\n", trim($csv)), fn (string $line) => $line !== '')));
    expect($lines[0])->toBe(MerchantFeed::VERIFIED_HEADERS)
        ->and($lines[1][5])->toBe('in_stock')
        ->and($lines[1][10])->toBe('yes')
        ->and($lines[1][11])->toBe('042100005264');
});

it('offers only real photos as additional images in the Merchant feed, never the numbered poster pictures', function () {
    Storage::fake('upload_product');
    foreach (['chinh.jpg', 'that-1.jpg', 'poster.jpg', 'be.jpg'] as $file) {
        Storage::disk('upload_product')->put($file, UploadedFile::fake()->image($file, $file === 'be.jpg' ? 200 : 800, $file === 'be.jpg' ? 200 : 800)->get());
    }
    DB::table('products')->update(['feed_image' => null]);
    $product = sampleProduct();
    $product->update(['code' => 'FEED-X2', 'name' => 'Đèn thử', 'image' => 'chinh.jpg', 'feed_image' => null, 'image_secondary' => null, 'regular_price' => 1_000_000, 'sale_price' => null, 'quote_only' => false]);
    $now = now();
    foreach ([['that-1.jpg', 1], ['be.jpg', 2], ['poster.jpg', 502]] as [$path, $order]) {
        DB::table('product_images')->insert(['product_id' => $product->id, 'path' => $path, 'is_visible' => true, 'sort_order' => $order, 'created_at' => $now, 'updated_at' => $now]);
    }
    DB::table('settings')->updateOrInsert(['key' => 'public_product_prices'], ['value' => json_encode('1')]);
    app(SiteSettings::class)->clear();
    Cache::forget('merchant-feed-xml');
    $feed = simplexml_load_string($this->get('/google-shopping.xml')->assertOk()->getContent());
    $extra = collect($feed->channel->item[0]->children('g', true)->additional_image_link)->map(fn ($u) => basename((string) $u))->values()->all();
    expect($extra)->toBe(['that-1.jpg']);
});

it('keeps the legacy feed column for column while the release gate is off, even for products with verified codes', function () {
    config(['services.merchant_feed.verified_enabled' => false]);
    Storage::fake('upload_product');
    foreach (['legacy-main.jpg', 'legacy-extra.jpg'] as $file) {
        Storage::disk('upload_product')->put($file, UploadedFile::fake()->image($file, 800, 800)->get());
    }
    DB::table('products')->update(['feed_image' => null]);
    $product = sampleProduct();
    $product->update(['code' => 'LEG-13', 'feed_image' => 'legacy-main.jpg', 'image_secondary' => 'legacy-extra.jpg', 'regular_price' => 100000, 'sale_price' => null, 'quote_only' => false,
        'merchant_availability' => 'in_stock', 'merchant_gtin' => '042100005264', 'merchant_mpn' => 'MPN-LEG']);
    DB::table('products')->where('id', '<>', $product->id)->update(['is_visible' => false]);
    $productType = str_replace(' › ', ' > ', (string) (Options::categoryPaths()[$product->category_id] ?? ''));
    expect($productType)->not->toBe('');
    $feed = app(MerchantFeed::class);

    $row = $feed->build('https://phucthinhsolar.com')['rows'][0];
    expect(MerchantFeed::HEADERS)->toHaveCount(13)
        ->and($row)->toHaveCount(13)
        ->and(array_combine(MerchantFeed::HEADERS, $row))->toMatchArray([
            'id' => 'LEG-13', 'availability' => 'in_stock', 'condition' => 'new', 'identifier_exists' => 'no',
            'product_type' => $productType, 'additional_image_link' => 'https://phucthinhsolar.com/upload/product/legacy-extra.jpg',
        ]);

    DB::table('settings')->updateOrInsert(['key' => 'public_product_prices'], ['value' => json_encode('1')]);
    app(SiteSettings::class)->clear();
    Cache::forget('merchant-feed-xml');
    $item = simplexml_load_string($this->get('/google-shopping.xml')->assertOk()->assertHeader('X-Feed-Mode', 'legacy')->getContent())->channel->item[0]->children('g', true);
    expect((string) $item->product_type)->toBe($productType)
        ->and((string) $item->additional_image_link)->toBe('https://phucthinhsolar.com/upload/product/legacy-extra.jpg')
        ->and((string) $item->identifier_exists)->toBe('no')
        ->and(isset($item->gtin))->toBeFalse()
        ->and(isset($item->mpn))->toBeFalse();

    $verifiedRow = array_combine(MerchantFeed::VERIFIED_HEADERS, $feed->build('https://phucthinhsolar.com', true)['rows'][0]);
    expect($verifiedRow)->toMatchArray(['identifier_exists' => 'yes', 'gtin' => '042100005264', 'mpn' => 'MPN-LEG', 'product_type' => $productType,
        'additional_image_link' => 'https://phucthinhsolar.com/upload/product/legacy-extra.jpg']);
});

it('reports a broken Shopping picture instead of swapping in the main picture', function () {
    Storage::fake('upload_product');
    Storage::disk('upload_product')->put('main-big.jpg', UploadedFile::fake()->image('main-big.jpg', 900, 900)->get());
    Storage::disk('upload_product')->put('shop-small.jpg', UploadedFile::fake()->image('shop-small.jpg', 300, 300)->get());
    DB::table('products')->update(['feed_image' => null]);
    $product = sampleProduct();
    $product->update(['code' => 'FEED-SHOP-PIC', 'image' => 'main-big.jpg', 'feed_image' => 'shop-small.jpg', 'regular_price' => 100000, 'sale_price' => null, 'quote_only' => false]);
    DB::table('products')->where('id', '<>', $product->id)->update(['is_visible' => false]);
    $feed = app(MerchantFeed::class);

    expect($feed->build('https://phucthinhsolar.com')['rows'])->toBe([])
        ->and($feed->readiness('https://phucthinhsolar.com')[0]['legacy'])->toBe('image_too_small');
    $product->update(['feed_image' => 'khong-co-tep.jpg']);
    expect($feed->readiness('https://phucthinhsolar.com')[0]['legacy'])->toBe('image_file');
    $product->update(['feed_image' => null]);
    expect($feed->build('https://phucthinhsolar.com')['rows'][0][4])->toBe('https://phucthinhsolar.com/upload/product/main-big.jpg');
});

it('reports every Merchant blocker per product without writing anything', function () {
    Storage::fake('upload_product');
    Storage::disk('upload_product')->put('ready.jpg', UploadedFile::fake()->image('ready.jpg', 800, 800)->get());
    DB::table('products')->update(['feed_image' => null, 'merchant_availability' => null, 'merchant_gtin' => null, 'merchant_mpn' => null, 'merchant_identifiers_absent' => false]);
    $products = Product::query()->where('is_visible', true)->orderBy('id')->limit(3)->get();
    $brandId = DB::table('brands')->insertGetId(['name' => 'Ready brand', 'slug' => 'ready-brand', 'is_visible' => true, 'created_at' => now(), 'updated_at' => now()]);
    $products[0]->update(['code' => '', 'brand_id' => null, 'quote_only' => true, 'feed_image' => 'ready.jpg', 'regular_price' => 0, 'sale_price' => null]);
    $products[1]->update(['code' => 'READY-OK', 'brand_id' => $brandId, 'quote_only' => false, 'feed_image' => 'ready.jpg', 'regular_price' => 100000, 'sale_price' => null,
        'merchant_availability' => 'in_stock', 'merchant_gtin' => '042100005264']);
    $products[2]->update(['code' => 'READY-MPN', 'brand_id' => null, 'quote_only' => false, 'feed_image' => 'ready.jpg', 'regular_price' => 100000, 'sale_price' => null, 'merchant_mpn' => 'X-1']);
    DB::table('products')->whereNotIn('id', $products->pluck('id'))->update(['is_visible' => false]);
    $before = DB::table('products')->orderBy('id')->get()->toJson();

    $report = collect(app(MerchantFeed::class)->readiness('https://phucthinhsolar.com'))->keyBy('id');
    // All independent blockers, so fixing the code alone is not mistaken for enough.
    expect($report[$products[0]->id]['needs'])->toBe(['code_missing', 'quote_only', 'price_missing', 'brand', 'availability', 'identifiers'])
        ->and($report[$products[0]->id]['legacy'])->toBe('code_missing')
        ->and($report[$products[1]->id]['needs'])->toBe([])
        ->and($report[$products[1]->id]['legacy'])->toBeNull()
        ->and($report[$products[1]->id]['verified'])->toBeNull()
        ->and($report[$products[1]->id]['identifier_exists'])->toBe('yes')
        // An MPN without a brand does not prove identifiers exist.
        ->and($report[$products[2]->id]['needs'])->toBe(['brand', 'availability'])
        ->and($report[$products[2]->id]['identifier_exists'])->toBe('')
        ->and($report[$products[2]->id]['verified'])->toBe('availability');

    $csv = tempnam(sys_get_temp_dir(), 'ready');
    $this->artisan('pts:merchant-readiness', ['--csv' => $csv, '--only-blocked' => true])->assertSuccessful();
    $lines = array_values(array_filter(explode("\n", (string) file_get_contents($csv))));
    expect($lines)->toHaveCount(3)->and($lines[0])->toStartWith("\xEF\xBB\xBFid,code,name");
    @unlink($csv);
    expect(DB::table('products')->orderBy('id')->get()->toJson())->toBe($before);
});

it('flags an all-capitals title as an advisory without blocking the feed or renaming the product', function () {
    $product = sampleProduct();
    $needs = fn () => collect(app(MerchantFeed::class)->readiness('https://phucthinhsolar.com'))->keyBy('id')[$product->id];
    $product->update(['name' => 'QUẠT QUỲ SOLAR ORIANA - PRO']);
    expect($needs()['needs'])->toContain('title_all_caps')->and($needs()['legacy'])->not->toBe('title_all_caps');
    expect($product->fresh()->name)->toBe('QUẠT QUỲ SOLAR ORIANA - PRO');
    $product->update(['name' => 'Biến tần bơm NLMT EPSIVO EPV230-4T2.2G']);
    expect($needs()['needs'])->not->toContain('title_all_caps');
});

it('writes the readiness CSV without formulas and keeps GTIN leading zeros', function () {
    $out = fopen('php://memory', 'w+b');
    MerchantReadinessReport::write($out, [[
        'id' => 7, 'code' => '=HYPERLINK("http://x","y")', 'name' => '+cmd', 'slug' => 'den-a', 'legacy' => null, 'verified' => 'availability',
        'brand' => '@SUM(1)', 'availability' => '', 'gtin' => '042100005264', 'mpn' => "-\tX", 'identifier_exists' => 'yes', 'needs' => ['availability'],
    ]]);
    rewind($out);
    $lines = array_map(fn (string $line) => str_getcsv($line, ',', '"', ''), array_values(array_filter(explode("\n", (string) stream_get_contents($out)))));
    fclose($out);
    $row = array_combine(MerchantReadinessReport::COLUMNS, $lines[1]);
    expect($row['code'])->toBe('\'=HYPERLINK("http://x","y")')
        ->and($row['name'])->toBe("'+cmd")
        ->and($row['brand'])->toBe("'@SUM(1)")
        ->and($row['mpn'])->toBe("'-\tX")
        ->and($row['gtin'])->toBe("'042100005264")
        ->and(MerchantIdentifier::gtin($row['gtin']))->toBe('042100005264')
        ->and($row['slug'])->toBe('den-a')
        ->and($row['legacy_feed'])->toBe('in');
});

it('gives a product saved without a code the code PTS-<id> and keeps a code that was typed', function () {
    $row = bulkPlan([bulkRow(['name' => 'Đèn chưa có mã', 'category' => leafCategory()])])['rows'][0];
    expect($row['errors'])->toBe([]);

    $made = Product::query()->create(['name' => 'Đèn chưa có mã', 'slug' => 'den-chua-co-ma', 'category_id' => Product::query()->value('category_id'), 'is_visible' => false, 'code' => '']);
    expect($made->fresh()->code)->toBe(sprintf('PTS-%06d', $made->id));

    $made->update(['code' => 'MA-THUC-TE-01']);
    expect($made->fresh()->code)->toBe('MA-THUC-TE-01');

    $typed = Product::query()->create(['name' => 'Đèn có mã', 'slug' => 'den-co-ma', 'category_id' => Product::query()->value('category_id'), 'is_visible' => false, 'code' => 'ABC-1']);
    expect($typed->fresh()->code)->toBe('ABC-1');
});
