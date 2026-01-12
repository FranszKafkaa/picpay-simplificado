<?php

namespace App\Http\Controllers;

use App\Http\Requests\TransferRequest;
use App\Http\Resources\NotificationResource;
use App\Http\Resources\TransferResource;
use App\Models\Transfer;
use App\Services\TransferService;

class TransferController extends Controller
{
    public function __construct(public TransferService $service) {}

    public function create(TransferRequest $request): TransferResource
    {
        return new TransferResource($this->service->makeTransfer($request->validated()));
    }

    public function show(Transfer $transfer): TransferResource
    {
        return new TransferResource($transfer);
    }

    public function notification(Transfer $transfer): NotificationResource
    {
        return new NotificationResource($transfer->notification);
    }
}
