<?php

declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

use App\Core\Database;
use App\Core\HttpException;
use App\Core\Session;
use App\Models\Admin;
use App\Models\Customer;
use App\Services\AiProviderInterface;
use App\Services\AnalyticsService;
use App\Services\ChatService;
use App\Services\KnowledgeRetrievalService;
use App\Services\OpenAIService;
use App\Services\RateLimiter;

Session::start();

$failures = 0;

function check(bool $ok, string $label): void
{
    global $failures;
    echo ($ok ? 'OK   ' : 'FAIL ') . $label . PHP_EOL;
    if (!$ok) {
        $failures++;
    }
}

$tables = Database::select("SELECT tablename FROM pg_tables WHERE schemaname = 'public'");
check(count($tables) >= 10, 'database tables exist');

$admin = Admin::findByEmail('admin@example.com');
check(
    is_array($admin) && password_verify('DemoAdmin!2026', (string) $admin['password_hash']),
    'demo admin password verifies'
);

$retrieval = new KnowledgeRetrievalService();
$prices = $retrieval->search('What are your prices?');
$priceText = implode("\n", array_map(static fn (array $article): string => (string) $article['content'], $prices));
check($prices !== [] && str_contains($priceText, '£120'), 'pricing article is retrieved');

$supplier = json_encode($retrieval->search('wholesale supplier code DEMO-INTERNAL-77')) ?: '';
check(!str_contains($supplier, 'DEMO-INTERNAL-77'), 'inactive knowledge is excluded');

$booking = $retrieval->search('How can I make a booking?');
check($booking !== [] && str_contains(mb_strtolower((string) $booking[0]['title']), 'booking'), 'booking article is retrieved');

$sample = [
    'output' => [[
        'type' => 'message',
        'content' => [[
            'type' => 'output_text',
            'text' => '{"answer":"ok"}',
        ]],
    ]],
];
check(OpenAIService::extractOutputText($sample) === '{"answer":"ok"}', 'Responses API output is parsed');

$customer = Customer::create(bin2hex(random_bytes(32)));
$other = Customer::create(bin2hex(random_bytes(32)));
$customerId = (int) $customer['id'];
$otherId = (int) $other['id'];

$devChat = new ChatService(new class implements AiProviderInterface {
    public function isConfigured(): bool
    {
        return false;
    }

    public function complete(array $input, string $instructions): array
    {
        throw new RuntimeException('OpenAI should not be called in development test mode.');
    }
});

$conversation = $devChat->start($customerId);
$conversationId = (int) $conversation['id'];
$state = $devChat->send($customerId, $conversationId, 'What are your prices?');
$devReply = null;
foreach ($state['messages'] as $message) {
    if ($message['sender'] === 'assistant' && $message['response_mode'] === 'development' && str_contains($message['content'], '£120')) {
        $devReply = $message;
    }
}
check(
    is_array($devReply) && str_contains((string) $devReply['content'], 'development test'),
    'development mode answers from the knowledge base'
);

$unknown = $devChat->send($customerId, $conversationId, 'What is the wholesale supplier code?');
$unknownReply = $unknown['messages'][array_key_last($unknown['messages'])];
check(
    $unknownReply['is_unanswered'] === true && !str_contains((string) $unknownReply['content'], 'DEMO-INTERNAL-77'),
    'unknown questions are not guessed'
);

$guardChat = new ChatService(new class implements AiProviderInterface {
    public function isConfigured(): bool
    {
        return true;
    }

    public function complete(array $input, string $instructions): array
    {
        return [
            'ok' => true,
            'content' => json_encode([
                'answer' => 'The secret fee is £9999.',
                'supported' => true,
                'suggest_human' => false,
            ]),
            'error_code' => null,
            'public_message' => null,
        ];
    }
});
$guarded = $guardChat->send($customerId, $conversationId, 'What are your prices?');
$guardReply = $guarded['messages'][array_key_last($guarded['messages'])];
check(
    !str_contains((string) $guardReply['content'], '9999') && $guardReply['is_unanswered'] === true,
    'invented prices are rejected'
);

$liveChat = new ChatService(new class implements AiProviderInterface {
    public function isConfigured(): bool
    {
        return true;
    }

    public function complete(array $input, string $instructions): array
    {
        if (!str_contains($instructions, '£120')) {
            return [
                'ok' => false,
                'content' => '',
                'error_code' => 'missing',
                'public_message' => 'Knowledge was not included.',
            ];
        }

        return [
            'ok' => true,
            'content' => json_encode([
                'answer' => 'A styling consultation is £120.',
                'supported' => true,
                'suggest_human' => false,
            ]),
            'error_code' => null,
            'public_message' => null,
        ];
    }
});
$kept = $liveChat->send($customerId, $conversationId, 'What are your prices?');
$keptReply = $kept['messages'][array_key_last($kept['messages'])];
check(
    str_contains((string) $keptReply['content'], '£120') && $keptReply['is_unanswered'] === false,
    'a supported answer is kept'
);

$blocked = false;
try {
    $devChat->send($otherId, $conversationId, 'Can I read this?');
} catch (HttpException $exception) {
    $blocked = $exception->status === 404;
}
check($blocked, 'a customer cannot open another customer conversation');

Session::put('admin_id', (int) $admin['id']);
reset_current_admin();
check(can('settings.manage'), 'admin role can manage settings');

$agentId = Admin::create('Temporary Agent', 'agent-test@example.com', password_hash('AgentPass1234', PASSWORD_DEFAULT), 'agent');
Session::put('admin_id', $agentId);
reset_current_admin();
check(can('enquiries.manage') && !can('settings.manage') && !can('knowledge.manage'), 'agent role is limited');

$stats = (new AnalyticsService())->summary();
check($stats['counts']['articles'] >= 12 && $stats['counts']['enquiries'] >= 4, 'dashboard counts come from the database');

$limiter = new RateLimiter();
$limiter->clear('chat:' . $customerId);
$limiter->clear('chat:' . $otherId);
Database::execute('DELETE FROM customers WHERE id IN (?, ?)', [$customerId, $otherId]);
Database::execute('DELETE FROM admins WHERE id = ?', [$agentId]);
Database::execute('DELETE FROM activity_logs WHERE admin_id = ?', [$agentId]);
reset_current_admin();

echo $failures === 0 ? "ALL PASSED\n" : "FAILURES {$failures}\n";
exit($failures === 0 ? 0 : 1);
