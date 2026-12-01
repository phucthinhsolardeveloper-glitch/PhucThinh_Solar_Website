<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

// Every public page downloads the tab icon, so the original upload must not be what it gets.

it('serves a large uploaded tab icon at icon size', function () {
    $root = sys_get_temp_dir().'/pts-icon-'.bin2hex(random_bytes(4));
    mkdir($root.'/photo', 0777, true);
    $image = imagecreatetruecolor(1354, 1269);
    imagepng($image, $root.'/photo/icon-thu.png');
    imagepng($image, $root.'/photo/icon thu.png');
    config(['site.upload_path' => $root]);
    Storage::fake('thumbs');
    DB::table('banners')->where('placement', 'favicon')->delete();
    $id = DB::table('banners')->insertGetId(['placement' => 'favicon', 'title' => 'Icon thử', 'image' => 'icon-thu.png', 'is_visible' => true, 'created_at' => now(), 'updated_at' => now()]);

    $path = $this->getJson('/api/v1/site')->assertOk()->json('brand.favicon');
    expect($path)->toBe('/thumbs/192x192x3/upload/photo/icon-thu.png');
    $response = $this->get($path)->assertOk()->assertHeader('Content-Type', 'image/png');
    [$width, $height] = getimagesize($response->baseResponse->getFile()->getPathname());
    expect(max($width, $height))->toBe(192);

    // A name the thumbnail route does not accept keeps the original address instead of a broken one.
    DB::table('banners')->where('id', $id)->update(['image' => 'icon thu.png']);
    app()->forgetScopedInstances();
    expect($this->getJson('/api/v1/site')->json('brand.favicon'))->toBe('/upload/photo/icon thu.png');
});
