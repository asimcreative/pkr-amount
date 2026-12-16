<?php

declare(strict_types=1);

namespace AsimCreative\PkrAmount\Tests;

use AsimCreative\PkrAmount\Pkr;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class WordsTest extends TestCase
{
    /**
     * @return iterable<string, array{int|float|string, string}>
     */
    public static function wordsProvider(): iterable
    {
        yield 'zero' => [0, 'Zero Rupees'];
        yield 'one is singular' => [1, 'One Rupee'];
        yield 'two' => [2, 'Two Rupees'];
        yield 'teen' => [13, 'Thirteen Rupees'];
        yield 'round ten' => [40, 'Forty Rupees'];
        yield 'hyphenated' => [21, 'Twenty-One Rupees'];
        yield 'hundred' => [100, 'One Hundred Rupees'];
        yield 'hundred and units' => [101, 'One Hundred One Rupees'];
        yield 'hundreds' => [999, 'Nine Hundred Ninety-Nine Rupees'];
        yield 'thousand' => [1000, 'One Thousand Rupees'];
        yield 'thousand and one' => [1001, 'One Thousand One Rupees'];
        yield 'ten thousand' => [10000, 'Ten Thousand Rupees'];
        yield 'lakh' => [100000, 'One Lakh Rupees'];
        yield 'lakh and some' => [100500, 'One Lakh Five Hundred Rupees'];
        yield 'ninety nine lakh' => [9900000, 'Ninety-Nine Lakh Rupees'];
        yield 'crore' => [10000000, 'One Crore Rupees'];
        yield 'crore and one' => [10000001, 'One Crore One Rupees'];
        yield 'arab' => [1000000000, 'One Arab Rupees'];
        yield 'readme example' => [123456.75, 'One Lakh Twenty-Three Thousand Four Hundred Fifty-Six Rupees and Seventy-Five Paisa'];
        yield 'full crore' => [
            12345678,
            'One Crore Twenty-Three Lakh Forty-Five Thousand Six Hundred Seventy-Eight Rupees',
        ];
        yield 'paisa only' => [0.5, 'Fifty Paisa'];
        yield 'one paisa' => [0.01, 'One Paisa'];
        yield 'one rupee and paisa' => [1.25, 'One Rupee and Twenty-Five Paisa'];
        yield 'ninety nine arab max' => [
            '9999999999999.99',
            'Nine Thousand Nine Hundred Ninety-Nine Arab Ninety-Nine Crore Ninety-Nine Lakh Ninety-Nine Thousand Nine Hundred Ninety-Nine Rupees and Ninety-Nine Paisa',
        ];
        yield '99 arab exactly' => [99000000000, 'Ninety-Nine Arab Rupees'];
        yield '99 arab and change' => [
            '99999999999',
            'Ninety-Nine Arab Ninety-Nine Crore Ninety-Nine Lakh Ninety-Nine Thousand Nine Hundred Ninety-Nine Rupees',
        ];
        yield 'hundred arab' => ['100000000000', 'One Hundred Arab Rupees'];
        yield 'crore of arab' => ['10000000000000000', 'One Crore Arab Rupees'];
        yield 'gaps are skipped' => [1000000050, 'One Arab Fifty Rupees'];
        yield 'numeric string' => ['250000', 'Two Lakh Fifty Thousand Rupees'];
    }

    #[DataProvider('wordsProvider')]
    public function test_words(int|float|string $amount, string $expected): void
    {
        $this->assertSame($expected, Pkr::words($amount));
    }

    public function test_every_number_below_one_hundred(): void
    {
        $this->assertSame('Eleven Rupees', Pkr::words(11));
        $this->assertSame('Twelve Rupees', Pkr::words(12));
        $this->assertSame('Fourteen Rupees', Pkr::words(14));
        $this->assertSame('Fifteen Rupees', Pkr::words(15));
        $this->assertSame('Eighteen Rupees', Pkr::words(18));
        $this->assertSame('Nineteen Rupees', Pkr::words(19));
        $this->assertSame('Thirty-Three Rupees', Pkr::words(33));
        $this->assertSame('Fifty-Five Rupees', Pkr::words(55));
        $this->assertSame('Sixty-Six Rupees', Pkr::words(66));
        $this->assertSame('Seventy-Seven Rupees', Pkr::words(77));
        $this->assertSame('Eighty-Eight Rupees', Pkr::words(88));
        $this->assertSame('Ninety Rupees', Pkr::words(90));
    }

    public function test_negative_amounts(): void
    {
        $this->assertSame('Minus One Hundred Rupees', Pkr::words(-100));
        $this->assertSame('Minus One Rupee and Fifty Paisa', Pkr::words('-1.50'));
        $this->assertSame('Minus Fifty Paisa', Pkr::words(-0.5));
        $this->assertSame('Zero Rupees', Pkr::words(-0.001));
    }

    public function test_float_rounding(): void
    {
        $this->assertSame('Thirty Paisa', Pkr::words(0.1 + 0.2));
        $this->assertSame('Nineteen Rupees and Ninety-Nine Paisa', Pkr::words(19.99));
        $this->assertSame('Twenty Rupees', Pkr::words(19.999));
        $this->assertSame('Twenty Rupees', Pkr::words(19.995));
        $this->assertSame('Nineteen Rupees and Ninety-Nine Paisa', Pkr::words(19.994));
        $this->assertSame('One Rupee and One Paisa', Pkr::words(1.005));
        $this->assertSame('One Thousand One Hundred Fifty-Nine Rupees and Eighty Paisa', Pkr::words(19.33 * 60));
    }

    public function test_paisa_rounding_carries_into_rupees(): void
    {
        $this->assertSame('One Lakh Rupees', Pkr::words('99999.995'));
        $this->assertSame('One Rupee', Pkr::words('0.999'));
    }

    public function test_lac_spelling(): void
    {
        $this->assertSame('Five Lac Rupees', Pkr::words(500000, lakh: Pkr::LAC));
    }

    public function test_without_hyphens(): void
    {
        $this->assertSame(
            'Twenty Three Thousand Four Hundred Fifty Six Rupees and Seventy Five Paisa',
            Pkr::words(23456.75, hyphen: false),
        );
    }

    public function test_invalid_input_throws(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Pkr::words('1,00,000');
    }
}
