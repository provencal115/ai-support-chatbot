<?php
$payload = [
    'conversationLabels' => array_column($analytics['conversations_by_day'], 'label'),
    'conversations' => array_column($analytics['conversations_by_day'], 'count'),
    'unanswered' => array_column($analytics['unanswered_by_day'], 'count'),
    'questions' => $analytics['top_questions'],
    'statuses' => $analytics['enquiry_statuses'],
];
?>
<div id="analytics-data" hidden><?= e(json_encode($payload, JSON_UNESCAPED_UNICODE)) ?></div>
