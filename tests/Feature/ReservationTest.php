<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ReservationTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        Sanctum::actingAs($this->user);
    }

    private function validPayload(Product $product, int $qty = 2): array
    {
        return [
            'items' => [['product_id' => $product->id, 'quantity' => $qty]],
        ];
    }

    public function test_creates_reservation_successfully(): void
    {
        $product = Product::factory()->create([
            'price'          => 99.99,
            'stock_quantity' => 10,
            'is_active'      => true,
        ]);

        $response = $this->postJson('/api/reservations', $this->validPayload($product));

        $response->assertCreated()
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.user_id', $this->user->id)
            ->assertJsonPath('data.subtotal', 199.98)
            ->assertJsonStructure(['data' => ['id', 'expires_at', 'items']]);

        $this->assertDatabaseHas('reservations', ['user_id' => $this->user->id, 'status' => 'active']);
        $this->assertDatabaseHas('reservation_items', ['product_id' => $product->id, 'quantity' => 2]);
    }

    public function test_reservation_expires_in_15_minutes(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 10, 'is_active' => true]);

        $response = $this->postJson('/api/reservations', $this->validPayload($product));

        $response->assertCreated();
        $expiresAt = $response->json('data.expires_at');
        $this->assertNotNull($expiresAt);

        $diff = now()->diffInMinutes(\Carbon\Carbon::parse($expiresAt));
        $this->assertGreaterThanOrEqual(14, $diff);
        $this->assertLessThanOrEqual(15, $diff);
    }

    public function test_idempotency_returns_same_reservation(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 10, 'is_active' => true]);
        $payload = $this->validPayload($product);

        $first  = $this->postJson('/api/reservations', $payload);
        $second = $this->postJson('/api/reservations', $payload);

        $first->assertCreated();
        $second->assertCreated();

        $this->assertEquals($first->json('data.id'), $second->json('data.id'));
        $this->assertDatabaseCount('reservations', 1);
    }

    public function test_idempotency_different_quantity_creates_new_reservation(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 10, 'is_active' => true]);

        $this->postJson('/api/reservations', $this->validPayload($product, 2))->assertCreated();
        $this->postJson('/api/reservations', $this->validPayload($product, 3))->assertCreated();

        $this->assertDatabaseCount('reservations', 2);
    }

    public function test_rejects_insufficient_stock(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 2, 'is_active' => true]);

        $response = $this->postJson('/api/reservations', $this->validPayload($product, 5));

        $response->assertStatus(422);
    }

    public function test_stock_decrements_for_concurrent_reservations(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 3, 'is_active' => true]);

        $this->postJson('/api/reservations', $this->validPayload($product, 2))->assertCreated();

        // New user for concurrent request
        Sanctum::actingAs(User::factory()->create());

        // Only 1 left — requesting 2 more fails
        $second = $this->postJson('/api/reservations', [
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
        ]);

        $second->assertStatus(422);
    }

    public function test_rejects_inactive_product(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 10, 'is_active' => false]);

        $response = $this->postJson('/api/reservations', $this->validPayload($product));

        $response->assertNotFound();
    }
}
