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
use App\Services\Admin\SmsTemplateListing;
use App\Services\Sms\ReadsSmsBalance;
use App\Services\Sms\SmsException;
use App\Services\Sms\SmsGateway;
use App\Services\Sms\SmsSender;
use App\Services\Sms\SmsSubscriptions;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/** Text message subscribers, sending to them, and what was sent (sms.view, and sms.send to change or send something). See docs/sms.md. */
class SmsController extends Controller
{
    public function __construct(
        private readonly SmsSubscriberListing $listing,
        private readonly SmsHistory $history,
        private readonly SmsSender $sender,
        private readonly SmsGateway $gateway,
    ) {}

    /** Search, filters and pages are all in the query string. The page's script asks the same address for JSON. */
    public function index(Request $request, SmsTemplateListing $templates): View|JsonResponse
    {
        $filters = SmsSubscriberFilters::fromQuery($request->query());

        return $request->wantsJson()
            ? response()->json(['list' => $this->list($filters)])
            : view('backend.sms.index', [
                'filters' => $filters,
                'subscribers' => $this->listing->paginate($filters),
                'eligible' => SmsSubscriber::query()->eligible()->count(),
                'provider' => $this->gateway->provider(),
                // The first page: the templates card has its own search and pages, in SmsTemplateController.
                'templates' => $templates->paginate([]),
                'templateChoices' => $templates->choices(),
            ]);
    }

    /** What is left on the provider's account, asked by admin-sms-balance.js. */
    public function balance(): JsonResponse
    {
        try {
            $provider = $this->gateway->providerOrFail();
            abort_unless($provider instanceof ReadsSmsBalance, 404);

            $balance = $provider->balance();

            return response()->json(['balance' => $balance->text(), 'low' => $balance->isLow()]);
        } catch (SmsException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function unsubscribe(UnsubscribeRequest $request, SmsSubscriptions $subscriptions): JsonResponse
    {
        $count = $subscriptions->unsubscribe($request->validated('subscribers'));

        Log::info('SMS subscribers unsubscribed by staff', ['by_user_id' => $request->user()->getKey(), 'count' => $count]);

        return $this->changed($request, $count.' '.Str::plural('number', $count).' unsubscribed');
    }

    public function resubscribe(Request $request, SmsSubscriber $subscriber, SmsSubscriptions $subscriptions): JsonResponse
    {
        if (! $subscriptions->resubscribe($subscriber)) {
            return response()->json(['message' => 'Only numbers unsubscribed by an admin can be resubscribed. Refresh the page to see this one.'], 422);
        }

        Log::info('SMS subscriber resubscribed by staff', ['by_user_id' => $request->user()->getKey(), 'sms_subscriber_id' => $subscriber->getKey()]);

        return $this->changed($request, '1 number resubscribed');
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
            $body = str_replace("\r\n", "\n", $request->validated('body'));
            $message = $request->phone() === null
                ? $this->sender->create($request->user(), $body, $request->validated('subject'), $request->subscribers())
                : $this->sender->createForPhone($request->user(), $body, $request->validated('subject'), $request->phone());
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

    /** The list with the page's own search and filters, after a number changed. */
    private function changed(Request $request, string $message): JsonResponse
    {
        return response()->json([
            'message' => $message,
            'list' => $this->list(SmsSubscriberFilters::fromQuery($request->query())),
            'eligible' => SmsSubscriber::query()->eligible()->count(),
        ]);
    }

    private function list(SmsSubscriberFilters $filters): string
    {
        return view('backend.sms.partials.list', ['subscribers' => $this->listing->paginate($filters)])->render();
    }
}
