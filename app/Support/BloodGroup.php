<?php

namespace App\Support;

/** The eight ABO/RhD groups and who can give red cells to whom. */
class BloodGroup
{
    public const ALL = ['O+', 'A+', 'B+', 'AB+', 'O-', 'A-', 'B-', 'AB-'];

    private const URDU = [
        'O+' => 'او پازیٹو', 'A+' => 'اے پازیٹو', 'B+' => 'بی پازیٹو', 'AB+' => 'اے بی پازیٹو',
        'O-' => 'او نیگیٹو', 'A-' => 'اے نیگیٹو', 'B-' => 'بی نیگیٹو', 'AB-' => 'اے بی نیگیٹو',
    ];

    public static function abo(string $group): string
    {
        return rtrim($group, '+-');
    }

    public static function isNegative(string $group): bool
    {
        return str_ends_with($group, '-');
    }

    public static function urdu(string $group): string
    {
        return self::URDU[$group];
    }

    /** "B positive" – how it is said, and how screen readers should read it. */
    public static function spoken(string $group): string
    {
        return self::abo($group).(self::isNegative($group) ? ' negative' : ' positive');
    }

    /**
     * Red cells are safe when they carry no antigen (A, B or RhD) that the
     * patient's own cells lack.
     */
    public static function canGive(string $donor, string $patient): bool
    {
        return array_diff(self::antigens($donor), self::antigens($patient)) === [];
    }

    /** Donor groups for a patient, same group first. @return list<string> */
    public static function donorsFor(string $patient): array
    {
        $others = array_filter(self::ALL, fn ($d) => $d !== $patient && self::canGive($d, $patient));

        return [$patient, ...array_values($others)];
    }

    /** Patient groups a donor can help, same group first. @return list<string> */
    public static function patientsFor(string $donor): array
    {
        $others = array_filter(self::ALL, fn ($p) => $p !== $donor && self::canGive($donor, $p));

        return [$donor, ...array_values($others)];
    }

    /** @return list<string> */
    private static function antigens(string $group): array
    {
        $abo = self::abo($group);

        return [...($abo === 'O' ? [] : str_split($abo)), ...(self::isNegative($group) ? [] : ['D'])];
    }
}
