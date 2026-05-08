<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class QuoteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'items' => QuoteItemResource::collection($this['items']),
            'subtotal' => (float) $this['subtotal'],
        ];
    }
}
