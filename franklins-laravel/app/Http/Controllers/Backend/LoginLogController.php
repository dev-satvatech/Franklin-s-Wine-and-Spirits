<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\LoginLogs\DeleteLoginLogsRequest;
use App\Models\LoginLog;
use App\Services\Admin\LoginLogFilters;
use App\Services\Admin\LoginLogListing;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/** The login logs (storeback.login-logs, and storeback.delete-login-logs to delete them). App\Services\Authentication\LoginRecorder writes them. */
class LoginLogController extends Controller
{
    public function __construct(private readonly LoginLogListing $listing) {}

    /** Search, filters and pages are all in the query string. The page's script asks the same address for JSON. */
    public function index(Request $request): View|JsonResponse
    {
        $filters = LoginLogFilters::fromQuery($request->query());

        return $request->wantsJson()
            ? response()->json(['list' => $this->list($filters)])
            : view('backend.login-logs.index', ['filters' => $filters, 'logs' => $this->listing->paginate($filters)]);
    }

    /** The list's own query string comes along in the address, so the answer holds the same list without the deleted rows. */
    public function destroy(DeleteLoginLogsRequest $request): JsonResponse
    {
        $count = LoginLog::whereKey($request->validated('logs'))->delete();

        Log::info('Login logs deleted', ['by_user_id' => $request->user()->getKey(), 'count' => $count]);

        return response()->json([
            'message' => $count.' '.Str::plural('log', $count).' deleted',
            'list' => $this->list(LoginLogFilters::fromQuery($request->query())),
        ]);
    }

    private function list(LoginLogFilters $filters): string
    {
        return view('backend.login-logs.partials.list', ['logs' => $this->listing->paginate($filters)])->render();
    }
}
