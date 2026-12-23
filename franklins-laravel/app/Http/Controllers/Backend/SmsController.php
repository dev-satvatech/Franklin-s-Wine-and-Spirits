<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\Sms\SendSmsRequest;
use App\Http\Requests\Backend\Sms\UnsubscribeRequest;
use App\Models\SmsMessage;
use App\Models\SmsSubscriber;
use App\Services\Admin\SmsHistory;
use App\Services\Admin\SmsSubscriberFilters;
use App\Services\Admin\SmsSubscriberListing;
use App\Services\Sms\SmsException;
use App\Services\Sms\SmsGateway;
use App\Services\Sms\SmsSender;
use App\Services\Sms\SmsSubscriptions;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/** Text message subscribers, sending to them, and what was sent. For admins only. See docs/sms.md. */
class SmsController extends Controller
{
    public function __construct(
        private readonly SmsSubscriberListing $listing,
        private readonly SmsHistory $history,
        private readonly SmsSender $sender,
        private readonly SmsGateway $gateway,
    ) {}

    /** Search, filters and pages are all in the query string. The page's script asks the same address for JSON. */
    public function index(Request $request): View|JsonResponse
    {
        $filters = SmsSubscriberFilters::fromQuery($request->query());

        return $request->wantsJson()
            ? response()->json(['list' => $this->list($filters)])
            : view('backend.sms.index', [
                'filters' => $filters,
                'subscribers' => $this->listing->paginate($filters),
                'eligible' => SmsSubscriber::query()->eligible()->count(),
                'provider' => $this->gateway->provider(),
            ]);
    }

    /** The list's own query string comes along in the address, so the answer holds the same list. */
    public function unsubscribe(UnsubscribeRequest $request, SmsSubscriptions $subscriptions): JsonResponse
    {
        $count = $subscriptions->unsubscribe($request->validated('subscribers'));

        Log::info('SMS subscribers unsubscribed by staff', ['by_user_id' => $request->user()->getKey(), 'count' => $count]);

        return response()->json([
            'message' => $count.' '.Str::plural('number', $count).' unsubscribed',
            'list' => $this->list(SmsSubscriberFilters::fromQuery($request->query())),
            'eligible' => SmsSubscriber::query()->eligible()->count(),
        ]);
    }

    public function history(): View
    {
        return view('backend.sms.history', ['messages' => $this->history->messages()]);
    }

    public function show(SmsMessage $message): View
    {
        return view('backend.sms.show', [
            'message' => $message,
            'heading' => $this->history->heading($message),
            'recipients' => $this->history->recipients($message),
            'progress' => $this->sender->progress($message),
        ]);
    }

    /** Saves the message and its numbers. The page's script then calls send() until no number is waiting. */
    public function store(SendSmsRequest $request): JsonResponse
    {
        try {
            $message = $this->sender->create($request->user(), str_replace("\r\n", "\n", $request->validated('body')), $request->validated('subject'), $request->subscribers());
        } catch (SmsException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'url' => route('admin.sms.messages.show', $message),
            'send' => route('admin.sms.messages.send', $message),
            'progress' => $this->sender->progress($message),
        ], 201);
    }

    public function send(SmsMessage $message): JsonResponse
    {
        try {
            $this->sender->sendNext($message);
        } catch (SmsException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['progress' => $this->sender->progress($message)]);
    }

    private function list(SmsSubscriberFilters $filters): string
    {
        return view('backend.sms.partials.list', ['subscribers' => $this->listing->paginate($filters)])->render();
    }
}
