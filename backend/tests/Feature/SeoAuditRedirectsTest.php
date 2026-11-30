<?php

use App\Domain\Routing\PublicRouteResolver;
use App\Domain\Routing\Redirects;
use App\Domain\Solutions\SolutionHub;
use Illuminate\Support\Facades\DB;

it('sends the old PHP short addresses and the empty Trụ đèn shelf somewhere that answers', function () {
    $migration = require database_path('migrations/2026_11_13_000100_redirect_old_paths_found_in_seo_audit.php');
    $migration->up();

    expect(Redirects::find('/lienhe'))->toBe('/lien-he/')
        ->and(Redirects::find('/lienhe/'))->toBe('/lien-he/')
        ->and(Redirects::find('/index.php'))->toBe('/')
        ->and(Redirects::find('/danh-muc-san-pham/tru-den/'))->toBe('/danh-muc-san-pham/den-nlmt/den-duong/')
        ->and(Redirects::find('/thanh-toan-tai-cong-ty'))->toBe('/ho-tro/huong-dan-dat-hang-va-thanh-toan/');

    // An older address that pointed at the empty shelf now goes straight to the live one (one hop).
    Redirects::record('/tru-den-thu', '/danh-muc-san-pham/tru-den/');
    $migration->up();
    expect(Redirects::find('/tru-den-thu'))->toBe('/danh-muc-san-pham/den-nlmt/den-duong/');
});

it('offers only product groups whose page exists as shortcuts on the solution pages', function () {
    $empty = (int) DB::table('categories')->insertGetId(['name' => 'Nhóm rỗng', 'slug' => 'nhom-rong-'.bin2hex(random_bytes(3)), 'depth' => 1, 'sort_order' => 0, 'is_visible' => true, 'created_at' => now(), 'updated_at' => now()]);

    $ids = array_column(SolutionHub::liveProductGroups(DB::connection()), 'id');
    expect($ids)->not->toContain($empty)
        ->and(count($ids))->toBeGreaterThan(0);
});

it('sends an old bare category slug of an empty shelf straight to the live page in one hop', function () {
    $empty = (int) DB::table('categories')->insertGetId(['name' => 'Kệ rỗng', 'slug' => 'ke-rong-thu', 'depth' => 1, 'sort_order' => 0, 'is_visible' => true, 'created_at' => now(), 'updated_at' => now()]);
    $resolver = app(PublicRouteResolver::class);
    expect($resolver->handle(['slug' => 'ke-rong-thu'])[0])->toBe(404);

    Redirects::record('/danh-muc-san-pham/ke-rong-thu/', '/danh-muc-san-pham/den-nlmt/');
    [$status, $body] = app(PublicRouteResolver::class)->handle(['slug' => 'ke-rong-thu']);
    expect($status)->toBe(200)->and($body['canonicalPath'])->toBe('/danh-muc-san-pham/den-nlmt/');
    unset($empty);
});

it('sends the addresses reported by Search Console to their current page, with or without the slash', function () {
    $migration = require database_path('migrations/2026_11_30_000100_redirect_old_paths_reported_by_search_console.php');
    $migration->up();
    $migration->up();
    $article = '/4-luu-y-quan-trong-khi-lap-dat-va-su-dung-den-nang-luong-mat-troi';
    $warranty = '/ho-tro/chinh-sach-bao-hanh-bao-tri-va-ho-tro-ky-thuat/';

    foreach (['/solution'.$article, '/solution'.$article.'/'] as $old) {
        $this->getJson('/api/v1/redirect?path='.urlencode($old))->assertOk()->assertExactJson(['location' => $article]);
    }
    foreach (['/ho-tro/chinh-sach-bao-hanh', '/ho-tro/chinh-sach-bao-hanh/'] as $old) {
        expect(Redirects::find($old))->toBe($warranty);
    }
    // Only these exact addresses moved, and the destinations do not move again.
    expect(Redirects::find('/solution/bai-khac/'))->toBeNull()
        ->and(Redirects::find($article))->toBeNull()
        ->and(Redirects::find($warranty))->toBeNull();

    $migration->down();
    expect(Redirects::find('/ho-tro/chinh-sach-bao-hanh/'))->toBeNull()
        ->and(Redirects::find('/solution'.$article))->toBeNull();
});

it('does not replace pre-existing redirects and keeps them when the migration is rolled back', function () {
    $migration = require database_path('migrations/2026_11_30_000100_redirect_old_paths_reported_by_search_console.php');
    $article = '/solution/4-luu-y-quan-trong-khi-lap-dat-va-su-dung-den-nang-luong-mat-troi/';
    $warranty = '/ho-tro/chinh-sach-bao-hanh/';
    $oldTimestamp = now()->subDay();
    // A migrated database already holds the rows the migration adds.
    DB::table('redirects')->whereIn('from_path', [$article, $warranty])->delete();

    DB::table('redirects')->insert([
        ['from_path' => $article, 'to_path' => '/danh-muc-san-pham/', 'is_prefix' => false, 'source' => 'manual', 'hits' => 4, 'created_at' => $oldTimestamp, 'updated_at' => $oldTimestamp],
        ['from_path' => $warranty, 'to_path' => '/ho-tro/chinh-sach-bao-hanh-bao-tri-va-ho-tro-ky-thuat/', 'is_prefix' => false, 'source' => 'manual', 'hits' => 2, 'created_at' => $oldTimestamp, 'updated_at' => $oldTimestamp],
    ]);

    $migration->up();
    $articleRow = DB::table('redirects')->where('from_path', $article)->first();
    $warrantyRow = DB::table('redirects')->where('from_path', $warranty)->first();
    expect($articleRow->to_path)->toBe('/danh-muc-san-pham/')
        ->and($articleRow->source)->toBe('manual')
        ->and($articleRow->hits)->toBe(4)
        ->and($warrantyRow->to_path)->toBe('/ho-tro/chinh-sach-bao-hanh-bao-tri-va-ho-tro-ky-thuat/')
        ->and($warrantyRow->source)->toBe('manual')
        ->and($warrantyRow->hits)->toBe(2);

    $migration->down();
    expect(DB::table('redirects')->where('from_path', $article)->exists())->toBeTrue()
        ->and(DB::table('redirects')->where('from_path', $warranty)->exists())->toBeTrue();
});
