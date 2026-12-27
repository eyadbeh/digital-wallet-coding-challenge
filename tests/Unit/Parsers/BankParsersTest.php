<?php

namespace Tests\Unit\Parsers;

use App\Services\Parsers\ParserFactory;
use InvalidArgumentException;
use Tests\TestCase;

class BankParsersTest extends TestCase
{
    public function test_paytech_reads_date_amount_reference_and_key_values(): void
    {
        [$transaction] = ParserFactory::create('paytech')
            ->parse('20250615156,50#202506159000001#note/debt payment march/internal_reference/A462JE81');

        $this->assertSame('2025-06-15', $transaction['transaction_date']);
        $this->assertSame(156.5, $transaction['amount']);
        $this->assertSame('202506159000001', $transaction['reference']);
        $this->assertSame('debt payment march', $transaction['note']);
        $this->assertSame('A462JE81', $transaction['internal_reference']);
    }

    public function test_acme_reads_amount_reference_and_date(): void
    {
        [$transaction] = ParserFactory::create('acme')->parse('156,50//202506159000001//20250615');

        $this->assertSame('2025-06-15', $transaction['transaction_date']);
        $this->assertSame(156.5, $transaction['amount']);
        $this->assertSame('202506159000001', $transaction['reference']);
        $this->assertNull($transaction['note']);
    }

    public function test_an_unsupported_bank_is_refused(): void
    {
        $this->expectException(InvalidArgumentException::class);

        ParserFactory::create('unknown');
    }
}
