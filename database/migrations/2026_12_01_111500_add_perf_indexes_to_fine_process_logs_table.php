<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('fine_process_logs')) {
            return;
        }

        Schema::table('fine_process_logs', function (Blueprint $table): void {
            if ($this->canAddIndex('fpl_wheels_browse_idx')
                && Schema::hasColumn('fine_process_logs', 'wheels_export_status')
                && Schema::hasColumn('fine_process_logs', 'wheels_import_status')
                && Schema::hasColumn('fine_process_logs', 'wheels_imported_at')) {
                $table->index(
                    ['wheels_export_status', 'wheels_import_status', 'wheels_imported_at', 'id'],
                    'fpl_wheels_browse_idx'
                );
            }

            if ($this->canAddIndex('fpl_wheels_batch_idx')
                && Schema::hasColumn('fine_process_logs', 'wheels_export_batch')) {
                $table->index(['wheels_export_batch', 'id'], 'fpl_wheels_batch_idx');
            }

            if ($this->canAddIndex('fpl_rental_id_idx')
                && Schema::hasColumn('fine_process_logs', 'rental_id')) {
                $table->index('rental_id', 'fpl_rental_id_idx');
            }

            if ($this->canAddIndex('fpl_email_sent_at_idx')
                && Schema::hasColumn('fine_process_logs', 'email_sent_at')) {
                $table->index('email_sent_at', 'fpl_email_sent_at_idx');
            }

            if ($this->canAddIndex('fpl_authority_id_idx')
                && Schema::hasColumn('fine_process_logs', 'authority_id')) {
                $table->index('authority_id', 'fpl_authority_id_idx');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('fine_process_logs')) {
            return;
        }

        Schema::table('fine_process_logs', function (Blueprint $table): void {
            foreach ([
                'fpl_wheels_browse_idx',
                'fpl_wheels_batch_idx',
                'fpl_rental_id_idx',
                'fpl_email_sent_at_idx',
                'fpl_authority_id_idx',
            ] as $index) {
                if (! $this->canAddIndex($index)) {
                    $table->dropIndex($index);
                }
            }
        });
    }

    private function canAddIndex(string $name): bool
    {
        try {
            return ! Schema::hasIndex('fine_process_logs', $name);
        } catch (\Throwable) {
            return true;
        }
    }
};
