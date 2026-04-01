<?php

namespace Sentinel\LaravelClient;

use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Throwable;

class SentinelServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/sentinel-client.php', 'sentinel-client');

        $this->app->singleton(SentinelClient::class, fn ($app) => new SentinelClient($app));
        $this->app->alias(SentinelClient::class, 'sentinel-client');
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../config/sentinel-client.php' => config_path('sentinel-client.php'),
        ], 'sentinel-client-config');

        $this->registerExceptionCapture();
        $this->registerFailedJobCapture();

        $this->app->terminating(fn () => $this->app->make(SentinelClient::class)->flush());
    }

    protected function registerExceptionCapture(): void
    {
        if (! config('sentinel-client.capture_exceptions', true)) {
            return;
        }

        $handler = $this->app->make(ExceptionHandler::class);

        if (! method_exists($handler, 'reportable')) {
            return;
        }

        $handler->reportable(function (Throwable $exception) {
            $this->app->make(SentinelClient::class)->captureException($exception);
        });
    }

    protected function registerFailedJobCapture(): void
    {
        if (! config('sentinel-client.capture_failed_jobs', true)) {
            return;
        }

        Event::listen(JobFailed::class, function (JobFailed $event): void {
            $this->app->make(SentinelClient::class)->captureException($event->exception, [
                'queue' => [
                    'connection' => $event->connectionName,
                    'name' => $event->job->resolveName(),
                    'queue' => $event->job->getQueue(),
                ],
                'tags' => [
                    'source' => 'queue',
                ],
            ]);

            $this->app->make(SentinelClient::class)->flush();
        });
    }
}
