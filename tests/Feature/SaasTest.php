<?php

use App\Models\Layanan;
use App\Models\MetodePembayaran;
use App\Models\Order;
use App\Models\Pelanggan;
use App\Models\Pengaturan;
use App\Models\TagihanLangganan;
use App\Models\User;
use Illuminate\Support\Facades\Http;

/** Toko lengkap dengan owner, kasir, pelanggan, layanan, metode. Toko ini menjadi toko aktif. */
function tokoLengkap(string $nama): object
{
    $toko = buatToko(['nama_toko' => $nama]);

    return (object) [
        'toko' => $toko,
        'owner' => User::factory()->owner()->create(),
        'kasir' => User::factory()->create(),
        'pelanggan' => Pelanggan::create(['nama' => "Pelanggan $nama", 'no_hp' => '081234567890']),
        'layanan' => Layanan::create(['nama' => 'Cuci', 'kategori' => 'kiloan', 'satuan' => 'kg', 'harga' => 10000, 'durasi_jam' => 24]),
        'tunai' => MetodePembayaran::create(['nama' => 'Tunai']),
    ];
}

function orderDi($test, object $t, int $bayar = 0): Order
{
    $id = $test->actingAs($t->kasir)->postJson('/api/v1/order', [
        'pelanggan_id' => $t->pelanggan->id, 'items' => [['layanan_id' => $t->layanan->id, 'qty' => 2]],
    ] + ($bayar ? ['bayar' => $bayar, 'metode_pembayaran_id' => $t->tunai->id] : []))->assertOk()->json('data.id');

    Pengaturan::pakai($t->toko);

    return Order::findOrFail($id);
}

describe('isolasi data antar toko', function () {
    beforeEach(function () {
        $this->a = tokoLengkap('Toko A');
        $this->b = tokoLengkap('Toko B'); // no HP pelanggan sama di dua toko boleh
    });

    it('keeps orders, pelanggan and reports separate', function () {
        $orderA = orderDi($this, $this->a, 20000);
        $orderB = orderDi($this, $this->b, 5000);

        // kode berurutan per toko
        expect($orderA->kode)->toEndWith('-0001')->and($orderB->kode)->toEndWith('-0001');

        // toko B tidak bisa membuka / mengubah order toko A (web & API)
        $this->actingAs($this->b->owner)->getJson("/api/v1/order/{$orderA->id}")->assertNotFound();
        $this->actingAs($this->b->kasir)->getJson("/api/v1/order/{$orderA->id}")->assertNotFound();
        $this->actingAs($this->b->kasir)->postJson("/api/v1/order/{$orderA->id}/bayar", ['jumlah' => 1000, 'metode_pembayaran_id' => $this->b->tunai->id])->assertNotFound();
        $this->actingAs($this->b->kasir)->deleteJson("/api/v1/pelanggan/{$this->a->pelanggan->id}")->assertNotFound();

        // daftar hanya milik sendiri
        $this->actingAs($this->b->kasir)->getJson('/api/v1/order')->assertJsonPath('total', 1)->assertJsonPath('data.0.id', $orderB->id);
        $this->actingAs($this->b->kasir)->getJson('/api/v1/pelanggan')->assertJsonPath('total', 1)->assertJsonPath('data.0.nama', 'Pelanggan Toko B');

        // laporan & dashboard hanya uang toko sendiri
        $this->actingAs($this->b->owner)->get('/laporan/pendapatan')->assertViewHas('total', 5000);
        $this->actingAs($this->a->owner)->getJson('/api/v1/dashboard')->assertJsonPath('pendapatanHariIni', 20000);
    });

    it('rejects ids from another toko in validation', function () {
        $this->actingAs($this->b->kasir)->postJson('/api/v1/order', [
            'pelanggan_id' => $this->a->pelanggan->id,
            'items' => [['layanan_id' => $this->a->layanan->id, 'qty' => 1]],
            'bayar' => 1000, 'metode_pembayaran_id' => $this->a->tunai->id,
        ])->assertJsonValidationErrors(['pelanggan_id', 'items.0.layanan_id', 'metode_pembayaran_id']);

        // nama master yang sama boleh di toko berbeda, tapi tidak dobel di toko yang sama
        $this->actingAs($this->b->owner)->postJson('/api/v1/metode-pembayaran', ['nama' => 'Tunai'])->assertJsonValidationErrors('nama');
        $this->actingAs($this->b->owner)->postJson('/api/v1/metode-pembayaran', ['nama' => 'QRIS'])->assertOk();
        $this->actingAs($this->a->owner)->postJson('/api/v1/metode-pembayaran', ['nama' => 'QRIS'])->assertOk();
    });

    it('only lists and assigns users of the same toko', function () {
        $kurirA = User::forceCreate(['toko_id' => $this->a->toko->id, 'name' => 'Kurir A', 'email' => 'ka@x.id', 'password' => 'password', 'role' => 'kurir']);
        $orderB = orderDi($this, $this->b);

        $this->actingAs($this->b->owner)->getJson('/user/data')->assertJsonMissing(['email' => 'ka@x.id']);
        $this->actingAs($this->b->owner)->putJson("/user/{$kurirA->id}", ['name' => 'x', 'email' => 'ka@x.id', 'role' => 'kurir'])->assertNotFound();
        $this->actingAs($this->b->kasir)->postJson("/api/v1/order/{$orderB->id}/pengiriman", [
            'jenis' => 'antar', 'alamat' => 'Jl. X', 'jadwal' => now()->addHour()->format('Y-m-d H:i'), 'kurir_id' => $kurirA->id,
        ])->assertJsonValidationErrors('kurir_id');
    });

    it('returns nothing when no toko is active (fail-closed)', function () {
        Pengaturan::pakai(null);

        expect(Order::count())->toBe(0)->and(Pelanggan::count())->toBe(0)
            ->and(Pelanggan::withoutGlobalScope('toko')->count())->toBe(2);
        expect(fn () => Pelanggan::create(['nama' => 'X', 'no_hp' => '0811']))->toThrow(RuntimeException::class);
    });
});

describe('langganan & paket', function () {
    beforeEach(function () {
        $this->t = tokoLengkap('Toko C');
    });

    it('locks the toko when the subscription has expired', function () {
        $this->t->toko->forceFill(['aktif_sampai' => now()->subMinute()])->save();

        $this->actingAs($this->t->owner)->get('/dashboard')->assertRedirect('/langganan');
        $this->actingAs($this->t->owner)->get('/langganan')->assertOk()->assertSee('habis');
        $this->actingAs($this->t->kasir)->getJson('/api/v1/order')->assertStatus(402);
        $this->actingAs($this->t->kasir)->getJson('/api/v1/me')->assertOk()->assertJsonPath('langganan.aktif', false);
    });

    it('gates modules and user count by paket', function () {
        $this->t->toko->forceFill(['paket' => 'basic'])->save(); // maks 2 user (owner + kasir sudah ada)

        $this->actingAs($this->t->owner)->get('/bahan')->assertRedirect('/langganan');
        $this->actingAs($this->t->owner)->get('/laporan/laba-rugi')->assertRedirect('/langganan');
        $this->actingAs($this->t->owner)->get('/laporan/pendapatan')->assertOk();
        $this->actingAs($this->t->kasir)->getJson('/api/v1/pengiriman')->assertForbidden();
        $this->actingAs($this->t->kasir)->getJson('/api/v1/me')->assertJsonPath('langganan.fitur', []);

        $this->actingAs($this->t->owner)->postJson('/user', ['name' => 'Kasir 2', 'email' => 'k2@x.id', 'role' => 'kasir', 'password' => 'password123'])
            ->assertJsonValidationErrors('name');

        $this->t->toko->forceFill(['paket' => 'pro'])->save();
        $this->actingAs($this->t->owner)->postJson('/user', ['name' => 'Kurir', 'email' => 'kr@x.id', 'role' => 'kurir', 'password' => 'password123'])->assertOk();
    });

    it('extends from the remaining period, or from today when expired', function () {
        $toko = $this->t->toko;
        $toko->forceFill(['aktif_sampai' => now()->addDays(10)->endOfDay()])->save();
        $toko->perpanjang('pro', 1);
        expect($toko->aktif_sampai->toDateString())->toBe(now()->addDays(10)->addMonthNoOverflow()->toDateString());

        $toko->forceFill(['aktif_sampai' => now()->subDays(5)])->save();
        $toko->perpanjang('basic', 3);
        expect($toko->aktif_sampai->toDateString())->toBe(now()->addMonthsNoOverflow(3)->toDateString())
            ->and($toko->paket)->toBe('basic');
    });
});

describe('pembayaran Midtrans', function () {
    beforeEach(function () {
        config(['services.midtrans.server_key' => 'SB-Mid-server-TEST']);
        $this->t = tokoLengkap('Toko D');
        $this->t->toko->forceFill(['paket' => 'basic', 'aktif_sampai' => now()->addDays(3)->endOfDay()])->save();
        Http::fake(['*/v2/charge' => Http::response([
            'status_code' => '201', 'transaction_status' => 'pending',
            'actions' => [['name' => 'generate-qr-code', 'method' => 'GET', 'url' => 'https://api.sandbox.midtrans.com/qr.png']],
        ])]);
    });

    function notifikasi(TagihanLangganan $t, string $status, ?string $gross = null, string $key = 'SB-Mid-server-TEST'): array
    {
        $gross ??= $t->jumlah.'.00';

        return ['order_id' => $t->kode, 'status_code' => '200', 'gross_amount' => $gross, 'transaction_status' => $status, 'fraud_status' => 'accept',
            'signature_key' => hash('sha512', $t->kode.'200'.$gross.$key)];
    }

    it('creates a QRIS bill and extends the subscription only via signed notification, once', function () {
        $this->actingAs($this->t->owner)->post('/langganan', ['paket' => 'pro', 'bulan' => 3])->assertRedirect();

        $tagihan = TagihanLangganan::sole();
        expect($tagihan)->status->toBe('pending')->jumlah->toBe(45000 * 3)->qr_url->toContain('qr.png');
        Http::assertSent(fn ($r) => $r['payment_type'] === 'qris' && $r['transaction_details']['gross_amount'] === 135000);

        $this->actingAs($this->t->owner)->get("/langganan/{$tagihan->id}")->assertOk()->assertSee('qr.png');

        // signature salah / nominal beda → diabaikan
        $this->postJson('/api/midtrans/notifikasi', notifikasi($tagihan, 'settlement', key: 'salah'))->assertForbidden();
        $this->postJson('/api/midtrans/notifikasi', notifikasi($tagihan, 'settlement', '1000.00'))->assertOk();
        expect($tagihan->fresh()->status)->toBe('pending');

        $sampaiLama = $this->t->toko->aktif_sampai;
        $this->postJson('/api/midtrans/notifikasi', notifikasi($tagihan, 'settlement'))->assertOk();
        $this->postJson('/api/midtrans/notifikasi', notifikasi($tagihan, 'settlement'))->assertOk(); // dikirim ulang Midtrans

        $toko = $this->t->toko->fresh();
        expect($tagihan->fresh()->status)->toBe('lunas')
            ->and($toko->paket)->toBe('pro')
            ->and($toko->aktif_sampai->toDateString())->toBe($sampaiLama->copy()->addMonthsNoOverflow(3)->toDateString());

        $this->actingAs($this->t->owner)->get('/langganan')->assertOk()->assertSee('Pro · 3 bulan')->assertSee('Lunas');
    });

    it('syncs status from Midtrans when polled (no webhook in local dev)', function () {
        $this->actingAs($this->t->owner)->post('/langganan', ['paket' => 'basic', 'bulan' => 1]);
        $tagihan = TagihanLangganan::sole();

        Http::fake(['*/status' => Http::response(['transaction_status' => 'expire', 'gross_amount' => '20000.00'])]);
        $this->actingAs($this->t->owner)->getJson("/langganan/{$tagihan->id}/status")->assertJsonPath('status', 'gagal');
    });

    it('does not let another toko see the bill', function () {
        $this->actingAs($this->t->owner)->post('/langganan', ['paket' => 'basic', 'bulan' => 1]);
        $tagihan = TagihanLangganan::sole();
        $lain = tokoLengkap('Toko E');

        $this->actingAs($lain->owner)->get("/langganan/{$tagihan->id}")->assertNotFound();
    });
});

describe('daftar, login & admin platform', function () {
    it('registers a new toko with trial, default data and owner login', function () {
        logoutSemua();
        Pengaturan::pakai(null);

        $this->get('/login')->assertOk()->assertSee('Daftar gratis');
        $this->get('/daftar')->assertOk()->assertSee('Daftarkan laundry');
        $this->post('/daftar', [
            'nama_toko' => 'Laundry Bersih', 'no_hp' => '0812', 'name' => 'Ani', 'email' => 'ani@x.id',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ])->assertRedirect('/dashboard');

        $toko = Pengaturan::where('nama_toko', 'Laundry Bersih')->sole();
        Pengaturan::pakai($toko);
        expect($toko)->slug->toBe('laundry-bersih')->paket->toBe(config('paket.trial_paket'))
            ->and($toko->sisaHari())->toBe(config('paket.trial_hari'))
            ->and(MetodePembayaran::count())->toBe(3)
            ->and(User::sole()->only('email', 'role'))->toBe(['email' => 'ani@x.id', 'role' => 'owner']);
        $this->assertAuthenticated();
        $this->get('/dashboard')->assertOk();
    });

    it('keeps kasir off the web and superadmin off the app', function () {
        $kasir = User::factory()->create(['email' => 'kasir@x.id']);
        $admin = User::factory()->superadmin()->create(['email' => 'admin@x.id']);
        Pengaturan::pakai(null); // seperti request login sungguhan: belum ada toko aktif

        $this->post('/login', ['email' => 'kasir@x.id', 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->postJson('/api/v1/login', ['email' => 'admin@x.id', 'password' => 'password', 'device_name' => 'hp'])
            ->assertJsonValidationErrors(['email' => 'hanya bisa masuk lewat web']);
        logoutSemua();
        $this->post('/login', ['email' => 'admin@x.id', 'password' => 'password'])->assertRedirect('/admin/toko');
    });

    it('lets superadmin list toko and extend manually', function () {
        $t = tokoLengkap('Toko F');
        $admin = User::factory()->superadmin()->create();

        $this->actingAs($t->owner)->get('/admin/toko')->assertForbidden();
        $this->actingAs($admin)->get('/admin/toko')->assertOk()->assertSee('Toko F');
        $this->actingAs($admin)->get('/dashboard')->assertForbidden();
        $this->actingAs($admin)->get('/profil')->assertOk()->assertSee('Toko Pelanggan'); // layout tanpa toko

        $sebelum = $t->toko->aktif_sampai;
        $this->actingAs($admin)->post("/admin/toko/{$t->toko->id}/perpanjang", ['paket' => 'bisnis', 'bulan' => 2, 'keterangan' => 'Transfer BCA'])->assertRedirect();

        $toko = $t->toko->fresh();
        expect($toko->paket)->toBe('bisnis')
            ->and($toko->aktif_sampai->toDateString())->toBe($sebelum->copy()->addMonthsNoOverflow(2)->toDateString())
            ->and(TagihanLangganan::withoutGlobalScope('toko')->sole()->only('status', 'keterangan'))->toBe(['status' => 'lunas', 'keterangan' => 'Transfer BCA']);
    });
});
