<?php

namespace App\Models;

use App\Traits\Filterable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory, Filterable;

    protected $fillable = ['sku', 'name', 'description', 'price', 'stock_quantity', 'is_active'];

    protected $casts = [
        'price' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function reservationItems(): HasMany
    {
        return $this->hasMany(ReservationItem::class);
    }

    /**
     * Stok = toplam stok - (aktif rezervasyonlar * her ürünün rezervasyon süresi )
     */
    public function scopeWithAvailableStock(Builder $query): void
    {
        $query->selectRaw('products.*, (products.stock_quantity - COALESCE((
            SELECT SUM(ri.quantity)
            FROM reservation_items ri
            JOIN reservations r ON r.id = ri.reservation_id
            WHERE ri.product_id = products.id
              AND r.status = "active"
              AND r.expires_at > CURRENT_TIMESTAMP
        ), 0)) as available_stock');
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
