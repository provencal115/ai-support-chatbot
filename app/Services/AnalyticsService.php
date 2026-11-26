<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Conversation;
use App\Models\Customer;
use App\Models\KnowledgeArticle;
use App\Models\Message;
use App\Models\SupportEnquiry;
use DateTimeImmutable;
use DateTimeZone;

final class AnalyticsService
{
    public function summary(): array
    {
        $questions = [];
        foreach (Message::topQuestions(6) as $row) {
            $question = trim((string) $row['question']);
            $label = mb_strlen($question) > 48 ? mb_substr($question, 0, 45) . '…' : $question;
            $questions[] = [
                'question' => $question,
                'label' => $label,
                'count' => (int) $row['total'],
            ];
        }

        $enquiries = SupportEnquiry::countAll();
        $resolved = SupportEnquiry::countStatus('resolved');
        $closed = SupportEnquiry::countStatus('closed');
        $customerMessages = Message::countBySender('customer');
        $unanswered = Message::countUnanswered();

        return [
            'counts' => [
                'conversations' => Conversation::countAll(),
                'open_conversations' => Conversation::countOpen(),
                'customers' => Customer::countAll(),
                'customer_messages' => $customerMessages,
                'unanswered' => $unanswered,
                'unanswered_rate' => $customerMessages > 0 ? (int) round(($unanswered / $customerMessages) * 100) : null,
                'enquiries' => $enquiries,
                'resolved' => $resolved,
                'resolution_rate' => $enquiries > 0 ? (int) round((($resolved + $closed) / $enquiries) * 100) : null,
                'articles' => KnowledgeArticle::countActive(),
                'cited_answers' => Message::countWithSources(),
            ],
            'cited_articles' => Message::topCitedArticles(6),
            'recent_customers' => Customer::recentWithConversations(5),
            'conversations_by_day' => $this->series(Conversation::countsByDay()),
            'unanswered_by_day' => $this->series(Message::unansweredByDay()),
            'top_questions' => $questions,
            'enquiry_statuses' => SupportEnquiry::countsByStatus(),
            'recent_unanswered' => Message::recentUnanswered(6),
            'recent_enquiries' => SupportEnquiry::recent(5),
        ];
    }

    private function series(array $rows): array
    {
        $map = [];
        foreach ($rows as $row) {
            $map[substr((string) $row['day'], 0, 10)] = (int) $row['total'];
        }

        $today = new DateTimeImmutable('today', new DateTimeZone('UTC'));
        $series = [];
        for ($i = 13; $i >= 0; $i--) {
            $day = $today->modify("-{$i} days");
            $key = $day->format('Y-m-d');
            $series[] = [
                'day' => $key,
                'label' => $day->format('j M'),
                'count' => $map[$key] ?? 0,
            ];
        }

        return $series;
    }
}
