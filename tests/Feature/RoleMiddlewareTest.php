<?php

namespace Tests\Feature;

use App\Models\Pharmacy;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_for_protected_routes(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/admin/dashboard')->assertRedirect('/login');
        $this->get('/admin/users')->assertRedirect('/login');
        $this->get('/admin/pharmacies')->assertRedirect('/login');
        $this->get('/pharmacy/dashboard')->assertRedirect('/login');
        $this->get('/pharmacy/medicines')->assertRedirect('/login');
        $this->get('/customer/dashboard')->assertRedirect('/login');
        $this->get('/customer/medicines')->assertRedirect('/login');
    }

    public function test_authenticated_users_are_redirected_away_from_guest_routes(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)->get('/login')->assertRedirect('/dashboard');
        $this->actingAs($customer)->get('/register')->assertRedirect('/dashboard');
    }

    public function test_admin_can_access_admin_routes_only(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get('/dashboard')->assertRedirect('/admin/dashboard');
        $this->actingAs($admin)->get('/admin/dashboard')->assertOk();
        $this->actingAs($admin)->get('/admin/users')->assertOk();
        $this->actingAs($admin)->get('/admin/pharmacies')->assertOk();

        $this->actingAs($admin)->get('/pharmacy/dashboard')->assertForbidden();
        $this->actingAs($admin)->get('/customer/dashboard')->assertForbidden();
    }

    public function test_pharmacy_can_access_pharmacy_routes_only(): void
    {
        $pharmacyUser = User::factory()->create(['role' => 'pharmacy']);

        $this->actingAs($pharmacyUser)->get('/dashboard')->assertRedirect('/pharmacy/dashboard');
        $this->actingAs($pharmacyUser)->get('/pharmacy/dashboard')->assertOk();
        $this->actingAs($pharmacyUser)->get('/pharmacy/registration')->assertOk();
        $this->actingAs($pharmacyUser)->get('/pharmacy/profile')->assertOk();

        $this->actingAs($pharmacyUser)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($pharmacyUser)->get('/customer/dashboard')->assertForbidden();
    }

    public function test_unapproved_pharmacy_is_redirected_from_verified_routes(): void
    {
        $pharmacyUser = User::factory()->create(['role' => 'pharmacy']);
        Pharmacy::create([
            'user_id' => $pharmacyUser->id,
            'pharmacy_name' => 'Apotek Pending',
            'owner_name' => 'apt. Pending',
            'phone' => '08123456789',
            'address' => 'Jl. Pending No. 1',
            'verification_status' => 'pending',
        ]);

        $this->actingAs($pharmacyUser)->get('/pharmacy/medicines')->assertRedirect('/pharmacy/dashboard');
        $this->actingAs($pharmacyUser)->get('/pharmacy/stock-price')->assertRedirect('/pharmacy/dashboard');
        $this->actingAs($pharmacyUser)->get('/pharmacy/requests')->assertRedirect('/pharmacy/dashboard');
    }

    public function test_customer_can_access_customer_routes_only(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)->get('/dashboard')->assertRedirect('/customer/dashboard');
        $this->actingAs($customer)->get('/customer/dashboard')->assertOk();
        $this->actingAs($customer)->get('/customer/medicines')->assertOk();
        $this->actingAs($customer)->get('/customer/pharmacies')->assertOk();
        $this->actingAs($customer)->get('/customer/requests')->assertOk();

        $this->actingAs($customer)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($customer)->get('/pharmacy/dashboard')->assertForbidden();
    }

    public function test_inactive_user_is_logged_out_and_redirected_to_login(): void
    {
        $inactiveCustomer = User::factory()->create([
            'role' => 'customer',
            'is_active' => false,
        ]);

        $response = $this->actingAs($inactiveCustomer)->get('/customer/dashboard');

        $response->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_user_can_register_as_pharmacy_or_customer_but_not_admin(): void
    {
        $this->get('/register?role=pharmacy')
            ->assertOk()
            ->assertSee('Apotek');

        $this->post('/register', [
            'name' => 'Apotek Baru',
            'email' => 'apotekbaru@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'pharmacy',
        ])->assertRedirect('/dashboard');

        $this->assertDatabaseHas('users', [
            'email' => 'apotekbaru@example.com',
            'role' => 'pharmacy',
        ]);

        auth()->logout();

        $this->post('/register', [
            'name' => 'Admin Palsu',
            'email' => 'adminpalsu@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'admin',
        ])->assertSessionHasErrors('role');
    }
}
