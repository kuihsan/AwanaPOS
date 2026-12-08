<?php

namespace Tests\Feature;

use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderingTest extends TestCase
{
    use RefreshDatabase;

    private function order(array $overrides = []): array
    {
        return array_replace([
            'requestId' => '1a1055bc-8be8-4239-8c69-3141387d7948',
            'orderType' => 'Dine-In',
            'customerName' => 'Table 01',
            'customerPhone' => '',
            'discountPercent' => 10,
            'fee' => 2,
            'paid' => 60,
            'items' => [
                ['code' => 'NG-01', 'quantity' => 2, 'price' => 1, 'notes' => 'Extra pedas'],
                ['code' => 'SF-01', 'quantity' => 1, 'price' => 45, 'notes' => 'Stim Limau'],
            ],
        ], $overrides);
    }

    public function test_menu_is_loaded_from_the_workbook_catalog(): void
    {
        $this->getJson('/menu')->assertOk()->assertJsonCount(162)
            ->assertJsonFragment(['code' => 'NG-01', 'price' => 9]);
    }

    public function test_order_is_priced_and_persisted_by_the_server(): void
    {
        $response = $this->postJson('/orders', $this->order())->assertCreated()
            ->assertJsonPath('subtotal', 63)
            ->assertJsonPath('discount', 6.3)
            ->assertJsonPath('total', 58.7)
            ->assertJsonPath('change', 1.3)
            ->assertJsonPath('paymentStatus', 'Paid')
            ->assertJsonPath('items.0.price', 9)
            ->assertJsonPath('items.1.notes', 'Stim Limau');

        $this->getJson('/orders')->assertOk()->assertJsonCount(1)
            ->assertJsonPath('0.orderNo', $response->json('orderNo'));
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_custom_price_and_available_items_are_required(): void
    {
        $this->postJson('/orders', $this->order([
            'items' => [['code' => 'SF-01', 'quantity' => 1]],
        ]))->assertUnprocessable()->assertJsonValidationErrors(['items.0.price']);

        $this->postJson('/orders', $this->order([
            'items' => [['code' => 'NOT-ON-MENU', 'quantity' => 1]],
        ]))->assertUnprocessable()->assertJsonValidationErrors(['items.0.code']);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_retries_do_not_create_duplicate_orders_or_accept_changed_details(): void
    {
        $payload = $this->order();
        $first = $this->postJson('/orders', $payload)->assertCreated();
        $this->postJson('/orders', $payload)->assertOk()
            ->assertJsonPath('orderNo', $first->json('orderNo'));
        $payload['paid'] = 1;
        $this->postJson('/orders', $payload)->assertStatus(409);
        $this->assertSame(1, Order::count());
    }

    public function test_discount_is_rounded_to_the_nearest_sen(): void
    {
        $this->postJson('/orders', $this->order([
            'discountPercent' => 5,
            'fee' => 0,
            'paid' => 0,
            'items' => [['code' => 'MN-02', 'quantity' => 1]],
        ]))->assertCreated()->assertJsonPath('subtotal', 1.7)
            ->assertJsonPath('discount', 0.09)
            ->assertJsonPath('total', 1.61)
            ->assertJsonPath('paymentStatus', 'Unpaid');
    }
}
