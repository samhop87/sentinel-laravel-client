# Sentinel Laravel Client

Minimal Laravel package for posting exceptions and failed jobs into the Sentinel monitor.

## Configuration

```env
SENTINEL_ENDPOINT=https://sentinel.example.com
SENTINEL_PROJECT_KEY=sentinel_your_project_key
SENTINEL_ENVIRONMENT=production
SENTINEL_SERVICE_NAME=my-app
```

## Usage

```php
use Sentinel\LaravelClient\Facades\Sentinel;

Sentinel::report($exception, [
    'tags' => ['tenant' => 'acme'],
    'context' => ['order_id' => 1234],
]);
```
