<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\HttpException;
use App\Core\Request;
use App\Services\BusinessSettings;
use App\Services\ChatService;
use App\Services\CustomerSession;

final class ChatController extends Controller
{
    public const SUGGESTIONS = [
        'What services do you offer?',
        'What are your prices?',
        'How can I contact support?',
        'How long does delivery take?',
        'How can I make a booking?',
    ];

    public function index(Request $request): void
    {
        $customer = CustomerSession::current();
        $chat = new ChatService();
        $conversation = $chat->ensureConversation((int) $customer['id']);
        $this->render('chat/index', [
            'title' => BusinessSettings::get('assistant_name'),
            'settings' => BusinessSettings::managed(),
            'suggestions' => self::SUGGESTIONS,
            'state' => $chat->state((int) $customer['id'], (int) $conversation['id']),
        ]);
    }

    public function send(Request $request): void
    {
        $this->respond($request, fn (ChatService $chat, int $customerId): array => $chat->send(
            $customerId,
            (int) $request->string('conversation_id'),
            $request->string('message')
        ));
    }

    public function regenerate(Request $request): void
    {
        $this->respond($request, fn (ChatService $chat, int $customerId): array => $chat->regenerate(
            $customerId,
            (int) $request->string('conversation_id')
        ));
    }

    public function feedback(Request $request): void
    {
        $this->respond($request, fn (ChatService $chat, int $customerId): array => $chat->feedback(
            $customerId,
            (int) $request->string('conversation_id'),
            (int) $request->string('message_id'),
            (int) $request->string('rating')
        ));
    }

    public function create(Request $request): void
    {
        $this->respond($request, function (ChatService $chat, int $customerId): array {
            $conversation = $chat->start($customerId);

            return $chat->state($customerId, (int) $conversation['id']);
        });
    }

    public function clear(Request $request): void
    {
        $this->respond($request, fn (ChatService $chat, int $customerId): array => $chat->clear(
            $customerId,
            (int) $request->string('conversation_id')
        ));
    }

    public function switchConversation(Request $request): void
    {
        $this->respond($request, fn (ChatService $chat, int $customerId): array => $chat->switchTo(
            $customerId,
            (int) $request->string('conversation_id')
        ));
    }

    private function respond(Request $request, callable $action): void
    {
        $customer = CustomerSession::current();
        try {
            $state = $action(new ChatService(), (int) $customer['id']);
        } catch (HttpException $exception) {
            if (!$request->wantsJson() && in_array($exception->status, [422, 429], true)) {
                set_flash('error', $exception->getMessage());
                back();
            }
            throw $exception;
        }

        if ($request->wantsJson()) {
            $this->json(['ok' => true] + $state);
        }

        $this->redirect('/');
    }
}
