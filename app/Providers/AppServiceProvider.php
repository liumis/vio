<?php

namespace App\Providers;

use App\Models\Authority;
use App\Models\EmailSetting;
use App\Models\Import;
use App\Models\User;
use App\Notifications\CustomResetPasswordNotification;
use App\Support\ActivityLogger;
use App\Support\HttpTimeouts;
use App\Support\WheelsysClient;
use Filament\Notifications\Auth\ResetPassword as FilamentResetPassword;
use Filament\Tables\Table;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Filament password-reset uses this class via app(); bind our Graph-capable version.
        $this->app->bind(FilamentResetPassword::class, CustomResetPasswordNotification::class);
        // One Wheelsys cookie/login per HTTP request (search + enrich + RNT).
        $this->app->singleton(WheelsysClient::class);
    }

    public function boot(): void
    {
        $phpTimeout = HttpTimeouts::php();
        @ini_set('max_execution_time', (string) $phpTimeout);
        @ini_set('default_socket_timeout', (string) HttpTimeouts::long());
        @set_time_limit($phpTimeout);

        Table::configureUsing(function (Table $table): void {
            $table
                ->paginationPageOptions([10, 25, 50, 100, 'all'])
                ->defaultPaginationPageOption(100);
        });

        EmailSetting::applyRuntimeMailConfig();

        $this->registerFriendlyCrudActivityLogs();

        Event::listen(Failed::class, function (Failed $event): void {
            ActivityLogger::log('Auth: failed login attempt', $event->user, request()->ip(), [
                'email' => (string) ($event->credentials['email'] ?? ''),
            ]);
        });

        Event::listen(PasswordReset::class, function (PasswordReset $event): void {
            ActivityLogger::log('Auth: password reset completed', $event->user);
        });
    }

    private function registerFriendlyCrudActivityLogs(): void
    {
        Authority::created(fn (Authority $authority) => $this->logModelAction('Inserted authority', $authority));
        Authority::updated(fn (Authority $authority) => $this->logModelAction('Updated authority', $authority));
        Authority::deleted(fn (Authority $authority) => $this->logModelAction('Deleted authority', $authority));

        User::created(fn (User $user) => $this->logModelAction('Inserted user', $user));
        User::updated(fn (User $user) => $this->logModelAction('Updated user', $user));
        User::deleted(fn (User $user) => $this->logModelAction('Deleted user', $user));

        Import::created(function (Import $import): void {
            $this->logModelAction(
                'Imported violations file',
                $import,
                ['rows' => $import->imported_rows, 'file' => $import->file_path]
            );
        });
    }

    private function logModelAction(string $prefix, Model $model, array $meta = []): void
    {
        if (! auth()->check()) {
            return;
        }

        $label = method_exists($model, 'getAttribute')
            ? ($model->getAttribute('name') ?? $model->getKey())
            : $model->getKey();

        ActivityLogger::log("{$prefix}: {$label}", meta: $meta);
    }
}
