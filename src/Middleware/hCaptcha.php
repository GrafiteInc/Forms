<?php

namespace Grafite\Forms\Middleware;

use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Throwable;

class hCaptcha
{
    /**
     * hCaptcha verification endpoint.
     */
    protected const VERIFY_URL = 'https://api.hcaptcha.com/siteverify';

    /**
     * Handle an incoming request.
     *
     * Safe (read-only) requests pass through. Every other request must carry
     * an hCaptcha token that the hCaptcha API confirms; anything else fails closed.
     *
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        if ($request->isMethodSafe()) {
            return $next($request);
        }

        $token = $request->input('h-captcha-response');
        $secret = config('services.hcaptcha.secret');

        if (! is_string($token) || $token === '' || ! is_string($secret) || $secret === '') {
            return $this->reject();
        }

        try {
            $response = Http::asForm()
                ->timeout(5)
                ->connectTimeout(3)
                ->post(self::VERIFY_URL, array_filter([
                    'secret' => $secret,
                    'response' => $token,
                    'remoteip' => $request->ip(),
                    'sitekey' => config('services.hcaptcha.sitekey'),
                ]));

            if ($response->successful() && $response->json('success') === true) {
                return $next($request);
            }
        } catch (Throwable $exception) {
            // Network failures, timeouts and malformed responses fail closed.
        }

        return $this->reject();
    }

    /**
     * Determine if a failed verification attempt is transient and worth retrying.
     *
     * Definitive answers (4xx, or a 200 with success false) are never retried.
     */
    protected function shouldRetry(Throwable $exception): bool
    {
        if ($exception instanceof ConnectionException) {
            return true;
        }

        if ($exception instanceof RequestException) {
            return $exception->response->serverError()
                || $exception->response->status() === 429;
        }

        return false;
    }

    /**
     * Reject the request.
     *
     * @return RedirectResponse
     */
    protected function reject()
    {
        return redirect()->back()->withErrors(['hCaptcha could not be confirmed.']);
    }
}
