<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
    }

    public function test_login_page_renders(): void
    {
        $this->get('/login')->assertOk();
    }

    public function test_login_dengan_kredensial_benar_redirect_ke_dashboard(): void
    {
        $user = User::create([
            'nama' => 'Kasir',
            'alamat' => '-',
            'telepon' => '-',
            'username' => 'kasir1',
            'password' => 'rahasia',
            'role' => 'kasir',
        ]);

        $this->post('/login', [
            'username' => 'kasir1',
            'password' => 'rahasia',
            'remember' => true,
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_dengan_password_salah_menampilkan_error(): void
    {
        User::create([
            'nama' => 'Kasir',
            'alamat' => '-',
            'telepon' => '-',
            'username' => 'kasir2',
            'password' => 'rahasia',
            'role' => 'kasir',
        ]);

        $this->from('/login')->post('/login', [
            'username' => 'kasir2',
            'password' => 'salah',
        ])->assertRedirect('/login')->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_username_user_yang_dihapus_bisa_dipakai_lagi_dan_remember_me(): void
    {
        $admin = User::create([
            'nama' => 'Admin',
            'alamat' => '-',
            'telepon' => '-',
            'username' => 'admin',
            'password' => 'password',
            'role' => 'admin',
        ]);

        $kasir = User::create([
            'nama' => 'Kasir Lama',
            'alamat' => '-',
            'telepon' => '-',
            'username' => 'kasirlama',
            'password' => 'password',
            'role' => 'kasir',
        ]);

        $this->actingAs($admin)->delete('/karyawan/'.$kasir->id)->assertRedirect('/karyawan');
        $this->assertSoftDeleted('users', ['id' => $kasir->id]);

        // Username yang sudah di-soft-delete bisa dipakai user baru
        $this->actingAs($admin)->post('/karyawan', [
            'nama' => 'Kasir Baru',
            'alamat' => '-',
            'telepon' => '-',
            'username' => 'kasirlama',
            'password' => 'rahasia123',
            'role' => 'kasir',
        ])->assertRedirect('/karyawan');

        $this->assertDatabaseHas('users', ['username' => 'kasirlama', 'deleted_at' => null]);

        // Remember me tersimpan di remember_token
        auth()->logout();
        $this->post('/login', [
            'username' => 'kasirlama',
            'password' => 'rahasia123',
            'remember' => true,
        ])->assertRedirect('/');

        $baru = User::where('username', 'kasirlama')->first();
        $this->assertAuthenticatedAs($baru);
        $this->assertNotNull($baru->fresh()->remember_token);
    }

    public function test_admin_dashboard_renders(): void
    {
        $user = User::create([
            'nama' => 'Admin',
            'alamat' => '-',
            'telepon' => '-',
            'username' => 'admin',
            'password' => 'password',
            'role' => 'admin',
        ]);

        $this->actingAs($user)->get('/')->assertOk();
    }
}
