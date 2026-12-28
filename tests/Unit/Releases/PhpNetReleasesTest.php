<?php

declare(strict_types=1);

namespace Tests\Unit\Releases;

use GuzzleHttp\Client as Http;
use GuzzleHttp\Exception\ResponseTimeoutException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use GuzzleHttp\RequestOptions;
use PHPUnit\Framework\Assert;
use Psr\Http\Message\RequestInterface;
use ReflectionProperty;
use TypistTech\PhpMatrix\Exceptions\RuntimeException;
use TypistTech\PhpMatrix\Releases\PhpNetReleases;

covers(PhpNetReleases::class);

describe(PhpNetReleases::class, function (): void {
    it('sets finite timeouts on the default client', function (): void {
        $http = new ReflectionProperty(PhpNetReleases::class, 'http')->getValue(new PhpNetReleases());

        Assert::assertInstanceOf(Http::class, $http);
        expect($http->getConfig(RequestOptions::CONNECT_TIMEOUT))
            ->toBe(5.0)
            ->and($http->getConfig(RequestOptions::TIMEOUT))
            ->toBe(15.0);
    });

    describe('::all()', function (): void {
        it('fetches all versions using the injected client settings', function (
            ?float $connectTimeout,
            ?float $timeout,
        ): void {
            $mock = new MockHandler();
            foreach ($this::RELEASES_JSONS as $json) {
                $mock->append(static function (RequestInterface $request, array $options) use (
                    $json,
                    $connectTimeout,
                    $timeout,
                ): Response {
                    expect($options[RequestOptions::CONNECT_TIMEOUT] ?? null)
                        ->toBe($connectTimeout)
                        ->and($options[RequestOptions::TIMEOUT] ?? null)
                        ->toBe($timeout)
                        ->and($options[RequestOptions::STREAM] ?? null)
                        ->toBeTrue();

                    $body = file_get_contents($json);

                    return new Response(202, [], $body === false ? null : $body);
                });
            }

            $config = ['handler' => $mock, RequestOptions::STREAM => true];
            if ($connectTimeout !== null && $timeout !== null) {
                $config[RequestOptions::CONNECT_TIMEOUT] = $connectTimeout;
                $config[RequestOptions::TIMEOUT] = $timeout;
            }
            $releases = new PhpNetReleases(new Http($config));

            expect($releases->all())->toEqualCanonicalizing($this->allVersions());
        })->with([
            'unset timeouts' => [null, null],
            'finite timeouts' => [2.0, 3.0],
            'unlimited timeouts' => [0.0, 0.0],
        ]);

        it('wraps a response timeout', function (): void {
            $response = new Response();
            $timeout = new ResponseTimeoutException(
                'Response timed out.',
                new Request('GET', 'https://www.php.net/releases/index.php'),
                $response,
            );
            $releases = new PhpNetReleases(new Http(['handler' => new MockHandler([$timeout, $response, $response])]));

            expect($releases->all(...))->toThrow(function (RuntimeException $e) use ($timeout): void {
                expect($e->getMessage())
                    ->toBe('Failed to fetch PHP releases from php.net. Response timed out.')
                    ->and($e->getPrevious())
                    ->toBe($timeout);
            });
        });
    });
});
