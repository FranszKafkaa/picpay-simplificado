<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransferResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'value' => $this->value,
            'pagador' => $this->payer->name ?? null,
            'recebedor' => $this->payee->name ?? null,
            'status' => $this->status->label(),
        ];
    }
}
