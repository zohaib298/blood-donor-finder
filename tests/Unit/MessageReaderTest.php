<?php

namespace Tests\Unit;

use App\Support\MessageReader;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MessageReaderTest extends TestCase
{
    public static function messages(): array
    {
        return [
            ['Urgent B+ blood needed 2 bottles at Shifa International Hospital Islamabad', ['B+', 2, 'Shifa International Hospital', 'Islamabad|H-8', 'now']],
            ['Urgent! AB negative required, 3 units, PIMS hospital tomorrow. Contact 0300 0000000', ['AB-', 3, 'Pakistan Institute for Medical Sciences (PIMS)', 'Islamabad|G-8', 'tomorrow']],
            ['O −ve blood chahiye, teen botal, Holy Family Hospital Pindi, aaj', ['O-', 3, 'Holy Family Hospital', 'Rawalpindi|Satellite Town', 'today']],
            ['blood needed in F7 Islamabad o+', ['O+', null, null, 'Islamabad|F-7', null]],
            ['bags: 4, group A positive', ['A+', 4, null, null, null]],
            // Nothing here is a blood request, so nothing is guessed.
            ['Meeting a - b at 5, bring 2 laptops', [null, null, null, null, null]],
            ['Room B-12, call 051-1234567', [null, null, null, null, null]],
        ];
    }

    #[DataProvider('messages')]
    public function test_reads_real_life_messages(string $text, array $expected): void
    {
        $this->assertSame($expected, array_values(MessageReader::read($text)));
    }
}
