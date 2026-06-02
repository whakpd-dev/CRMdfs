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
        $path = ltrim($path, '/');

        if (! app()->runningInConsole() && request()) {
            $base = rtrim(request()->getSchemeAndHttpHost(), '/');
        } else {
            $base = rtrim((string) config('app.url', ''), '/');
        }

        $url = ($base !== '' ? $base.'/' : '/').$path;

        // Add version parameter for JS and CSS files to help with cache busting
        $extension = pathinfo($path, PATHINFO_EXTENSION);
        if (in_array($extension, ['js', 'css'])) {
            // Check if file exists in public directory
            $filePath = public_path(ltrim($path, '/'));
            if (file_exists($filePath)) {
                // Use file modification time as version parameter
                $timestamp = filemtime($filePath);
                $url .= '?v=' . $timestamp;
            }
        }

        return $url;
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
