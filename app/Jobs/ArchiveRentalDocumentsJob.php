<?php

namespace App\Jobs;

use App\Models\FineProcessLog;
use App\Support\WheelsysRentalDocumentArchiver;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

/**
 * Background Wheelsys → SharePoint RNT/contract archive for one fine.
 */
class ArchiveRentalDocumentsJob implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $timeout = 300;

    public int $tries = 2;

    /** Prevent duplicate auto-fetches while one is queued/running. */
    public int $uniqueFor = 180;

    public function __construct(
        public int $logId,
        public bool $force = false,
    ) {
    }

    public function uniqueId(): string
    {
        return 'rnt-archive-'.$this->logId.($this->force ? '-force' : '');
    }

    public function handle(): void
    {
        $log = FineProcessLog::query()->find($this->logId);
        if (! $log || ! filled($log->rental_id)) {
            return;
        }

        app(WheelsysRentalDocumentArchiver::class)->archiveForLog($log, force: $this->force);
    }

    public function failed(?Throwable $e): void
    {
        $log = FineProcessLog::query()->find($this->logId);
        if (! $log) {
            return;
        }

        try {
            $workflow = is_array($log->workflow) ? $log->workflow : [];
            $workflow['rnt_fetch_error'] = $e?->getMessage() ?: 'RNT archive job failed';
            $workflow['rnt_fetch_failed_at'] = now()->toIso8601String();
            $log->forceFill(['workflow' => $workflow])->save();
        } catch (Throwable) {
        }
    }
}
