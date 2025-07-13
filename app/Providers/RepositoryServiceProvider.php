<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class RepositoryServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->app->bind(
            \App\Repositories\Comment\CommentRepository::class,
            \App\Repositories\Comment\EloquentCommentRepository::class
        );

        $this->app->bind(
            \App\Repositories\InternalNotification\InternalNotificationRepository::class,
            \App\Repositories\InternalNotification\EloquentInternalNotificationRepository::class
        );
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        //
    }
}
