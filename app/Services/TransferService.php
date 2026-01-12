<?php

namespace App\Services;

use App\Enums\TransferStatusEnum;
use App\Enums\UserTypeEnum;
use App\Exceptions\TransferNotAuthorized;
use App\Jobs\NotifyTransferJob;
use App\Models\Transfer;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class TransferService
{
    public function __construct(public Transfer $transfer) {}

    public function makeTransfer(array $data)
    {
        $valor = $this->normalizeAmount($data['value']);

        $pagador = User::findOrFail($data['payer']);
        $recebedor = User::findOrFail($data['payee']);

        if ($pagador->type == UserTypeEnum::MERCHANT) {
            throw new TransferNotAuthorized('Logista nao pode enviar dinheiro', 422);
        }

        if ($pagador->type === UserTypeEnum::MERCHANT) {
            Transfer::create([
                'value' => $valor,
                'payer_id' => $pagador->id,
                'payee_id' => $recebedor->id,
                'status' => TransferStatusEnum::DENIED,
            ]);

            throw new TransferNotAuthorized('Lojista nao pode enviar dinheiro', 422);
        }

        try {
            $transfer = DB::transaction(function () use ($pagador, $recebedor, $valor) {
                $ids = [$pagador->id, $recebedor->id];

                sort($ids);

                $carteiras = Wallet::whereIn('user_id', $ids)->orderBy('user_id')->lockForUpdate()->get()->keyBy('user_id');

                $carteiraPagador = $carteiras->get($pagador->id);
                $carteiraRecebedor = $carteiras->get($recebedor->id);

                if (! $carteiraPagador || ! $carteiraRecebedor) {
                    throw new TransferNotAuthorized('carteira nao encontrada do recebedor ou pagador', 422);
                }

                if (bccomp((string) $carteiraPagador->balance, $valor, 2) < 0) {
                    throw new TransferNotAuthorized('Saldo Insuficiente', 422);
                }

                $carteiraPagador->balance = bcsub((string) $carteiraPagador->balance, $valor, 2);
                $carteiraRecebedor->balance = bcadd((string) $carteiraRecebedor->balance, $valor, 2);

                if (! $this->authorizeTransfer()) {
                    throw new TransferNotAuthorized('Transferencia nao autorizada');
                }

                $carteiraPagador->save();
                $carteiraRecebedor->save();

                return Transfer::create([
                    'value' => $valor,
                    'payer_id' => $pagador->id,
                    'payee_id' => $recebedor->id,
                    'status' => TransferStatusEnum::COMPLETED,
                ]);
            }, 3);
        } catch (TransferNotAuthorized $e) {
            Transfer::create([
                'value' => $valor,
                'payer_id' => $pagador->id,
                'payee_id' => $recebedor->id,
                'status' => TransferStatusEnum::DENIED,
            ]);

            throw $e;
        }
        NotifyTransferJob::dispatch($transfer->id)->afterCommit();

        return $transfer;
    }

    private function authorizeTransfer(): bool
    {
        $resp = Http::get(config('transfer.auth'));

        if (! $resp->ok()) {
            return false;
        }

        return data_get($resp->json(), 'data.authorization') === true;
    }

    private function normalizeAmount(string $value): string
    {
        $v = str_replace(',', '.', trim($value));

        if (! is_numeric($v)) {
            throw new TransferNotAuthorized('Valor inválido.');
        }

        return number_format((float) $v, 2, '.', '');
    }
}
