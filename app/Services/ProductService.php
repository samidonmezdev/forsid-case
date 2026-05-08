<?php

namespace App\Services;

use App\Filters\ProductFilter;
use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ProductService
{
    public function list(array $filters): LengthAwarePaginator
    {
        return Product::active()
            ->withAvailableStock()
            ->filter(new ProductFilter($filters))
            ->paginate($filters['per_page'] ?? 15);
    }
}
