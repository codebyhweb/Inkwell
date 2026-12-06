<?php

declare(strict_types=1);

namespace app\controllers\studio;

use app\services\AnalyticsService;

class AnalyticsStudioController extends StudioController
{
    public function index($request): void
    {
        $writer = $this->writer();
        $wid = (int) $writer->id;

        $body = $request->getBody();
        $range = (string) ($body['range'] ?? ($_GET['range'] ?? '30d'));
        $range = in_array($range, ['7d', '30d', '90d', '365d'], true) ? $range : '30d';

        $this->view('studio/analytics', [
            'overview' => AnalyticsService::overview($wid, $range),
            'performance' => AnalyticsService::storyPerformance($wid),
            'chapterReadership' => AnalyticsService::chapterReadership($wid),
            'progression' => AnalyticsService::progression($wid),
            'daily' => AnalyticsService::trends($wid, 'day', 14),
            'weekly' => AnalyticsService::trends($wid, 'week', 12),
            'monthly' => AnalyticsService::trends($wid, 'month', 12),
            'followers' => AnalyticsService::followerGrowth($wid, 30),
            'recentReviews' => AnalyticsService::recentReviews($wid, 6),
            'recentComments' => AnalyticsService::recentComments($wid, 6),
            'writer' => $writer,
            'range' => $range,
        ]);
    }
}
