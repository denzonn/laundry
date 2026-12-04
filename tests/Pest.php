<?php

use App\Models\Pengaturan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(function () {
        // SaaS: setiap test punya 1 toko aktif (paket Bisnis = semua fitur, user tanpa batas).
        // Request dengan user login memakai toko user itu (SetTokoAktif); request tamu mengosongkannya.
        $this->toko = buatToko();
    })
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/** Lepas login (juga setelah request API yang mengganti guard default ke sanctum). */
function logoutSemua(): void
{
    app('auth')->forgetGuards();
    app('auth')->shouldUse('web');
}

/** Toko kosong (tanpa data awal) lalu dijadikan toko aktif. */
function buatToko(array $attr = []): Pengaturan
{
    $toko = Pengaturan::forceCreate($attr + [
        'nama_toko' => 'Laundry Test', 'slug' => 'laundry-test-'.Str::lower(Str::random(5)),
        'paket' => 'bisnis', 'aktif_sampai' => now()->addMonth(),
    ] + Pengaturan::DEFAULT);
    Pengaturan::pakai($toko);

    return $toko;
}
