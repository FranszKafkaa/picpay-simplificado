<?php

use App\Enums\UserTypeEnum;
use App\Jobs\NotifyTransferJob;
use App\Models\Transfer;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

function makeUserWithWallet(UserTypeEnum $type, string $balance, string $document): array
{
    $user = User::factory()->create([
        'type' => $type, // 'COMMON' | 'MERCHANT'
        'document' => $document,
    ]);

    $wallet = Wallet::create([
        'user_id' => $user->id,
        'balance' => $balance,
    ]);

    return [$user, $wallet];
}

beforeEach(function () {
    config()->set('transfer.auth', 'https://util.devi.tools/api/v2/authorize');
    config()->set('transfer.notify', 'https://util.devi.tools/api/v1/notify');

    Bus::fake();
});

it('faz transferencia com sucesso e dispara job de notificacao', function () {
    [$payer, $payerWallet] = makeUserWithWallet(UserTypeEnum::COMMON, '10.00', '23456765554');
    [$payee, $payeeWallet] = makeUserWithWallet(UserTypeEnum::COMMON, '1.00', '34567854432');

    Http::fake([
        config('transfer.auth') => Http::response([
            'status' => 'success',
            'data' => ['authorization' => true],
        ], 200),
        config('auth.transfer') => Http::response(['ok' => true], 200),
    ]);

    $resp = $this->postJson('/api/transfer', [
        'value' => 4.00,
        'payer' => $payer->id,
        'payee' => $payee->id,
    ]);

    $resp->assertCreated()
        ->assertJsonStructure([
            'data' => [
                'value',
                'pagador',
                'recebedor',
                'status',
            ],
        ]);

    $transferId = $resp->json('transfer_id');

    $payerWallet->refresh();
    $payeeWallet->refresh();

    expect((string) $payerWallet->balance)->toBe('6.00');
    expect((string) $payeeWallet->balance)->toBe('5.00');

    Bus::assertDispatched(NotifyTransferJob::class);
});

it('bloqueia lojista como payer', function () {
    [$payer, $payerWallet] = makeUserWithWallet(UserTypeEnum::MERCHANT, '10.00', '23456765554');
    [$payee, $payeeWallet] = makeUserWithWallet(UserTypeEnum::COMMON, '0.00', '34567854432');

    Http::fake([
        config('transfer.auth') => Http::response([
            'status' => 'success',
            'data' => ['authorization' => true],
        ], 200),
    ]);

    $resp = $this->postJson('/api/transfer', [
        'value' => 1.00,
        'payer' => $payer->id,
        'payee' => $payee->id,
    ]);

    $resp->assertStatus(422);

    $payerWallet->refresh();
    $payeeWallet->refresh();
    expect((string) $payerWallet->balance)->toBe('10.00');
    expect((string) $payeeWallet->balance)->toBe('0.00');

    expect(Transfer::count())->toBe(0);
    Bus::assertNotDispatched(NotifyTransferJob::class);
});

it('nega quando saldo insuficiente', function () {
    [$payer, $payerWallet] = makeUserWithWallet(UserTypeEnum::COMMON, '2.00', '23456765554');
    [$payee, $payeeWallet] = makeUserWithWallet(UserTypeEnum::COMMON, '0.00', '34567854432');

    Http::fake([
        config('transfer.auth') => Http::response([
            'status' => 'success',
            'data' => ['authorization' => true],
        ], 200),
    ]);

    $resp = $this->postJson('/api/transfer', [
        'value' => 4.00,
        'payer' => $payer->id,
        'payee' => $payee->id,
    ]);

    $resp->assertStatus(422);

    $payerWallet->refresh();
    $payeeWallet->refresh();
    expect((string) $payerWallet->balance)->toBe('2.00');
    expect((string) $payeeWallet->balance)->toBe('0.00');

    Bus::assertNotDispatched(NotifyTransferJob::class);
});

it('nega quando autorizador retorna authorization=false', function () {
    [$payer, $payerWallet] = makeUserWithWallet(UserTypeEnum::COMMON, '10.00', '34567854432');
    [$payee, $payeeWallet] = makeUserWithWallet(UserTypeEnum::COMMON, '0.00', '34567854431');

    Http::fake([
        config('transfer.auth') => Http::response([
            'status' => 'success',
            'data' => ['authorization' => false],
        ], 200),
    ]);

    $resp = $this->postJson('/api/transfer', [
        'value' => 1.00,
        'payer' => $payer->id,
        'payee' => $payee->id,
    ]);

    $resp->assertStatus(403);

    $payerWallet->refresh();
    $payeeWallet->refresh();
    expect((string) $payerWallet->balance)->toBe('10.00');
    expect((string) $payeeWallet->balance)->toBe('0.00');

    Bus::assertNotDispatched(NotifyTransferJob::class);
});

it('valida payload: payer e payee nao podem ser iguais', function () {
    [$user, $wallet] = makeUserWithWallet(UserTypeEnum::COMMON, '10.00', '34567854432');

    $resp = $this->postJson('/api/transfer', [
        'value' => 1.00,
        'payer' => $user->id,
        'payee' => $user->id,
    ]);

    $resp->assertStatus(422)
        ->assertJsonValidationErrors(['payee']);

    Bus::assertNotDispatched(NotifyTransferJob::class);
});
