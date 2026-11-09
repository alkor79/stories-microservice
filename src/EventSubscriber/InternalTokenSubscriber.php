<?php

namespace App\EventSubscriber;

use App\Controller\ManagementController;
use App\Service\AccessGuard;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Authenticates the backend calling this service. The admin token grants every
 * route; the API token grants everything except ManagementController.
 *
 * An unset token never matches, so a missing configuration denies all requests.
 * INTERNAL_AUTH_MODE=log lets requests through with a warning, for the rollout
 * window while the caller starts sending the header.
 */
final class InternalTokenSubscriber implements EventSubscriberInterface
{
    public const HEADER = 'X-Internal-Token';

    public function __construct(
        #[Autowire('%env(default::INTERNAL_API_TOKEN)%')] private ?string $apiToken,
        #[Autowire('%env(default::INTERNAL_ADMIN_TOKEN)%')] private ?string $adminToken,
        #[Autowire('%env(default::INTERNAL_AUTH_MODE)%')] private ?string $mode,
        private LoggerInterface $logger,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        // Runs after RouterListener (priority 32) so the matched controller is known.
        return [KernelEvents::REQUEST => ['onKernelRequest', 16]];
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        $role = $this->resolveRole((string) $request->headers->get(self::HEADER, ''));
        $controller = $request->attributes->get('_controller');
        $adminOnly = is_string($controller) && str_starts_with($controller, ManagementController::class.'::');

        if (AccessGuard::ROLE_ADMIN === $role || (AccessGuard::ROLE_USER === $role && !$adminOnly)) {
            $request->attributes->set(AccessGuard::ROLE_ATTRIBUTE, $role);

            return;
        }

        if ('log' === $this->mode) {
            $this->logger->warning('Request would be refused by internal token check', ['path' => $request->getPathInfo()]);
            $request->attributes->set(AccessGuard::ROLE_ATTRIBUTE, AccessGuard::ROLE_ADMIN);

            return;
        }

        $status = null === $role ? 401 : 403;
        $event->setResponse(new JsonResponse(['code' => $status, 'error' => 401 === $status ? 'Unauthorized' : 'Forbidden', 'data' => []], $status));
    }

    private function resolveRole(string $token): ?string
    {
        if ($this->matches($this->adminToken, $token)) {
            return AccessGuard::ROLE_ADMIN;
        }

        return $this->matches($this->apiToken, $token) ? AccessGuard::ROLE_USER : null;
    }

    private function matches(?string $expected, string $given): bool
    {
        return null !== $expected && '' !== $expected && hash_equals($expected, $given);
    }
}
