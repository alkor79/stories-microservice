<?php
namespace  App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use App\Message\AsyncMessage;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;

class MessageController extends AbstractController
{
     
     #[Route('/api/send-async', methods: ['POST'])]
    public function sendAsync(Request $request, MessageBusInterface $bus): JsonResponse
    {
        $content = json_decode($request->getContent(), true);
        
        $bus->dispatch(new AsyncMessage($content['message'] ?? 'No message'));
        
        return $this->json(['status' => 'Async message sent']);
    }

}