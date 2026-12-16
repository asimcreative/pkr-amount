<?php

declare(strict_types=1);

namespace AsimCreative\PkrAmount\Tests;

use AsimCreative\PkrAmount\Pkr;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class ChequeTest extends TestCase
{
    public function test_cheque_wording(): void
    {
        $this->assertSame(
            'Rupees One Lakh Twenty-Three Thousand Four Hundred Fifty-Six and Seventy-Five Paisa Only',
            Pkr::cheque(123456.75),
        );
    }

    public function test_whole_amount(): void
    {
        $this->assertSame('Rupees Fifty Thousand Only', Pkr::cheque(50000));
        $this->assertSame('Rupees Two Crore Fifty Lakh Only', Pkr::cheque('25000000'));
    }

    public function test_one_rupee(): void
    {
        $this->assertSame('Rupees One Only', Pkr::cheque(1));
        $this->assertSame('Rupees One and Fifty Paisa Only', Pkr::cheque(1.5));
    }

    public function test_zero_and_paisa_only(): void
    {
        $this->assertSame('Rupees Zero Only', Pkr::cheque(0));
        $this->assertSame('Seventy-Five Paisa Only', Pkr::cheque(0.75));
    }

    public function test_large_amount(): void
    {
        $this->assertSame(
            'Rupees Ninety-Nine Arab Ninety-Nine Crore Ninety-Nine Lakh Ninety-Nine Thousand Nine Hundred Ninety-Nine and Ninety-Nine Paisa Only',
            Pkr::cheque('99999999999.99'),
        );
    }

    public function test_options(): void
    {
        $this->assertSame('Rupees Three Lac Only', Pkr::cheque(300000, lakh: Pkr::LAC));
        $this->assertSame('Rupees Forty Five Only', Pkr::cheque(45, hyphen: false));
    }

    public function test_float_input(): void
    {
        $this->assertSame('Rupees Nineteen and Ninety-Nine Paisa Only', Pkr::cheque(19.99));
        $this->assertSame('Thirty Paisa Only', Pkr::cheque(0.1 + 0.2));
    }

    public function test_negative_amount_throws(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Pkr::cheque(-500);
    }

    public function test_tiny_negative_that_rounds_to_zero_is_allowed(): void
    {
        $this->assertSame('Rupees Zero Only', Pkr::cheque(-0.001));
    }
}
