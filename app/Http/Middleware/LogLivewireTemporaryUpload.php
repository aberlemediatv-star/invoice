<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Logs failed responses from Livewire's temporary upload endpoint (POST /livewire/upload-file).
 * Non-422 failures surface in the browser as a generic "The file failed to upload." message.
 */
class LogLivewireTemporaryUpload
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        $status = $response->getStatusCode();
        if ($status < 400) {
            return $response;
        }

        $context = [
            'status' => $status,
            'user_id' => $request->user()?->id,
        ];

        if ($status === 422) {
            $context['validation'] = $response->getContent();
        } elseif ($status === 401) {
            $context['hint'] = 'Signed URL invalid — ensure APP_URL matches the site URL (scheme/host), proxies set TRUSTED_PROXIES if needed.';
        } elseif ($status === 413) {
            $context['hint'] = 'Payload too large — raise PHP upload_max_filesize/post_max_size and web server body limits (e.g. nginx client_max_body_size).';
        } elseif ($status === 419) {
            $context['hint'] = 'Page expired — session/CSRF; refresh the page and try again.';
        }

        Log::warning('Livewire temporary file upload failed', $context);

        return $response;
    }
}
