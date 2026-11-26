<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Validator;
use App\Models\SupportEnquiry;
use App\Services\EnquiryNotifier;

final class EnquiryController extends Controller
{
    public function index(Request $request): void
    {
        require_ability('enquiries.manage');
        $status = $request->string('status');
        $search = $request->string('q');
        $pager = paginate(SupportEnquiry::countFiltered($status, $search), (int) $request->string('page', '1'));
        $this->render('admin/enquiries/index', [
            'title' => 'Support enquiries',
            'enquiries' => SupportEnquiry::list($status, $search, $pager['per_page'], $pager['offset']),
            'status' => $status,
            'search' => $search,
            'pager' => $pager,
            'statuses' => SupportEnquiry::STATUSES,
        ], 'layouts/admin');
    }

    public function show(Request $request): void
    {
        require_ability('enquiries.manage');
        $this->render('admin/enquiries/show', [
            'title' => 'Enquiry',
            'enquiry' => $this->enquiry($request),
            'statuses' => SupportEnquiry::STATUSES,
        ], 'layouts/admin');
    }

    public function update(Request $request): void
    {
        require_ability('enquiries.manage');
        $enquiry = $this->enquiry($request);
        $data = [
            'status' => $request->string('status'),
            'admin_notes' => $request->string('admin_notes'),
        ];
        $validator = Validator::make($data, [
            'status' => 'required|in:' . implode(',', SupportEnquiry::STATUSES),
            'admin_notes' => 'max:5000',
        ]);
        if ($validator->fails()) {
            $this->failValidation($request, $validator->errors());
        }

        SupportEnquiry::update((int) $enquiry['id'], $data['status'], $data['admin_notes']);
        log_activity('enquiry.update', 'Updated enquiry #' . $enquiry['id'] . ' to ' . $data['status'] . '.');
        set_flash('success', 'Enquiry updated. This save does not send another notification.');
        $this->redirect('/admin/enquiries/' . $enquiry['id']);
    }

    public function notify(Request $request): void
    {
        require_ability('enquiries.manage');
        $enquiry = $this->enquiry($request);
        $channel = $request->string('channel');
        if (!in_array($channel, ['email', 'whatsapp'], true)) {
            throw new HttpException('Unknown notification channel.', 404);
        }

        $result = EnquiryNotifier::retry((int) $enquiry['id'], $channel);
        log_activity(
            'enquiry.notify',
            ucfirst($channel) . ' notification for enquiry #' . $enquiry['id'] . ' is ' . $result['status'] . '.'
        );
        set_flash($result['ok'] ? 'success' : 'error', $result['message']);
        $this->redirect('/admin/enquiries/' . $enquiry['id']);
    }

    private function enquiry(Request $request): array
    {
        $enquiry = SupportEnquiry::find((int) $request->param('id'));
        if ($enquiry === null) {
            throw new HttpException('Enquiry not found.', 404);
        }

        return $enquiry;
    }
}
