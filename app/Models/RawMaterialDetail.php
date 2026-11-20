<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RawMaterialDetail extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'item_name',
        'chemical_name',
        'molecular_weight',
        'molecular_formula',
        'einecs',
        'parameters',
        'key_properties',
        'specifications',
        'applications',
        'storage_handling',
    ];

    protected $casts = [
        'product_id' => 'integer',
        'parameters' => 'array',
        'key_properties' => 'array',
        'specifications' => 'array',
        'applications' => 'array',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}