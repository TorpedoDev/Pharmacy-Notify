<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Medication extends Model
{
    protected $fillable = ["name" , "tenant_id" , "created_by"];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function addedBy()
    {
        return $this->belongsTo(User::class , "created_by");
    }

    /** Added by the admin, available to every pharmacy (tenant_id is NULL). */
    public function isShared(): bool
    {
        return $this->tenant_id === null;
    }

    /** What a pharmacy can use: its own medications plus the shared ones. */
    public function scopeVisibleTo(Builder $query, int $tenantId): Builder
    {
        return $query->where(fn (Builder $q) => $q->where('tenant_id', $tenantId)->orWhereNull('tenant_id'));
    }

    public function scopeShared(Builder $query): Builder
    {
        return $query->whereNull('tenant_id');
    }

    /** Same name whatever the letter case or extra spaces. */
    public static function normalizeName(string $name): string
    {
        return trim(preg_replace('/\s+/u', ' ', $name));
    }

    public static function nameKey(string $name): string
    {
        return mb_strtolower(self::normalizeName($name));
    }

    /** The medication a pharmacy already has (own or shared) with this name, if any. */
    public static function findVisibleByName(int $tenantId, string $name, ?int $ignoreId = null): ?self
    {
        return static::visibleTo($tenantId)
            ->whereRaw('lower(name) = ?', [self::nameKey($name)])
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            // shared first, so the message says it is available for everyone
            ->orderByRaw('tenant_id is null desc')
            ->first();
    }
}
