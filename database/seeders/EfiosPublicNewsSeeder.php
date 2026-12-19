<?php

namespace Database\Seeders;

use App\Models\NewsItem;
use Illuminate\Database\Seeder;

class EfiosPublicNewsSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            [
                'title' => 'Prefabricated construction gaining ground in Kenya',
                'excerpt' => "Kenya's prefabricated construction market is projected to reach around KES 23.7 billion in 2026, growing at nearly 9.7% a year — part of a broader shift toward faster off-site construction methods.",
                'region' => 'kenya',
                'date_label' => 'September 2026',
                'source_name' => 'GlobeNewswire',
                'url' => null,
            ],
            [
                'title' => 'Big 5 Construct Kenya returns to Nairobi in October',
                'excerpt' => 'The Big 5 Construct Kenya exhibition returns to Sarit Expo Centre in October 2026 with over 150 exhibitors and CPD-certified engineering talks on modern materials and scheduling.',
                'region' => 'kenya',
                'date_label' => 'September 2026',
                'source_name' => 'Kenya Engineer',
                'url' => null,
            ],
            [
                'title' => "Kenya's construction sector set for continued growth",
                'excerpt' => "Kenya's construction market is expected to expand steadily across residential, commercial, and civil infrastructure segments driven by urban housing and logistics investment.",
                'region' => 'kenya',
                'date_label' => 'February 2026',
                'source_name' => 'Research and Markets',
                'url' => null,
            ],
            [
                'title' => 'Construction activity accelerating across Africa',
                'excerpt' => 'Real construction-sector investment across East and Sub-Saharan Africa continues accelerating around industrial parks, transport corridors, and institutional buildings.',
                'region' => 'africa',
                'date_label' => 'July 2026',
                'source_name' => 'Industry reporting',
                'url' => null,
            ],
            [
                'title' => 'Middle East infrastructure shifts from megaprojects to delivery discipline',
                'excerpt' => 'Regional infrastructure programs increasingly prioritize phased operational readiness, take-off reconciliation, and lifecycle cost governance.',
                'region' => 'middle-east',
                'date_label' => 'January 2026',
                'source_name' => 'Egis Group',
                'url' => 'https://www.egis-group.com/all-insights/from-megaprojects-to-measurable-performance-2026-will-see-a-middle-east-infrastructure-reset',
            ],
            [
                'title' => 'UK construction contracts on weaker residential starts',
                'excerpt' => 'Housebuilding softness contrasted with steady infrastructure refurbishment demand across European commercial contractors.',
                'region' => 'europe',
                'date_label' => 'September 2026',
                'source_name' => 'S&P Global Construction PMI',
                'url' => 'https://www.facilitiesmanagement-now.com/article/287879/sp-pmi-suggests-construction-decline-despite-optimism-for-year-ahead',
            ],
            [
                'title' => "India's core infrastructure and cement output expand cleanly",
                'excerpt' => 'Increased public works spending propelled strong cement and structural steel demand across industrial corridors.',
                'region' => 'asia',
                'date_label' => 'September 2026',
                'source_name' => 'SteelOrbis / GlobalData',
                'url' => 'https://www.steelorbis.com/steel-news/latest-news/indias-infrastructure-sector-industries-see-48-output-rise-in-aug-2026-four-month-low-1479011.htm',
            ],
            [
                'title' => 'Digital BOQ take-offs and AI design tools reshape project controls',
                'excerpt' => 'Automated drawing quantity checks paired with engineer-in-the-loop verification reduce early tender variance on complex commercial builds.',
                'region' => 'global',
                'date_label' => '2026',
                'source_name' => 'Industry trend research',
                'url' => null,
            ],
        ];

        $now = now();

        foreach ($items as $idx => $item) {
            $titleHash = hash('sha256', strtolower(trim($item['title'])));
            $urlHash = $item['url']
                ? hash('sha256', $item['url'])
                : hash('sha256', 'seed:'.$titleHash);

            NewsItem::query()->updateOrCreate(
                ['url_hash' => $urlHash],
                [
                    'source_name' => $item['source_name'],
                    'url' => $item['url'],
                    'title_hash' => $titleHash,
                    'title' => $item['title'],
                    'excerpt' => $item['excerpt'],
                    'summary' => $item['excerpt'],
                    'region' => $item['region'],
                    'date_label' => $item['date_label'],
                    'published_at' => $now->copy()->subDays($idx * 4),
                    'fetched_at' => $now,
                    'status' => NewsItem::STATUS_APPROVED,
                    'approved_at' => $now,
                    'origin' => 'seed',
                ]
            );
        }
    }
}
