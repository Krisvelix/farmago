<?php

namespace Tests\Feature;

use App\Models\Pharmacy;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VoucherTest extends TestCase
{
    use RefreshDatabase;

    public function test_approved_pharmacy_can_create_view_update_and_delete_voucher(): void
    {
        [$pharmacyUser, $pharmacy] = $this->pharmacyFixture();

        $create = $this->actingAs($pharmacyUser)->post(route('pharmacy.vouchers.store'), [
            'code' => 'sehat10',
            'type' => 'percentage',
            'value' => 10,
            'minimum_purchase' => 50000,
            'maximum_discount' => 15000,
            'quota' => 20,
            'starts_at' => '2026-12-01 00:00',
            'expires_at' => '2026-12-31 23:59',
            'is_active' => '1',
        ]);

        $create->assertRedirect(route('pharmacy.vouchers.index'));
        $this->assertDatabaseHas('vouchers', [
            'pharmacy_id' => $pharmacy->id,
            'code' => 'SEHAT10',
            'type' => 'percentage',
            'value' => 10,
            'quota' => 20,
            'used_quota' => 0,
        ]);

        $voucher = Voucher::firstOrFail();

        $this->actingAs($pharmacyUser)
            ->get(route('pharmacy.vouchers.index'))
            ->assertOk()
            ->assertSee('SEHAT10');

        $update = $this->actingAs($pharmacyUser)->put(route('pharmacy.vouchers.update', $voucher), [
            'code' => 'hemat20',
            'type' => 'nominal',
            'value' => 20000,
            'minimum_purchase' => 100000,
            'maximum_discount' => '',
            'quota' => 25,
            'starts_at' => '2026-12-02 00:00',
            'expires_at' => '2027-01-01 00:00',
            'is_active' => '1',
        ]);

        $update->assertRedirect(route('pharmacy.vouchers.index'));
        $this->assertDatabaseHas('vouchers', [
            'id' => $voucher->id,
            'code' => 'HEMAT20',
            'type' => 'nominal',
            'value' => 20000,
            'quota' => 25,
        ]);

        $this->actingAs($pharmacyUser)
            ->delete(route('pharmacy.vouchers.destroy', $voucher))
            ->assertRedirect(route('pharmacy.vouchers.index'));

        $this->assertDatabaseMissing('vouchers', ['id' => $voucher->id]);
    }

    public function test_unapproved_pharmacy_cannot_manage_vouchers(): void
    {
        $pharmacyUser = User::factory()->create(['role' => 'pharmacy']);
        Pharmacy::create([
            'user_id' => $pharmacyUser->id,
            'pharmacy_name' => 'Apotek Pending',
            'owner_name' => 'Pemilik',
            'phone' => '08123456789',
            'address' => 'Alamat',
            'verification_status' => 'pending',
        ]);

        $this->actingAs($pharmacyUser)
            ->get(route('pharmacy.vouchers.index'))
            ->assertRedirect(route('pharmacy.dashboard'))
            ->assertSessionHas('warning');
    }

    public function test_pharmacy_cannot_access_another_pharmacys_voucher(): void
    {
        [$firstUser] = $this->pharmacyFixture('Apotek Pertama');
        [$secondUser] = $this->pharmacyFixture('Apotek Kedua');

        $voucher = Voucher::create([
            'pharmacy_id' => $firstUser->pharmacy->id,
            'code' => 'MILIKPERTAMA',
            'type' => 'nominal',
            'value' => 10000,
            'minimum_purchase' => 0,
            'maximum_discount' => null,
            'quota' => 10,
            'used_quota' => 0,
            'starts_at' => '2026-12-01 00:00',
            'expires_at' => '2026-12-31 23:59',
            'is_active' => true,
        ]);

        $this->actingAs($secondUser)
            ->get(route('pharmacy.vouchers.edit', $voucher))
            ->assertForbidden();
    }

    public function test_voucher_validation_rejects_invalid_percentage_and_quota(): void
    {
        [$pharmacyUser] = $this->pharmacyFixture();

        $response = $this->actingAs($pharmacyUser)->from(route('pharmacy.vouchers.create'))
            ->post(route('pharmacy.vouchers.store'), [
                'code' => 'INVALID',
                'type' => 'percentage',
                'value' => 101,
                'minimum_purchase' => 0,
                'quota' => 1,
                'starts_at' => '2026-12-10 00:00',
                'expires_at' => '2026-12-31 00:00',
                'is_active' => '1',
            ]);

        $response->assertSessionHasErrors(['value']);
        $this->assertDatabaseCount('vouchers', 0);
    }

    private function pharmacyFixture(string $name = 'Apotek Sehat'): array
    {
        $pharmacyUser = User::factory()->create(['role' => 'pharmacy']);
        $pharmacy = Pharmacy::create([
            'user_id' => $pharmacyUser->id,
            'pharmacy_name' => $name,
            'owner_name' => 'Pemilik Apotek',
            'phone' => '08123456789',
            'address' => 'Jl. Sehat No. 1',
            'verification_status' => 'approved',
        ]);

        return [$pharmacyUser, $pharmacy];
    }
}
