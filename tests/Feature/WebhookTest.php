<?php

namespace Tests\Feature;

use App\Jobs\ProcessWebhookJob;
use App\Models\Transaction;
use App\Models\WebhookLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class WebhookTest extends TestCase
{
    use RefreshDatabase;

    private const PAYTECH = '20250615156,50#202506159000001#note/debt payment march/internal_reference/A462JE81';

    private const ACME = '156,50//202506159000001//20250615';

    public function test_a_webhook_is_logged_and_queued_before_it_is_processed(): void
    {
        Queue::fake();

        $this->sendWebhook('paytech', self::PAYTECH)->assertAccepted();

        Queue::assertPushed(ProcessWebhookJob::class, 1);
        $this->assertSame('pending', WebhookLog::sole()->status);
        $this->assertSame(0, Transaction::count());
    }

    public function test_a_repeated_webhook_imports_the_transaction_once(): void
    {
        $this->sendWebhook('paytech', self::PAYTECH);
        $this->sendWebhook('paytech', self::PAYTECH);

        $this->assertSame(1, Transaction::count());
        $this->assertSame([[1, 0], [0, 1]], WebhookLog::orderBy('id')->get()
            ->map(fn (WebhookLog $log) => [$log->transactions_imported, $log->transactions_duplicated])
            ->all());
    }

    public function test_two_banks_can_use_the_same_reference(): void
    {
        $this->sendWebhook('paytech', self::PAYTECH);
        $this->sendWebhook('acme', self::ACME);

        $this->assertSame(['acme', 'paytech'], Transaction::orderBy('bank_name')->pluck('bank_name')->all());
    }

    public function test_a_malformed_line_does_not_block_the_valid_ones(): void
    {
        foreach (['paytech' => self::PAYTECH, 'acme' => self::ACME] as $bank => $valid) {
            $this->sendWebhook($bank, "not a transaction\n{$valid}\n");
        }

        $this->assertSame(2, Transaction::count());
        $this->assertSame(2, WebhookLog::where('status', 'success')->count());
    }

    public function test_an_unknown_bank_is_rejected(): void
    {
        $this->sendWebhook('unknown', self::ACME)->assertNotFound();

        $this->assertSame(0, WebhookLog::count());
    }

    private function sendWebhook(string $bank, string $payload): TestResponse
    {
        return $this->call('POST', "/api/webhooks/{$bank}", server: ['CONTENT_TYPE' => 'text/plain'], content: $payload);
    }
}
