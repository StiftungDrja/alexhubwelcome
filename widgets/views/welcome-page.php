<?php

use yii\helpers\Html;

if (!function_exists('alexHubEncode')) {
    function alexHubEncode($value)
    {
        return Html::encode((string)$value);
    }
}

if (!function_exists('alexHubFormatDate')) {
    function alexHubFormatDate($dateString)
    {
        if (empty($dateString)) {
            return '';
        }

        $timestamp = strtotime($dateString);

        if (!$timestamp) {
            return alexHubEncode($dateString);
        }

        return date('d.m.Y, H:i', $timestamp);
    }
}

if (!function_exists('alexHubNormalizeText')) {
    function alexHubNormalizeText($value)
    {
        $text = trim(strip_tags((string)$value));
        $normalized = preg_replace('/\s+/u', ' ', $text);
        return $normalized !== null ? $normalized : $text;
    }
}

if (!function_exists('alexHubTruncateText')) {
    function alexHubTruncateText($value, $maxLength = 140)
    {
        $text = alexHubNormalizeText($value);
        $maxLength = max(1, (int)$maxLength);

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
}

if (!function_exists('alexHubCollectLabelsFromValue')) {
    function alexHubCollectLabelsFromValue($value)
    {
        $labels = [];

        if ($value === null || $value === '') {
            return $labels;
        }

        if (is_scalar($value)) {
            $label = alexHubNormalizeText($value);
            if ($label !== '') {
                $labels[] = $label;
            }
            return $labels;
        }

        if (is_array($value) || $value instanceof \Traversable) {
            foreach ($value as $item) {
                foreach (alexHubCollectLabelsFromValue($item) as $label) {
                    $labels[] = $label;
                }
            }
            return array_values(array_unique($labels));
        }

        if (is_object($value)) {
            foreach (['title', 'name', 'label'] as $propertyName) {
                if (isset($value->$propertyName)) {
                    $label = alexHubNormalizeText($value->$propertyName);
                    if ($label !== '') {
                        $labels[] = $label;
                        return array_values(array_unique($labels));
                    }
                }
            }

            foreach (['getTitle', 'getName', 'getLabel'] as $methodName) {
                if (method_exists($value, $methodName)) {
                    try {
                        $label = alexHubNormalizeText($value->$methodName());
                        if ($label !== '') {
                            $labels[] = $label;
                            return array_values(array_unique($labels));
                        }
                    } catch (\Throwable $e) {
                    }
                }
            }
        }

        return array_values(array_unique($labels));
    }
}

if (!function_exists('alexHubIsUsefulEventLabel')) {
    function alexHubIsUsefulEventLabel($label)
    {
        $label = alexHubNormalizeText($label);

        if ($label === '') {
            return false;
        }

        if (preg_match('/^\d+$/', $label)) {
            return false;
        }

        if (preg_match('/^#[0-9A-Fa-f]{3}([0-9A-Fa-f]{3})?$/', $label)) {
            return false;
        }

        if (strpos($label, '\\') !== false) {
            return false;
        }

        if (preg_match('/^[A-Za-z_\\\\]+$/', $label) && strpos($label, 'humhub') !== false) {
            return false;
        }

        $normalizedLowerLabel = function_exists('mb_strtolower') ? mb_strtolower($label, 'UTF-8') : strtolower($label);
        if ($normalizedLowerLabel === 'calendar') {
            return false;
        }

        return true;
    }
}

if (!function_exists('alexHubExtractEventLabels')) {
    function alexHubExtractEventLabels($event, array $candidates, $limit = null)
    {
        if (!is_object($event)) {
            return [];
        }

        foreach ($candidates as $candidate) {
            $value = null;
            if (isset($event->$candidate)) {
                $value = $event->$candidate;
            } elseif (method_exists($event, $candidate)) {
                try {
                    $value = $event->$candidate();
                } catch (\Throwable $e) {
                    $value = null;
                }
            }

            $candidateLabels = [];
            foreach (alexHubCollectLabelsFromValue($value) as $label) {
                if (alexHubIsUsefulEventLabel($label)) {
                    $candidateLabels[] = $label;
                }
            }

            $candidateLabels = array_values(array_unique($candidateLabels));
            if (empty($candidateLabels)) {
                continue;
            }

            if ($limit !== null) {
                $candidateLabels = array_slice($candidateLabels, 0, max(0, (int)$limit));
            }

            return $candidateLabels;
        }

        return [];
    }
}

if (!function_exists('alexHubExtractEventTopics')) {
    function alexHubExtractEventTopics($event, array $eventTopicsByContentId = [])
    {
        $eventContentId = 0;
        if (is_object($event) && isset($event->content_id)) {
            $eventContentId = (int)$event->content_id;
        } elseif (is_object($event) && isset($event->content) && is_object($event->content) && isset($event->content->id)) {
            $eventContentId = (int)$event->content->id;
        }

        if ($eventContentId > 0 && isset($eventTopicsByContentId[$eventContentId])) {
            return $eventTopicsByContentId[$eventContentId];
        }

        $topicCandidates = ['getTopics', 'topics', 'getTopicNames', 'topicNames', 'getTopicLabels', 'topicLabels'];
        $labels = alexHubExtractEventLabels($event, $topicCandidates);
        if (!empty($labels)) {
            return $labels;
        }

        if (is_object($event) && isset($event->content) && is_object($event->content)) {
            $content = $event->content;
            $topicClass = '\\humhub\\modules\\topic\\models\\Topic';

            if (class_exists($topicClass) && method_exists($content, 'getTags')) {
                try {
                    $topicLabels = [];
                    foreach (alexHubCollectLabelsFromValue($content->getTags($topicClass)) as $label) {
                        if (alexHubIsUsefulEventLabel($label)) {
                            $topicLabels[] = $label;
                        }
                    }
                    $topicLabels = array_values(array_unique($topicLabels));
                    if (!empty($topicLabels)) {
                        return $topicLabels;
                    }
                } catch (\Throwable $e) {
                }
            }

            return alexHubExtractEventLabels($content, $topicCandidates);
        }

        return [];
    }
}

$pageData = [
    'pageTitle' => $pageTitle ?? '',
    'mainTopHtml' => $mainTopHtml ?? ($introHtml ?? ''),
    'bottomHeadline' => $bottomHeadline ?? '',
    'mainBottomHtml' => $mainBottomHtml ?? ($bottomHtml ?? ''),
    'sidebarTopHtml' => $sidebarTopHtml ?? ($sidebarIntroHtml ?? ''),
    'sidebarBottomHtml' => $sidebarBottomHtml ?? '',
    'footerHtml' => $footerHtml ?? '',
    'tiles' => $tiles ?? [],
    'events' => $events ?? [],
    'eventsError' => $eventsError ?? null,
    'eventsTotalPages' => $eventsTotalPages ?? 1,
    'currentEventsPage' => $currentEventsPage ?? 1,
    'hasEventPagination' => $hasEventPagination ?? false,
    'previousEventsPageUrl' => $previousEventsPageUrl ?? null,
    'nextEventsPageUrl' => $nextEventsPageUrl ?? null,
    'eventTopicsByContentId' => $eventTopicsByContentId ?? [],
    'maxEventDescriptionLength' => $maxEventDescriptionLength ?? 140,
];

$showUserMapPanel = false;

try {
    if (\Yii::$app !== null && \Yii::$app->hasModule('usermap')) {
        $usermapModule = \Yii::$app->getModule('usermap');

        if (
            $usermapModule !== null
            && !\Yii::$app->user->isGuest
            && class_exists('\\humhub\\modules\\usermap\\widgets\\MapView')
        ) {
            $showUserMapPanel = true;
        }
    }
} catch (\Throwable $e) {
    $showUserMapPanel = false;
}
?>
<style>
/* ========================================================================== */
.alexhub-welcome-page { margin: 8px auto 0; max-width: 1170px; padding: 0 15px; }
.alexhub-section-spacer { margin-top: 12px; }
.alexhub-welcome-page .panel { margin-bottom: 0; border-color: #e6e9ec; box-shadow: none; }
.alexhub-welcome-page .panel-body { padding: 12px 14px; }
.alexhub-events-list { margin: 0; padding: 0; list-style: none; }
.alexhub-events-list li { display: flex; gap: 10px; align-items: flex-start; justify-content: space-between; padding: 0 0 8px 0; margin: 0 0 8px 0; border-bottom: 1px solid #edf0f2; }
.alexhub-events-list li:last-child { border-bottom: none; margin-bottom: 0; padding-bottom: 0; }
.alexhub-event-main { flex: 1 1 auto; min-width: 0; }
.alexhub-event-side { flex: 0 0 auto; min-width: 132px; max-width: 36%; text-align: right; }
.alexhub-event-title { font-weight: 600; }
.alexhub-event-title a { color: #21a1c4; text-decoration: none; }
.alexhub-event-title a:hover,
.alexhub-event-title a:focus { text-decoration: underline; }
.alexhub-event-date { color: #777; font-size: 12px; margin-top: 1px; white-space: nowrap; }
.alexhub-event-description { color: #666; font-size: 12px; line-height: 1.3; margin-top: 2px; }
.alexhub-event-meta { display: flex; flex-wrap: wrap; gap: 4px; margin-top: 5px; justify-content: flex-end; }
.alexhub-event-meta-badge { display: inline-block; padding: 2px 7px; border-radius: 10px; border: 1px solid #e6eaed; background: #f7f9fa; color: #6b7780; font-size: 11px; line-height: 1.25; }
.alexhub-event-meta-badge.is-category { background: #f4f8f2; color: #5d7b4c; border-color: #dce8d4; }
.alexhub-muted-note { color: #777; font-size: 13px; }
.alexhub-events-pagination { display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; margin-top: 15px; }
.alexhub-events-pagination-slot { flex: 1 1 88px; }
.alexhub-events-pagination-slot.is-center { text-align: center; }
.alexhub-events-pagination-slot.is-right { text-align: right; }
.alexhub-events-pagination-status { color: #777; font-size: 12px; }
.alexhub-events-pagination .btn { min-width: 88px; }
.alexhub-sidebar-map-placeholder .panel-body { padding: 10px 12px; }
.alexhub-footer-section { margin-top: 12px; }
.alexhub-footer-links { font-size: 13px; color: #555; }

@media (max-width: 767px) {
    .alexhub-welcome-page { padding: 0 10px; }
    .alexhub-events-list li { display: block; }
    .alexhub-event-side { min-width: 0; max-width: 100%; text-align: left; margin-top: 4px; }
    .alexhub-event-meta { justify-content: flex-start; }
}
</style>

<div class="alexhub-welcome-page">
    <div class="row">
        <div class="col-md-9">
            <div class="panel panel-default">
                <div class="panel-body">
                    <p><?php echo alexHubEncode($pageData['pageTitle']); ?></p>
                    <?php echo $pageData['mainTopHtml']; ?>
                    <?php echo $this->render('_tile-grid', [
                        'tiles' => $pageData['tiles'],
                        'columnClass' => 'col-sm-6 col-md-3',
                    ]); ?>

                    <div class="panel panel-default alexhub-section-spacer" id="alexhub-events-panel">
                        <div class="panel-body">
                            <h4>Aktuelle Termine</h4>

                            <?php if (!empty($pageData['events'])): ?>
                                <ul class="alexhub-events-list">
                                    <?php foreach ($pageData['events'] as $event): ?>
                                        <?php
                                        $title = is_object($event) && isset($event->title) ? $event->title : 'Termin';
                                        $dateValue = is_object($event) && isset($event->start_datetime) ? $event->start_datetime : null;
                                        $descriptionValue = '';

                                        if (is_object($event) && isset($event->description)) {
                                            $descriptionValue = $event->description;
                                        } elseif (is_object($event) && method_exists($event, 'getDescription')) {
                                            try {
                                                $descriptionValue = $event->getDescription();
                                            } catch (\Throwable $e) {
                                                $descriptionValue = '';
                                            }
                                        }

                                        $descriptionPreview = alexHubTruncateText($descriptionValue, $pageData['maxEventDescriptionLength']);
                                        $eventCategoryLabels = alexHubExtractEventLabels($event, ['eventType', 'getEventType', 'type', 'getType', 'eventCategory', 'getEventCategory', 'category', 'getCategory'], 1);
                                        $eventThemeLabels = alexHubExtractEventTopics($event, $pageData['eventTopicsByContentId']);
                                        $eventUrl = null;
                                        if (is_object($event) && method_exists($event, 'getUrl')) {
                                            try {
                                                $eventUrl = $event->getUrl();
                                            } catch (\Throwable $e) {
                                                $eventUrl = null;
                                            }
                                        }
                                        ?>
                                        <li>
                                            <div class="alexhub-event-main">
                                                <div class="alexhub-event-title">
                                                    <?php if (!empty($eventUrl)): ?>
                                                        <a href="<?php echo alexHubEncode($eventUrl); ?>"><?php echo alexHubEncode($title); ?></a>
                                                    <?php else: ?>
                                                        <?php echo alexHubEncode($title); ?>
                                                    <?php endif; ?>
                                                </div>
                                                <?php if ($descriptionPreview !== ''): ?>
                                                    <div class="alexhub-event-description"><?php echo alexHubEncode($descriptionPreview); ?></div>
                                                <?php endif; ?>
                                            </div>
                                            <div class="alexhub-event-side">
                                                <div class="alexhub-event-date"><?php echo alexHubEncode(alexHubFormatDate($dateValue)); ?></div>
                                                <?php if (!empty($eventCategoryLabels) || !empty($eventThemeLabels)): ?>
                                                    <div class="alexhub-event-meta">
                                                        <?php foreach ($eventCategoryLabels as $categoryLabel): ?>
                                                            <span class="alexhub-event-meta-badge is-category"><?php echo alexHubEncode($categoryLabel); ?></span>
                                                        <?php endforeach; ?>
                                                        <?php foreach ($eventThemeLabels as $themeLabel): ?>
                                                            <span class="alexhub-event-meta-badge"><?php echo alexHubEncode($themeLabel); ?></span>
                                                        <?php endforeach; ?>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>

                                <?php if (!empty($pageData['hasEventPagination'])): ?>
                                    <div class="alexhub-events-pagination">
                                        <div class="alexhub-events-pagination-slot">
                                            <?php if (!empty($pageData['previousEventsPageUrl'])): ?>
                                                <a class="btn btn-default btn-sm" href="<?php echo alexHubEncode($pageData['previousEventsPageUrl']); ?>">Neuere</a>
                                            <?php endif; ?>
                                        </div>
                                        <div class="alexhub-events-pagination-slot is-center">
                                            <div class="alexhub-events-pagination-status">Seite <?php echo alexHubEncode($pageData['currentEventsPage']); ?> von <?php echo alexHubEncode($pageData['eventsTotalPages']); ?></div>
                                        </div>
                                        <div class="alexhub-events-pagination-slot is-right">
                                            <?php if (!empty($pageData['nextEventsPageUrl'])): ?>
                                                <a class="btn btn-default btn-sm" href="<?php echo alexHubEncode($pageData['nextEventsPageUrl']); ?>">Weitere</a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            <?php else: ?>
                                <p class="alexhub-muted-note">Zurzeit sind keine kommenden Termine sichtbar.</p>
                                <?php if (!empty($pageData['eventsError'])): ?>
                                    <p class="alexhub-muted-note"><em>Hinweis:</em> <?php echo alexHubEncode($pageData['eventsError']); ?></p>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="alexhub-section-spacer">
                        <h4><?php echo alexHubEncode($pageData['bottomHeadline']); ?></h4>
                        <?php echo $pageData['mainBottomHtml']; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <?php if (trim((string)$pageData['sidebarTopHtml']) !== ''): ?>
                <div class="panel panel-default">
                    <div class="panel-body">
                        <?php echo $pageData['sidebarTopHtml']; ?>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($showUserMapPanel): ?>
                <div class="panel panel-default alexhub-section-spacer alexhub-sidebar-map-placeholder">
                    <div class="panel-body">
                        <?php echo \humhub\modules\usermap\widgets\MapView::widget([
                            'height' => '15em',
                            'showAsPanel' => false,
                        ]); ?>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (trim((string)$pageData['sidebarBottomHtml']) !== ''): ?>
                <div class="panel panel-default alexhub-section-spacer">
                    <div class="panel-body">
                        <?php echo $pageData['sidebarBottomHtml']; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php if (trim((string)$pageData['footerHtml']) !== ''): ?>
        <div class="panel panel-default alexhub-footer-section">
            <div class="panel-body">
                <?php echo $pageData['footerHtml']; ?>
            </div>
        </div>
    <?php endif; ?>
</div>
