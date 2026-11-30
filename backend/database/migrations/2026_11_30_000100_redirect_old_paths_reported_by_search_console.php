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
    private const MOVES = [
        '/solution/4-luu-y-quan-trong-khi-lap-dat-va-su-dung-den-nang-luong-mat-troi/' => '/4-luu-y-quan-trong-khi-lap-dat-va-su-dung-den-nang-luong-mat-troi',
        '/ho-tro/chinh-sach-bao-hanh/' => '/ho-tro/chinh-sach-bao-hanh-bao-tri-va-ho-tro-ky-thuat/',
    ];

    public function up(): void
    {
        foreach (self::MOVES as $from => $to) {
            Redirects::record($from, $to, false, 'manual');
        }
    }

    public function down(): void
    {
        foreach (self::MOVES as $from => $to) {
            // A row that was edited in Admin afterwards points elsewhere and is kept.
            DB::table('redirects')->where('from_path', Redirects::normalise($from))->where('to_path', Redirects::normalise($to))->delete();
        }
    }
};
