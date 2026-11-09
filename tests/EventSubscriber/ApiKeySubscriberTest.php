<?php

namespace App\Tests\EventSubscriber;

use App\EventSubscriber\ApiKeySubscriber;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;

final class ApiKeySubscriberTest extends TestCase
{
    private function handle(?string $configuredKey, ?string $sentKey, int $type = HttpKernelInterface::MAIN_REQUEST): RequestEvent
    {
        $request = Request::create('/create', 'POST');
        if (null !== $sentKey) {
            $request->headers->set(ApiKeySubscriber::HEADER, $sentKey);
        }

        $event = new RequestEvent($this->createMock(HttpKernelInterface::class), $request, $type);
        (new ApiKeySubscriber($configuredKey))->onKernelRequest($event);

        return $event;
    }

    public function testCorrectKeyIsAllowed(): void
    {
        self::assertFalse($this->handle('secret', 'secret')->hasResponse());
    }

    /** @dataProvider refusedCombinations */
    public function testRefusedWithUnauthorized(?string $configuredKey, ?string $sentKey): void
    {
        $event = $this->handle($configuredKey, $sentKey);

        self::assertTrue($event->hasResponse());
        self::assertSame(401, $event->getResponse()->getStatusCode());
    }

    /** @return iterable<string, array{?string, ?string}> */
    public static function refusedCombinations(): iterable
    {
        yield 'missing header' => ['secret', null];
        yield 'wrong key' => ['secret', 'other'];
        yield 'key not configured' => [null, 'secret'];
        yield 'empty key configured, no header' => ['', null];
        yield 'empty key configured, empty header' => ['', ''];
    }

    public function testSubRequestsAreNotChecked(): void
    {
        self::assertFalse($this->handle('secret', null, HttpKernelInterface::SUB_REQUEST)->hasResponse());
    }
}
