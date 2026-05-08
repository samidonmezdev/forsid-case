<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Reservation;
use App\Models\ReservationItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CartQuoteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Sanctum::actingAs(User::factory()->create());
    }

    public function test_returns_correct_quote(): void
    {
        $product = Product::factory()->create([
            'price'          => 100.00,
            'stock_quantity' => 10,
            'is_active'      => true,
        ]);

        $response = $this->postJson('/api/cart/quote', [
            'items'          => [
                ['product_id' => $product->id, 'quantity' => 3],
            ],
        ]);

        $response->assertOk();
        $this->assertEquals(300, $response->json('data.subtotal'));
        $this->assertEquals(100, $response->json('data.items.0.unit_price'));
        $this->assertEquals(300, $response->json('data.items.0.line_total'));
        $this->assertEquals(3, $response->json('data.items.0.quantity'));
    }

    public function test_rejects_inactive_product(): void
    {
        $product = Product::factory()->create(['is_active' => false]);

        $response = $this->postJson('/api/cart/quote', [
            'items'          => [['product_id' => $product->id, 'quantity' => 1]],
        ]);

        $response->assertNotFound();
    }

    public function test_rejects_quantity_exceeding_stock(): void
    {
        $product = Product::factory()->create([
            'stock_quantity' => 5,
            'is_active'      => true,
        ]);

        $response = $this->postJson('/api/cart/quote', [
            'items'          => [['product_id' => $product->id, 'quantity' => 10]],
        ]);

        $response->assertStatus(422);
    }

    public function test_client_cannot_manipulate_price(): void
    {
        $product = Product::factory()->create([
            'price'          => 100.00,
            'stock_quantity' => 5,
            'is_active'      => true,
        ]);

        // Client sends price but API must ignore it
        $response = $this->postJson('/api/cart/quote', [
            'items'          => [['product_id' => $product->id, 'quantity' => 1, 'price' => 1.00]],
        ]);

        $response->assertOk();
        $this->assertEquals(100, $response->json('data.items.0.unit_price'));
    }

    public function test_rejects_zero_quantity(): void
    {
        $product = Product::factory()->create(['is_active' => true]);

        $response = $this->postJson('/api/cart/quote', [
            'items'          => [['product_id' => $product->id, 'quantity' => 0]],
        ]);

        $response->assertStatus(422);
    }

    public function test_available_stock_accounts_for_active_reservations(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create([
            'stock_quantity' => 5,
            'is_active'      => true,
        ]);

        // Reserve 4 units
        $reservation = Reservation::create([
            'idempotency_key' => 'test-key-cart',
            'user_id'         => $user->id,
            'status'          => 'active',
            'subtotal'        => 400.00,
            'expires_at'      => now()->addMinutes(15),
        ]);
        $reservation->items()->create([
            'product_id' => $product->id,
            'quantity'   => 4,
            'unit_price' => 100.00,
            'line_total' => 400.00,
        ]);

        // Only 1 left, requesting 2 should fail
        $response = $this->postJson('/api/cart/quote', [
            'items'          => [['product_id' => $product->id, 'quantity' => 2]],
        ]);

        $response->assertStatus(422);
    }
}
