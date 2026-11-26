<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Validator;
use App\Models\Conversation;
use App\Models\Customer;
use App\Models\SupportEnquiry;
use App\Services\BusinessSettings;
use App\Services\CustomerSession;
use App\Services\EnquiryNotifier;
use Throwable;

final class EnquiryController extends Controller
{
    public function create(Request $request): void
    {
        $customer = CustomerSession::current();
        $conversationId = (int) $request->string('conversation_id');
        if ($conversationId > 0 && !Conversation::belongsTo($conversationId, (int) $customer['id'])) {
            $conversationId = 0;
        }

        $prefill = mb_substr($request->string('question'), 0, 300);
        $this->render('support/create', [
            'title' => 'Contact support',
            'settings' => BusinessSettings::managed(),
            'conversationId' => $conversationId,
            'prefill' => $prefill,
            'customer' => $customer,
        ]);
    }

    public function store(Request $request): void
    {
        $customer = CustomerSession::current();
        $data = [
            'name' => $request->string('name'),
            'email' => $request->string('email'),
            'phone' => $request->string('phone'),
            'enquiry' => $request->string('enquiry'),
        ];
        $validator = Validator::make($data, [
            'name' => 'required|min:2|max:120',
            'email' => 'required|email|max:190',
            'phone' => 'required|phone|max:40',
            'enquiry' => 'required|min:10|max:5000',
        ]);
        if ($validator->fails()) {
            $this->failValidation($request, $validator->errors());
        }

        $conversationId = (int) $request->string('conversation_id');
        if ($conversationId < 1 || !Conversation::belongsTo($conversationId, (int) $customer['id'])) {
            $conversationId = null;
        }

        $enquiryId = SupportEnquiry::create(
            (int) $customer['id'],
            $conversationId,
            $data['name'],
            $data['email'],
            $data['phone'],
            $data['enquiry']
        );
        Customer::updateContact((int) $customer['id'], $data['name'], $data['email'], $data['phone']);

        $message = 'Your enquiry has been saved for the support team.';
        try {
            $message = EnquiryNotifier::customerMessage(EnquiryNotifier::dispatch($enquiryId));
        } catch (Throwable $exception) {
            app_log('error', 'Enquiry notification stopped after the enquiry was saved.', [
                'enquiry_id' => (string) $enquiryId,
                'error' => $exception->getMessage(),
            ]);
        }

        set_flash('success', $message);
        $this->redirect('/support');
    }
}
