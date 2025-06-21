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
        \App\Events\TaskCreated::class => [
            \App\Listeners\SendTaskCreatedNotification::class,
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
    ];

    /**
     * Register any events for your application.
     */
    public function boot(): void
    {
        //
    }

    /**
     * Determine if events and listeners should be automatically discovered.
     */
    public function shouldDiscoverEvents(): bool
    {
        return false;
    }
}
