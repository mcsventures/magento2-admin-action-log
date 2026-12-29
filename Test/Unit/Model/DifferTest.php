<?php
declare(strict_types=1);

namespace Mconnect\AdminActionLog\Test\Unit\Model;

use Mconnect\AdminActionLog\Model\Differ;
use PHPUnit\Framework\TestCase;

class DifferTest extends TestCase
{
    /**
     * @dataProvider values
     */
    public function testSame(string $old, string $new, bool $same): void
    {
        $this->assertSame($same, (new Differ())->same($old, $new));
    }

    public static function values(): array
    {
        return [
            'price read back with decimals' => ['10.5', '10.500000', true],
            'zero' => ['0', '0.0000', true],
            'below one' => ['0.25', '0.2500', true],
            'negative' => ['-5', '-5.0000', true],
            'other price' => ['10.5', '10.6', false],
            'postcode' => ['1234', '01234', false],
            'phone with plus' => ['49301234567', '+49301234567', false],
            'long code' => ['12345678901234567', '12345678901234568', false],
        ];
    }
}
