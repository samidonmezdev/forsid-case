<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class QuoteItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'product_id' => $this['product_id'],
            'sku' => $this['sku'],
            'name' => $this['name'],
            'unit_price' => (float) $this['unit_price'],
            'quantity' => (int) $this['quantity'],
            'line_total' => (float) $this['line_total'],
        ];
    }
}
