<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ReservationReleaseTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        Sanctum::actingAs($this->user);
    }

    public function test_releases_active_reservation(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 10, 'is_active' => true]);
        $reservation = Reservation::create([
            'idempotency_key' => 'test-key',
            'user_id'         => $this->user->id,
            'status'          => 'active',
            'subtotal'        => 100.00,
            'expires_at'      => now()->addMinutes(15),
        ]);
        $reservation->items()->create([
            'product_id' => $product->id,
            'quantity'   => 1,
            'unit_price' => 100.00,
            'line_total' => 100.00,
        ]);

        $response = $this->postJson("/api/reservations/{$reservation->id}/release");

        $response->assertOk()
            ->assertJsonPath('data.status', 'released');

        $this->assertEquals('released', $reservation->fresh()->status);
    }

    public function test_user_cannot_release_others_reservation(): void
    {
        $otherUser = User::factory()->create();
        $reservation = Reservation::create([
            'idempotency_key' => 'other-key',
            'user_id'         => $otherUser->id,
            'status'          => 'active',
            'subtotal'        => 100.00,
            'expires_at'      => now()->addMinutes(15),
        ]);

        $response = $this->postJson("/api/reservations/{$reservation->id}/release");

        $response->assertStatus(403);
    }

    public function test_cannot_release_expired_reservation(): void
    {
        $reservation = Reservation::create([
            'idempotency_key' => 'expired-key',
            'user_id'         => $this->user->id,
            'status'          => 'active',
            'subtotal'        => 100.00,
            'expires_at'      => now()->subMinutes(1),
        ]);

        $response = $this->postJson("/api/reservations/{$reservation->id}/release");

        $response->assertStatus(409);
    }
}
