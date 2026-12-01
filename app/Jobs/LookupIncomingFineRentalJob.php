<?php

namespace App\Jobs;

use App\Support\IncomingFineLookup;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

/**
 * Background rental/driver lookup for one inbox message (Read emails → Find driver).
 */
class LookupIncomingFineRentalJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $timeout = 300;

    public int $tries = 2;

    /**
     * @param  array<string, mixed>  $message
     */
    public function __construct(
        public array $message,
        public ?int $userId = null,
    ) {
    }

    public function handle(): void
    {
        app(IncomingFineLookup::class)->lookup($this->message, $this->userId);
    }

    public function failed(?Throwable $e): void
    {
        $messageId = trim((string) ($this->message['id'] ?? ''));
        if ($messageId === '') {
            return;
        }

        try {
            $log = \App\Models\FineProcessLog::query()->firstOrNew(['graph_message_id' => $messageId]);
            $log->fill([
                'status' => 'lookup_missing',
                'error' => $e?->getMessage() ?: 'Lookup job failed',
                'from_email' => $this->message['from_email'] ?? $log->from_email,
                'subject' => $this->message['subject'] ?? $log->subject,
                'workflow' => array_merge(is_array($log->workflow) ? $log->workflow : [], [
                    'lookup_missing' => ['error'],
                    'steps' => [['key' => 'lookup', 'ok' => false, 'detail' => $e?->getMessage() ?: 'Lookup job failed']],
                ]),
            ])->save();
        } catch (Throwable) {
        }
    }
}
