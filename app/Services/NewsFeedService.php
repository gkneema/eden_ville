<?php

namespace App\Services;

use App\Models\NewsSource;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class NewsFeedService
{
    private const MAX_BYTES = 3145728; // 3 MB

    private const MAX_REDIRECTS = 4;

    /**
     * Validate that a URL resolves strictly to public HTTP(S) destinations on standard ports.
     *
     * @return array{url: string, host: string, ips: list<string>, port: int}
     */
    public function assertPublicUrl(string $url): array
    {
        $parts = parse_url(trim($url));
        if (! is_array($parts)) {
            throw new RuntimeException('Malformed feed URL.');
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        if (! in_array($scheme, ['http', 'https'], true)) {
            throw new RuntimeException('Only HTTP and HTTPS feed URLs are permitted.');
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            throw new RuntimeException('Credentials embedded in feed URLs are forbidden.');
        }

        $host = trim((string) ($parts['host'] ?? ''), '[]');
        if ($host === '' || strtolower($host) === 'localhost') {
            throw new RuntimeException('Feed URL must specify a public hostname.');
        }

        $expectedPort = $scheme === 'https' ? 443 : 80;
        if (isset($parts['port']) && (int) $parts['port'] !== $expectedPort) {
            throw new RuntimeException('Only standard ports (80/443) are permitted for feeds.');
        }

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            if (! $this->isPublicIp($host)) {
                throw new RuntimeException('Refusing non-public or internal IP address.');
            }

            return [
                'url' => trim($url),
                'host' => $host,
                'ips' => [$host],
                'port' => $expectedPort,
            ];
        }

        $resolved = $this->resolveHostIps($host);
        if ($resolved === []) {
            throw new RuntimeException('Could not resolve feed hostname.');
        }

        foreach ($resolved as $ip) {
            if (! $this->isPublicIp($ip)) {
                throw new RuntimeException('Refusing non-public or internal DNS resolution.');
            }
        }

        return [
            'url' => trim($url),
            'host' => $host,
            'ips' => $resolved,
            'port' => $expectedPort,
        ];
    }

    /**
     * Fetch feed XML safely with redirects disabled and hop-by-hop SSRF verification.
     *
     * @return list<array<string, mixed>>
     */
    public function fetchSource(NewsSource $source, int $maxItems = 15): array
    {
        $currentUrl = $source->url;

        for ($hop = 0; $hop <= self::MAX_REDIRECTS; $hop++) {
            $validated = $this->assertPublicUrl($currentUrl);
            $pinOption = $validated['host'].':'.$validated['port'].':'.$validated['ips'][0];

            $response = Http::withHeaders([
                'User-Agent' => 'EdenvilleNewsBot/1.0 (+https://edenvilleconstructions.co.ke)',
                'Accept' => 'application/rss+xml, application/atom+xml, text/xml, */*',
            ])
                ->timeout(12)
                ->withOptions([
                    'allow_redirects' => false,
                    'curl' => defined('CURLOPT_RESOLVE') ? [CURLOPT_RESOLVE => [$pinOption]] : [],
                ])
                ->get($validated['url']);

            $status = $response->status();
            if (in_array($status, [301, 302, 303, 307, 308], true)) {
                $location = (string) $response->header('Location');
                if ($location === '' || $hop >= self::MAX_REDIRECTS) {
                    throw new RuntimeException('Feed redirect could not be safely followed.');
                }
                $currentUrl = $this->resolveRedirectTarget($validated['url'], $location);
                continue;
            }

            if ($response->failed()) {
                throw new RuntimeException("Feed returned HTTP {$status}.");
            }

            $body = (string) $response->body();
            if (strlen($body) > self::MAX_BYTES) {
                throw new RuntimeException('Feed exceeded maximum 3 MB payload limit.');
            }

            return $this->parseXmlFeed($body, $source, $maxItems);
        }

        throw new RuntimeException('Feed exceeded redirect hops.');
    }

    /**
     * Safely parse RSS 2.0 or Atom XML without external entity expansion (XXE defense).
     *
     * @return list<array<string, mixed>>
     */
    public function parseXmlFeed(string $xmlBytes, NewsSource $source, int $maxItems = 15): array
    {
        $prevErrors = libxml_use_internal_errors(true);
        try {
            $doc = @simplexml_load_string($xmlBytes, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOCDATA);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($prevErrors);
        }

        if ($doc === false) {
            throw new RuntimeException('Malformed XML payload from feed.');
        }

        $entries = [];
        $now = now();

        if (isset($doc->channel->item)) {
            foreach ($doc->channel->item as $item) {
                $title = $this->cleanText((string) ($item->title ?? ''));
                $link = $this->sanitizeArticleUrl((string) ($item->link ?? ''));
                $summary = $this->cleanText((string) ($item->description ?? ''));
                $pubDate = trim((string) ($item->pubDate ?? ''));

                if ($title !== '') {
                    $entries[] = $this->formatEntry($source, $title, $summary, $link, $pubDate, $now);
                }

                if (count($entries) >= $maxItems) {
                    break;
                }
            }
        } elseif (isset($doc->entry)) {
            foreach ($doc->entry as $entry) {
                $title = $this->cleanText((string) ($entry->title ?? ''));
                $href = '';
                foreach ($entry->link as $linkEl) {
                    $candidate = (string) ($linkEl['href'] ?? '');
                    if ($candidate !== '') {
                        $href = $candidate;
                        break;
                    }
                }
                $link = $this->sanitizeArticleUrl($href);
                $summary = $this->cleanText((string) ($entry->summary ?? $entry->content ?? ''));
                $pubDate = trim((string) ($entry->updated ?? $entry->published ?? ''));

                if ($title !== '') {
                    $entries[] = $this->formatEntry($source, $title, $summary, $link, $pubDate, $now);
                }

                if (count($entries) >= $maxItems) {
                    break;
                }
            }
        }

        return $entries;
    }

    public function sanitizeArticleUrl(?string $url): ?string
    {
        $trimmed = trim((string) $url);
        if ($trimmed === '') {
            return null;
        }

        $parts = parse_url($trimmed);
        if (! is_array($parts)) {
            return null;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        if (! in_array($scheme, ['http', 'https'], true) || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }

        return mb_substr($trimmed, 0, 500);
    }

    /**
     * @return list<string>
     */
    protected function resolveHostIps(string $host): array
    {
        $ips = [];

        $v4 = @gethostbynamel($host);
        if (is_array($v4)) {
            $ips = array_merge($ips, $v4);
        }

        if (function_exists('dns_get_record')) {
            $records = @dns_get_record($host, DNS_A | DNS_AAAA);
            if (is_array($records)) {
                foreach ($records as $record) {
                    if (! empty($record['ip'])) {
                        $ips[] = $record['ip'];
                    } elseif (! empty($record['ipv6'])) {
                        $ips[] = $record['ipv6'];
                    }
                }
            }
        }

        return array_values(array_unique(array_filter($ips, fn ($ip) => is_string($ip) && filter_var($ip, FILTER_VALIDATE_IP))));
    }

    protected function isPublicIp(string $ip): bool
    {
        return filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        ) !== false;
    }

    private function formatEntry(NewsSource $source, string $title, string $summary, ?string $link, string $rawDate, $now): array
    {
        $cleanTitle = mb_substr($title, 0, 290);
        $cleanSummary = mb_substr($summary !== '' ? $summary : $cleanTitle, 0, 750);
        $parsedDate = null;
        if ($rawDate !== '') {
            try {
                $parsedDate = now()->parse($rawDate);
            } catch (\Throwable) {
                $parsedDate = null;
            }
        }

        $titleHash = hash('sha256', strtolower($cleanTitle));
        $urlHash = $link ? hash('sha256', $link) : hash('sha256', 'feed:'.$source->id.':'.$titleHash);

        return [
            'source_id' => $source->id,
            'source_name' => $source->name,
            'source_url' => $source->url,
            'url' => $link,
            'url_hash' => $urlHash,
            'title_hash' => $titleHash,
            'title' => $cleanTitle,
            'excerpt' => $cleanSummary,
            'region' => $source->default_region,
            'published_at' => $parsedDate,
            'date_label' => ($parsedDate ?? $now)->format('F Y'),
        ];
    }

    private function cleanText(string $raw): string
    {
        $stripped = html_entity_decode(strip_tags($raw), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace('/\s+/', ' ', $stripped));
    }

    private function resolveRedirectTarget(string $baseUrl, string $location): string
    {
        if (preg_match('/^https?:\/\//i', $location)) {
            return $location;
        }

        $base = parse_url($baseUrl);
        if (! is_array($base) || empty($base['scheme']) || empty($base['host'])) {
            throw new RuntimeException('Cannot resolve redirect without base origin.');
        }

        $path = str_starts_with($location, '/') ? $location : '/'.ltrim($location, '/');

        return $base['scheme'].'://'.$base['host'].$path;
    }
}
