<?php

use App\Models\Layanan;
use App\Models\MetodePembayaran;
use App\Models\Order;
use App\Models\Pelanggan;
use App\Models\User;

beforeEach(function () {
    $this->kasir = User::factory()->create(['email' => 'kasir@test.id']);
});

function token($test, User $user): array
{
    $token = $test->postJson('/api/v1/login', ['email' => $user->email, 'password' => 'password', 'device_name' => 'android'])
        ->assertOk()->json('token');

    return ['Authorization' => "Bearer $token"];
}

it('logs in with a token, rejects wrong/inactive users, and logs out', function () {
    $this->postJson('/api/v1/login', ['email' => 'kasir@test.id', 'password' => 'salah', 'device_name' => 'a'])->assertJsonValidationErrors('email');
    $this->get('/api/v1/me')->assertUnauthorized()->assertJsonStructure(['message']); // JSON walau tanpa Accept

    $h = token($this, $this->kasir);
    $this->getJson('/api/v1/me', $h)->assertOk()->assertJsonPath('user.email', 'kasir@test.id')->assertJsonPath('status.order.antrian', 'Antrian');

    $this->postJson('/api/v1/logout', [], $h)->assertOk();
    expect($this->kasir->tokens()->count())->toBe(0);

    $this->kasir->update(['aktif' => false]);
    $this->postJson('/api/v1/login', ['email' => 'kasir@test.id', 'password' => 'password', 'device_name' => 'a'])->assertJsonValidationErrors('email');
});

it('revokes tokens when an owner deactivates the user', function () {
    token($this, $this->kasir);
    $owner = User::factory()->owner()->create();

    $this->actingAs($owner)->patchJson("/user/{$this->kasir->id}/toggle")->assertOk();

    expect($this->kasir->tokens()->count())->toBe(0);
});

it('runs the order flow over the API with the same server-side rules', function () {
    $h = token($this, $this->kasir);
    $pelanggan = Pelanggan::create(['nama' => 'Budi', 'no_hp' => '081234567890']);
    $layanan = Layanan::create(['nama' => 'Cuci', 'kategori' => 'kiloan', 'satuan' => 'kg', 'harga' => 7000, 'durasi_jam' => 48]);
    $tunai = MetodePembayaran::create(['nama' => 'Tunai']);

    $this->getJson('/api/v1/order/form', $h)->assertOk()->assertJsonPath('layanan.0.nama', 'Cuci');

    $id = $this->postJson('/api/v1/order', [
        'pelanggan_id' => $pelanggan->id,
        'items' => [['layanan_id' => $layanan->id, 'qty' => 2, 'harga' => 1]], // harga client diabaikan
        'bayar' => 4000, 'metode_pembayaran_id' => $tunai->id,
    ], $h)->assertOk()->json('data.id');

    $this->getJson("/api/v1/order/$id", $h)->assertOk()
        ->assertJsonPath('order.total', 14000)
        ->assertJsonPath('order.sisa', 10000)
        ->assertJsonPath('order.status_bayar', 'dp')
        ->assertJsonStructure(['wa' => ['masuk', 'selesai', 'tagihan']]);

    $this->postJson("/api/v1/order/$id/bayar", ['jumlah' => 20000, 'metode_pembayaran_id' => $tunai->id], $h)->assertUnprocessable();
    $this->postJson("/api/v1/order/$id/bayar", ['jumlah' => 10000, 'metode_pembayaran_id' => $tunai->id], $h)->assertOk();
    $this->patchJson("/api/v1/order/$id/status", ['status' => 'dicuci'], $h)->assertOk();

    expect(Order::find($id))->status->toBe('dicuci')->status_bayar->toBe('lunas');
    $this->getJson('/api/v1/dashboard', $h)->assertOk()->assertJsonPath('orderHariIni', 1);
});

it('applies the same role rules as the web', function () {
    $kurir = token($this, User::factory()->kurir()->create());
    $kasir = token($this, $this->kasir);

    $this->getJson('/api/v1/order', $kurir)->assertForbidden();
    $this->getJson('/api/v1/tugas', $kurir)->assertOk()->assertJsonPath('tugas', []);
    $this->getJson('/api/v1/laporan/pendapatan', $kasir)->assertForbidden();
});

it('returns JSON instead of redirects for profile updates', function () {
    $h = token($this, $this->kasir);

    $this->putJson('/api/v1/profil/password', ['current_password' => 'password', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123'], $h)
        ->assertOk()->assertJsonPath('message', 'Password berhasil diganti.');
});
