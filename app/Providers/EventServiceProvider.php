<?php

namespace App\Providers;

use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Event;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event to listener mappings for the application.
     *
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [
        Registered::class => [
            SendEmailVerificationNotification::class,
        ],
        \App\Events\TaskCompleted::class => [
            \App\Listeners\SendTaskCompletedNotification::class,
        ],
        \App\Events\TaskInTesting::class => [
            \App\Listeners\SendTaskInTestingNotification::class,
        ],
        \App\Events\CommentAdded::class => [
            \App\Listeners\SendCommentNotification::class,
        ],
        \App\Events\TaskDelegated::class => [
            \App\Listeners\SendTaskDelegatedNotification::class,
        ],
        \App\Events\TaskRejected::class => [
            \App\Listeners\SendTaskRejectedNotification::class,
        ],
        \App\Events\TaskReturnedToWork::class => [
            \App\Listeners\SendTaskReturnedToWorkNotification::class,
        ],
    ];

    /**
     * Register any events for your application.
     */
    public function boot(): void
    {
        // Register TaskCreated event with delayed listener to avoid race condition
        Event::listen(\App\Events\TaskCreated::class, function ($event) {
            $listener = new \App\Listeners\SendTaskCreatedNotification(
                app(\App\Services\NotificationService::class),
                app(\App\Services\TaskNotificationTextService::class)
            );
            dispatch(function () use ($listener, $event) {
                $listener->handle($event);
            })->delay(now()->addMilliseconds(300));
        });
    }

    /**
     * Determine if events and listeners should be automatically discovered.
     */
    public function shouldDiscoverEvents(): bool
    {
        return false;
    }
}
