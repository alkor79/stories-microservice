<?php
namespace App\EventSubscriber;

use App\Event\EntityLogEvent;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class EntityLogSubscriber implements EventSubscriberInterface
{
    public function __construct(private LoggerInterface $logger) {}
    
    public static function getSubscribedEvents(): array
    {
        return [
            EntityLogEvent::class => 'onEntityLog',
        ];
    }
    
    public function onEntityLog(EntityLogEvent $event): void
    {
        $this->logger->info($event->message, [
            'entity_id' => $event->entity->getId(),
            ...$event->context
        ]);
    }
}