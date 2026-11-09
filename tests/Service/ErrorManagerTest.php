<?php

namespace App\Tests\Service;

use App\Service\ErrorManager;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Symfony\Component\Serializer\SerializerInterface;

final class ErrorManagerTest extends TestCase
{
    public function testGetErrorsContainsKnownDefaultError(): void
    {
        $manager = new ErrorManager();

        self::assertArrayHasKey(451, $manager->getErrors());
        self::assertSame('JSON Empty or badly formated', $manager->getErrors()[451]);
    }

    public function testAddErrorAppendsToErrors(): void
    {
        $manager = new ErrorManager();

        $manager->addError('custom error');

        self::assertContains('custom error', $manager->getErrors());
    }

    public function testClearErrorsEmptiesTheList(): void
    {
        $manager = new ErrorManager();

        $manager->clearErrors();

        self::assertSame([], $manager->getErrors());
    }

    public function testRestErrorReplacesPlaceholdersInMessage(): void
    {
        $manager = new ErrorManager();
        $manager->setContainer($this->containerWithoutSerializer());

        $response = $manager->restError(460, ['id' => 42]);

        $payload = json_decode($response->getContent(), true);
        self::assertSame(460, $payload['code']);
        self::assertSame('There no story with id: 42', $payload['error']);
        self::assertSame([], $payload['data']);
    }

    public function testRestErrorIncludesProvidedData(): void
    {
        $manager = new ErrorManager();
        $manager->setContainer($this->containerWithoutSerializer());

        $response = $manager->restError(450, [], ['foo' => 'bar']);

        $payload = json_decode($response->getContent(), true);
        self::assertSame(['foo' => 'bar'], $payload['data']);
    }

    public function testOkReturnsSerializedSuccessPayload(): void
    {
        $serializer = $this->createMock(SerializerInterface::class);
        $serializer->expects(self::once())
            ->method('serialize')
            ->with(
                ['code' => 200, 'Message' => 'Success', 'data' => ['id' => 1]],
                'json',
                self::anything()
            )
            ->willReturn('{"code":200,"Message":"Success","data":{"id":1}}');

        $container = $this->createMock(ContainerInterface::class);
        $container->method('has')->with('serializer')->willReturn(true);
        $container->method('get')->with('serializer')->willReturn($serializer);

        $manager = new ErrorManager();
        $manager->setContainer($container);

        $response = $manager->ok('Success', ['id' => 1]);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('{"code":200,"Message":"Success","data":{"id":1}}', $response->getContent());
    }

    private function containerWithoutSerializer(): ContainerInterface
    {
        $container = $this->createMock(ContainerInterface::class);
        $container->method('has')->willReturn(false);

        return $container;
    }
}
