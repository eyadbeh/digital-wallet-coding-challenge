<?php

namespace Tests\Feature;

use Tests\TestCase;

class PaymentXmlTest extends TestCase
{
    private const PAYMENT = [
        'reference' => 'e0f4763d-28ea-42d4-ac1c-c4013c242105',
        'date' => '2025-02-25 06:33:00+03',
        'amount' => 177.39,
        'currency' => 'EGP',
        'sender_account' => 'EG6980000204608016212908',
        'receiver_bank_code' => 'FDCSSARI',
        'receiver_account' => 'EG6980000204608016211111',
        'beneficiary_name' => 'Salma & Sons',
    ];

    public function test_optional_tags_appear_only_when_they_carry_information(): void
    {
        $default = $this->postJson('/api/payments/xml', self::PAYMENT + [
            'notes' => [], 'payment_type' => 99, 'charge_details' => 'SHA',
        ])->assertOk()->getContent();
        $full = $this->postJson('/api/payments/xml', self::PAYMENT + [
            'notes' => ['First', 'Second'], 'payment_type' => 421, 'charge_details' => 'RB',
        ])->assertOk()->getContent();

        foreach (['<Notes>', '<PaymentType>', '<ChargeDetails>'] as $tag) {
            $this->assertStringNotContainsString($tag, $default);
            $this->assertStringContainsString($tag, $full);
        }
    }

    public function test_special_characters_are_escaped(): void
    {
        $xml = simplexml_load_string($this->postJson('/api/payments/xml', self::PAYMENT)->getContent());

        $this->assertSame('Salma & Sons', (string) $xml->ReceiverInfo->BeneficiaryName);
    }

    public function test_a_missing_field_gives_a_clear_error(): void
    {
        $this->postJson('/api/payments/xml', array_diff_key(self::PAYMENT, ['amount' => 1]))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Missing required field: amount');
    }
}
