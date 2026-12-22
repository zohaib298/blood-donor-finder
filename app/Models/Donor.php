<?php

namespace App\Models;

use App\Support\Areas;
use App\Support\BloodGroup;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Donor extends Model
{
    use HasFactory;

    /**
     * Rest between whole-blood donations: 12 weeks, as published by the
     * Punjab Blood Transfusion Authority. A blood bank may ask for longer.
     */
    public const REST_DAYS = 84;

    protected $fillable = ['key', 'visitor', 'name', 'blood_group', 'city', 'area', 'lat', 'lng', 'last_donated_on', 'donations', 'reply_rate', 'paused'];

    protected function casts(): array
    {
        return ['lat' => 'float', 'lng' => 'float', 'last_donated_on' => 'date', 'donations' => 'integer', 'reply_rate' => 'integer', 'paused' => 'boolean'];
    }

    public function readyOn(): ?Carbon
    {
        return $this->last_donated_on?->copy()->addDays(self::REST_DAYS);
    }

    public function isReady(): bool
    {
        return ! $this->paused && (! $this->last_donated_on || $this->readyOn()->lte(today()));
    }

    public function distanceKm(float $lat, float $lng): float
    {
        return Areas::km($lat, $lng, $this->lat, $this->lng);
    }

    public function canHelp(BloodRequest $request): bool
    {
        return BloodGroup::canGive($this->blood_group, $request->blood_group);
    }

    public function scopeReady(Builder $q): Builder
    {
        return $q->where('paused', false)->where(fn ($w) => $w
            ->whereNull('last_donated_on')
            ->orWhereDate('last_donated_on', '<=', today()->subDays(self::REST_DAYS)));
    }

    public function scopeResting(Builder $q): Builder
    {
        return $q->where('paused', false)->whereDate('last_donated_on', '>', today()->subDays(self::REST_DAYS));
    }

    /** The made-up donors that ship with the demo, never another visitor's entry. */
    public function scopeListed(Builder $q): Builder
    {
        return $q->whereNull('visitor');
    }

    /** Nearest first (planar approximation, fine inside one city). */
    public function scopeNearest(Builder $q, float $lat, float $lng): Builder
    {
        $k = cos(deg2rad($lat)) ** 2;

        return $q->orderByRaw('((lat - ?) * (lat - ?)) + ((lng - ?) * (lng - ?)) * ?', [$lat, $lat, $lng, $lng, $k])->orderBy('id');
    }
}
