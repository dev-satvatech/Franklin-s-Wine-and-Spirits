<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\Sms\SaveSmsTemplateRequest;
use App\Models\SmsTemplate;
use App\Services\Admin\SmsTemplateListing;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** The SMS templates card on the SMS notifications page, which admin-sms-templates.js fills in. Changing them needs sms.send. */
class SmsTemplateController extends Controller
{
    public function __construct(private readonly SmsTemplateListing $listing) {}

    public function index(Request $request): JsonResponse|RedirectResponse
    {
        return $request->wantsJson() ? response()->json(['list' => $this->list($request)]) : redirect()->to(route('admin.sms.index').'#templates');
    }

    public function store(SaveSmsTemplateRequest $request): JsonResponse
    {
        SmsTemplate::create($request->template());

        return $this->changed($request, 'Template saved', 201);
    }

    public function update(SaveSmsTemplateRequest $request, SmsTemplate $template): JsonResponse
    {
        $template->update($request->template());

        return $this->changed($request, 'Template saved');
    }

    public function destroy(Request $request, SmsTemplate $template): JsonResponse
    {
        $template->delete();

        return $this->changed($request, 'Template deleted');
    }

    /** The list with the card's own search, filters and page, and the new choices for the Send SMS card. */
    private function changed(Request $request, string $message, int $status = 200): JsonResponse
    {
        return response()->json([
            'message' => $message,
            'list' => $this->list($request),
            'choices' => view('backend.sms.partials.template-choices', ['templateChoices' => $this->listing->choices()])->render(),
        ], $status);
    }

    private function list(Request $request): string
    {
        return view('backend.sms.partials.templates', ['templates' => $this->listing->paginate($request->query())])->render();
    }
}
