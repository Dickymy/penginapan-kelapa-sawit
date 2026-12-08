<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Addon extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'price',
        'is_active',
        'sort_order',
        'type',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'price' => 'integer',
        'sort_order' => 'integer',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    public function getFormattedPriceAttribute(): string
    {
        return 'Rp' . number_format($this->price, 0, ',', '.');
    }

    public function isQuantityBased(): bool
    {
        return $this->type === 'quantity';
    }

    public function isSingle(): bool
    {
        return $this->type === 'single';
    }

    /**
     * Check whether this addon represents an Extra Bed / Kasur Ekstra service.
     */
    public function isExtraBed(): bool
    {
        $haystack = mb_strtolower(trim(($this->name ?? '') . ' ' . ($this->description ?? '')));

        foreach (['extra bed', 'extrabed', 'kasur ekstra', 'kasur tambahan', 'tambahan kasur'] as $keyword) {
            if (str_contains($haystack, $keyword)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Find the primary active Extra Bed addon configured in admin (if any).
     */
    public static function findActiveExtraBed(): ?self
    {
        return static::active()
            ->ordered()
            ->get()
            ->first(fn (self $addon) => $addon->isExtraBed());
    }
}
