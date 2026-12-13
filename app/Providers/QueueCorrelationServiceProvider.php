<?php

namespace App\Providers;

use App\Http\Middleware\AttachCorrelationId;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\ServiceProvider;

class QueueCorrelationServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Queue::createPayloadUsing(function (?string $connection, ?string $queue, array $payload): array {
            $correlationId = Context::get(AttachCorrelationId::CONTEXT_KEY);

            if (! is_string($correlationId) || $correlationId === '') {
                return [];
            }

            return [AttachCorrelationId::CONTEXT_KEY => $correlationId];
        });

        Event::listen(JobProcessing::class, function (JobProcessing $event): void {
            $correlationId = $event->job->payload()[AttachCorrelationId::CONTEXT_KEY] ?? null;

            if (! is_string($correlationId) || $correlationId === '') {
                return;
            }

            Context::add(AttachCorrelationId::CONTEXT_KEY, $correlationId);
        });
    }
}
