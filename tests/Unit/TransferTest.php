<?php

use App\Enums\UserTypeEnum;
use App\Http\Requests\TransferRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

function rules(): array
{
    return (new TransferRequest)->rules();
}

it('falha quando payer e payee sao iguais', function () {
    $user = User::factory()->create(
        [
            'type' => UserTypeEnum::COMMON,
        ]
    );

    $data = [
        'value' => 10,
        'payer' => $user->id,
        'payee' => $user->id,
    ];

    $validator = Validator::make($data, rules());

    expect($validator->passes())->toBeFalse();
    expect($validator->errors()->has('payer'))->toBeTrue();
    expect($validator->errors()->has('payee'))->toBeTrue();
});

it('passa quando payer e payee sao diferentes e existem', function () {
    $payer = User::factory()->create(
        [
            'type' => UserTypeEnum::COMMON,
            'document' => '56743456678',
        ]
    );
    $payee = User::factory()->create(
        [
            'type' => UserTypeEnum::COMMON,
            'document' => '56743456674',
        ]
    );

    $data = [
        'value' => 10,
        'payer' => $payer->id,
        'payee' => $payee->id,
    ];

    $validator = Validator::make($data, rules());

    expect($validator->passes())->toBeTrue();
});

it('falha quando payer nao existe', function () {
    $payee = User::factory()->create(
        [
            'type' => UserTypeEnum::COMMON,
        ]
    );

    $data = [
        'value' => 10,
        'payer' => 999999,
        'payee' => $payee->id,
    ];

    $validator = Validator::make($data, rules());

    expect($validator->passes())->toBeFalse();
    expect($validator->errors()->has('payer'))->toBeTrue();
});

it('falha quando payee nao existe', function () {
    $payer = User::factory()->create(
        [
            'type' => UserTypeEnum::COMMON,
        ]
    );

    $data = [
        'value' => 10,
        'payer' => $payer->id,
        'payee' => 999999,
    ];

    $validator = Validator::make($data, rules());

    expect($validator->passes())->toBeFalse();
    expect($validator->errors()->has('payee'))->toBeTrue();
});

it('falha quando value nao e maior que zero', function () {
    $payer = User::factory()->create(
        [
            'type' => UserTypeEnum::COMMON,
            'document' => '56743456678',
        ]
    );
    $payee = User::factory()->create(
        [
            'type' => UserTypeEnum::COMMON,
            'document' => '56743456674',
        ]
    );

    $data = [
        'value' => 0,
        'payer' => $payer->id,
        'payee' => $payee->id,
    ];

    $validator = Validator::make($data, rules());

    expect($validator->passes())->toBeFalse();
    expect($validator->errors()->has('value'))->toBeTrue();
});
