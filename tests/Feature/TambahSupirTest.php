<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TambahSupirTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => User::ADMIN_RAM]);
    }

    public function test_admin_menambah_supir_yang_langsung_bisa_masuk(): void
    {
        $this->actingAs($this->admin)->get(route('admin.supir'))->assertOk()->assertSee('Tambah supir');

        $this->actingAs($this->admin)->post(route('admin.supir.store'), [
            'name' => 'Pak Budi', 'email' => 'budi@ram.test', 'no_hp' => '0812 1111 2222', 'plat' => ' bm  1234   xy ',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('admin.supir'));

        $supir = User::where('email', 'budi@ram.test')->firstOrFail();
        $this->assertSame(User::SUPIR, $supir->role);
        $this->assertSame('BM 1234 XY', $supir->plat);

        // muncul di daftar supir dan di pilihan supir pada form Kirim TBS
        $this->actingAs($this->admin)->get(route('admin.supir'))->assertSee('Pak Budi');
        $this->actingAs($this->admin)->get(route('admin.kirim'))->assertSee('Pak Budi');

        auth()->logout();
        $this->post('/login', ['email' => 'budi@ram.test', 'password' => 'rahasia123'])->assertRedirect(route('supir.index'));
    }

    public function test_isian_supir_divalidasi(): void
    {
        User::factory()->create(['email' => 'andi@ram.test', 'role' => User::SUPIR]);

        $this->actingAs($this->admin)->post(route('admin.supir.store'), [
            'name' => '', 'email' => 'andi@ram.test', 'plat' => '', 'password' => 'pendek', 'password_confirmation' => 'beda',
        ])->assertSessionHasErrors(['name', 'email', 'plat', 'password']);

        $this->assertSame(1, User::where('role', User::SUPIR)->count());
    }

    public function test_supir_tidak_bisa_membuka_halaman_tambah_supir(): void
    {
        $supir = User::factory()->create(['role' => User::SUPIR]);

        $this->actingAs($supir)->get(route('admin.supir'))->assertForbidden();
        $this->actingAs($supir)->post(route('admin.supir.store'), ['name' => 'X'])->assertForbidden();
    }
}
