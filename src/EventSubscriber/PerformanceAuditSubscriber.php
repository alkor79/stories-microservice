<?php

namespace App\EventSubscriber;

use App\Attribute\Audited;
use App\Service\QueryService;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ControllerArgumentsEvent;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\Event\TerminateEvent;
use Symfony\Component\HttpKernel\KernelEvents;


final class PerformanceAuditSubscriber implements EventSubscriberInterface
{
    private const ATTR = '_perf_audit';

    public function __construct(private LoggerInterface $logger, private QueryService $queries) {}

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::REQUEST              => ['onRequest', 256],
            KernelEvents::CONTROLLER           => ['onController', -256],
            KernelEvents::CONTROLLER_ARGUMENTS => ['onControllerArguments', -256],
            KernelEvents::RESPONSE             => ['onResponse', -256],
            KernelEvents::TERMINATE            => ['onTerminate', -256],
            KernelEvents::EXCEPTION            => ['onException',0], 
        ];
    }

    public function onRequest(RequestEvent $event): void {
        if(!$event->isMainRequest()){
            return;
        }
        $event->getRequest()->attributes->set(self::ATTR,['start' => hrtime(true)/1e6]);
        $this->queries->reset();
    }

    public function onController(ControllerEvent $event): void {
        if(!$event->isMainRequest()){
            return;
        }
        
        $request = $event->getRequest();        
        
        if ([] === $event->getAttributes(Audited::class)) {
            $request->attributes->remove(self::ATTR);
            return;
        }
        $this->mark($event->getRequest(),'controller_resolved',['route' => $event->getRequest()->attributes->get('_route')]);
    }

    public function onControllerArguments(ControllerArgumentsEvent $event): void {
        if(!$event->isMainRequest()){
            return;
        }
        $this->mark($event->getRequest(),'arguments_resolved');
    }

    public function onException(ExceptionEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $this->mark($event->getRequest(), 'exception', [
            'exception_class' => $event->getThrowable()::class,
        ]);
}


    public function onResponse(ResponseEvent $event): void {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();


        $this->mark($request, 'response_ready',[
                        "queries"      => $this->queries->count(),
                        "dbMs"         => $this->queries->totalMs(),
                        "slow_queries" => $this->queries->slowest() 
                        ]);

        $report = $this->report($request);
        if (null === $report) {
            return;
        }

        $event->getResponse()->headers->set('Server-Timing', sprintf(
            'routing;dur=%.2f, resolve;dur=%.2f, controller;dur=%.2f, error;dur=%.2f , total;dur=%.2f ',
            $report['routing_ms'],
            $report['resolve_ms'],
            $report['controller_ms'],
            $report['error_ms'],
            $report['total_ms'],
        ));
    }

    public function onTerminate(TerminateEvent $event): void {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        $report = $this->report($request);
        
        if (null === $report) {
            return;
        }

        $context = $report + [
            'method' => $request->getMethod(),
            'path'   => $request->getPathInfo(),
            'status' => $event->getResponse()->getStatusCode(),
            'peak_memory_mb' => round(memory_get_peak_usage(true) / 1048576, 2),
        ];

        $level = $report['total_ms'] >= 500 ? 'warning' : 'info';
        $this->logger->log($level, 'perf audit', $context);

    }

    private function mark(Request $request, string $phase, array $extra = []): void
    {
        $data = $request->attributes->get(self::ATTR);
        if (!is_array($data)) {
            return;
        }

        $data[$phase] = hrtime(true) / 1e6;
        $request->attributes->set(self::ATTR, $extra + $data);
    }

    private function ms(float $from, float $to): float
    {
        return round($to - $from, 2);
    }

    private function report(Request $request): ?array
    {
        $d = $request->attributes->get(self::ATTR);
        if (!is_array($d)) {
            return null;
        }

        $end      = $d['response_ready'] ?? hrtime(true) / 1e6;
        $failedAt = $d['exception'] ?? $end;                      // unde se oprește munca "normală"
        $resolved = $d['controller_resolved'] ?? $failedAt;
        $args     = $d['arguments_resolved'] ?? $resolved;
        
        return [
            'route'         => $d['route'] ?? null,
            'routing_ms'    => $this->ms($d['start'], $resolved),
            'resolve_ms'    => $this->ms($resolved, $args),
            'controller_ms' => $this->ms($args, $failedAt),
            'error_ms'      => $this->ms($failedAt, $end),
            'exception'     => $d['exception_class'] ?? null,
            'total_ms'      => $this->ms($d['start'], $end),
            'queries'       => $this->queries->count(),
            'query_ms'      => $this->queries->totalMs(),
            'slow_queries'  => $this->queries->slowest()
        ];
    }
}