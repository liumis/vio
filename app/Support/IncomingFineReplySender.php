<?php

namespace App\Support;

use App\Models\FineProcessLog;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

final class IncomingFineReplySender
{
    /**
     * @param  array<string, mixed>  $draft
     */
    public function send(array $draft, ?FineProcessLog $log = null): FineProcessLog
    {
        $to = trim((string) ($draft['to'] ?? ''));
        $from = trim((string) ($draft['from_email'] ?? ''));
        $subject = trim((string) ($draft['subject'] ?? ''));
        $bodyText = (string) ($draft['body_text'] ?? '');

        if ($from === '' || $subject === '') {
            throw new RuntimeException('From and Subject are required to send.');
        }

        $builder = app(IncomingFineReplyBuilder::class);
        if ($to === '' || $builder->isNoReplyEmail($to)) {
            throw new RuntimeException(
                'Cannot send: recipient is empty or a no-reply address. '
                .'ANR/ROIK replies go via IRD ePaslaugos (Transporto priemonės naudotojo teikimas), not email.'
            );
        }

        $html = $builder->renderNeutralHtml($subject, $bodyText);
        $replyTo = trim((string) ($draft['reply_to'] ?? ''));

        $includeKeys = null;
        if (array_key_exists('attach_include_keys', $draft)) {
            $includeKeys = [];
            foreach ((array) $draft['attach_include_keys'] as $key) {
                $key = trim((string) $key);
                if ($key !== '') {
                    $includeKeys[$key] = true;
                }
            }
        }

        $attachments = [];
        $infoPdf = app(AuthorityInfoPdfGenerator::class)->generateIfRequired($draft, $log);
        if ($infoPdf !== null) {
            $attachments[] = [
                'path' => $infoPdf['relative_path'],
                'name' => $infoPdf['file_name'],
                'content_type' => 'application/pdf',
            ];
        }

        foreach ($this->originalNoticeAttachments($log) as $notice) {
            if ($includeKeys !== null && ! isset($includeKeys[$this->attachmentSelectionKey('notice', $notice['name'])])) {
                continue;
            }
            $attachments[] = $notice;
        }

        $rntAttached = [];
        $requiresContract = $log !== null && $this->draftRequiresContract($draft, $log);
        $userSelectedContracts = false;
        if ($includeKeys !== null) {
            foreach (array_keys($includeKeys) as $key) {
                if (str_starts_with((string) $key, 'contract:')) {
                    $userSelectedContracts = true;
                    break;
                }
            }
        }

        // Preview shows SharePoint RNT for any rental; send must attach them when checked —
        // not only when the authority requires a contract (Julianus).
        if ($log !== null && ($requiresContract || $userSelectedContracts)) {
            $rntFiles = $requiresContract
                ? $this->rentalContractAttachments($log)
                : $this->sharePointContractAttachments($log);
            foreach ($rntFiles as $rnt) {
                if ($includeKeys !== null && ! isset($includeKeys[$this->attachmentSelectionKey('contract', $rnt['name'])])) {
                    continue;
                }
                $attachments[] = $rnt;
                $rntAttached[] = $rnt['name'];
            }
            if ($requiresContract && $includeKeys !== null && $rntFiles !== [] && $rntAttached === []) {
                throw new RuntimeException(
                    'Contract (RNT) is required for this authority — keep at least one contract PDF selected.'
                );
            }
            if ($requiresContract && $rntAttached === []) {
                throw new RuntimeException(
                    'Contract (RNT) is required for this authority, but no contract PDF could be attached.'
                );
            }
        }

        app(MicrosoftGraphMailer::class)->sendHtml(
            fromEmail: $from,
            toEmail: $to,
            subject: $subject,
            htmlBody: $html,
            replyTo: $replyTo !== '' ? $replyTo : null,
            attachments: $attachments,
        );

        if ($log === null) {
            $log = new FineProcessLog([
                'graph_message_id' => 'manual-send-'.uniqid('', true),
                'subject' => $subject,
                'authority_name' => $draft['authority_name'] ?? null,
                'authority_id' => $draft['authority_id'] ?? null,
            ]);
        }

        $workflow = is_array($log->workflow) ? $log->workflow : [];
        if ($infoPdf !== null) {
            $workflow['info_pdf'] = [
                'file_name' => $infoPdf['file_name'],
                'path' => $infoPdf['relative_path'],
                'document_number' => $infoPdf['document_number'],
                'template' => $infoPdf['template'] ?? null,
                'sharepoint_url' => $infoPdf['sharepoint_url'] ?? null,
            ];
        }
        if ($rntAttached !== []) {
            $workflow['rnt_attached_on_send'] = [
                'files' => $rntAttached,
                'agr_no' => $log->agr_no,
                'rental_id' => $log->rental_id,
                'at' => now()->toIso8601String(),
            ];
        }

        $log->fill([
            'email_to' => $to,
            'email_sent_at' => now(),
            'status' => 'sent',
            'workflow' => $workflow,
            'processed_at' => $log->processed_at ?? now(),
            'processed_by' => $log->processed_by ?? auth()->id(),
        ])->save();

        // Authority reply sent → move original notice to "VIO Processed".
        try {
            app(IncomingFineMailboxFolders::class)->moveToProcessed($log->fresh());
        } catch (\Throwable) {
            // Non-fatal — mail already sent.
        }

        return $log;
    }

    /**
     * Attach the received fine notice PDF(s) from local archive (instruction: gautą pranešimo dokumentą).
     * Falls back to SharePoint primary fine document when local PDF folder is empty.
     *
     * @return list<array{path:string,name:string,content_type:string}>
     */
    private function originalNoticeAttachments(?FineProcessLog $log): array
    {
        if ($log === null) {
            return [];
        }

        $disk = Storage::disk('local');
        $out = [];

        $dir = trim(str_replace('\\', '/', (string) ($log->local_attachment_dir ?? '')), '/');
        if ($dir !== '' && $disk->exists($dir)) {
            foreach ($disk->files($dir) as $relative) {
                $base = strtolower(basename($relative));
                if (! str_ends_with($base, '.pdf')) {
                    continue;
                }
                if (str_contains($base, 'combined') || str_ends_with($base, '.extract.txt')) {
                    continue;
                }
                if (str_starts_with($base, 'rnt-')) {
                    continue;
                }

                $out[] = [
                    'path' => $relative,
                    'name' => basename($relative),
                    'content_type' => 'application/pdf',
                ];
            }
        }

        if ($out !== []) {
            return $out;
        }

        $workflow = is_array($log->workflow) ? $log->workflow : [];
        $storedDoc = is_array($workflow['sharepoint_document'] ?? null) ? $workflow['sharepoint_document'] : [];
        $fileName = trim((string) ($storedDoc['file'] ?? ''));
        $folder = trim((string) ($storedDoc['folder'] ?? ''));
        if ($fileName === '') {
            $url = $log->documentSharePointUrl();
            if ($url === null || $url === '') {
                return [];
            }
            $fileName = basename(urldecode((string) (parse_url($url, PHP_URL_PATH) ?: '')));
            if ($folder === '') {
                $folder = app(IncomingFineDocumentArchiver::class)->documentFolderPathForLog($log);
            }
        }
        if ($fileName === '' || str_contains($fileName, '/') || str_starts_with(strtolower($fileName), 'rnt-')) {
            return [];
        }

        try {
            $binary = app(MicrosoftGraphSharePoint::class)->download(
                $fileName,
                $folder !== '' ? $folder : null,
            );
            if ($binary === '' || ! str_starts_with($binary, '%PDF')) {
                return [];
            }
            $safeName = preg_replace('/[\/\\\\:*?"<>|]+/', '-', $fileName) ?: 'fine-notice.pdf';
            $relative = 'private/notice-send/'.$log->id.'-'.uniqid('', true).'/'.$safeName;
            $disk->put($relative, $binary);
            if (! $disk->exists($relative) || $disk->size($relative) < 1) {
                return [];
            }

            return [[
                'path' => $relative,
                'name' => $safeName,
                'content_type' => 'application/pdf',
            ]];
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @param  array<string, mixed>  $draft
     */
    private function draftRequiresContract(array $draft, FineProcessLog $log): bool
    {
        if (! empty($draft['requires_contract'])) {
            return true;
        }

        $authority = $log->relationLoaded('authority')
            ? $log->authority
            : ($log->authority_id ? \App\Models\Authority::query()->find($log->authority_id) : null);

        return $authority?->requiresContract() === true;
    }

    /**
     * Optional attach path: download already-archived RNT PDFs from SharePoint (matches modal preview).
     *
     * @return list<array{path:string,name:string,content_type:string}>
     */
    private function sharePointContractAttachments(FineProcessLog $log): array
    {
        $previewRows = $this->mergeSharePointContractUrls($log, []);
        if ($previewRows === []) {
            // Fall back to a live Wheelsys pull when SharePoint has nothing yet.
            if (! filled($log->rental_id)) {
                return [];
            }

            try {
                return $this->rentalContractAttachments($log);
            } catch (\Throwable) {
                return [];
            }
        }

        $workflow = is_array($log->workflow) ? $log->workflow : [];
        $stored = is_array($workflow['sharepoint_rnt_documents'] ?? null)
            ? $workflow['sharepoint_rnt_documents']
            : [];
        $folder = trim((string) ($stored['folder'] ?? ''));
        if ($folder === '') {
            $folder = app(IncomingFineDocumentArchiver::class)->documentFolderPathForLog($log);
        }

        $disk = Storage::disk('local');
        $dir = 'private/rnt-send/'.$log->id.'-'.uniqid('', true);
        $disk->makeDirectory($dir);

        $out = [];
        $seen = [];
        foreach ($previewRows as $row) {
            $name = basename(str_replace('\\', '/', (string) ($row['name'] ?? 'rnt.pdf')));
            $name = preg_replace('/[\/\\\\:*?"<>|]+/', '-', $name) ?: 'rnt.pdf';
            $lower = strtolower($name);
            if ($name === '' || isset($seen[$lower]) || ! str_ends_with($lower, '.pdf')) {
                continue;
            }
            if (FineProcessLog::sharePointFileLooksLikeFineNotice($name, $log->reference)) {
                continue;
            }
            $seen[$lower] = true;

            try {
                $binary = app(MicrosoftGraphSharePoint::class)->download($name, $folder !== '' ? $folder : null);
                if ($binary === '' || ! str_starts_with($binary, '%PDF')) {
                    continue;
                }
                $relative = $dir.'/'.$name;
                $disk->put($relative, $binary);
                if (! $disk->exists($relative) || $disk->size($relative) < 1) {
                    continue;
                }
                $out[] = [
                    'path' => $relative,
                    'name' => $name,
                    'content_type' => 'application/pdf',
                ];
            } catch (\Throwable) {
                // Skip missing/failed SharePoint files; others still attach.
            }
        }

        return $out;
    }

    /**
     * Julianus: attach rental contract PDFs from Wheelsys (and archive to SharePoint).
     *
     * @return list<array{path:string,name:string,content_type:string}>
     */
    private function rentalContractAttachments(FineProcessLog $log): array
    {
        if (! filled($log->rental_id)) {
            throw new RuntimeException(
                'Julianus requires the rental contract (RNT). Pick a Wheelsys rental before sending.'
            );
        }

        // One Wheelsys download — attach to mail; SharePoint archive is best-effort (same bytes).
        $files = app(WheelsysClient::class)->downloadRentalAttachmentFiles((int) $log->rental_id);
        if ($files === []) {
            throw new RuntimeException(
                'Julianus requires the rental contract (RNT), but Wheelsys rental has no attached documents.'
            );
        }

        try {
            app(WheelsysRentalDocumentArchiver::class)->archiveDownloadedFiles($log, $files);
        } catch (\Throwable) {
            // Mail attach still proceeds.
        }

        $disk = Storage::disk('local');
        $dir = 'private/rnt-send/'.$log->id.'-'.uniqid('', true);
        $disk->makeDirectory($dir);

        $agrNo = trim((string) ($log->agr_no ?? ''));
        $reference = trim((string) ($log->reference ?? ''));
        $refForNotice = $reference !== '' ? $reference : (string) ($log->reference ?? '');

        $candidates = [];
        foreach ($files as $file) {
            $rawName = basename(str_replace('\\', '/', (string) ($file['name'] ?? 'rnt.pdf')));
            $rawName = preg_replace('/[\/\\\\:*?"<>|]+/', '-', $rawName) ?: 'rnt.pdf';
            $lower = strtolower($rawName);
            // Contracts only — skip photos / screenshots from the rental Dropzone.
            if (! str_ends_with($lower, '.pdf')) {
                continue;
            }
            // Skip fine notice / email-print copies that land in Wheelsys rental attachments.
            if (FineProcessLog::sharePointFileLooksLikeFineNotice($rawName, $refForNotice)) {
                continue;
            }

            $candidates[] = [
                'rawName' => $rawName,
                'contents' => (string) ($file['contents'] ?? ''),
                'signed' => FineProcessLog::sharePointFileLooksLikeSignedContract($rawName),
            ];
        }

        // Prefer signed-* contracts when present; otherwise attach whatever valid PDFs we have.
        $hasSigned = false;
        foreach ($candidates as $candidate) {
            if (! empty($candidate['signed'])) {
                $hasSigned = true;
                break;
            }
        }
        if ($hasSigned) {
            $candidates = array_values(array_filter(
                $candidates,
                static fn (array $row): bool => ! empty($row['signed'])
            ));
        }

        $out = [];
        foreach ($candidates as $candidate) {
            $rawName = (string) $candidate['rawName'];
            if ($agrNo !== '' && ! str_contains($rawName, $agrNo)) {
                $ext = pathinfo($rawName, PATHINFO_EXTENSION);
                $stem = pathinfo($rawName, PATHINFO_FILENAME);
                $rawName = $stem.'-'.$agrNo.($ext !== '' ? '.'.$ext : '');
            }
            if (! str_starts_with(strtolower($rawName), 'rnt-')) {
                $rawName = 'rnt-'.$rawName;
            }

            $relative = $dir.'/'.$rawName;
            $disk->put($relative, (string) ($candidate['contents'] ?? ''));
            if (! $disk->exists($relative) || $disk->size($relative) < 1) {
                continue;
            }

            $out[] = [
                'path' => $relative,
                'name' => $rawName,
                'content_type' => 'application/pdf',
            ];
        }

        if ($out === []) {
            throw new RuntimeException(
                'Could not prepare rental contract PDF attachments for Julianus reply '
                .'(Wheelsys rental had no usable contract PDF).'
            );
        }

        return $out;
    }

    /**
     * Stable checkbox key for notice / contract file selection before send.
     */
    public function attachmentSelectionKey(string $kind, string $name): string
    {
        return $kind.':'.strtolower(basename(str_replace('\\', '/', $name)));
    }

    /**
     * Dry-run: resolve notice + RNT attachments that would be sent (no email).
     *
     * @param  array<string, mixed>  $draft
     * @return array{
     *     notice: list<array{key:string,name:string,bytes:int,url:?string}>,
     *     contracts: list<array{key:string,name:string,bytes:int,url:?string}>,
     *     requires_contract: bool
     * }
     */
    public function previewAttachments(array $draft, FineProcessLog $log): array
    {
        // Soft preview only — no Wheelsys/SharePoint binary downloads (those run on Fetch / Send).
        $noticeUrl = $log->documentSharePointUrl();
        $notice = $this->previewNoticeRows($log, $noticeUrl);

        $requires = $this->draftRequiresContract($draft, $log);
        $contracts = filled($log->rental_id) || $requires
            ? $this->mergeSharePointContractUrls($log, [])
            : [];

        foreach ($contracts as &$row) {
            if (! isset($row['key']) || $row['key'] === '') {
                $row['key'] = $this->attachmentSelectionKey('contract', (string) ($row['name'] ?? 'contract.pdf'));
            }
        }
        unset($row);

        return [
            'notice' => $notice,
            'contracts' => $contracts,
            'requires_contract' => $requires,
        ];
    }

    /**
     * Local notice PDFs + SharePoint URL metadata (no Graph download).
     *
     * @return list<array{key:string,name:string,bytes:int,url:?string}>
     */
    private function previewNoticeRows(FineProcessLog $log, ?string $noticeUrl): array
    {
        $notice = [];
        $disk = Storage::disk('local');
        $dir = trim(str_replace('\\', '/', (string) ($log->local_attachment_dir ?? '')), '/');
        if ($dir !== '' && $disk->exists($dir)) {
            foreach ($disk->files($dir) as $relative) {
                $base = strtolower(basename($relative));
                if (! str_ends_with($base, '.pdf')) {
                    continue;
                }
                if (str_contains($base, 'combined') || str_starts_with($base, 'rnt-')) {
                    continue;
                }
                $name = basename($relative);
                $notice[] = [
                    'key' => $this->attachmentSelectionKey('notice', $name),
                    'name' => $name,
                    'bytes' => (int) $disk->size($relative),
                    'url' => $noticeUrl,
                ];
            }
        }

        if ($notice === [] && filled($noticeUrl)) {
            $name = basename(urldecode((string) (parse_url($noticeUrl, PHP_URL_PATH) ?: 'notice.pdf')));
            $notice[] = [
                'key' => $this->attachmentSelectionKey('notice', $name),
                'name' => $name,
                'bytes' => 0,
                'url' => $noticeUrl,
            ];
        }

        return $notice;
    }

    /**
     * @param  list<array{name:string,bytes:int,url:?string}>  $contracts
     * @return list<array{name:string,bytes:int,url:?string}>
     */
    private function mergeSharePointContractUrls(FineProcessLog $log, array $contracts): array
    {
        $workflow = is_array($log->workflow) ? $log->workflow : [];
        $stored = is_array($workflow['sharepoint_rnt_documents'] ?? null)
            ? $workflow['sharepoint_rnt_documents']
            : [];
        $storedNames = is_array($stored['files'] ?? null) ? $stored['files'] : [];
        $storedUrls = is_array($stored['urls'] ?? null) ? $stored['urls'] : [];

        /** @var array<string, string> $urlByName */
        $urlByName = [];
        $count = max(count($storedNames), count($storedUrls));
        for ($i = 0; $i < $count; $i++) {
            $name = isset($storedNames[$i]) && is_string($storedNames[$i]) ? trim($storedNames[$i]) : '';
            $url = isset($storedUrls[$i]) && is_string($storedUrls[$i]) ? trim($storedUrls[$i]) : '';
            if ($name === '' && $url !== '') {
                $name = basename(urldecode((string) (parse_url($url, PHP_URL_PATH) ?: '')));
            }
            if ($name === '' || $url === '') {
                continue;
            }
            if (! str_ends_with(strtolower($name), '.pdf')) {
                continue;
            }
            if (FineProcessLog::sharePointFileLooksLikeFineNotice($name, $log->reference)
                || FineProcessLog::sharePointFileLooksLikeFineNotice($url, $log->reference)) {
                continue;
            }
            $urlByName[strtolower($name)] = $url;
            $urlByName[strtolower(basename($name))] = $url;
        }

        // Also index by primary PDF URL list (signed first).
        foreach ($log->rntContractPdfSharePointUrls() as $url) {
            $base = strtolower(basename(urldecode((string) (parse_url($url, PHP_URL_PATH) ?: ''))));
            if ($base !== '') {
                $urlByName[$base] = $url;
            }
        }

        if ($contracts === []) {
            foreach ($urlByName as $name => $url) {
                if (FineProcessLog::sharePointFileLooksLikeFineNotice($url, $log->reference)) {
                    continue;
                }
                // urlByName has duplicates (full + basename) — keep unique URLs.
                $contracts[] = [
                    'name' => basename(urldecode((string) (parse_url($url, PHP_URL_PATH) ?: $name))),
                    'bytes' => 0,
                    'url' => $url,
                ];
            }
            // Dedupe by URL.
            $seen = [];
            $unique = [];
            foreach ($contracts as $row) {
                $key = (string) ($row['url'] ?? $row['name']);
                if (isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;
                $unique[] = $row;
            }

            return $unique;
        }

        foreach ($contracts as &$row) {
            if (filled($row['url'] ?? null)) {
                continue;
            }
            $name = strtolower((string) ($row['name'] ?? ''));
            $row['url'] = $urlByName[$name]
                ?? $urlByName[basename($name)]
                ?? null;
        }
        unset($row);

        return $contracts;
    }
}
