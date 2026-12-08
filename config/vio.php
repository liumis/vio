<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Production bootstrap operators
    |--------------------------------------------------------------------------
    |
    | Used by ProductionUsersSeeder / vio:cloud-deploy. Must live in config so
    | values survive php artisan config:cache on Laravel Cloud.
    |
    */

    'bootstrap_password' => env('VIO_BOOTSTRAP_PASSWORD'),

    'bootstrap_reset_passwords' => (bool) env('VIO_BOOTSTRAP_RESET_PASSWORDS', false),

    /*
    |--------------------------------------------------------------------------
    | System settings defaults (ProductionEmailSettingsSeeder)
    |--------------------------------------------------------------------------
    */

    'inbox_mailbox' => env('VIO_INBOX_MAILBOX', 'administration@greenlease.lt'),

    'email_subject' => env('VIO_EMAIL_SUBJECT', 'Violation notification'),

    'mail_reply_to' => env('MAIL_REPLY_TO_ADDRESS', 'administration@greenlease.lt'),

    'smtp_encryption' => env('MAIL_ENCRYPTION', 'tls'),

    'debt_tracker_google_url' => env(
        'DEBT_TRACKER_GOOGLE_URL',
        'https://docs.google.com/spreadsheets/d/1oQr8h3ecQHguDv03sm34YQ649fjrWnr_7awVHFub7LU/edit#gid=1707280998'
    ),

    'debt_tracker_sharepoint_url' => env('DEBT_TRACKER_SHAREPOINT_URL'),

    'debt_tracker_sheet' => env('DEBT_TRACKER_SHEET', 'LT debt'),

    'debt_tracker_file_name' => env('DEBT_TRACKER_FILE_NAME', 'CHARGEBACKS-DEBTS.xlsx'),

    /*
    |--------------------------------------------------------------------------
    | Outbound HTTP / PHP timeouts (seconds)
    |--------------------------------------------------------------------------
    |
    | Used by Wheelsys, SharePoint, Graph mail/inbox, MarkSign, OCR, etc.
    | Raise via .env when slow networks or large ZIP/PDF transfers time out.
    |
    */

    'timeouts' => [
        // Token / SSO / quick Graph calls
        'short' => (int) env('VIO_HTTP_TIMEOUT_SHORT', 120),
        // Normal API (folder ensure, mailbox move, …)
        'default' => (int) env('VIO_HTTP_TIMEOUT', 300),
        // Inbox fetch, uploads/downloads, Wheelsys
        'long' => (int) env('VIO_HTTP_TIMEOUT_LONG', 600),
        // PHP / Livewire request ceiling (Read emails Fetch, Update status, …)
        'php' => (int) env('VIO_PHP_TIMEOUT', 600),
        // Cloudflare-facing Find-driver poll ticks (must stay under gateway ~100s)
        'edge' => (int) env('VIO_HTTP_TIMEOUT_EDGE', 45),
    ],

];
