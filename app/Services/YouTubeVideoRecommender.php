<?php

namespace App\Services;

use DateInterval;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Finds tutorial videos for a roadmap skill and ranks them on real YouTube data:
 * views, likes, comment activity, channel size, age, length, and what learners
 * say in the top comments (summarised by Gemini on the backend).
 *
 * The best video is flagged `recommended` with plain-language reasons built from
 * those numbers. When the YouTube API is unavailable the existing Gemini-based
 * video lookup is used instead, without any recommendation (no data to back it).
 */
class YouTubeVideoRecommender
{
    private const API = 'https://www.googleapis.com/youtube/v3';
    private const CANDIDATES = 12;
    private const RETURNED = 5;
    private const COMMENT_VIDEOS = 3;
    private const CACHE_VERSION = 'v1';

    /** Relative importance of each signal (renormalised when a signal is missing). */
    private const WEIGHTS = [
        'learners' => 0.30,  // comment sentiment
        'approval' => 0.20,  // likes per view
        'reach' => 0.15,     // views
        'channel' => 0.15,   // subscribers
        'freshness' => 0.08,
        'length' => 0.07,
        'discussion' => 0.05, // comments per view
    ];

    public function __construct(
        private readonly GeminiService $gemini,
    ) {
    }

    public function forSkill(string $skill, string $language = 'English'): array
    {
        $key = 'yt-rank:' . self::CACHE_VERSION . ':' . md5(mb_strtolower(trim($skill)) . '|' . mb_strtolower($language));

        try {
            if (($cached = Cache::get($key)) && is_array($cached)) {
                return $cached;
            }
        } catch (\Throwable) {
            // A broken cache store must not break video loading.
        }

        $videos = [];
        try {
            $videos = $this->rank($skill, $language);
        } catch (\Throwable $e) {
            Log::warning('Video ranking failed; using basic lookup', ['exception_class' => get_class($e), 'message' => $e->getMessage()]);
        }

        if (! $videos) {
            return $this->gemini->getYouTubeResources($skill, $language);
        }

        try {
            Cache::put($key, $videos, now()->addHours(12));
        } catch (\Throwable) {
        }

        return $videos;
    }

    private function rank(string $skill, string $language): array
    {
        $apiKey = (string) config('services.youtube.key');
        if ($apiKey === '') {
            return [];
        }

        $search = Http::timeout(12)->get(self::API . '/search', [
            'key' => $apiKey,
            'part' => 'snippet',
            'q' => trim($skill . ' tutorial ' . ($language !== 'English' ? $language : '')),
            'type' => 'video',
            'videoEmbeddable' => 'true',
            'maxResults' => self::CANDIDATES,
            'safeSearch' => 'strict',
            'relevanceLanguage' => $this->languageCode($language),
            'order' => 'relevance',
        ]);
        if ($search->failed()) {
            Log::warning('YouTube search failed', ['status' => $search->status()]);
            return [];
        }
        $ids = collect($search->json('items', []))->pluck('id.videoId')->filter()->unique()->values()->all();
        if (! $ids) {
            return [];
        }

        $details = Http::timeout(12)->get(self::API . '/videos', [
            'key' => $apiKey,
            'part' => 'snippet,contentDetails,statistics',
            'id' => implode(',', $ids),
        ]);
        if ($details->failed()) {
            Log::warning('YouTube video details failed', ['status' => $details->status()]);
            return [];
        }

        $candidates = [];
        foreach ($details->json('items', []) as $item) {
            $seconds = $this->seconds((string) data_get($item, 'contentDetails.duration', 'PT0S'));
            $live = data_get($item, 'snippet.liveBroadcastContent', 'none') !== 'none';
            if ($seconds < 120 || $live) {
                continue; // Shorts, clips and live streams are not tutorials.
            }
            $candidates[] = [
                'video_id' => (string) $item['id'],
                'title' => html_entity_decode((string) data_get($item, 'snippet.title', 'Tutorial'), ENT_QUOTES),
                'channel' => (string) data_get($item, 'snippet.channelTitle', ''),
                'channel_id' => (string) data_get($item, 'snippet.channelId', ''),
                'published_at' => (string) data_get($item, 'snippet.publishedAt', ''),
                'thumbnail' => data_get($item, 'snippet.thumbnails.high.url') ?: data_get($item, 'snippet.thumbnails.medium.url') ?: "https://img.youtube.com/vi/{$item['id']}/hqdefault.jpg",
                'seconds' => $seconds,
                'views' => (int) data_get($item, 'statistics.viewCount', 0),
                'likes' => data_get($item, 'statistics.likeCount') !== null ? (int) data_get($item, 'statistics.likeCount') : null,
                'comments' => data_get($item, 'statistics.commentCount') !== null ? (int) data_get($item, 'statistics.commentCount') : null,
                'audio_language' => strtolower((string) (data_get($item, 'snippet.defaultAudioLanguage') ?: data_get($item, 'snippet.defaultLanguage', ''))),
            ];
        }
        if (! $candidates) {
            return [];
        }

        $subscribers = $this->channelSubscribers($apiKey, array_unique(array_column($candidates, 'channel_id')));
        $wanted = $this->languageCode($language);
        foreach ($candidates as &$c) {
            $c['subscribers'] = $subscribers[$c['channel_id']] ?? null;
            $c['language_fit'] = $this->languageFit($c['audio_language'], $wanted);
            $c['signals'] = $this->signals($c);
            $c['score'] = $this->combine($c['signals']) * $c['language_fit'];
        }
        unset($c);

        // Read real comments for the strongest few and let Gemini judge them.
        usort($candidates, fn ($a, $b) => $b['score'] <=> $a['score']);
        $forComments = array_slice($candidates, 0, self::COMMENT_VIDEOS);
        foreach ($forComments as &$c) {
            $c['comment_texts'] = $this->topComments($apiKey, $c['video_id']);
        }
        unset($c);
        $analysis = $this->gemini->analyzeVideoComments($skill, array_map(fn ($c) => [
            'video_id' => $c['video_id'], 'title' => $c['title'], 'channel' => $c['channel'], 'comments' => $c['comment_texts'],
        ], $forComments));
        $commentCounts = array_column(array_map(fn ($c) => ['id' => $c['video_id'], 'n' => count($c['comment_texts'])], $forComments), 'n', 'id');

        foreach ($candidates as &$c) {
            $a = $analysis[$c['video_id']] ?? null;
            $c['analysis'] = $a;
            $c['analysed_comments'] = $commentCounts[$c['video_id']] ?? 0;
            if ($a && $a['sentiment_score'] !== null) {
                $c['signals']['learners'] = $a['sentiment_score'] / 100;
            }
            $c['score'] = $this->combine($c['signals']) * $c['language_fit'];
        }
        unset($c);

        usort($candidates, fn ($a, $b) => $b['score'] <=> $a['score']);
        $top = array_slice($candidates, 0, self::RETURNED);

        $result = array_map(fn ($c, $i) => $this->present($c, $i), $top, array_keys($top));
        $result[0]['recommendation']['compared_videos'] = count($candidates);

        return $result;
    }

    // ------------------------------------------------------------- signals

    private function signals(array $c): array
    {
        $views = max(0, $c['views']);
        $s = [
            // 1k views -> 0, 10M views -> 1
            'reach' => $this->clamp((log10($views + 1) - 3) / 4),
            'freshness' => $this->freshness($c['published_at']),
            'length' => $this->lengthFit($c['seconds']),
        ];
        if ($c['likes'] !== null && $views >= 500) {
            // Good tutorials typically get 2-5 likes per 100 views.
            $s['approval'] = $this->clamp(($c['likes'] / $views) / 0.04);
        }
        if ($c['comments'] !== null && $views >= 500) {
            $s['discussion'] = $this->clamp(($c['comments'] / $views * 1000) / 3);
        }
        if ($c['subscribers'] !== null) {
            $s['channel'] = $this->clamp((log10($c['subscribers'] + 1) - 3) / 4);
        }

        return $s;
    }

    private function combine(array $signals): float
    {
        $sum = 0.0;
        $weight = 0.0;
        foreach (self::WEIGHTS as $name => $w) {
            if (isset($signals[$name])) {
                $sum += $signals[$name] * $w;
                $weight += $w;
            }
        }

        return $weight > 0 ? $sum / $weight : 0.0;
    }

    private function freshness(string $publishedAt): float
    {
        if ($publishedAt === '') {
            return 0.5;
        }
        $years = Carbon::parse($publishedAt)->diffInDays(now()) / 365;

        return $years <= 2 ? 1.0 : $this->clamp(1 - ($years - 2) * 0.12, 0.3, 1);
    }

    private function lengthFit(int $seconds): float
    {
        $minutes = $seconds / 60;

        return match (true) {
            $minutes < 4 => 0.2,
            $minutes < 10 => 0.65,
            $minutes <= 180 => 1.0,
            default => 0.8,
        };
    }

    // ---------------------------------------------------------- API helpers

    private function channelSubscribers(string $apiKey, array $channelIds): array
    {
        $channelIds = array_values(array_filter($channelIds));
        if (! $channelIds) {
            return [];
        }
        $response = Http::timeout(10)->get(self::API . '/channels', [
            'key' => $apiKey, 'part' => 'statistics', 'id' => implode(',', array_slice($channelIds, 0, 50)),
        ]);
        if ($response->failed()) {
            return [];
        }
        $map = [];
        foreach ($response->json('items', []) as $item) {
            if (! data_get($item, 'statistics.hiddenSubscriberCount', false) && data_get($item, 'statistics.subscriberCount') !== null) {
                $map[$item['id']] = (int) data_get($item, 'statistics.subscriberCount');
            }
        }

        return $map;
    }

    private function topComments(string $apiKey, string $videoId): array
    {
        try {
            $response = Http::timeout(8)->get(self::API . '/commentThreads', [
                'key' => $apiKey, 'part' => 'snippet', 'videoId' => $videoId,
                'maxResults' => 20, 'order' => 'relevance', 'textFormat' => 'plainText',
            ]);
        } catch (\Throwable) {
            return [];
        }
        if ($response->failed()) {
            return []; // Comments disabled or quota issue: rank without them.
        }

        return collect($response->json('items', []))
            ->pluck('snippet.topLevelComment.snippet.textDisplay')
            ->filter(fn ($t) => is_string($t) && mb_strlen(trim($t)) >= 12)
            ->values()->all();
    }

    // --------------------------------------------------------------- output

    private function present(array $c, int $index): array
    {
        $recommended = $index === 0;
        $views = $c['views'];
        $likeRate = ($c['likes'] !== null && $views >= 500) ? round($c['likes'] / $views * 100, 1) : null;
        $a = $c['analysis'];

        $reasons = [];
        if ($a && $a['verdict']) {
            $reasons[] = ['type' => 'learners', 'text' => rtrim($a['verdict'], '.') . '.'];
        }
        if ($views >= 1000) {
            $reasons[] = ['type' => 'reach', 'text' => $this->compact($views) . ' views'];
        }
        if ($likeRate !== null) {
            $reasons[] = ['type' => 'approval', 'text' => $likeRate . '% of viewers liked it'];
        }
        if ($c['subscribers'] !== null && $c['channel'] !== '') {
            $reasons[] = ['type' => 'channel', 'text' => 'By ' . $c['channel'] . ' (' . $this->compact($c['subscribers']) . ' subscribers)'];
        }
        if ($c['published_at'] !== '' && Carbon::parse($c['published_at'])->gt(now()->subYears(2))) {
            $reasons[] = ['type' => 'freshness', 'text' => 'Published ' . Carbon::parse($c['published_at'])->format('M Y') . ', so it is up to date'];
        }

        return [
            'id' => (string) ($index + 1),
            'video_id' => $c['video_id'],
            'title' => $c['title'],
            'url' => 'https://www.youtube.com/watch?v=' . $c['video_id'],
            'thumbnail' => $c['thumbnail'],
            'duration' => $this->duration($c['seconds']),
            'channel' => $c['channel'],
            'stats' => [
                'views' => $views,
                'likes' => $c['likes'],
                'comments' => $c['comments'],
                'like_rate' => $likeRate,
                'channel_subscribers' => $c['subscribers'],
                'published_at' => $c['published_at'] ?: null,
            ],
            'quality_score' => (int) round($c['score'] * 100),
            'recommended' => $recommended,
            'recommendation' => $recommended ? [
                'headline' => 'Most trusted lesson for this skill',
                'reasons' => array_slice($reasons, 0, 4),
                'learner_verdict' => $a['verdict'] ?? null,
                'positives' => $a['positives'] ?? [],
                'concerns' => $a['concerns'] ?? [],
                'analysed_comments' => $c['analysed_comments'],
                'compared_videos' => null,
            ] : null,
        ];
    }

    private function compact(int $n): string
    {
        return match (true) {
            $n >= 1_000_000 => rtrim(rtrim(number_format($n / 1_000_000, 1), '0'), '.') . 'M',
            $n >= 1_000 => rtrim(rtrim(number_format($n / 1_000, 1), '0'), '.') . 'K',
            default => (string) $n,
        };
    }

    private function seconds(string $iso): int
    {
        try {
            $i = new DateInterval($iso);
        } catch (\Exception) {
            return 0;
        }

        return (($i->d * 24 + $i->h) * 60 + $i->i) * 60 + $i->s;
    }

    private function duration(int $seconds): string
    {
        $h = intdiv($seconds, 3600);
        $m = intdiv($seconds % 3600, 60);

        return $h > 0 ? trim($h . ' hr ' . ($m ? $m . ' min' : '')) : max(1, $m) . ' min';
    }

    /** 1 when the spoken language matches, slightly lower when unknown, clearly lower when it differs. */
    private function languageFit(string $audio, string $wanted): float
    {
        if ($audio === '') {
            return 0.95;
        }
        $audio = substr($audio, 0, 2);
        $close = ['ur' => ['ur', 'hi'], 'hi' => ['hi', 'ur']];

        return in_array($audio, $close[$wanted] ?? [$wanted], true) ? 1.0 : 0.75;
    }

    private function languageCode(string $language): string
    {
        return match (strtolower($language)) {
            'urdu' => 'ur', 'hindi' => 'hi', 'arabic' => 'ar', 'turkish' => 'tr', default => 'en',
        };
    }

    private function clamp(float $v, float $min = 0.0, float $max = 1.0): float
    {
        return max($min, min($max, $v));
    }
}
