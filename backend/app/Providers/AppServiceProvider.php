<?php

namespace App\Providers;

use App\Models\Ticket;
use App\Policies\TicketPolicy;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\Events\TokenAuthenticated;
use Laravel\Sanctum\PersonalAccessToken;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Ticket::class, TicketPolicy::class);

        // Capture Sanctum token activity timestamp before Guard refreshes last_used_at
        Event::listen(TokenAuthenticated::class, function (TokenAuthenticated $event): void {
            $token = $event->token;
            if ($token instanceof PersonalAccessToken) {
                request()->attributes->set(
                    'sanctum_token_last_activity',
                    $token->last_used_at ?? $token->created_at
                );
            }
        });

        // Route password reset links directly to the Vue 3 SPA instead of the backend host
        ResetPassword::createUrlUsing(function (object $notifiable, string $token): string {
            $frontendUrl = rtrim((string) config('app.frontend_url', 'http://localhost:5173'), '/');
            $email = $notifiable->getEmailForPasswordReset();

            $resetUrl = sprintf(
                '%s/reset-password?token=%s&email=%s',
                $frontendUrl,
                urlencode($token),
                urlencode($email)
            );

            // In local development with log mailer, write a clean 1-line link without HTML clutter.
            if (app()->environment('local') && config('mail.default') === 'log') {
                $logDir = storage_path('logs');
                File::ensureDirectoryExists($logDir);
                $line = sprintf("[%s] %s => %s%s", now()->format('Y-m-d H:i:s'), $email, $resetUrl, PHP_EOL);
                File::append($logDir.DIRECTORY_SEPARATOR.'password_resets.log', $line);
            }

            return $resetUrl;
        });

        // Limit password reset endpoints to 5 attempts per minute to prevent abuse
        RateLimiter::for('password-reset', function (Request $request): array {
            $email = strtolower((string) $request->input('email', ''));

            return [
                Limit::perMinute(5)->by($request->ip()),
                Limit::perMinute(5)->by($request->ip().'|'.$email),
            ];
        });
    }
}
