<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

// Every feature test runs inside a transaction on the app database and leaves nothing behind.
pest()->extend(TestCase::class)->use(DatabaseTransactions::class)->in('Feature');

// A developer database drifts as the site is used. A test arranges every record or setting its result
// depends on, inside its own transaction, instead of assuming the state of the copy it runs on.

/** One visible payment method of each kind the shop treats differently. */
function arrangePaymentKinds(): void
{
    foreach (['cash' => 'Thanh toán tại công ty', 'bank_transfer' => 'Chuyển khoản ngân hàng', 'cod' => 'Thanh toán khi nhận hàng (COD)'] as $kind => $name) {
        $id = DB::table('payment_methods')->where('kind', $kind)->value('id');
        $id === null
            ? DB::table('payment_methods')->insert(['kind' => $kind, 'name' => $name, 'is_visible' => true, 'created_at' => now(), 'updated_at' => now()])
            : DB::table('payment_methods')->where('id', $id)->update(['is_visible' => true]);
    }
}

/** An empty knowledge section and planner, as the editorial import commands first meet them. */
function arrangeEmptyKnowledgeSection(): void
{
    DB::table('editorial_plan_items')->delete();
    DB::table('posts')->where('kind', 'article')->delete();
}

/** Sends a request carrying the session cookie of the previous one, like a browser. */
function shop(string $method, string $uri, array $body = [])
{
    // Cookies come back already encrypted, so they are replayed as they are.
    $test = test()->withUnencryptedCookies($GLOBALS['shopCookies']);
    $response = $method === 'GET' ? $test->getJson($uri) : $test->postJson($uri, $body);
    foreach ($response->headers->getCookies() as $cookie) {
        $GLOBALS['shopCookies'][$cookie->getName()] = $cookie->getValue();
    }

    return $response;
}
