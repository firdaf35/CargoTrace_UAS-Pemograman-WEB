<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use SimpleXMLElement;
use Throwable;

/**
 * Headlines (with thumbnails) from public RSS feeds, no API key:
 *   1. Bing News RSS  - headline, publisher, time, real article URL and thumbnail image
 *   2. Google News RSS - fallback (no images)
 * Both are unofficial feeds, so failures are expected sometimes: the service returns null
 * and the UI shows an error state (never fake news). Articles always open on the publisher's site.
 */
class NewsService
{
    public const TOPICS = [
        'top' => 'Top stories', 'logistics' => 'Logistics', 'business' => 'Business', 'world' => 'World',
        'technology' => 'Technology', 'science' => 'Science', 'health' => 'Health', 'sports' => 'Sports', 'entertainment' => 'Entertainment',
    ];

    private const SECTIONS = [
        'business' => 'BUSINESS', 'world' => 'WORLD', 'technology' => 'TECHNOLOGY', 'science' => 'SCIENCE',
        'health' => 'HEALTH', 'sports' => 'SPORTS', 'entertainment' => 'ENTERTAINMENT',
    ];

    public const REGIONS = [
        'id' => [
            'label' => 'Indonesia', 'hl' => 'id', 'gl' => 'ID', 'ceid' => 'ID:id', 'mkt' => 'id-ID',
            'logistics' => 'logistik OR pelabuhan OR pengiriman OR kargo',
            'topics' => ['business' => 'bisnis', 'world' => 'berita dunia', 'technology' => 'teknologi', 'science' => 'sains', 'health' => 'kesehatan', 'sports' => 'olahraga', 'entertainment' => 'hiburan'],
        ],
        'us' => [
            'label' => 'International (English)', 'hl' => 'en-US', 'gl' => 'US', 'ceid' => 'US:en', 'mkt' => 'en-US',
            'logistics' => 'logistics OR shipping OR freight OR port',
            'topics' => ['business' => 'business', 'world' => 'world news', 'technology' => 'technology', 'science' => 'science', 'health' => 'health', 'sports' => 'sports', 'entertainment' => 'entertainment'],
        ],
    ];

    /** @return array{items: array<int, array<string, mixed>>, fetched_at: string, provider: string}|null */
    public function feed(?string $q, string $topic = 'top', string $region = 'id', int $limit = 20): ?array
    {
        $q = $q !== null ? trim($q) : null;
        $q = $q === '' ? null : $q;
        $region = isset(self::REGIONS[$region]) ? $region : 'id';

        $data = Cache::remember('news2:'.md5(json_encode([$q, $topic, $region])), now()->addMinutes(10), fn () => $this->load($q, $topic, $region));

        return $data === null ? null : ['items' => array_slice($data['items'], 0, max(1, $limit)), 'fetched_at' => $data['fetched_at'], 'provider' => $data['provider']];
    }

    private function load(?string $q, string $topic, string $region): ?array
    {
        $bing = $this->fetchBing($q, $topic, $region);
        if ($bing !== null && $bing['items'] !== []) {
            return $bing;
        }

        return $this->fetchGoogle($q, $topic, $region) ?? $bing;
    }

    // ---------------------------------------------------------------- Bing (with images)

    private function fetchBing(?string $q, string $topic, string $region): ?array
    {
        $r = self::REGIONS[$region];
        $base = ['format' => 'rss', 'setmkt' => $r['mkt']];

        if ($q) {
            $path = '/news/search';
            $params = ['q' => $q] + $base + ['qft' => 'sortbydate="1"'];
        } elseif ($topic === 'logistics') {
            $path = '/news/search';
            $params = ['q' => $r['logistics']] + $base + ['qft' => 'sortbydate="1"'];
        } elseif (isset($r['topics'][$topic])) {
            $path = '/news/search';
            $params = ['q' => $r['topics'][$topic]] + $base + ['qft' => 'sortbydate="1"'];
        } else {
            $path = '/news';
            $params = $base + ['cc' => $r['gl']];
        }

        $xml = $this->request(config('services.news.bing_base_url'), $path, $params);

        return $xml ? $this->parse($xml, 'bing') : null;
    }

    // ---------------------------------------------------------------- Google (fallback, no images)

    private function fetchGoogle(?string $q, string $topic, string $region): ?array
    {
        $r = self::REGIONS[$region];
        $loc = ['hl' => $r['hl'], 'gl' => $r['gl'], 'ceid' => $r['ceid']];

        if ($q) {
            $path = '/rss/search';
            $params = ['q' => str_contains($q, 'when:') ? $q : $q.' when:7d'] + $loc;
        } elseif ($topic === 'logistics') {
            $path = '/rss/search';
            $params = ['q' => $r['logistics'].' when:7d'] + $loc;
        } elseif (isset(self::SECTIONS[$topic])) {
            $path = '/rss/headlines/section/topic/'.self::SECTIONS[$topic];
            $params = $loc;
        } else {
            $path = '/rss';
            $params = $loc;
        }

        $xml = $this->request(config('services.news.base_url'), $path, $params);

        return $xml ? $this->parse($xml, 'google') : null;
    }

    // ---------------------------------------------------------------- shared

    private function request(string $base, string $path, array $params): ?SimpleXMLElement
    {
        try {
            $response = Http::baseUrl($base)
                ->timeout(config('services.news.timeout'))
                ->withHeaders(['User-Agent' => 'Mozilla/5.0 (compatible; CargoTrace/1.0)', 'Accept' => 'application/rss+xml, application/xml, text/xml'])
                ->get($path, $params);

            if ($response->failed()) {
                Log::warning('News feed failed', ['host' => $base, 'status' => $response->status()]);

                return null;
            }

            libxml_use_internal_errors(true);
            $xml = simplexml_load_string($response->body(), SimpleXMLElement::class, LIBXML_NOCDATA | LIBXML_NONET);

            return ($xml === false || ! isset($xml->channel)) ? null : $xml;
        } catch (Throwable $e) {
            Log::warning('News feed error: '.$e->getMessage());

            return null;
        }
    }

    /** @return array{items: array<int, array<string, mixed>>, fetched_at: string, provider: string} */
    private function parse(SimpleXMLElement $xml, string $provider): array
    {
        $newsNs = null;
        foreach ($xml->getNamespaces(true) as $prefix => $uri) {
            if (strcasecmp((string) $prefix, 'News') === 0) {
                $newsNs = $uri;
            }
        }

        $items = [];
        foreach ($xml->channel->item as $it) {
            $url = $this->unwrap(trim((string) $it->link));
            if (! preg_match('#^https?://#i', $url)) {
                continue; // never emit javascript:/data: links
            }

            $ext = $newsNs ? $it->children($newsNs) : null;
            $source = trim($ext ? (string) $ext->Source : '') ?: trim((string) $it->source);
            $title = trim((string) $it->title);
            if ($source !== '' && str_ends_with($title, ' - '.$source)) {
                $title = trim(substr($title, 0, -strlen(' - '.$source)));
            } elseif ($source === '' && $provider === 'google' && ($pos = strrpos($title, ' - ')) !== false) {
                $source = trim(substr($title, $pos + 3));
                $title = trim(substr($title, 0, $pos));
            }
            if ($title === '') {
                continue;
            }

            try {
                $published = Carbon::parse((string) $it->pubDate);
            } catch (Throwable) {
                $published = null;
            }

            $items[] = [
                'title' => $title,
                'source' => $source ?: 'News',
                'url' => $url,
                'image' => $ext ? $this->image((string) $ext->Image) : null,
                'published_at' => $published?->toIso8601String(),
            ];
        }

        usort($items, fn ($a, $b) => strcmp((string) $b['published_at'], (string) $a['published_at']));

        return ['items' => $items, 'fetched_at' => now()->toIso8601String(), 'provider' => $provider];
    }

    /** Bing wraps article links in a click-tracking URL; use the real publisher URL instead. */
    private function unwrap(string $link): string
    {
        $p = parse_url($link);
        if (isset($p['host']) && str_ends_with($p['host'], 'bing.com') && str_contains($p['path'] ?? '', 'apiclick')) {
            parse_str($p['query'] ?? '', $q);
            if (! empty($q['url']) && preg_match('#^https?://#i', $q['url'])) {
                return $q['url'];
            }
        }

        return $link;
    }

    /** Only https thumbnails hosted by Bing are passed to the browser. */
    private function image(string $url): ?string
    {
        $url = html_entity_decode(trim($url));
        $p = parse_url($url);
        if (! $p || empty($p['host']) || ! (str_ends_with($p['host'], 'bing.com') || str_ends_with($p['host'], 'bing.net'))) {
            return null;
        }
        if (($p['path'] ?? '') === '/th') {
            parse_str($p['query'] ?? '', $q);
            if (! empty($q['id'])) {
                return 'https://www.bing.com/th?id='.rawurlencode($q['id']).'&w=480&h=270&c=7&rs=1&qlt=85';
            }
        }

        return preg_replace('#^http://#i', 'https://', $url);
    }
}
