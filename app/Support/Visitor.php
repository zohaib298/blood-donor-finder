<?php

namespace App\Support;

use App\Models\BloodRequest;
use App\Models\Donor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;

/**
 * What one visitor has done in the demo, kept in an encrypted cookie.
 *
 * The public demo runs on several short-lived servers, each with its own copy
 * of the database. The cookie is the source of truth: on every request the
 * visitor's own request and donor card are written back into whichever copy
 * is answering. It also means nobody ever sees what another visitor typed.
 */
class Visitor
{
    private const COOKIE = 'bdf_visitor2';

    private const REQUEST_FIELDS = ['token', 'blood_group', 'units', 'hospital', 'city', 'area', 'needed', 'confirmed', 'closed'];

    private const DONOR_FIELDS = ['key', 'name', 'blood_group', 'city', 'area', 'donations', 'paused'];

    public string $id;

    public ?BloodRequest $request = null;

    public ?Donor $donor = null;

    /** @var list<string> tokens of requests this visitor offered to help */
    public array $offers = [];

    public static function fromRequest(Request $http): self
    {
        $data = json_decode((string) $http->cookie(self::COOKIE), true);
        $data = is_array($data) ? $data : [];
        $me = new self;
        $me->id = is_string($data['id'] ?? null) ? $data['id'] : Str::random(16);
        $me->offers = array_values(array_filter($data['offers'] ?? [], 'is_string'));

        if ($point = self::pointOf($data['request'] ?? null)) {
            $r = $data['request'];
            $me->request = BloodRequest::updateOrCreate(['token' => $r['token']], [
                ...array_intersect_key($r, array_flip(self::REQUEST_FIELDS)),
                'visitor' => $me->id, 'lat' => $point[0], 'lng' => $point[1], 'created_at' => $r['at'],
            ]);
        }
        if ($point = self::pointOf($data['donor'] ?? null)) {
            $d = $data['donor'];
            $me->donor = Donor::updateOrCreate(['key' => $d['key']], [
                ...array_intersect_key($d, array_flip(self::DONOR_FIELDS)),
                'visitor' => $me->id, 'lat' => $point[0], 'lng' => $point[1], 'last_donated_on' => $d['last'],
            ]);
        }

        return $me;
    }

    /** Call after changing anything above. */
    public function remember(): void
    {
        Cookie::queue(self::COOKIE, json_encode([
            'id' => $this->id,
            'offers' => array_slice($this->offers, -20),
            'request' => $this->request ? [...$this->request->only(self::REQUEST_FIELDS), 'at' => $this->request->created_at->toDateTimeString()] : null,
            'donor' => $this->donor ? [...$this->donor->only(self::DONOR_FIELDS), 'last' => $this->donor->last_donated_on?->toDateString()] : null,
        ]), 60 * 24);
    }

    private static function pointOf(mixed $row): ?array
    {
        return is_array($row) ? Areas::point($row['city'] ?? '', $row['area'] ?? '') : null;
    }
}
