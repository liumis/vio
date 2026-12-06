<?php

namespace App\Jobs;

use App\Models\FineProcessLog;
use App\Models\User;
use App\Support\ActivityLogger;
use App\Support\WheelsysImportVerifier;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Background / after-response Wheelsys import bookend check (Imported → Update status).
 */
class VerifyWheelsysImportsJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $timeout = 300;

    public int $tries = 2;

    /**
     * @param  list<int>  $logIds
     */
    public function __construct(
        public array $logIds,
        public ?int $userId = null,
        public ?string $scopeLabel = null,
        public ?string $scopeKey = null,
        public string $resultCacheKey = '',
        public string $source = 'violations',
    ) {
    }

    public function handle(): void
    {
        $ids = array_values(array_filter(array_map('intval', $this->logIds)));
        if ($ids === []) {
            $this->storeResult([
                'status' => 'empty',
                'title' => 'Nothing to update',
                'body' => 'No fines to check.',
                'tone' => 'warning',
            ]);

            return;
        }

        $logs = FineProcessLog::query()
            ->whereIn('id', $ids)
            ->orderBy('id')
            ->get();

        try {
            $result = app(WheelsysImportVerifier::class)->verifyMany($logs, $this->userId);
        } catch (Throwable $e) {
            $this->storeResult([
                'status' => 'error',
                'title' => 'Update Wheelsys status failed',
                'body' => $e->getMessage(),
                'tone' => 'danger',
            ]);

            return;
        }

        $user = $this->userId ? User::query()->find($this->userId) : null;
        ActivityLogger::log('Wheels: verify imports ('.$this->source.')', $user, null, [
            'verified' => $result['verified'],
            'missing' => $result['missing'],
            'skipped' => $result['skipped'],
            'batches' => $result['batches'] ?? 0,
            'checked' => $logs->count(),
            'scope' => $this->scopeKey,
            'strategy' => 'bookends',
            'source' => $this->source,
        ]);

        $batchBit = ($result['batches'] ?? 0) > 0
            ? ' · '.$result['batches'].' file(s) via first+last'
            : '';
        $scopeBit = $this->scopeLabel ? $this->scopeLabel.' · ' : '';
        $body = $scopeBit.'Checked '.$logs->count().' fine(s): '.$result['verified'].' in Wheels · '.$result['missing'].' missing · '.$result['skipped'].' skipped'.$batchBit;
        $tone = ($result['verified'] > 0 && $result['missing'] === 0) ? 'success' : 'warning';

        $this->storeResult([
            'status' => 'done',
            'title' => 'Wheelsys status updated',
            'body' => $body,
            'tone' => $tone,
        ]);
    }

    public function failed(?Throwable $e): void
    {
        $this->storeResult([
            'status' => 'error',
            'title' => 'Update Wheelsys status failed',
            'body' => $e?->getMessage() ?: 'Verify job failed',
            'tone' => 'danger',
        ]);
    }

    /**
     * @param  array{status: string, title: string, body: string, tone: string}  $payload
     */
    private function storeResult(array $payload): void
    {
        if ($this->resultCacheKey === '') {
            return;
        }

        Cache::put($this->resultCacheKey, $payload, now()->addMinutes(5));
    }
}
