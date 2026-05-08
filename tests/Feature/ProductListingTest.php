<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProductListingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Sanctum::actingAs(User::factory()->create());
    }

    public function test_returns_paginated_active_products(): void
    {
        Product::factory()->count(5)->create(['is_active' => true]);
        Product::factory()->count(3)->create(['is_active' => false]);

        $response = $this->getJson('/api/products');

        $response->assertOk()
            ->assertJsonPath('meta.count', 5);
    }

    public function test_search_by_name(): void
    {
        Product::factory()->create(['name' => 'Gaming Laptop', 'is_active' => true]);
        Product::factory()->create(['name' => 'Wireless Mouse', 'is_active' => true]);

        $response = $this->getJson('/api/products?search=Gaming');

        $response->assertOk()
            ->assertJsonPath('meta.count', 1)
            ->assertJsonPath('data.0.name', 'Gaming Laptop');
    }

    public function test_search_by_sku(): void
    {
        Product::factory()->create(['sku' => 'LAPTOP-001', 'is_active' => true]);
        Product::factory()->create(['sku' => 'MOUSE-001', 'is_active' => true]);

        $response = $this->getJson('/api/products?search=LAPTOP');

        $response->assertOk()
            ->assertJsonPath('meta.count', 1);
    }

    public function test_sort_by_price_asc(): void
    {
        Product::factory()->create(['price' => 100.00, 'is_active' => true]);
        Product::factory()->create(['price' => 50.00, 'is_active' => true]);
        Product::factory()->create(['price' => 200.00, 'is_active' => true]);

        $response = $this->getJson('/api/products?sort=price_asc');

        $response->assertOk();
        $data = $response->json('data');
        $this->assertEquals(50.00, $data[0]['price']);
        $this->assertEquals(100.00, $data[1]['price']);
        $this->assertEquals(200.00, $data[2]['price']);
    }

    public function test_available_stock_excludes_active_reservations(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create([
            'stock_quantity' => 10,
            'is_active' => true,
        ]);

        // Create active reservation consuming 3 units
        $reservation = \App\Models\Reservation::create([
            'idempotency_key' => 'test-key-1',
            'user_id'         => $user->id,
            'status'          => 'active',
            'subtotal'        => 300.00,
            'expires_at'      => now()->addMinutes(15),
        ]);
        $reservation->items()->create([
            'product_id' => $product->id,
            'quantity'   => 3,
            'unit_price' => 100.00,
            'line_total' => 300.00,
        ]);

        $response = $this->getJson('/api/products');

        $response->assertOk();
        $this->assertEquals(7, $response->json('data.0.available_stock'));
    }

    public function test_expired_reservations_not_counted_in_stock(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create([
            'stock_quantity' => 10,
            'is_active' => true,
        ]);

        $reservation = \App\Models\Reservation::create([
            'idempotency_key' => 'test-key-expired',
            'user_id'         => $user->id,
            'status'          => 'active',
            'subtotal'        => 300.00,
            'expires_at'      => now()->subMinutes(5), // expired
        ]);
        $reservation->items()->create([
            'product_id' => $product->id,
            'quantity'   => 3,
            'unit_price' => 100.00,
            'line_total' => 300.00,
        ]);

        $response = $this->getJson('/api/products');

        $response->assertOk();
        $this->assertEquals(10, $response->json('data.0.available_stock'));
    }
}
