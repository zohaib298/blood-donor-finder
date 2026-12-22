<?php

namespace Tests\Unit;

use App\Support\BloodGroup;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class BloodGroupTest extends TestCase
{
    /** The standard red cell table, written out by hand rather than computed. */
    public static function table(): array
    {
        return [
            ['O-', ['O-']],
            ['O+', ['O+', 'O-']],
            ['A-', ['A-', 'O-']],
            ['A+', ['A+', 'O+', 'O-', 'A-']],
            ['B-', ['B-', 'O-']],
            ['B+', ['B+', 'O+', 'O-', 'B-']],
            ['AB-', ['AB-', 'O-', 'A-', 'B-']],
            ['AB+', ['AB+', 'O+', 'A+', 'B+', 'O-', 'A-', 'B-', 'AB-']],
        ];
    }

    #[DataProvider('table')]
    public function test_who_can_give_to_a_patient(string $patient, array $donors): void
    {
        $this->assertSame($patient, BloodGroup::donorsFor($patient)[0], 'same group comes first');
        $this->assertEqualsCanonicalizing($donors, BloodGroup::donorsFor($patient));
        foreach (BloodGroup::ALL as $donor) {
            $this->assertSame(in_array($donor, $donors, true), BloodGroup::canGive($donor, $patient), "$donor to $patient");
        }
    }

    public function test_patients_a_donor_can_help_is_the_same_table_read_the_other_way(): void
    {
        $this->assertEqualsCanonicalizing(BloodGroup::ALL, BloodGroup::patientsFor('O-'));
        $this->assertSame(['AB+'], BloodGroup::patientsFor('AB+'));
        $this->assertEqualsCanonicalizing(['B+', 'AB+'], BloodGroup::patientsFor('B+'));
    }
}
