<?php

use App\Models\Layanan;
use App\Models\Order;
use App\Models\Pelanggan;
use App\Models\Pengaturan;
use App\Models\User;

beforeEach(function () {
    $this->kasir = User::factory()->create();
    $this->pelanggan = Pelanggan::create(['nama' => 'Budi Santoso', 'no_hp' => '0812-3456-7890']);
    $layanan = Layanan::create(['nama' => 'Cuci Setrika', 'kategori' => 'kiloan', 'satuan' => 'kg', 'harga' => 7000, 'durasi_jam' => 48]);
    Pengaturan::toko()->update(['nama_toko' => 'Laundry Wangi', 'alamat' => 'Jl. Melati 1', 'no_hp' => '0899111222']);

    $this->actingAs($this->kasir)->postJson('/api/v1/order', [
        'pelanggan_id' => $this->pelanggan->id, 'items' => [['layanan_id' => $layanan->id, 'qty' => 2]],
    ])->assertOk()->assertJsonStructure(['message', 'data' => ['id', 'kode']]);

    $this->order = Order::latest('id')->firstOrFail();
});

it('returns struk data with toko and items for the app printer, auth required', function () {
    $this->actingAs($this->kasir)->getJson("/api/v1/order/{$this->order->id}/struk")->assertOk()
        ->assertJsonPath('toko.nama_toko', 'Laundry Wangi')->assertJsonPath('toko.alamat', 'Jl. Melati 1')
        ->assertJsonPath('order.kode', $this->order->kode)->assertJsonPath('order.pelanggan.nama', 'Budi Santoso')
        ->assertJsonPath('order.items.0.nama_layanan', 'Cuci Setrika')->assertJsonPath('order.total', 14000);

    logoutSemua();
    $this->getJson("/api/v1/order/{$this->order->id}/struk")->assertUnauthorized();
});

it('builds WA message with placeholders replaced', function () {
    $pesan = $this->order->pesanWa('masuk');

    expect($pesan)->toContain('Halo Budi Santoso', $this->order->kode, 'Rp 14.000', url("/lacak/{$this->toko->slug}/{$this->order->kode}"))
        ->not->toContain('{')
        ->and($this->order->waUrl('selesai'))->toStartWith('https://wa.me/6281234567890?text=')
        ->toContain(rawurlencode('Sisa tagihan: Rp 14.000'));

    $this->actingAs($this->kasir)->getJson("/api/v1/order/{$this->order->id}")
        ->assertJsonPath('wa.masuk', fn ($url) => str_starts_with($url, 'https://wa.me/6281234567890?text='));
});

it('shows public lacak page without login, masked and without phone', function () {
    logoutSemua();

    $lacak = "/lacak/{$this->toko->slug}";

    $this->get("$lacak/{$this->order->kode}")
        ->assertOk()
        ->assertSee(['Laundry Wangi', 'Bu***', 'Rp 14.000', 'Antrian'])
        ->assertDontSee('Budi Santoso')
        ->assertDontSee('6281234567890')
        ->assertDontSee('Cuci Setrika');

    $this->get("$lacak?kode=".strtolower($this->order->kode))->assertRedirect("$lacak/{$this->order->kode}");
    $this->get($lacak)->assertOk();
    $this->get("$lacak/LND-000000-9999")->assertNotFound()->assertSee('Order tidak ditemukan');

    // kode yang sama di toko lain tidak terlihat dari slug toko ini, dan slug tak dikenal → 404
    $lain = buatToko(['nama_toko' => 'Laundry Lain']);
    $this->get("/lacak/{$lain->slug}/{$this->order->kode}")->assertNotFound();
    $this->get("/lacak/tidak-ada/{$this->order->kode}")->assertNotFound();
});

it('shows public download page with install instructions', function () {
    $this->get('/download')->assertOk()
        ->assertSee('Download Aplikasi')->assertSee('Tambah ke Layar Utama')->assertSee('manifest.webmanifest');
});
