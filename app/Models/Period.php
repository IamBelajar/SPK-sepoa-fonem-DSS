<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;

class Period extends Model
{
    protected $fillable = ['name', 'is_active', 'criteria', 'threshold_high', 'threshold_mid'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'criteria' => 'array',
            'threshold_high' => 'float',
            'threshold_mid' => 'float',
        ];
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    public static function active(): ?self
    {
        return static::query()->where('is_active', true)->first();
    }

    /** Periode dari ?period=, lalu periode aktif, lalu periode terbaru. */
    public static function selected(Request $request): self
    {
        return static::query()->find($request->integer('period'))
            ?? static::active()
            ?? static::query()->latest('id')->firstOrFail();
    }

    /** Aturan terkunci begitu ada lamaran, supaya semua pelamar satu periode dinilai dengan aturan yang sama. */
    public function isLocked(): bool
    {
        return $this->applications()->exists();
    }
}
