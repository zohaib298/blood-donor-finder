<?php

namespace Database\Seeders;

use App\Models\BloodRequest;
use App\Models\Donor;
use App\Support\Areas;
use Illuminate\Database\Seeder;

/**
 * Fills the demo with invented donors and requests. No real person's name,
 * number or address is in here; the same seed always gives the same data.
 */
class DatabaseSeeder extends Seeder
{
    private const FIRST = ['Ahmed', 'Ali', 'Bilal', 'Hamza', 'Usman', 'Hassan', 'Faisal', 'Imran', 'Kamran', 'Saad', 'Taimoor', 'Waleed', 'Yasir', 'Zain', 'Adeel', 'Junaid', 'Noman', 'Rizwan', 'Shahid', 'Tariq', 'Ayesha', 'Fatima', 'Hira', 'Iqra', 'Maryam', 'Nida', 'Rabia', 'Sana', 'Zara', 'Mehwish', 'Daniyal', 'Haris', 'Asad', 'Owais', 'Sadia', 'Amna'];

    private const DONORS_PER_CITY = ['Islamabad' => 150, 'Rawalpindi' => 120, 'Lahore' => 190, 'Karachi' => 230, 'Peshawar' => 90];

    /** Rough share of each group, only so the demo feels realistic. */
    private const MIX = ['B+' => 33, 'O+' => 29, 'A+' => 21, 'AB+' => 8, 'B-' => 3, 'O-' => 3, 'A-' => 2, 'AB-' => 1];

    public function run(): void
    {
        mt_srand(1030);
        $rows = [];
        foreach (self::DONORS_PER_CITY as $city => $count) {
            $areas = Areas::in($city);
            for ($i = 0; $i < $count; $i++) {
                $area = array_keys($areas)[mt_rand(0, count($areas) - 1)];
                $gave = mt_rand(1, 100);
                $rows[] = [
                    'key' => sprintf('demo-%s-%03d', strtolower($city), $i),
                    'name' => self::FIRST[mt_rand(0, count(self::FIRST) - 1)].' '.chr(mt_rand(65, 90)).'.',
                    'blood_group' => $this->pickGroup(),
                    'city' => $city,
                    'area' => $area,
                    'lat' => $areas[$area][0],
                    'lng' => $areas[$area][1],
                    'last_donated_on' => $gave <= 25 ? null : today()->subDays($gave <= 45 ? mt_rand(3, 80) : mt_rand(90, 600))->toDateString(),
                    'reply_rate' => mt_rand(45, 98),
                    'donations' => $gave <= 25 ? 0 : mt_rand(1, 14),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }
        foreach (array_chunk($rows, 100) as $chunk) {
            Donor::insert($chunk);
        }

        $when = array_keys(BloodRequest::WHEN);
        foreach (array_keys(self::DONORS_PER_CITY) as $city) {
            $areas = Areas::in($city);
            for ($i = 0; $i < 9; $i++) {
                $area = array_keys($areas)[mt_rand(0, count($areas) - 1)];
                BloodRequest::create([
                    'token' => sprintf('demo-%s-%d', strtolower($city), $i),
                    'blood_group' => $i < 8 ? ['B+', 'O+', 'A+', 'O-', 'AB+', 'B-', 'A-', 'AB-'][$i] : 'O+',
                    'units' => mt_rand(1, 4),
                    'hospital' => "Sample Hospital, {$area}",
                    'city' => $city, 'area' => $area, 'lat' => $areas[$area][0], 'lng' => $areas[$area][1],
                    'needed' => $when[mt_rand(0, 3)],
                    'created_at' => now()->subMinutes(mt_rand(5, 300)),
                ]);
            }
        }
    }

    private function pickGroup(): string
    {
        $n = mt_rand(1, array_sum(self::MIX));
        foreach (self::MIX as $group => $share) {
            if (($n -= $share) <= 0) {
                return $group;
            }
        }

        return 'O+';
    }
}
