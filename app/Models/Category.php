<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

class Category extends Model
{
    use HasFactory;

    protected $fillable = [
        'parent_id',
        'name',
        'slug',
        'description',
        'image',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
        'parent_id' => 'integer',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order')->orderBy('name');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function assertValidParent(?int $parentId): void
    {
        $parents = self::query()->orderBy('id')->lockForUpdate()->pluck('parent_id', 'id');
        $seen = $this->exists ? [$this->id => true] : [];
        while ($parentId !== null) {
            if (isset($seen[$parentId]) || ! $parents->has($parentId)) {
                throw ValidationException::withMessages(['parent_id' => 'The selected parent creates an invalid category hierarchy.']);
            }
            $seen[$parentId] = true;
            $parentId = $parents->get($parentId);
        }
    }
}
