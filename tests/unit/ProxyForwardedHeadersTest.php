<?php

namespace bitbytebit\matomoproxy\tests;

use bitbytebit\matomoproxy\services\Proxy;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use yii\web\HeaderCollection;

#[CoversClass(Proxy::class)]
final class ProxyForwardedHeadersTest extends TestCase
{
    private const SAFARI_IOS = 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.1 Mobile/15E148 Safari/604.1';

    private Proxy $proxy;

    protected function setUp(): void
    {
        $this->proxy = new Proxy();
    }

    /** @param array<string, string> $values */
    private function headers(array $values): HeaderCollection
    {
        $headers = new HeaderCollection();
        foreach ($values as $name => $value) {
            $headers->set($name, $value);
        }

        return $headers;
    }

    public function testForwardsTheVisitorsUserAgent(): void
    {
        // Without it, Matomo records the proxy's HTTP client (Guzzle) as the browser (#2).
        $result = $this->proxy->forwardedRequestHeaders($this->headers(['User-Agent' => self::SAFARI_IOS]), []);

        self::assertSame(self::SAFARI_IOS, $result['User-Agent']);
    }

    public function testStripsControlCharactersFromTheUserAgent(): void
    {
        $result = $this->proxy->forwardedRequestHeaders($this->headers(['User-Agent' => "Firefox\r\nX-Injected: 1\t"]), []);

        self::assertSame('FirefoxX-Injected: 1', $result['User-Agent']);
    }

    public function testOmitsTheUserAgentWhenTheVisitorSentNone(): void
    {
        $result = $this->proxy->forwardedRequestHeaders($this->headers([]), []);

        self::assertArrayNotHasKey('User-Agent', $result);
    }

    public function testKeepsTheOtherForwardedHeaders(): void
    {
        $result = $this->proxy->forwardedRequestHeaders(
            $this->headers(['Accept-Language' => 'en-GB', 'DNT' => '1', 'Cookie' => '_pk_id.1=abc; session=secret']),
            ['_pk_id*'],
            'X-Forwarded-For',
            '203.0.113.7',
        );

        self::assertSame('en-GB', $result['Accept-Language']);
        self::assertSame('1', $result['DNT']);
        self::assertSame('_pk_id.1=abc', $result['Cookie']);
        self::assertSame('203.0.113.7', $result['X-Forwarded-For']);
    }
}
