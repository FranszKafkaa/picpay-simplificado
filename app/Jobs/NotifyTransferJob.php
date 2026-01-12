<?php

namespace App\Jobs;

use App\Enums\NotificationStatusEnum;
use App\Models\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Throwable;

class NotifyTransferJob implements ShouldQueue
{
    use InteractsWithQueue, Queueable, Queueable, SerializesModels;

    public int $tries = 5;

    public int $backoff = 10;

    /**
     * Create a new job instance.
     */
    public function __construct(private int $transferId)
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $notification = DB::transaction(function () {
            $n = Notification::where('transfer_id', $this->transferId)
                ->lockForUpdate()
                ->first();

            if (! $n) {
                $n = Notification::create([
                    'transfer_id' => $this->transferId,
                    'status' => NotificationStatusEnum::PENDING,
                    'attempts' => 0,
                ]);
            }

            if ($n->status === 'SENT') {
                return $n;
            }

            $n->attempts = $n->attempts + 1;

            $n->last_error = null;
            $n->save();

            return $n;
        });

        if ($notification->status === 'SENT') {
            return;
        }

        try {
            $resp = Http::post(config('transfer.notify'));

            if ($resp->status() !== 204) {
                throw new \RuntimeException('Servico de notificacao fora do ar '.$resp->status());
            }

            Notification::where('transfer_id', $this->transferId)->update([
                'status' => NotificationStatusEnum::SENT,
                'last_error' => null,
                'notified_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (Throwable $e) {
            Notification::where('transfer_id', $this->transferId)->update([
                'status' => NotificationStatusEnum::PENDING,
                'last_error' => $e->getMessage(),
                'updated_at' => now(),
            ]);

            throw $e;
        }
    }

    public function failed(Throwable $e): void
    {
        Notification::where('transfer_id', $this->transferId)->update([
            'status' => NotificationStatusEnum::FAILED,
            'last_error' => $e->getMessage(),
            'updated_at' => now(),
        ]);
    }
}
