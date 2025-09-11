<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Subdivision extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'parent_id',
        'color',
        'level',
        'order',
    ];

    protected $casts = [
        'level' => 'integer',
        'order' => 'integer',
    ];

    /**
     * Get the parent subdivision.
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Subdivision::class, 'parent_id');
    }

    /**
     * Get the child subdivisions.
     */
    public function children(): HasMany
    {
        return $this->hasMany(Subdivision::class, 'parent_id')->orderBy('order');
    }

    /**
     * Get all descendants recursively.
     */
    public function descendants()
    {
        return $this->children()->with('descendants');
    }

    /**
     * Get users assigned to this subdivision.
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * Get all users including those in child subdivisions.
     */
    public function allUsers()
    {
        $users = $this->users;
        
        foreach ($this->children as $child) {
            $users = $users->merge($child->allUsers());
        }
        
        return $users;
    }

    /**
     * Get the head user (Руководитель отдела) for this subdivision.
     */
    public function getHeadUserAttribute()
    {
        return $this->users()
            ->whereHas('roles', function ($query) {
                $query->where('name', 'Руководитель отдела');
            })
            ->first();
    }

    /**
     * Check if this subdivision is root level.
     */
    public function isRoot(): bool
    {
        return $this->level === 1;
    }

    /**
     * Check if this subdivision can have children (levels 1 and 2 only).
     */
    public function canHaveChildren(): bool
    {
        return $this->level <= 2;
    }

    /**
     * Get the effective color (inherit from parent if level 3).
     */
    public function getEffectiveColorAttribute(): string
    {
        if ($this->level === 3 && $this->parent) {
            return $this->parent->color ?? '#FFD700';
        }
        
        return $this->color ?? '#FFD700';
    }

    /**
     * Get the root ancestor.
     */
    public function getRootAncestorAttribute()
    {
        $subdivision = $this;
        while ($subdivision->parent !== null) {
            $subdivision = $subdivision->parent;
        }
        
        return $subdivision;
    }

    /**
     * Get ancestor names as a string.
     */
    public function getAncestorNamesAttribute(): string
    {
        $names = [];
        $subdivision = $this;
        
        while ($subdivision !== null) {
            $names[] = $subdivision->name;
            $subdivision = $subdivision->parent;
        }
        
        $names = array_reverse($names);
        
        return implode(' / ', $names);
    }

    /**
     * Scope for root subdivisions.
     */
    public function scopeRoot($query)
    {
        return $query->where('level', 1);
    }

    /**
     * Scope for ordered subdivisions.
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('order');
    }

    /**
     * Get total user count including children.
     */
    public function getTotalUserCountAttribute(): int
    {
        return $this->allUsers()->count();
    }
}
