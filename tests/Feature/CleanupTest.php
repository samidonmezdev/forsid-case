<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CleanupTest extends TestCase
{
    use RefreshDatabase;

    public function test_cleanup_command_marks_expired_reservations(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['stock_quantity' => 10, 'is_active' => true]);
        
        // Create an expired reservation
        $expired = Reservation::create([
            'idempotency_key' => 'expired-key',
            'user_id'         => $user->id,
            'status'          => 'active',
            'subtotal'        => 100.00,
            'expires_at'      => now()->subMinutes(1),
        ]);

        // Create an active reservation
        $active = Reservation::create([
            'idempotency_key' => 'active-key',
            'user_id'         => $user->id,
            'status'          => 'active',
            'subtotal'        => 100.00,
            'expires_at'      => now()->addMinutes(15),
        ]);

        Artisan::call('reservations:cleanup');

        $this->assertEquals('expired', $expired->fresh()->status);
        $this->assertEquals('active', $active->fresh()->status);
    }
}
