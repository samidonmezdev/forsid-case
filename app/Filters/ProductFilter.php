<?php

namespace App\Filters;

class ProductFilter extends QueryFilter
{
    public function search(string $value): void
    {
        $this->builder->where(function ($q) use ($value) {
            $q->where('name', 'like', "%{$value}%")
              ->orWhere('sku', 'like', "%{$value}%");
        });
    }

    public function sort(string $value): void
    {
        match ($value) {
            'price_asc'  => $this->builder->orderBy('price', 'asc'),
            'price_desc' => $this->builder->orderBy('price', 'desc'),
        };
    }
}
