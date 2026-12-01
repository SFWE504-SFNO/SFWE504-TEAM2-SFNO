<?php

/*
| Fixed-window rate limit: API_RATE_LIMIT requests per client IP per
| minute, counted separately per scope ('api', 'login', 'ingest'). Counters are kept in small files in the system temp folder,
| so no extra table or service is needed on XAMPP.
*/
class RateLimitMiddleware
{
    public static function check(?int $limit = null, string $scope = 'api'): void
    {
        $limit = $limit ?? API_RATE_LIMIT;
        $window = (int) floor(time() / 60);
        $key = hash('sha256', $scope . '|' . Request::ip());
        $file = sys_get_temp_dir() . '/sfno_rate_' . $key;

        $handle = @fopen($file, 'c+');

        if ($handle === false) {
            return; // never block requests because the counter can't be written
        }

        flock($handle, LOCK_EX);

        $raw = stream_get_contents($handle);
        [$savedWindow, $count] = array_map('intval', explode(':', $raw ?: '0:0') + [0, 0]);

        $count = $savedWindow === $window ? $count + 1 : 1;

        ftruncate($handle, 0);
        rewind($handle);
        fwrite($handle, $window . ':' . $count);
        flock($handle, LOCK_UN);
        fclose($handle);

        header('X-RateLimit-Limit: ' . $limit);
        header('X-RateLimit-Remaining: ' . max(0, $limit - $count));

        if ($count > $limit) {
            header('Retry-After: ' . (60 - time() % 60));
            Response::error('Too many requests. Try again in a minute.', 429);
        }
    }
}
