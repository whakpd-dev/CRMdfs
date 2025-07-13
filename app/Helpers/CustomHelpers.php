<?php
if (!function_exists('customAsset')) {
    /**
     * Custom asset function to return the correct URL.
     *
     * @param  string  $path
     * @return string
     */
    function customAsset($path)
    {
        return env('APP_URL') . '/' . ltrim($path, '/');
    }
}

if (!function_exists('inotify')) {
    /**
     * Convenience wrapper to create internal notifications for users.
     *
     * @param iterable<int, \App\Models\User> $users
     * @param string $typeCode
     * @param array<string, mixed> $data
     */
    function inotify(iterable $users, string $typeCode, array $data = []): void
    {
        app(\App\Services\InternalNotificationService::class)
            ->notifyUsers($users, $typeCode, $data);
    }
}

