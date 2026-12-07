<?php

namespace Tests\Unit;

use Grafite\Forms\Middleware\hCaptcha;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class hCaptchaMiddlewareTest extends TestCase
{
    protected bool $nextCalled = false;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.hcaptcha.secret' => 'test-secret',
            'services.hcaptcha.sitekey' => 'test-sitekey',
        ]);

        $this->nextCalled = false;
    }

    protected function runMiddleware(string $method, array $parameters = [])
    {
        $request = Request::create('/submit', $method, $parameters, [], [], ['REMOTE_ADDR' => '203.0.113.7']);

        return (new hCaptcha)->handle($request, function () {
            $this->nextCalled = true;

            return response('ok');
        });
    }

    protected function assertRejected($response): void
    {
        $this->assertFalse($this->nextCalled, 'The next middleware should not be called.');
        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertSame(
            ['hCaptcha could not be confirmed.'],
            $response->getSession()->get('errors')->all()
        );
    }

    protected function assertPassed($response): void
    {
        $this->assertTrue($this->nextCalled, 'The next middleware should be called.');
        $this->assertSame('ok', $response->getContent());
    }

    public function test_safe_methods_pass_without_a_token(): void
    {
        Http::fake();

        foreach (['GET', 'HEAD', 'OPTIONS'] as $method) {
            $this->nextCalled = false;
            $this->assertPassed($this->runMiddleware($method));
        }

        Http::assertNothingSent();
    }

    public function test_missing_token_is_rejected(): void
    {
        Http::fake();

        $this->assertRejected($this->runMiddleware('POST', ['name' => 'bot']));

        Http::assertNothingSent();
    }

    public function test_empty_token_is_rejected(): void
    {
        Http::fake();

        $this->assertRejected($this->runMiddleware('POST', ['h-captcha-response' => '']));

        Http::assertNothingSent();
    }

    public function test_array_token_is_rejected(): void
    {
        Http::fake();

        $this->assertRejected($this->runMiddleware('POST', ['h-captcha-response' => ['forged']]));

        Http::assertNothingSent();
    }

    public function test_missing_secret_is_rejected(): void
    {
        config(['services.hcaptcha.secret' => null]);
        Http::fake();

        $this->assertRejected($this->runMiddleware('POST', ['h-captcha-response' => 'token']));

        Http::assertNothingSent();
    }

    public function test_unsuccessful_verification_with_http_200_is_rejected(): void
    {
        Http::fake([
            'api.hcaptcha.com/*' => Http::response([
                'success' => false,
                'error-codes' => ['invalid-input-response'],
            ], 200),
        ]);

        $this->assertRejected($this->runMiddleware('POST', ['h-captcha-response' => 'invalid']));
    }

    public function test_malformed_response_is_rejected(): void
    {
        Http::fake([
            'api.hcaptcha.com/*' => Http::response('<html>not json</html>', 200),
        ]);

        $this->assertRejected($this->runMiddleware('POST', ['h-captcha-response' => 'token']));
    }

    public function test_truthy_non_boolean_success_is_rejected(): void
    {
        Http::fake([
            'api.hcaptcha.com/*' => Http::response(['success' => 'true'], 200),
        ]);

        $this->assertRejected($this->runMiddleware('POST', ['h-captcha-response' => 'token']));
    }

    public function test_server_error_is_rejected(): void
    {
        Http::fake([
            'api.hcaptcha.com/*' => Http::response(['success' => true], 500),
        ]);

        $this->assertRejected($this->runMiddleware('POST', ['h-captcha-response' => 'token']));
    }

    public function test_connection_failure_is_rejected(): void
    {
        Http::fake(function () {
            throw new ConnectionException('Connection timed out');
        });

        $this->assertRejected($this->runMiddleware('POST', ['h-captcha-response' => 'token']));
    }

    public function test_valid_token_passes(): void
    {
        Http::fake([
            'api.hcaptcha.com/*' => Http::response(['success' => true], 200),
        ]);

        $this->assertPassed($this->runMiddleware('POST', ['h-captcha-response' => 'valid-token']));

        Http::assertSent(function (ClientRequest $request) {
            return $request->url() === 'https://api.hcaptcha.com/siteverify'
                && $request->method() === 'POST'
                && $request->isForm()
                && $request['secret'] === 'test-secret'
                && $request['response'] === 'valid-token'
                && $request['remoteip'] === '203.0.113.7'
                && $request['sitekey'] === 'test-sitekey';
        });
    }

    public function test_other_unsafe_methods_require_a_token(): void
    {
        Http::fake();

        foreach (['PUT', 'PATCH', 'DELETE'] as $method) {
            $this->nextCalled = false;
            $this->assertRejected($this->runMiddleware($method));
        }

        Http::assertNothingSent();
    }
}
