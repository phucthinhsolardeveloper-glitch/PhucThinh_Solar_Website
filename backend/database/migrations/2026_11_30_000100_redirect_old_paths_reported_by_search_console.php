<?php

use App\Domain\Routing\Redirects;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Old addresses reported as "not found" by Search Console (2026-11-27) whose current page is known: the same article
 * slug under the former "/solution/" root, and the short name of the warranty policy.
 */
return new class extends Migration
{
    private const SOURCE = 'seo-20261130';

    private const MOVES = [
        '/solution/4-luu-y-quan-trong-khi-lap-dat-va-su-dung-den-nang-luong-mat-troi/' => '/4-luu-y-quan-trong-khi-lap-dat-va-su-dung-den-nang-luong-mat-troi',
        '/ho-tro/chinh-sach-bao-hanh/' => '/ho-tro/chinh-sach-bao-hanh-bao-tri-va-ho-tro-ky-thuat/',
    ];

    public function up(): void
    {
        foreach (self::MOVES as $from => $to) {
            $from = Redirects::normalise($from);
            $to = Redirects::normalise($to);
            if ($from === null || $to === null || DB::table('redirects')->where('from_path', $from)->exists()) {
                continue;
            }

            DB::table('redirects')->insertOrIgnore([
                'from_path' => $from,
                'to_path' => $to,
                'is_prefix' => false,
                'source' => self::SOURCE,
                'hits' => 0,
                'last_hit_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        foreach (self::MOVES as $from => $to) {
            $from = Redirects::normalise($from);
            $to = Redirects::normalise($to);
            if ($from === null || $to === null) {
                continue;
            }

            // Remove only rows this migration inserted and that still have their original destination.
            DB::table('redirects')->where('from_path', $from)->where('to_path', $to)->where('source', self::SOURCE)->delete();
        }
    }
};
