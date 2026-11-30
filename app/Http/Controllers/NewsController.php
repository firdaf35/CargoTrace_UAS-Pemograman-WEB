<?php

namespace App\Http\Controllers;

use App\Services\NewsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class NewsController extends Controller
{
    public function __construct(private NewsService $news) {}

    private function params(Request $request): array
    {
        return $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'topic' => ['nullable', Rule::in(array_keys(NewsService::TOPICS))],
            'region' => ['nullable', Rule::in(array_keys(NewsService::REGIONS))],
            'limit' => ['nullable', 'integer', 'min:1', 'max:40'],
        ]);
    }

    public function index(Request $request): View
    {
        $v = $this->params($request);

        return view('news.index', [
            'topics' => NewsService::TOPICS,
            'regions' => NewsService::REGIONS,
            'q' => $v['q'] ?? '',
            'topic' => $v['topic'] ?? 'top',
            'region' => $v['region'] ?? 'id',
        ]);
    }

    /** JSON used by the News page and the dashboard widget (auto-refreshed in the browser). */
    public function feed(Request $request): JsonResponse
    {
        $v = $this->params($request);
        $data = $this->news->feed($v['q'] ?? null, $v['topic'] ?? 'top', $v['region'] ?? 'id', (int) ($v['limit'] ?? 20));

        return $data === null
            ? response()->json(['message' => 'The news service is unavailable right now. Please try again in a moment.'], 503)
            : response()->json($data);
    }
}
