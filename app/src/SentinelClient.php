<?php

namespace Sentinel\LaravelClient;

use Illuminate\Contracts\Container\Container;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use Throwable;

class SentinelClient
{
    protected array $pending = [];
    protected array $reportedObjectIds = [];

    public function __construct(protected Container $app)
    {
    }

    public function report(Throwable $exception, array $context = []): void
    {
        $this->captureException($exception, $context);
    }

    public function captureException(Throwable $exception, array $context = []): void
    {
        $objectId = spl_object_id($exception);

        if (isset($this->reportedObjectIds[$objectId])) {
            return;
        }

        $this->reportedObjectIds[$objectId] = true;
        $this->pending[] = $this->exceptionPayload($exception, $context);
    }

    public function captureMessage(string $message, array $context = []): void
    {
        $this->pending[] = $this->messagePayload($message, $context);
    }

    public function flush(?int $timeoutMs = null): void
    {
        if (! $this->enabled() || empty($this->pending)) {
            return;
        }

        if (! $this->config('endpoint') || ! $this->config('project_key')) {
            $this->pending = [];

            return;
        }

        $url = rtrim((string) $this->config('endpoint'), '/').'/ingest/events';
        $payloads = $this->pending;
        $this->pending = [];

        foreach ($payloads as $payload) {
            try {
                Http::timeout(($timeoutMs ?? (int) $this->config('timeout_ms', 2000)) / 1000)
                    ->withHeaders([
                        'X-Project-Key' => (string) $this->config('project_key'),
                        'Accept' => 'application/json',
                    ])
                    ->post($url, $payload);
            } catch (Throwable) {
                // Swallow transport errors so the monitored app does not fail because Sentinel is unavailable.
            }
        }
    }

    public function enabled(): bool
    {
        return (bool) $this->config('enabled', true);
    }

    protected function exceptionPayload(Throwable $exception, array $context): array
    {
        return [
            'timestamp' => now()->toIso8601String(),
            'environment' => (string) $this->config('environment', 'production'),
            'level' => 'error',
            'message' => $exception->getMessage() ?: class_basename($exception),
            'exception' => [
                'class' => $exception::class,
                'message' => $exception->getMessage(),
                'stack' => collect($exception->getTrace())
                    ->map(fn (array $frame) => [
                        'file' => $frame['file'] ?? null,
                        'line' => $frame['line'] ?? null,
                        'function' => $frame['function'] ?? null,
                        'class' => $frame['class'] ?? null,
                    ])
                    ->all(),
            ],
            'request' => $this->requestContext($context),
            'tags' => Arr::get($context, 'tags', []),
            'context' => $this->applicationContext($context),
        ];
    }

    protected function messagePayload(string $message, array $context): array
    {
        return [
            'timestamp' => now()->toIso8601String(),
            'environment' => (string) $this->config('environment', 'production'),
            'level' => 'error',
            'message' => $message,
            'exception' => [
                'class' => 'Message',
                'message' => $message,
                'stack' => [],
            ],
            'request' => $this->requestContext($context),
            'tags' => Arr::get($context, 'tags', []),
            'context' => $this->applicationContext($context),
        ];
    }

    protected function requestContext(array $context): array
    {
        $provided = Arr::get($context, 'request');

        if (is_array($provided)) {
            return $provided;
        }

        if (! $this->app->bound('request')) {
            return [];
        }

        /** @var Request $request */
        $request = $this->app->make('request');

        return [
            'method' => $request->method(),
            'url' => $request->fullUrl(),
            'route' => $request->route()?->getName() ?? $request->path(),
            'ip' => $request->ip(),
            'user_id' => $request->user()?->getAuthIdentifier(),
        ];
    }

    protected function config(string $key, mixed $default = null): mixed
    {
        return $this->app['config']->get("sentinel-client.{$key}", $default);
    }

    protected function applicationContext(array $context): array
    {
        return array_merge(
            ['service' => $this->config('service_name')],
            is_array(Arr::get($context, 'context')) ? Arr::get($context, 'context') : [],
            Arr::except($context, ['tags', 'request', 'context']),
        );
    }
}
