<?php

namespace App\Services;

use App\Exceptions\InsufficientStockException;
use App\Exceptions\ProductNotFoundException;
use App\Models\Product;
use App\Models\Reservation;
use App\Models\ReservationItem;
use Illuminate\Support\Facades\DB;

class ReservationService
{
    private const EXPIRY_MINUTES = 15;

    public function reserve(int $userId, array $items): Reservation
    {
        $idempotencyKey = $this->buildIdempotencyKey($userId, $items);

        // Return existing reservation if same request seen before
        $existing = Reservation::with('items.product')
            ->where('idempotency_key', $idempotencyKey)
            ->first();

        if ($existing) {
            return $existing;
        }

        return DB::transaction(function () use ($userId, $items, $idempotencyKey) {
            $productIds = array_column($items, 'product_id');

            // Pessimistic lock — prevents concurrent over-reservation
            $products = Product::active()
                ->lockForUpdate()
                ->whereIn('id', $productIds)
                ->get()
                ->keyBy('id');

            $lineItems = [];
            $subtotal = 0;

            foreach ($items as $item) {
                $product = $products->get($item['product_id']);

                if (!$product) {
                    throw new ProductNotFoundException($item['product_id']);
                }

                // Re-calculate available stock inside the lock
                $reserved = ReservationItem::whereHas('reservation', function ($q) {
                    $q->where('status', 'active')->where('expires_at', '>', now()->toDateTimeString());
                })->where('product_id', $product->id)->sum('quantity');

                $available = $product->stock_quantity - $reserved;

                if ($item['quantity'] > $available) {
                    throw new InsufficientStockException($product->name, $available, $item['quantity']);
                }

                $lineTotal = round((float) $product->price * $item['quantity'], 2);
                $subtotal += $lineTotal;

                $lineItems[] = [
                    'product_id' => $product->id,
                    'quantity'   => $item['quantity'],
                    'unit_price' => (float) $product->price,
                    'line_total' => $lineTotal,
                ];
            }

            $reservation = Reservation::create([
                'idempotency_key' => $idempotencyKey,
                'user_id'         => $userId,
                'status'          => 'active',
                'subtotal'        => round($subtotal, 2),
                'expires_at'      => now()->addMinutes(self::EXPIRY_MINUTES),
            ]);

            foreach ($lineItems as $lineItem) {
                $reservation->items()->create($lineItem);
            }

            return $reservation->load('items.product');
        });
    }

    public function release(Reservation $reservation): Reservation
    {
        // Atomic update — only succeeds if status is still 'active' and not expired
        $updated = Reservation::where('id', $reservation->id)
            ->where('status', 'active')
            ->where('expires_at', '>', now())
            ->update(['status' => 'released']);

        if (!$updated) {
            abort(409, 'Reservation is not active or has expired and cannot be released.');
        }

        return $reservation->fresh('items.product');
    }

    public function cleanupExpiredReservations(): int
    {
        return Reservation::where('status', 'active')
            ->where('expires_at', '<=', now())
            ->update(['status' => 'expired']);
    }

    /*
     * isteklerin sorun olusturmaması için özel bir key olusturuluyor  
    */
    private function buildIdempotencyKey(int $userId, array $items): string
    {
        
        $normalized = array_map(fn($i) => [
            'product_id' => $i['product_id'],
            'quantity'   => $i['quantity'],
        ], $items);

        usort($normalized, fn($a, $b) => $a['product_id'] <=> $b['product_id']);

        return hash('sha256', $userId . json_encode($normalized));
    }
}
