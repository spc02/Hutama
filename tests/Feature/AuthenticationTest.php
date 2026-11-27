<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Business\Models\Branch;
use App\Modules\Tenant\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertSee('Masuk');
        $response->assertSee('Alamat Email');
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $tenant = Tenant::create([
            'name' => 'Apotek Uji',
            'slug' => 'apotek-uji',
        ]);

        $user = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'Staff Apotek',
            'email' => 'staff@apotek.test',
            'password' => bcrypt('password123'),
        ]);

        $response = $this->post('/login', [
            'email' => 'staff@apotek.test',
            'password' => 'password123',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect('/dashboard');
    }

    public function test_users_cannot_authenticate_with_invalid_password(): void
    {
        $user = User::create([
            'name' => 'Staff Apotek',
            'email' => 'staff@apotek.test',
            'password' => bcrypt('password123'),
        ]);

        $this->post('/login', [
            'email' => 'staff@apotek.test',
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_user_can_access_dashboard_after_login(): void
    {
        $tenant = Tenant::create([
            'name' => 'Apotek Hutama Test',
            'slug' => 'apotek-hutama-test',
        ]);

        $branch = Branch::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'code' => 'KOTA-01',
            'name' => 'Cabang Utama',
            'is_main' => true,
            'is_active' => true,
        ]);

        $user = User::create([
            'tenant_id' => $tenant->id,
            'current_branch_id' => $branch->id,
            'name' => 'Apoteker Penanggung Jawab',
            'email' => 'apoteker.test@apotek.test',
            'password' => bcrypt('password123'),
        ]);

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Apoteker Penanggung Jawab');
        $response->assertSee('Cabang Utama');
    }

    public function test_user_can_logout(): void
    {
        $user = User::create([
            'name' => 'Staff Apotek',
            'email' => 'staff@apotek.test',
            'password' => bcrypt('password123'),
        ]);

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/login');
    }
}
