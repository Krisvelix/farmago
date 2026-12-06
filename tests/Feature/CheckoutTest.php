<?php

namespace Tests\Feature;

use App\Models\Medicine;
use App\Models\Pharmacy;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_checkout_items_from_multiple_pharmacies_without_voucher(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        [$pharmacyOne, $medicineOne] = $this->pharmacyWithMedicine('Apotek Satu', 10000, 10);
        [$pharmacyTwo, $medicineTwo] = $this->pharmacyWithMedicine('Apotek Dua', 15000, 10);

        $response = $this->actingAs($customer)
            ->withSession(['cart' => [
                (string) $medicineOne->id => $this->cartItem($medicineOne, $pharmacyOne),
                (string) $medicineTwo->id => $this->cartItem($medicineTwo, $pharmacyTwo),
            ]])
            ->post(route('customer.checkout.store'), $this->checkoutData());

        $response->assertRedirect(route('customer.cart'));
        $this->assertDatabaseCount('transactions', 2);
        $this->assertDatabaseCount('transaction_items', 2);
        $this->assertDatabaseCount('payments', 2);
        $this->assertSame(9, $medicineOne->fresh()->stock);
        $this->assertSame(9, $medicineTwo->fresh()->stock);
        $this->assertFalse(session()->has('cart'));
    }

    public function test_voucher_with_items_from_another_pharmacy_is_rejected_without_changing_cart_or_stock(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        [$pharmacyOne, $medicineOne] = $this->pharmacyWithMedicine('Apotek Satu', 10000, 10);
        [$pharmacyTwo, $medicineTwo] = $this->pharmacyWithMedicine('Apotek Dua', 15000, 10);
        $voucher = $this->voucher($pharmacyOne, 'SATU10');

        $response = $this->actingAs($customer)
            ->withSession(['cart' => [
                (string) $medicineOne->id => $this->cartItem($medicineOne, $pharmacyOne),
                (string) $medicineTwo->id => $this->cartItem($medicineTwo, $pharmacyTwo),
            ], 'checkout_voucher' => ['voucher_id' => $voucher->id], 'claimed_vouchers' => [$voucher->id]])
            ->from(route('customer.checkout'))
            ->post(route('customer.checkout.store'), $this->checkoutData([
                'checkout_voucher' => ['voucher_id' => $voucher->id],
            ]));

        $response->assertRedirect(route('customer.checkout'))
            ->assertSessionHasErrors('voucher');
        $this->assertDatabaseCount('transactions', 0);
        $this->assertSame(10, $medicineOne->fresh()->stock);
        $this->assertSame(10, $medicineTwo->fresh()->stock);
    }

    public function test_expired_or_exhausted_voucher_is_rejected(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        [$pharmacy, $medicine] = $this->pharmacyWithMedicine('Apotek', 10000, 10);
        $voucher = $this->voucher($pharmacy, 'HABIS', ['used_quota' => 1, 'quota' => 1]);

        $response = $this->actingAs($customer)
            ->withSession(['cart' => [(string) $medicine->id => $this->cartItem($medicine, $pharmacy)], 'checkout_voucher' => ['voucher_id' => $voucher->id], 'claimed_vouchers' => [$voucher->id]])
            ->from(route('customer.checkout'))
            ->post(route('customer.checkout.store'), $this->checkoutData([
                'checkout_voucher' => ['voucher_id' => $voucher->id],
            ]));

        $response->assertRedirect(route('customer.checkout'))
            ->assertSessionHasErrors('voucher');
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_insufficient_stock_rolls_back_entire_checkout(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        [$pharmacyOne, $medicineOne] = $this->pharmacyWithMedicine('Apotek Satu', 10000, 1);
        [$pharmacyTwo, $medicineTwo] = $this->pharmacyWithMedicine('Apotek Dua', 15000, 10);

        $response = $this->actingAs($customer)
            ->withSession(['cart' => [
                (string) $medicineOne->id => $this->cartItem($medicineOne, $pharmacyOne, 2),
                (string) $medicineTwo->id => $this->cartItem($medicineTwo, $pharmacyTwo),
            ]])
            ->from(route('customer.checkout'))
            ->post(route('customer.checkout.store'), $this->checkoutData());

        $response->assertRedirect(route('customer.checkout'))
            ->assertSessionHasErrors('cart');
        $this->assertDatabaseCount('transactions', 0);
        $this->assertSame(1, $medicineOne->fresh()->stock);
        $this->assertSame(10, $medicineTwo->fresh()->stock);
    }

    public function test_checkout_page_requires_customer_and_empty_cart_redirects(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)
            ->get(route('customer.checkout'))
            ->assertRedirect(route('customer.cart'))
            ->assertSessionHas('error');
    }

    public function test_valid_voucher_can_be_checked_without_consuming_quota_and_saved_without_using_it(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        [$pharmacy, $medicine] = $this->pharmacyWithMedicine('Apotek Voucher', 10000, 10);
        $voucher = $this->voucher($pharmacy, 'SIMPAN10', ['quota' => 2]);

        $response = $this->actingAs($customer)
            ->withSession(['cart' => [(string) $medicine->id => $this->cartItem($medicine, $pharmacy)], 'claimed_vouchers' => [$voucher->id]])
            ->post(route('customer.cart.voucher.apply'), [
                'voucher_id' => $voucher->id,
            ]);

        $response->assertRedirect(route('customer.cart'))
            ->assertSessionHas('success', 'Voucher berhasil dipilih dan siap digunakan.');
        $this->assertSame(0, $voucher->fresh()->used_quota);
        $this->assertSame($voucher->id, session('checkout_voucher.voucher_id'));
    }

    public function test_invalid_voucher_shows_error_without_consuming_quota(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        [$pharmacy, $medicine] = $this->pharmacyWithMedicine('Apotek Voucher', 10000, 10);
        $voucher = $this->voucher($pharmacy, 'VALID', ['quota' => 2]);

        $response = $this->actingAs($customer)
            ->withSession(['cart' => [(string) $medicine->id => $this->cartItem($medicine, $pharmacy)], 'claimed_vouchers' => [$voucher->id]])
            ->from(route('customer.cart'))
            ->post(route('customer.cart.voucher.apply'), ['voucher_id' => 999999]);

        $response->assertRedirect(route('customer.cart'))
            ->assertSessionHasErrors('voucher_id');
        $this->assertSame(0, $voucher->fresh()->used_quota);
    }

    public function test_using_valid_voucher_applies_discount_and_consumes_quota_only_after_checkout(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        [$pharmacy, $medicine] = $this->pharmacyWithMedicine('Apotek Voucher', 10000, 10);
        $voucher = $this->voucher($pharmacy, 'PAKAI10', ['quota' => 2]);

        $this->actingAs($customer)
            ->withSession(['cart' => [(string) $medicine->id => $this->cartItem($medicine, $pharmacy)], 'claimed_vouchers' => [$voucher->id]])
            ->post(route('customer.cart.voucher.apply'), [
                'voucher_id' => $voucher->id,
            ])
            ->assertRedirect(route('customer.cart'));

        $this->assertSame(0, $voucher->fresh()->used_quota);

        $this->actingAs($customer)
            ->post(route('customer.checkout.store'), $this->checkoutData([
            'checkout_token' => session('checkout_token'),
            ]))
            ->assertRedirect(route('customer.cart'));

        $this->assertSame(1, $voucher->fresh()->used_quota);
        $this->assertDatabaseHas('transactions', ['discount_amount' => 1000, 'total' => 9000]);
    }

    private function pharmacyWithMedicine(string $name, int $price, int $stock): array
    {
        $pharmacyUser = User::factory()->create(['role' => 'pharmacy']);
        $pharmacy = Pharmacy::create([
            'user_id' => $pharmacyUser->id,
            'pharmacy_name' => $name,
            'owner_name' => 'Pemilik',
            'phone' => '08123456789',
            'address' => 'Alamat',
            'verification_status' => 'approved',
        ]);
        $medicine = Medicine::create([
            'pharmacy_id' => $pharmacy->id,
            'name' => 'Obat ' . $name,
            'price' => $price,
            'stock' => $stock,
            'unit' => 'Strip',
            'is_available' => true,
        ]);

        return [$pharmacy, $medicine];
    }

    private function voucher(Pharmacy $pharmacy, string $code, array $overrides = []): Voucher
    {
        return Voucher::create(array_merge([
            'pharmacy_id' => $pharmacy->id,
            'code' => $code,
            'type' => 'percentage',
            'value' => 10,
            'minimum_purchase' => 0,
            'maximum_discount' => null,
            'quota' => 10,
            'used_quota' => 0,
            'starts_at' => now()->subDay(),
            'expires_at' => now()->addDay(),
            'is_active' => true,
        ], $overrides));
    }

    private function cartItem(Medicine $medicine, Pharmacy $pharmacy, int $quantity = 1): array
    {
        return [
            'medicine_id' => $medicine->id,
            'pharmacy_id' => $pharmacy->id,
            'medicine_name' => $medicine->name,
            'pharmacy_name' => $pharmacy->pharmacy_name,
            'unit' => $medicine->unit,
            'unit_price' => $medicine->price,
            'quantity' => $quantity,
            'stock' => $medicine->stock,
        ];
    }

    private function checkoutData(array $overrides = []): array
    {
        return array_merge([
            'recipient_name' => 'Customer Farmago',
            'recipient_phone' => '08123456789',
            'shipping_address' => 'Jl. Farmago No. 1',
            'note' => 'Kirim sore hari',
            'checkout_token' => session('checkout_token', (string) Str::uuid()),
        ], $overrides);
    }
}
