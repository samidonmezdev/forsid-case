<?php

namespace App\Services;

use App\Exceptions\InsufficientStockException;
use App\Exceptions\ProductNotFoundException;
use App\Models\Product;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CartService
{
    public function quote(array $items): array
    {
        $productIds = array_column($items, 'product_id');

        // Load all products + available stock in one query — no N+1
        $products = Product::active()
            ->withAvailableStock()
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

            $available = (int) $product->available_stock;

            if ($item['quantity'] > $available) {
                throw new InsufficientStockException($product->name, $available, $item['quantity']);
            }

            $lineTotal = round((float) $product->price * $item['quantity'], 2);
            $subtotal += $lineTotal;

            $lineItems[] = [
                'product_id'   => $product->id,
                'sku'          => $product->sku,
                'name'         => $product->name,
                'unit_price'   => (float) $product->price,
                'quantity'     => $item['quantity'],
                'line_total'   => $lineTotal,
            ];
        }

        return [
            'items'          => $lineItems,
            'subtotal'       => round($subtotal, 2),
        ];
    }
}
