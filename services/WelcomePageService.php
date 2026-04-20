<?php

namespace humhub\modules\alexhubwelcome\services;

use Yii;
use yii\db\Query;
use yii\helpers\Url;

class WelcomePageService
{
    private const TILES_SCHEMA_VERSION = 2;
    private const FUNNEL_TILES_SCHEMA_VERSION = 1;
    private const HOMEPAGE_TILE_COUNT = 4;

    public function buildPageData(array $overrides = []): array
    {
        $settings = $this->loadSettings($overrides);
        $eventsState = $this->loadUpcomingEvents($settings);

        return array_merge($settings, $eventsState);
    }

    public function buildFunnelPageData(array $overrides = []): array
    {
        $settings = $this->loadSettings($overrides);
        $funnelTitle = trim((string)($settings['funnelPageTitle'] ?? '')) !== ''
            ? (string)$settings['funnelPageTitle']
            : (string)($settings['pageTitle'] ?? '');
        $funnelTopHtml = trim((string)($settings['funnelMainTopHtml'] ?? '')) !== ''
            ? (string)$settings['funnelMainTopHtml']
            : (string)($settings['mainTopHtml'] ?? '');
        $funnelBottomHtml = trim((string)($settings['funnelBottomHtml'] ?? '')) !== ''
            ? (string)$settings['funnelBottomHtml']
            : (string)($settings['mainBottomHtml'] ?? '');

        return [
            'funnelPageTitle' => $funnelTitle,
            'funnelMainTopHtml' => $funnelTopHtml,
            'funnelBottomHtml' => $funnelBottomHtml,
            'pageTitle' => $funnelTitle,
            'mainTopHtml' => $funnelTopHtml,
            'mainBottomHtml' => $funnelBottomHtml,
            // Keep a shared tile payload key for page templates that already expect "tiles".
            'tiles' => $settings['funnelTiles'] ?? [],
            'funnelTiles' => $settings['funnelTiles'] ?? [],
            'footerHtml' => $settings['footerHtml'] ?? '',
            'placeholderImageUrl' => $settings['placeholderImageUrl'] ?? '',
            'placeholderIconUrl' => $settings['placeholderIconUrl'] ?? '',
        ];
    }

    public function loadSettings(array $overrides = []): array
    {
        $defaultPlaceholderImage = $this->getDefaultPlaceholderImageUrl();
        $defaultPlaceholderIcon = $this->getDefaultPlaceholderIconUrl();

        $defaults = [
            'pageTitle' => 'ALEX-Hub - Access for Lasting EXchange',
            'mainTopHtml' => '<p><strong>Willkommen auf ALEX-Hub, der Plattform fur Bildungspartnerschaften zwischen Deutschland, Zentralasien und Osteuropa.</strong><br>Hier finden Lehr- und Fachkrafte der internationalen Jugendarbeit, Vereine und Organisationen Methoden, Landerwissen, Forderinformationen und praxisnahe Materialien. Gleichzeitig bietet ALEX-Hub Raum fur Austausch, Vernetzung und die gemeinsame Weiterentwicklung von Projekten.</p>',
            'bottomHeadline' => 'Warum Registrieren?',
            'mainBottomHtml' => '<p><strong>Mehr Moglichkeiten mit einem Benutzerkonto!</strong><br>Die Fachinhalte dieser Plattform sind frei zuganglich.<br>Als registriertes Mitglied konnen Sie daruber hinaus aktiv am Austausch teilnehmen, eigenen Materialien teilen und Forderhinweise posten. Sie konnen Ihre Organisation sichtbar machen, sich vernetzen und Partnerorganisationen finden.</p>',
            'sidebarTopHtml' => '<p>ALEX-Hub ist ein Angebot der Stiftung Juve und der Stiftung West-Ostliche Begegnungen.</p><p>Sie haben Fragen oder Anregungen?</p><p>Kontakt:</p><p><strong>halle@alex-hub.org</strong></p><p><strong>Wie funktioniert die Seite?</strong></p><p>Erfahren Sie hier, wie Sie sich auf ALEX-Hub orientieren, Inhalte finden und sich mit der Community austauschen.</p>',
            'sidebarBottomHtml' => '',
            'footerHtml' => '',
            'eventsFutureDays' => 365,
            'eventsLimit' => 5,
            'eventsPaginationEnabled' => true,
            'maxEventDescriptionLength' => 140,
            'eventsPageParam' => 'eventsPage',
            'placeholderImageUrl' => $defaultPlaceholderImage,
            'placeholderIconUrl' => $defaultPlaceholderIcon,
            'tilesSchemaVersion' => 0,
            'tiles' => $this->getDefaultTiles($defaultPlaceholderImage, $defaultPlaceholderIcon),
            'funnelPageTitle' => '',
            'funnelMainTopHtml' => '',
            'funnelBottomHtml' => '',
            'funnelTilesSchemaVersion' => 0,
            'funnelTiles' => [],
        ];

        $moduleSettings = $this->readSettingsSource();
        $settings = array_replace_recursive($defaults, $moduleSettings, $overrides);

        if (!array_key_exists('mainTopHtml', $moduleSettings) && !$this->isEmptyString($moduleSettings['introHtml'] ?? null)) {
            $settings['mainTopHtml'] = $moduleSettings['introHtml'];
        }

        if (!array_key_exists('mainBottomHtml', $moduleSettings) && !$this->isEmptyString($moduleSettings['bottomHtml'] ?? null)) {
            $settings['mainBottomHtml'] = $moduleSettings['bottomHtml'];
        }

        if (!array_key_exists('sidebarTopHtml', $moduleSettings) && !$this->isEmptyString($moduleSettings['sidebarIntroHtml'] ?? null)) {
            $settings['sidebarTopHtml'] = $moduleSettings['sidebarIntroHtml'];
        }

        $settings['eventsFutureDays'] = max(1, (int)$settings['eventsFutureDays']);
        $settings['eventsLimit'] = max(1, (int)$settings['eventsLimit']);
        $settings['eventsPaginationEnabled'] = (bool)$settings['eventsPaginationEnabled'];
        $settings['maxEventDescriptionLength'] = max(1, (int)$settings['maxEventDescriptionLength']);
        $settings['eventsPageParam'] = (string)$settings['eventsPageParam'];

        $schemaVersion = 0;
        if (array_key_exists('tilesSchemaVersion', $moduleSettings)) {
            $schemaVersion = (int)$moduleSettings['tilesSchemaVersion'];
        }
        if (array_key_exists('tilesSchemaVersion', $overrides)) {
            $schemaVersion = (int)$overrides['tilesSchemaVersion'];
        }
        $settings['tilesSchemaVersion'] = $schemaVersion;
        $normalizedTiles = $this->decodeTilesSetting(
            $settings['tiles'],
            (string)$settings['placeholderImageUrl'],
            (string)$settings['placeholderIconUrl'],
            $schemaVersion
        );

        $settings['tiles'] = $this->buildTileCardViewModels(
            $normalizedTiles,
            (string)$settings['placeholderImageUrl'],
            (string)$settings['placeholderIconUrl']
        );

        $funnelSchemaVersion = 0;
        if (array_key_exists('funnelTilesSchemaVersion', $moduleSettings)) {
            $funnelSchemaVersion = (int)$moduleSettings['funnelTilesSchemaVersion'];
        }
        if (array_key_exists('funnelTilesSchemaVersion', $overrides)) {
            $funnelSchemaVersion = (int)$overrides['funnelTilesSchemaVersion'];
        }
        $settings['funnelTilesSchemaVersion'] = $funnelSchemaVersion;
        $normalizedFunnelTiles = $this->decodeFunnelTilesSetting(
            $settings['funnelTiles'],
            (string)$settings['placeholderImageUrl'],
            (string)$settings['placeholderIconUrl'],
            $funnelSchemaVersion
        );
        $settings['funnelTiles'] = $this->buildTileCardViewModels(
            $normalizedFunnelTiles,
            (string)$settings['placeholderImageUrl'],
            (string)$settings['placeholderIconUrl']
        );

        return $settings;
    }

    public function loadUpcomingEvents(array $settings): array
    {
        $events = [];
        $eventsError = null;
        $eventsTotalCount = 0;
        $eventsTotalPages = 1;
        $currentEventsPage = 1;
        $previousEventsPageUrl = null;
        $nextEventsPageUrl = null;
        $hasEventPagination = false;
        $eventTopicsByContentId = [];

        $pageParam = $settings['eventsPageParam'] ?? 'eventsPage';
        $futureDays = max(1, (int)($settings['eventsFutureDays'] ?? 365));
        $pageSize = max(1, (int)($settings['eventsLimit'] ?? 5));
        $paginationEnabled = !empty($settings['eventsPaginationEnabled']);

        if (Yii::$app && Yii::$app->request) {
            $requestedPage = filter_var(Yii::$app->request->get($pageParam, 1), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($requestedPage !== false) {
                $currentEventsPage = (int)$requestedPage;
            }
        }

        try {
            if (!class_exists('\\humhub\\modules\\calendar\\models\\CalendarEntry')) {
                throw new \RuntimeException('CalendarEntry-Modell nicht gefunden.');
            }

            $now = date('Y-m-d H:i:s');
            $futureEnd = date('Y-m-d H:i:s', strtotime('+' . $futureDays . ' days', strtotime($now)));

            $eventsQuery = \humhub\modules\calendar\models\CalendarEntry::find()
                ->joinWith('content')
                ->where(['>=', 'start_datetime', $now])
                ->andWhere(['<=', 'start_datetime', $futureEnd]);

            $eventsTotalCount = (int)(clone $eventsQuery)->count();

            if ($paginationEnabled) {
                $eventsTotalPages = max(1, (int)ceil($eventsTotalCount / $pageSize));
                $currentEventsPage = min($currentEventsPage, $eventsTotalPages);
                $offset = ($currentEventsPage - 1) * $pageSize;
                $events = $eventsQuery->orderBy(['start_datetime' => SORT_ASC])->offset($offset)->limit($pageSize)->all();
                $hasEventPagination = $eventsTotalPages > 1;

                if ($hasEventPagination && $currentEventsPage > 1) {
                    $previousEventsPageUrl = $this->buildPageUrl($currentEventsPage - 1, $pageParam);
                }
                if ($hasEventPagination && $currentEventsPage < $eventsTotalPages) {
                    $nextEventsPageUrl = $this->buildPageUrl($currentEventsPage + 1, $pageParam);
                }
            } else {
                $events = $eventsQuery->orderBy(['start_datetime' => SORT_ASC])->limit($pageSize)->all();
            }

            $eventContentIds = [];
            foreach ($events as $event) {
                $eventContentId = $this->readValue($event, 'content_id');
                if (!$eventContentId && is_object($event) && isset($event->content) && is_object($event->content)) {
                    $eventContentId = $this->readValue($event->content, 'id');
                }
                if ($eventContentId) {
                    $eventContentIds[] = (int)$eventContentId;
                }
            }
            $eventContentIds = array_values(array_unique(array_filter($eventContentIds)));

            if (!empty($eventContentIds)) {
                $topicRows = (new Query())
                    ->select(['content_tag_relation.content_id', 'content_tag.name'])
                    ->from('content_tag_relation')
                    ->innerJoin('content_tag', 'content_tag.id = content_tag_relation.tag_id')
                    ->where(['content_tag_relation.content_id' => $eventContentIds, 'content_tag.module_id' => 'topic'])
                    ->orderBy(['content_tag.sort_order' => SORT_ASC, 'content_tag.name' => SORT_ASC])
                    ->all();

                foreach ($topicRows as $topicRow) {
                    $contentId = isset($topicRow['content_id']) ? (int)$topicRow['content_id'] : 0;
                    $topicName = $this->normalizeText($topicRow['name'] ?? '');
                    if ($contentId > 0 && $topicName !== '') {
                        if (!isset($eventTopicsByContentId[$contentId])) {
                            $eventTopicsByContentId[$contentId] = [];
                        }
                        $eventTopicsByContentId[$contentId][] = $topicName;
                    }
                }
                foreach ($eventTopicsByContentId as $contentId => $labels) {
                    $eventTopicsByContentId[$contentId] = array_values(array_unique($labels));
                }
            }
        } catch (\Throwable $e) {
            $eventsError = $e->getMessage();
        }

        return [
            'events' => $events,
            'eventsError' => $eventsError,
            'eventsTotalCount' => $eventsTotalCount,
            'eventsTotalPages' => $eventsTotalPages,
            'currentEventsPage' => $currentEventsPage,
            'hasEventPagination' => $hasEventPagination,
            'previousEventsPageUrl' => $previousEventsPageUrl,
            'nextEventsPageUrl' => $nextEventsPageUrl,
            'eventTopicsByContentId' => $eventTopicsByContentId,
        ];
    }

    public function buildPageUrl(int $pageNumber, string $pageParamName = 'eventsPage', string $anchor = 'alexhub-events-section'): string
    {
        $pageNumber = max(1, $pageNumber);
        $queryParams = Yii::$app && Yii::$app->request ? Yii::$app->request->queryParams : [];
        if ($pageNumber === 1) {
            unset($queryParams[$pageParamName]);
        } else {
            $queryParams[$pageParamName] = $pageNumber;
        }

        $url = Url::current($queryParams);

        return $anchor !== '' ? $url . '#' . rawurlencode($anchor) : $url;
    }

    private function buildTileCardViewModels(array $tiles, string $placeholderImageUrl, string $placeholderIconUrl): array
    {
        $cards = [];

        foreach ($tiles as $tile) {
            $sourceMode = (string)($tile['sourceMode'] ?? 'curated');
            if ($sourceMode === 'space') {
                $cards[] = $this->buildSpaceTileCardViewModel($tile, $placeholderImageUrl, $placeholderIconUrl);
            } elseif ($sourceMode === 'funnel') {
                $cards[] = $this->buildFunnelTileCardViewModel($tile, $placeholderImageUrl, $placeholderIconUrl);
            } else {
                $cards[] = $this->buildCuratedTileCardViewModel($tile, $placeholderImageUrl, $placeholderIconUrl);
            }
        }

        return $cards;
    }

    private function buildCuratedTileCardViewModel(array $tile, string $placeholderImageUrl, string $placeholderIconUrl): array
    {
        $title = $this->normalizeText($tile['title'] ?? '');
        $subtitle = $this->truncateText($this->normalizeText($tile['subtitle'] ?? ''), 165);
        $url = trim((string)($tile['url'] ?? ''));

        return [
            'sourceMode' => 'curated',
            'title' => $title !== '' ? $title : 'Card',
            'subtitle' => $subtitle,
            'url' => $url,
            'isClickable' => $url !== '',
            'headerImageUrl' => $this->resolveTileImageByKeys($tile, 'headerImageFileId', 'headerImageUrl', $placeholderImageUrl),
            'iconImageUrl' => $this->resolveTileImageByKeys($tile, 'iconImageFileId', 'iconImageUrl', $placeholderIconUrl),
            'iconText' => '',
            'showMemberCount' => false,
            'memberCount' => null,
        ];
    }

    private function buildFunnelTileCardViewModel(array $tile, string $placeholderImageUrl, string $placeholderIconUrl): array
    {
        $title = $this->normalizeText($tile['title'] ?? '');
        $subtitle = $this->truncateText($this->normalizeText($tile['subtitle'] ?? ''), 165);
        $url = Url::to(['/alexhubwelcome/default/funnel']);

        return [
            'sourceMode' => 'funnel',
            'title' => $title !== '' ? $title : 'Card',
            'subtitle' => $subtitle,
            'url' => $url,
            'isClickable' => true,
            'headerImageUrl' => $this->resolveTileImageByKeys($tile, 'headerImageFileId', 'headerImageUrl', $placeholderImageUrl),
            'iconImageUrl' => $this->resolveTileImageByKeys($tile, 'iconImageFileId', 'iconImageUrl', $placeholderIconUrl),
            'iconText' => '',
            'showMemberCount' => false,
            'memberCount' => null,
        ];
    }

    private function buildSpaceTileCardViewModel(array $tile, string $placeholderImageUrl, string $placeholderIconUrl): array
    {
        $space = $this->loadSpaceById($tile['spaceId'] ?? null);
        if (!is_object($space)) {
            $fallbackTitle = $this->normalizeText($tile['title'] ?? 'Space');
            if ($fallbackTitle === '') {
                $fallbackTitle = 'Space';
            }

            return [
                'sourceMode' => 'space',
                'title' => $fallbackTitle,
                'subtitle' => 'Space not available.',
                'url' => '',
                'isClickable' => false,
                'headerImageUrl' => $placeholderImageUrl,
                'iconImageUrl' => '',
                'iconText' => $this->buildInitials($fallbackTitle),
                'showMemberCount' => false,
                'memberCount' => null,
            ];
        }

        $title = $this->extractSpaceName($space);
        if ($title === '') {
            $title = 'Space';
        }

        $subtitle = $this->truncateText($this->extractSpaceDescription($space), 165);
        $url = $this->extractSpaceUrl($space);
        $headerImageUrl = $this->extractSpaceHeaderImageUrl($space, $placeholderImageUrl);
        $iconImageUrl = $this->extractSpaceIconImageUrl($space);
        $memberCount = $this->extractSpaceMemberCount($space);

        return [
            'sourceMode' => 'space',
            'title' => $title,
            'subtitle' => $subtitle,
            'url' => $url,
            'isClickable' => $url !== '',
            'headerImageUrl' => $headerImageUrl,
            'iconImageUrl' => $iconImageUrl,
            'iconText' => $iconImageUrl === '' ? $this->buildInitials($title) : '',
            'showMemberCount' => $memberCount !== null,
            'memberCount' => $memberCount,
        ];
    }

    private function getDefaultTiles(string $placeholderImageUrl, string $placeholderIconUrl): array
    {
        return [
            [
                'sourceMode' => 'curated',
                'spaceId' => null,
                'title' => 'Methoden & Praxis',
                'subtitle' => 'Umfangreiche Toolbox fur interkulturelle Bildung und digitale Formate.',
                'url' => '/s/methoden-praxis',
                'headerImageUrl' => $placeholderImageUrl,
                'headerImageFileId' => '',
                'iconImageUrl' => $placeholderIconUrl,
                'iconImageFileId' => '',
            ],
            [
                'sourceMode' => 'curated',
                'spaceId' => null,
                'title' => 'Projektplanung & Qualitat',
                'subtitle' => 'Alles rund um gute und partnerschaftliche Projektplanung.',
                'url' => '/s/projektplanung-qualitaet',
                'headerImageUrl' => $placeholderImageUrl,
                'headerImageFileId' => '',
                'iconImageUrl' => $placeholderIconUrl,
                'iconImageFileId' => '',
            ],
            [
                'sourceMode' => 'curated',
                'spaceId' => null,
                'title' => 'Landerwissen & Fachbeitrage',
                'subtitle' => 'Partnerregionen, Bildungskooperationen und aktuelle Fachthemen.',
                'url' => '/s/laenderwissen',
                'headerImageUrl' => $placeholderImageUrl,
                'headerImageFileId' => '',
                'iconImageUrl' => $placeholderIconUrl,
                'iconImageFileId' => '',
            ],
            [
                'sourceMode' => 'funnel',
                'spaceId' => null,
                'title' => 'Austausch & Vernetzung',
                'subtitle' => 'Impulse fur Begegnung, Kooperation und gemeinsame Entwicklung.',
                'url' => '',
                'headerImageUrl' => $placeholderImageUrl,
                'headerImageFileId' => '',
                'iconImageUrl' => $placeholderIconUrl,
                'iconImageFileId' => '',
            ],
        ];
    }

    private function getDefaultFunnelTile(string $placeholderImageUrl, string $placeholderIconUrl): array
    {
        return [
            'sourceMode' => 'curated',
            'spaceId' => null,
            'title' => '',
            'subtitle' => '',
            'url' => '',
            'headerImageUrl' => $placeholderImageUrl,
            'headerImageFileId' => '',
            'iconImageUrl' => $placeholderIconUrl,
            'iconImageFileId' => '',
        ];
    }

    private function normalizeTiles($tiles, string $placeholderImageUrl, string $placeholderIconUrl): array
    {
        $defaultTiles = $this->getDefaultTiles($placeholderImageUrl, $placeholderIconUrl);
        $tiles = is_array($tiles) ? array_values($tiles) : [];
        $result = [];

        for ($i = 0; $i < self::HOMEPAGE_TILE_COUNT; $i++) {
            $tile = isset($tiles[$i]) && is_array($tiles[$i]) ? $tiles[$i] : [];
            $defaults = $defaultTiles[$i];

            $sourceMode = trim((string)($tile['sourceMode'] ?? $defaults['sourceMode']));
            if (!in_array($sourceMode, ['space', 'curated', 'funnel'], true)) {
                $sourceMode = 'curated';
            }

            $spaceId = filter_var($tile['spaceId'] ?? $defaults['spaceId'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

            $result[] = [
                'sourceMode' => $sourceMode,
                'spaceId' => $spaceId !== false ? (int)$spaceId : null,
                'title' => $this->normalizeText($tile['title'] ?? $defaults['title']),
                'subtitle' => $this->normalizeText($tile['subtitle'] ?? $defaults['subtitle']),
                'url' => trim((string)($tile['url'] ?? $defaults['url'])),
                'headerImageUrl' => trim((string)($tile['headerImageUrl'] ?? $defaults['headerImageUrl'])),
                'headerImageFileId' => trim((string)($tile['headerImageFileId'] ?? $defaults['headerImageFileId'])),
                'iconImageUrl' => trim((string)($tile['iconImageUrl'] ?? $defaults['iconImageUrl'])),
                'iconImageFileId' => trim((string)($tile['iconImageFileId'] ?? $defaults['iconImageFileId'])),
            ];
        }

        return $result;
    }

    private function normalizeFunnelTiles($tiles, string $placeholderImageUrl, string $placeholderIconUrl): array
    {
        if (!is_array($tiles)) {
            return [];
        }

        $defaults = $this->getDefaultFunnelTile($placeholderImageUrl, $placeholderIconUrl);
        $result = [];

        foreach (array_values($tiles) as $tile) {
            if (!is_array($tile)) {
                continue;
            }

            $sourceMode = trim((string)($tile['sourceMode'] ?? $defaults['sourceMode']));
            if (!in_array($sourceMode, ['space', 'curated', 'funnel'], true)) {
                $sourceMode = 'curated';
            }

            $spaceId = filter_var($tile['spaceId'] ?? $defaults['spaceId'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

            $result[] = [
                'sourceMode' => $sourceMode,
                'spaceId' => $spaceId !== false ? (int)$spaceId : null,
                'title' => $this->normalizeText($tile['title'] ?? $defaults['title']),
                'subtitle' => $this->normalizeText($tile['subtitle'] ?? $defaults['subtitle']),
                'url' => trim((string)($tile['url'] ?? $defaults['url'])),
                'headerImageUrl' => trim((string)($tile['headerImageUrl'] ?? $defaults['headerImageUrl'])),
                'headerImageFileId' => trim((string)($tile['headerImageFileId'] ?? $defaults['headerImageFileId'])),
                'iconImageUrl' => trim((string)($tile['iconImageUrl'] ?? $defaults['iconImageUrl'])),
                'iconImageFileId' => trim((string)($tile['iconImageFileId'] ?? $defaults['iconImageFileId'])),
            ];
        }

        return $result;
    }

    private function decodeTilesSetting($rawTiles, string $placeholderImageUrl, string $placeholderIconUrl, int $schemaVersion): array
    {
        if ($schemaVersion !== self::TILES_SCHEMA_VERSION) {
            return $this->normalizeTiles([], $placeholderImageUrl, $placeholderIconUrl);
        }

        if (is_array($rawTiles)) {
            return $this->normalizeTiles($rawTiles, $placeholderImageUrl, $placeholderIconUrl);
        }

        if (is_string($rawTiles)) {
            $trimmed = trim($rawTiles);

            if ($trimmed !== '') {
                $decoded = json_decode($trimmed, true);

                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                    return $this->normalizeTiles($decoded, $placeholderImageUrl, $placeholderIconUrl);
                }

                $unserialized = @unserialize($trimmed);

                if (is_array($unserialized)) {
                    return $this->normalizeTiles($unserialized, $placeholderImageUrl, $placeholderIconUrl);
                }
            }
        }

        return $this->normalizeTiles([], $placeholderImageUrl, $placeholderIconUrl);
    }

    private function decodeFunnelTilesSetting($rawTiles, string $placeholderImageUrl, string $placeholderIconUrl, int $schemaVersion): array
    {
        if ($schemaVersion !== self::FUNNEL_TILES_SCHEMA_VERSION) {
            return $this->normalizeFunnelTiles([], $placeholderImageUrl, $placeholderIconUrl);
        }

        if (is_array($rawTiles)) {
            return $this->normalizeFunnelTiles($rawTiles, $placeholderImageUrl, $placeholderIconUrl);
        }

        if (is_string($rawTiles)) {
            $trimmed = trim($rawTiles);

            if ($trimmed !== '') {
                $decoded = json_decode($trimmed, true);

                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                    return $this->normalizeFunnelTiles($decoded, $placeholderImageUrl, $placeholderIconUrl);
                }

                $unserialized = @unserialize($trimmed);

                if (is_array($unserialized)) {
                    return $this->normalizeFunnelTiles($unserialized, $placeholderImageUrl, $placeholderIconUrl);
                }
            }
        }

        return $this->normalizeFunnelTiles([], $placeholderImageUrl, $placeholderIconUrl);
    }

    private function resolveTileImageByKeys(array $tile, string $fileIdKey, string $urlKey, string $placeholder): string
    {
        $imageUrl = '';
        $imageFileId = $tile[$fileIdKey] ?? null;

        if ($imageFileId !== null && $imageFileId !== '') {
            $imageUrl = $this->resolveImageUrlFromFileId($imageFileId);
        }

        if ($imageUrl === '') {
            $rawImageUrl = trim((string)($tile[$urlKey] ?? ''));
            if ($rawImageUrl !== '') {
                $imageUrl = $rawImageUrl;
            }
        }

        if ($imageUrl === '') {
            $imageUrl = $placeholder;
        }

        return $imageUrl;
    }

    private function resolveImageUrlFromFileId($imageFileId): string
    {
        if (is_string($imageFileId)) {
            $trimmed = trim($imageFileId);
            if ($trimmed === '') {
                return '';
            }
            if (preg_match('/^https?:\/\//i', $trimmed) || strpos($trimmed, '/') === 0 || str_starts_with($trimmed, 'data:image/')) {
                return $trimmed;
            }
        }

        if (!is_numeric($imageFileId)) {
            return '';
        }

        $fileClass = '\\humhub\\modules\\file\\models\\File';
        if (!class_exists($fileClass)) {
            return '';
        }

        try {
            $file = $fileClass::findOne((int)$imageFileId);
            if (!is_object($file)) {
                return '';
            }
            foreach (['getUrl', 'getFileUrl'] as $methodName) {
                if (method_exists($file, $methodName)) {
                    try {
                        $url = $file->$methodName();
                        if (is_string($url) && trim($url) !== '') {
                            return $url;
                        }
                    } catch (\Throwable $e) {
                    }
                }
            }
            if (isset($file->url) && is_string($file->url) && trim($file->url) !== '') {
                return $file->url;
            }
        } catch (\Throwable $e) {
        }

        return '';
    }

    private function loadSpaceById($spaceId)
    {
        $spaceClass = '\\humhub\\modules\\space\\models\\Space';
        if (!class_exists($spaceClass)) {
            return null;
        }

        $spaceId = filter_var($spaceId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($spaceId === false) {
            return null;
        }

        try {
            return $spaceClass::findOne((int)$spaceId);
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function extractSpaceName($space): string
    {
        $value = $this->readValue($space, 'name');
        if ($value !== null) {
            return $this->normalizeText($value);
        }

        foreach (['getDisplayName', 'getName'] as $methodName) {
            if (is_object($space) && method_exists($space, $methodName)) {
                try {
                    return $this->normalizeText($space->$methodName());
                } catch (\Throwable $e) {
                }
            }
        }

        return '';
    }

    private function extractSpaceDescription($space): string
    {
        foreach (['description', 'about'] as $key) {
            $value = $this->readValue($space, $key);
            if (!$this->isEmptyString($value)) {
                return $this->normalizeText($value);
            }
        }

        if (is_object($space) && isset($space->content) && is_object($space->content)) {
            foreach (['description', 'about'] as $key) {
                $value = $this->readValue($space->content, $key);
                if (!$this->isEmptyString($value)) {
                    return $this->normalizeText($value);
                }
            }
        }

        foreach (['getDescription', 'getAbout'] as $methodName) {
            if (is_object($space) && method_exists($space, $methodName)) {
                try {
                    $value = $space->$methodName();
                    if (!$this->isEmptyString($value)) {
                        return $this->normalizeText($value);
                    }
                } catch (\Throwable $e) {
                }
            }
        }

        return '';
    }

    private function extractSpaceUrl($space): string
    {
        if (is_object($space) && method_exists($space, 'getUrl')) {
            try {
                $urlValue = $space->getUrl();
                if (is_array($urlValue)) {
                    return Url::to($urlValue);
                }
                if (is_string($urlValue) && trim($urlValue) !== '') {
                    return trim($urlValue);
                }
            } catch (\Throwable $e) {
            }
        }

        $url = $this->readValue($space, 'url');
        if (is_string($url) && trim($url) !== '') {
            return trim($url);
        }

        return '';
    }

    private function extractSpaceHeaderImageUrl($space, string $placeholderImageUrl): string
    {
        $headerCandidates = [
            $this->readValue($space, 'headerImage'),
            $this->readValue($space, 'bannerImage'),
            $this->readValue($space, 'profileBannerImage'),
            $this->callMethodIfExists($space, 'getHeaderImage'),
            $this->callMethodIfExists($space, 'getBannerImage'),
            $this->callMethodIfExists($space, 'getProfileBannerImage'),
            $this->callMethodIfExists($space, 'getHeaderImageUrl'),
            $this->callMethodIfExists($space, 'getBannerImageUrl'),
            $this->callMethodIfExists($space, 'getProfileBannerImageUrl'),
        ];

        foreach ($headerCandidates as $candidate) {
            $url = $this->extractImageUrl($candidate);
            if ($url !== '') {
                return $url;
            }
        }

        $profileImage = $this->extractSpaceIconImageUrl($space);
        if ($profileImage !== '') {
            return $profileImage;
        }

        return $placeholderImageUrl;
    }

    private function extractSpaceIconImageUrl($space): string
    {
        $iconCandidates = [
            $this->readValue($space, 'profileImage'),
            $this->callMethodIfExists($space, 'getProfileImage'),
            $this->callMethodIfExists($space, 'getProfileImageUrl'),
            $this->callMethodIfExists($space, 'getImage'),
            $this->callMethodIfExists($space, 'getImageUrl'),
        ];

        foreach ($iconCandidates as $candidate) {
            $url = $this->extractImageUrl($candidate);
            if ($url !== '') {
                return $url;
            }
        }

        return '';
    }

    private function extractSpaceMemberCount($space): ?int
    {
        foreach (['memberCount', 'membersCount', 'users_count'] as $propertyName) {
            $value = $this->readValue($space, $propertyName);
            if (is_numeric($value)) {
                return max(0, (int)$value);
            }
        }

        foreach (['getMemberCount', 'countMembers'] as $methodName) {
            if (is_object($space) && method_exists($space, $methodName)) {
                try {
                    $count = $space->$methodName();
                    if (is_numeric($count)) {
                        return max(0, (int)$count);
                    }
                } catch (\Throwable $e) {
                }
            }
        }

        foreach (['getMemberships', 'getMembershipQuery', 'getMembers'] as $methodName) {
            if (is_object($space) && method_exists($space, $methodName)) {
                try {
                    $query = $space->$methodName();
                    if (is_object($query) && method_exists($query, 'count')) {
                        return max(0, (int)$query->count());
                    }
                } catch (\Throwable $e) {
                }
            }
        }

        return null;
    }

    private function extractImageUrl($value): string
    {
        if ($value === null) {
            return '';
        }

        if (is_string($value)) {
            $trimmed = trim($value);
            if ($trimmed !== '') {
                return $trimmed;
            }
            return '';
        }

        if (is_array($value)) {
            foreach (['url', 'src', 0] as $key) {
                if (isset($value[$key])) {
                    $url = $this->extractImageUrl($value[$key]);
                    if ($url !== '') {
                        return $url;
                    }
                }
            }

            return '';
        }

        if (is_object($value)) {
            foreach (['url', 'src'] as $propertyName) {
                if (isset($value->$propertyName) && is_string($value->$propertyName) && trim($value->$propertyName) !== '') {
                    return trim($value->$propertyName);
                }
            }

            foreach (['getUrl', 'getFileUrl', 'getAbsoluteUrl'] as $methodName) {
                if (method_exists($value, $methodName)) {
                    try {
                        $url = $value->$methodName();
                        if (is_string($url) && trim($url) !== '') {
                            return trim($url);
                        }
                    } catch (\Throwable $e) {
                    }
                }
            }
        }

        return '';
    }

    private function callMethodIfExists($object, string $methodName)
    {
        if (!is_object($object) || !method_exists($object, $methodName)) {
            return null;
        }

        try {
            return $object->$methodName();
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function buildInitials(string $text): string
    {
        $text = $this->normalizeText($text);
        if ($text === '') {
            return '?';
        }

        $parts = preg_split('/\s+/', $text);
        if (!is_array($parts) || empty($parts)) {
            return '?';
        }

        $letters = '';
        foreach ($parts as $part) {
            if ($part === '') {
                continue;
            }

            $letters .= function_exists('mb_substr') ? mb_substr($part, 0, 1, 'UTF-8') : substr($part, 0, 1);
            if ((function_exists('mb_strlen') ? mb_strlen($letters, 'UTF-8') : strlen($letters)) >= 2) {
                break;
            }
        }

        if ($letters === '') {
            return '?';
        }

        return function_exists('mb_strtoupper') ? mb_strtoupper($letters, 'UTF-8') : strtoupper($letters);
    }

    private function truncateText(string $text, int $maxLength): string
    {
        $maxLength = max(1, $maxLength);
        if ($text === '') {
            return '';
        }

        if (function_exists('mb_strlen') && function_exists('mb_substr')) {
            if (mb_strlen($text, 'UTF-8') <= $maxLength) {
                return $text;
            }

            return rtrim(mb_substr($text, 0, $maxLength, 'UTF-8')) . '...';
        }

        if (strlen($text) <= $maxLength) {
            return $text;
        }

        return rtrim(substr($text, 0, $maxLength)) . '...';
    }

    private function getDefaultPlaceholderImageUrl(): string
    {
        $settingsClass = '\\humhub\\modules\\alexhubwelcome\\models\\WelcomeSettings';

        if (class_exists($settingsClass) && defined($settingsClass . '::DEFAULT_PLACEHOLDER_IMAGE_URL')) {
            /** @var string $url */
            $url = constant($settingsClass . '::DEFAULT_PLACEHOLDER_IMAGE_URL');
            return $url;
        }

        return 'data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22600%22 height=%22340%22 viewBox=%220 0 600 340%22%3E%3Crect width=%22600%22 height=%22340%22 fill=%22%23e9eef2%22/%3E%3Ctext x=%2250%25%22 y=%2250%25%22 dominant-baseline=%22middle%22 text-anchor=%22middle%22 font-family=%22Arial,Helvetica,sans-serif%22 font-size=%2230%22 fill=%22%23707b86%22%3EPlaceholder%3C/text%3E%3C/svg%3E';
    }

    private function getDefaultPlaceholderIconUrl(): string
    {
        $settingsClass = '\\humhub\\modules\\alexhubwelcome\\models\\WelcomeSettings';

        if (class_exists($settingsClass) && defined($settingsClass . '::DEFAULT_PLACEHOLDER_ICON_URL')) {
            /** @var string $url */
            $url = constant($settingsClass . '::DEFAULT_PLACEHOLDER_ICON_URL');
            return $url;
        }

        return 'data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22120%22 height=%22120%22 viewBox=%220 0 120 120%22%3E%3Crect width=%22120%22 height=%22120%22 rx=%2214%22 ry=%2214%22 fill=%22%23344f6b%22/%3E%3Ctext x=%2250%25%22 y=%2254%25%22 dominant-baseline=%22middle%22 text-anchor=%22middle%22 font-family=%22Arial,Helvetica,sans-serif%22 font-size=%2234%22 fill=%22%23ffffff%22%3E%3F%3C/text%3E%3C/svg%3E';
    }

    private function readSettingsSource(): array
    {
        $settings = [];
        $module = null;

        if (Yii::$app && method_exists(Yii::$app, 'getModule')) {
            try {
                $module = Yii::$app->getModule('alexhubwelcome');
            } catch (\Throwable $e) {
                $module = null;
            }
        }

        if (is_object($module)) {
            if (isset($module->settings)) {
                $settings = $this->readSourceObject($module->settings);
            } elseif (method_exists($module, 'getSettings')) {
                try {
                    $settings = $this->readSourceObject($module->getSettings());
                } catch (\Throwable $e) {
                }
            }
        }

        if (Yii::$app && isset(Yii::$app->params['alexhubwelcome']) && is_array(Yii::$app->params['alexhubwelcome'])) {
            $settings = array_replace_recursive($settings, Yii::$app->params['alexhubwelcome']);
        }

        return $settings;
    }

    private function readSourceObject($source): array
    {
        if (is_array($source)) {
            return $source;
        }

        if (!is_object($source)) {
            return [];
        }

        $values = [];
        foreach ([
            'pageTitle',
            'mainTopHtml',
            'introHtml',
            'bottomHeadline',
            'mainBottomHtml',
            'bottomHtml',
            'sidebarTopHtml',
            'sidebarIntroHtml',
            'sidebarBottomHtml',
            'footerHtml',
            'eventsFutureDays',
            'eventsLimit',
            'eventsPaginationEnabled',
            'maxEventDescriptionLength',
            'eventsPageParam',
            'placeholderImageUrl',
            'placeholderIconUrl',
            'tilesSchemaVersion',
            'tiles',
            'funnelPageTitle',
            'funnelMainTopHtml',
            'funnelBottomHtml',
            'funnelTilesSchemaVersion',
            'funnelTiles',
        ] as $key) {
            $values[$key] = $this->readValue($source, $key);
        }

        return array_filter($values, static function ($value) {
            return $value !== null;
        });
    }

    private function readValue($source, string $key)
    {
        if (is_array($source) && array_key_exists($key, $source)) {
            return $source[$key];
        }
        if ($source instanceof \ArrayAccess && isset($source[$key])) {
            return $source[$key];
        }
        if (!is_object($source)) {
            return null;
        }
        foreach (['get', 'getValue', 'getSetting'] as $methodName) {
            if (method_exists($source, $methodName)) {
                try {
                    $value = $source->$methodName($key);
                    if ($value !== null) {
                        return $value;
                    }
                } catch (\Throwable $e) {
                }
            }
        }
        if (isset($source->$key)) {
            return $source->$key;
        }
        $getter = 'get' . str_replace(' ', '', ucwords(str_replace(['-', '_'], ' ', $key)));
        if (method_exists($source, $getter)) {
            try {
                return $source->$getter();
            } catch (\Throwable $e) {
            }
        }
        return null;
    }

    private function normalizeText($value): string
    {
        $text = trim(strip_tags((string)$value));
        $normalized = preg_replace('/\s+/u', ' ', $text);
        return $normalized !== null ? $normalized : $text;
    }

    private function isEmptyString($value): bool
    {
        return trim((string)$value) === '';
    }
}
