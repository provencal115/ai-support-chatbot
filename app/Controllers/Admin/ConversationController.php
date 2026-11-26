<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\HttpException;
use App\Core\Request;
use App\Models\Conversation;
use App\Models\Message;

final class ConversationController extends Controller
{
    public function index(Request $request): void
    {
        require_ability('conversations.view');
        $search = $request->string('q');
        $pager = paginate(Conversation::adminCount($search), (int) $request->string('page', '1'));
        $this->render('admin/conversations/index', [
            'title' => 'Conversations',
            'conversations' => Conversation::adminList($search, $pager['per_page'], $pager['offset']),
            'search' => $search,
            'pager' => $pager,
        ], 'layouts/admin');
    }

    public function show(Request $request): void
    {
        require_ability('conversations.view');
        $conversation = Conversation::adminFind((int) $request->param('id'));
        if ($conversation === null) {
            throw new HttpException('Conversation not found.', 404);
        }

        $this->render('admin/conversations/show', [
            'title' => 'Conversation',
            'conversation' => $conversation,
            'messages' => Message::presentMany(Message::forConversation((int) $conversation['id'])),
        ], 'layouts/admin');
    }
}
