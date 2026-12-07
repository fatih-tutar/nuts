<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\Season;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderPricingTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_can_be_created_with_custom_unit_price(): void
    {
        $user = User::factory()->create();
        [$customer, $season] = $this->seedCustomerAndSeason(300);

        $response = $this->actingAs($user)->post(route('orders.store'), [
            'customer_id' => $customer->id,
            'season_id' => $season->id,
            'quantity_kg' => 10,
            'unit_price' => 250,
            'status' => OrderStatus::Ordered->value,
            'ordered_on' => now()->toDateString(),
            'notes' => null,
        ]);

        $response->assertRedirect();
        $order = Order::query()->first();

        $this->assertNotNull($order);
        $this->assertSame('250.00', $order->unit_price);
        $this->assertSame(2500.0, $order->revenueTry());
    }

    public function test_order_unit_price_can_be_updated(): void
    {
        $user = User::factory()->create();
        [$customer, $season] = $this->seedCustomerAndSeason(300);

        $order = Order::query()->create([
            'customer_id' => $customer->id,
            'season_id' => $season->id,
            'quantity_kg' => 10,
            'unit_price' => 300,
            'status' => OrderStatus::Ordered,
            'ordered_on' => now()->toDateString(),
        ]);

        $response = $this->actingAs($user)->put(route('orders.update', $order), [
            'customer_id' => $customer->id,
            'season_id' => $season->id,
            'quantity_kg' => 10,
            'unit_price' => 200,
            'status' => OrderStatus::Ordered->value,
            'ordered_on' => now()->toDateString(),
            'notes' => null,
        ]);

        $response->assertRedirect();
        $this->assertSame('200.00', $order->fresh()->unit_price);
        $this->assertSame(2000.0, $order->fresh()->revenueTry());
    }

    public function test_season_revenue_uses_order_unit_prices(): void
    {
        [, $season] = $this->seedCustomerAndSeason(300);
        $customerA = Customer::query()->create(['name' => 'A']);
        $customerB = Customer::query()->create(['name' => 'B']);

        Order::query()->create([
            'customer_id' => $customerA->id,
            'season_id' => $season->id,
            'quantity_kg' => 10,
            'unit_price' => 250,
            'status' => OrderStatus::Paid,
        ]);

        Order::query()->create([
            'customer_id' => $customerB->id,
            'season_id' => $season->id,
            'quantity_kg' => 5,
            'unit_price' => 200,
            'status' => OrderStatus::Paid,
        ]);

        // Season default is 300; actual ciro should be 10*250 + 5*200 = 3500
        $this->assertSame(3500.0, $season->fresh()->totalRevenueTry());
    }

    public function test_orders_index_total_uses_order_unit_prices(): void
    {
        $user = User::factory()->create();
        [$customer, $season] = $this->seedCustomerAndSeason(300);

        Order::query()->create([
            'customer_id' => $customer->id,
            'season_id' => $season->id,
            'quantity_kg' => 4,
            'unit_price' => 250,
            'status' => OrderStatus::Ordered,
        ]);

        $response = $this->actingAs($user)
            ->withoutVite()
            ->get(route('orders.index', ['season_id' => $season->id]));

        $response->assertOk();
        $response->assertViewHas('totalRevenueTry', 1000.0);
    }

    /**
     * @return array{0: Customer, 1: Season}
     */
    private function seedCustomerAndSeason(float $defaultPrice): array
    {
        $product = Product::query()->create([
            'name' => 'Ceviz',
            'slug' => 'ceviz',
            'unit' => 'kg',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $season = Season::query()->create([
            'product_id' => $product->id,
            'year' => 2026,
            'unit_price' => $defaultPrice,
            'usd_rate' => 40,
            'gold_price' => 5000,
        ]);

        $customer = Customer::query()->create([
            'name' => 'Test Müşteri',
            'phone' => '555',
        ]);

        return [$customer, $season];
    }
}
