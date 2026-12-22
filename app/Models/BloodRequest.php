<?php

namespace App\Models;

use App\Support\Areas;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BloodRequest extends Model
{
    use HasFactory;

    /** key => [label, hours until the blood is needed] */
    public const WHEN = [
        'now' => ['Right now', 3],
        'today' => ['Today', 12],
        'tomorrow' => ['Tomorrow', 36],
        'week' => ['This week', 120],
    ];

    protected $fillable = ['token', 'visitor', 'blood_group', 'units', 'hospital', 'city', 'area', 'lat', 'lng', 'needed', 'confirmed', 'closed', 'created_at'];

    protected function casts(): array
    {
        return ['lat' => 'float', 'lng' => 'float', 'units' => 'integer', 'confirmed' => 'array', 'closed' => 'boolean'];
    }

    public function getRouteKeyName(): string
    {
        return 'token';
    }

    public function whenLabel(): string
    {
        return self::WHEN[$this->needed][0];
    }

    public function confirmedCount(): int
    {
        return count($this->confirmed ?? []);
    }

    public function unitsLeft(): int
    {
        return max(0, $this->units - $this->confirmedCount());
    }

    public function distanceKm(float $lat, float $lng): float
    {
        return Areas::km($lat, $lng, $this->lat, $this->lng);
    }

    public function scopeOpen(Builder $q): Builder
    {
        return $q->where('closed', false);
    }

    public function scopeListed(Builder $q): Builder
    {
        return $q->whereNull('visitor');
    }
}
