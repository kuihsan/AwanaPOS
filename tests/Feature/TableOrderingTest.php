<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\TableRegistration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TableOrderingTest extends TestCase
{
    use RefreshDatabase;

    private function register(int $table = 1): void
    {
        $this->post("/table/{$table}/register", ['name' => 'Aisha', 'phone' => '+60 12-345 6789'])
            ->assertRedirect("/table/{$table}");
    }

    private function payload(): array
    {
        return [
            'requestId' => '34cbf0dc-b5e2-44d1-ae8c-e57ef516c697',
            'items' => [['code' => 'NG-01', 'quantity' => 2, 'notes' => 'Less spicy']],
        ];
    }

    public function test_qr_page_has_twenty_codes_using_configured_address(): void
    {
        config(['app.url' => 'https://restaurant.example']);
        $response = $this->get('/table-qr')->assertOk()
            ->assertSee('https://restaurant.example/table/1')
            ->assertSee('https://restaurant.example/table/20');
        $this->assertSame(20, substr_count($response->getContent(), 'data:image/svg+xml;base64,'));
        $this->get('/table/21')->assertNotFound();
        $this->get('/table/0')->assertNotFound();
    }

    public function test_customer_must_register_with_valid_name_and_phone(): void
    {
        $this->postJson('/table/1/orders', $this->payload())->assertForbidden();
        $this->post('/table/1/register', ['name' => '', 'phone' => 'abc'])
            ->assertSessionHasErrors(['name', 'phone']);
        $this->assertDatabaseCount('table_registrations', 0);

        $this->register();
        $this->assertDatabaseHas('table_registrations', ['table_number' => 1, 'name' => 'Aisha', 'phone' => '+60 12-345 6789']);
        $this->get('/table/1')->assertOk()->assertSee('Welcome, Aisha');
        $this->get('/table/1?register=1')->assertSee('Register for table 1');
        $this->post('/table/1/register', ['name' => 'Guest Two', 'phone' => '0123456789'])->assertRedirect('/table/1');
        $this->get('/table/1')->assertSee('Welcome, Guest Two');
        $this->postJson('/table/2/orders', $this->payload())->assertForbidden();
        $this->get('/table/2')->assertSee('Register for table 2');
    }

    public function test_qr_order_is_unpaid_at_the_registered_table_and_idempotent(): void
    {
        $this->register(20);
        $payload = $this->payload() + ['customerName' => 'Someone else', 'paid' => 100, 'discountPercent' => 100];
        $first = $this->postJson('/table/20/orders', $payload)->assertCreated()
            ->assertJsonPath('tableNumber', 20)
            ->assertJsonPath('customerName', 'Aisha')
            ->assertJsonPath('customerPhone', '+60 12-345 6789')
            ->assertJsonPath('subtotal', 18)
            ->assertJsonPath('total', 18)
            ->assertJsonPath('paid', 0)
            ->assertJsonPath('paymentStatus', 'Unpaid');
        $this->postJson('/table/20/orders', $payload)->assertOk()
            ->assertJsonPath('orderNo', $first->json('orderNo'));
        $payload['items'][0]['quantity'] = 3;
        $this->postJson('/table/20/orders', $payload)->assertConflict();
        $this->assertSame(1, Order::count());
        $this->assertSame(1, TableRegistration::count());
        $this->getJson('/orders')->assertJsonPath('0.tableNumber', 20);
    }

    public function test_customer_cannot_order_custom_priced_or_unknown_items(): void
    {
        $this->register();
        foreach (['SF-01', 'NOT-ON-MENU'] as $code) {
            $payload = $this->payload();
            $payload['items'][0] = ['code' => $code, 'quantity' => 1, 'price' => 1];
            $this->postJson('/table/1/orders', $payload)->assertUnprocessable()
                ->assertJsonValidationErrors(['items.0.code']);
        }
        $this->assertDatabaseCount('orders', 0);
    }
}
