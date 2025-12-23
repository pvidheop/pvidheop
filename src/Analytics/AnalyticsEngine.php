<?php

namespace Pvidheop\Analytics;

use Pvidheop\Utils\Logger;
use DateTime;

/**
 * AnalyticsEngine
 * 
 * Advanced analytics engine for tracking playback statistics,
 * user behavior, and generating comprehensive reports.
 */
class AnalyticsEngine
{
    private Logger $logger;
    private array $events = [];
    private string $storageFile;

    /**
     * Constructor
     */
    public function __construct(string $storageFile = '/tmp/pvidheop_analytics.json')
    {
        $this->logger = new Logger();
        $this->storageFile = $storageFile;
        $this->loadEvents();
    }

    /**
     * Track playback event
     */
    public function trackPlayback(
        string $mediaId,
        string $userId,
        string $event,
        array $data = []
    ): void {
        $record = [
            'media_id' => $mediaId,
            'user_id' => $userId,
            'event' => $event,
            'timestamp' => (new DateTime())->format('Y-m-d H:i:s'),
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
            'data' => $data,
        ];

        $this->events[] = $record;
        $this->saveEvents();

        $this->logger->info("Playback event tracked", $record);
    }

    /**
     * Track play event
     */
    public function trackPlay(string $mediaId, string $userId, float $currentTime = 0): void
    {
        $this->trackPlayback($mediaId, $userId, 'play', [
            'current_time' => $currentTime,
        ]);
    }

    /**
     * Track pause event
     */
    public function trackPause(string $mediaId, string $userId, float $currentTime = 0): void
    {
        $this->trackPlayback($mediaId, $userId, 'pause', [
            'current_time' => $currentTime,
        ]);
    }

    /**
     * Track seek event
     */
    public function trackSeek(string $mediaId, string $userId, float $fromTime, float $toTime): void
    {
        $this->trackPlayback($mediaId, $userId, 'seek', [
            'from_time' => $fromTime,
            'to_time' => $toTime,
        ]);
    }

    /**
     * Track completion event
     */
    public function trackCompletion(string $mediaId, string $userId, float $duration): void
    {
        $this->trackPlayback($mediaId, $userId, 'completed', [
            'duration' => $duration,
        ]);
    }

    /**
     * Track quality change
     */
    public function trackQualityChange(string $mediaId, string $userId, string $quality): void
    {
        $this->trackPlayback($mediaId, $userId, 'quality_change', [
            'quality' => $quality,
        ]);
    }

    /**
     * Track speed change
     */
    public function trackSpeedChange(string $mediaId, string $userId, float $speed): void
    {
        $this->trackPlayback($mediaId, $userId, 'speed_change', [
            'speed' => $speed,
        ]);
    }

    /**
     * Get media statistics
     */
    public function getMediaStats(string $mediaId, ?string $startDate = null, ?string $endDate = null): array
    {
        $filtered = $this->filterEvents($mediaId, $startDate, $endDate);

        $stats = [
            'media_id' => $mediaId,
            'total_plays' => 0,
            'total_completions' => 0,
            'unique_users' => 0,
            'total_watch_time' => 0,
            'average_watch_time' => 0,
            'completion_rate' => 0,
            'quality_distribution' => [],
            'speed_distribution' => [],
            'events_by_day' => [],
            'top_countries' => [],
            'devices' => [],
        ];

        $users = [];
        $completions = 0;
        $playEvents = 0;
        $totalWatchTime = 0;
        $qualities = [];
        $speeds = [];

        foreach ($filtered as $event) {
            $users[$event['user_id']] = true;

            switch ($event['event']) {
                case 'play':
                    $playEvents++;
                    break;
                case 'completed':
                    $completions++;
                    $totalWatchTime += $event['data']['duration'] ?? 0;
                    break;
                case 'quality_change':
                    $quality = $event['data']['quality'] ?? 'unknown';
                    $qualities[$quality] = ($qualities[$quality] ?? 0) + 1;
                    break;
                case 'speed_change':
                    $speed = $event['data']['speed'] ?? 1;
                    $speeds[$speed] = ($speeds[$speed] ?? 0) + 1;
                    break;
            }
        }

        $stats['total_plays'] = $playEvents;
        $stats['total_completions'] = $completions;
        $stats['unique_users'] = count($users);
        $stats['total_watch_time'] = $totalWatchTime;
        $stats['average_watch_time'] = $playEvents > 0 ? $totalWatchTime / $playEvents : 0;
        $stats['completion_rate'] = $playEvents > 0 ? ($completions / $playEvents) * 100 : 0;
        $stats['quality_distribution'] = $qualities;
        $stats['speed_distribution'] = $speeds;

        return $stats;
    }

    /**
     * Get user statistics
     */
    public function getUserStats(string $userId, ?string $startDate = null, ?string $endDate = null): array
    {
        $filtered = array_filter($this->events, function ($event) use ($userId, $startDate, $endDate) {
            if ($event['user_id'] !== $userId) {
                return false;
            }

            if ($startDate && $event['timestamp'] < $startDate) {
                return false;
            }

            if ($endDate && $event['timestamp'] > $endDate) {
                return false;
            }

            return true;
        });

        $stats = [
            'user_id' => $userId,
            'total_plays' => 0,
            'total_completions' => 0,
            'total_watch_time' => 0,
            'media_watched' => [],
            'average_session_duration' => 0,
            'last_activity' => null,
        ];

        $mediaWatched = [];
        $playEvents = 0;
        $completions = 0;
        $totalWatchTime = 0;

        foreach ($filtered as $event) {
            $mediaWatched[$event['media_id']] = true;

            switch ($event['event']) {
                case 'play':
                    $playEvents++;
                    break;
                case 'completed':
                    $completions++;
                    $totalWatchTime += $event['data']['duration'] ?? 0;
                    break;
            }

            $stats['last_activity'] = $event['timestamp'];
        }

        $stats['total_plays'] = $playEvents;
        $stats['total_completions'] = $completions;
        $stats['total_watch_time'] = $totalWatchTime;
        $stats['media_watched'] = array_keys($mediaWatched);
        $stats['average_session_duration'] = $playEvents > 0 ? $totalWatchTime / $playEvents : 0;

        return $stats;
    }

    /**
     * Get dashboard data
     */
    public function getDashboardData(?string $startDate = null, ?string $endDate = null): array
    {
        $filtered = $this->filterEvents(null, $startDate, $endDate);

        $dashboard = [
            'total_events' => count($filtered),
            'total_plays' => 0,
            'total_completions' => 0,
            'unique_users' => 0,
            'unique_media' => 0,
            'total_watch_time' => 0,
            'average_completion_rate' => 0,
            'top_media' => [],
            'top_users' => [],
            'events_timeline' => [],
            'hourly_distribution' => [],
        ];

        $users = [];
        $media = [];
        $mediaStats = [];
        $userStats = [];
        $hourly = [];

        foreach ($filtered as $event) {
            $users[$event['user_id']] = true;
            $media[$event['media_id']] = true;

            $hour = substr($event['timestamp'], 0, 13) . ':00:00';
            $hourly[$hour] = ($hourly[$hour] ?? 0) + 1;

            switch ($event['event']) {
                case 'play':
                    $dashboard['total_plays']++;
                    break;
                case 'completed':
                    $dashboard['total_completions']++;
                    $dashboard['total_watch_time'] += $event['data']['duration'] ?? 0;
                    break;
            }

            // Track per media
            if (!isset($mediaStats[$event['media_id']])) {
                $mediaStats[$event['media_id']] = ['plays' => 0, 'completions' => 0];
            }
            if ($event['event'] === 'play') {
                $mediaStats[$event['media_id']]['plays']++;
            } elseif ($event['event'] === 'completed') {
                $mediaStats[$event['media_id']]['completions']++;
            }

            // Track per user
            if (!isset($userStats[$event['user_id']])) {
                $userStats[$event['user_id']] = ['plays' => 0, 'completions' => 0];
            }
            if ($event['event'] === 'play') {
                $userStats[$event['user_id']]['plays']++;
            } elseif ($event['event'] === 'completed') {
                $userStats[$event['user_id']]['completions']++;
            }
        }

        $dashboard['unique_users'] = count($users);
        $dashboard['unique_media'] = count($media);

        // Top media
        arsort($mediaStats);
        $dashboard['top_media'] = array_slice($mediaStats, 0, 10);

        // Top users
        arsort($userStats);
        $dashboard['top_users'] = array_slice($userStats, 0, 10);

        // Hourly distribution
        ksort($hourly);
        $dashboard['hourly_distribution'] = $hourly;

        // Average completion rate
        if ($dashboard['total_plays'] > 0) {
            $dashboard['average_completion_rate'] = ($dashboard['total_completions'] / $dashboard['total_plays']) * 100;
        }

        return $dashboard;
    }

    /**
     * Filter events by criteria
     */
    private function filterEvents(?string $mediaId = null, ?string $startDate = null, ?string $endDate = null): array
    {
        return array_filter($this->events, function ($event) use ($mediaId, $startDate, $endDate) {
            if ($mediaId && $event['media_id'] !== $mediaId) {
                return false;
            }

            if ($startDate && $event['timestamp'] < $startDate) {
                return false;
            }

            if ($endDate && $event['timestamp'] > $endDate) {
                return false;
            }

            return true;
        });
    }

    /**
     * Export analytics as JSON
     */
    public function exportJSON(): string
    {
        return json_encode([
            'exported_at' => (new DateTime())->format('Y-m-d H:i:s'),
            'total_events' => count($this->events),
            'events' => $this->events,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }

    /**
     * Export analytics as CSV
     */
    public function exportCSV(): string
    {
        $csv = "media_id,user_id,event,timestamp,ip,user_agent\n";

        foreach ($this->events as $event) {
            $csv .= sprintf(
                '"%s","%s","%s","%s","%s","%s"' . "\n",
                $event['media_id'],
                $event['user_id'],
                $event['event'],
                $event['timestamp'],
                $event['ip'],
                $event['user_agent']
            );
        }

        return $csv;
    }

    /**
     * Save events to storage
     */
    private function saveEvents(): void
    {
        file_put_contents($this->storageFile, json_encode($this->events, JSON_PRETTY_PRINT));
    }

    /**
     * Load events from storage
     */
    private function loadEvents(): void
    {
        if (file_exists($this->storageFile)) {
            $data = json_decode(file_get_contents($this->storageFile), true);
            $this->events = $data ?? [];
        }
    }

    /**
     * Clear all events
     */
    public function clearEvents(): void
    {
        $this->events = [];
        $this->saveEvents();
    }

    /**
     * Get all events
     */
    public function getEvents(): array
    {
        return $this->events;
    }
}
