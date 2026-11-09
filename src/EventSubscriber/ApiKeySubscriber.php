<?php

namespace App\EventSubscriber;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Requires the shared API key sent by the backend on every request.
 * An unset or empty API_KEY never matches, so a missing configuration denies all requests.
 */
final class ApiKeySubscriber implements EventSubscriberInterface
{
    public const HEADER = 'X-Api-Key';

    public function __construct(
        #[Autowire('%env(default::API_KEY)%')] private ?string $apiKey,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        // Runs before RouterListener (priority 32), so unknown paths are refused too.
        return [KernelEvents::REQUEST => ['onKernelRequest', 64]];
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $given = (string) $event->getRequest()->headers->get(self::HEADER, '');

        if (null === $this->apiKey || '' === $this->apiKey || !hash_equals($this->apiKey, $given)) {
            $event->setResponse(new JsonResponse(['code' => 401, 'error' => 'Unauthorized', 'data' => []], 401));
        }
    }
}
