<?php

use humhub\modules\ui\icon\widgets\Icon;
use yii\helpers\Html;

if (!function_exists('alexHubTileEncode')) {
    function alexHubTileEncode($value)
    {
        return Html::encode((string)$value);
    }
}

if (!function_exists('alexHubTileNormalizeText')) {
    function alexHubTileNormalizeText($value)
    {
        $text = trim(strip_tags((string)$value));
        $normalized = preg_replace('/\s+/u', ' ', $text);
        return $normalized !== null ? $normalized : $text;
    }
}

$tiles = is_array($tiles ?? null) ? array_values($tiles) : [];
$columnClass = trim((string)($columnClass ?? 'col-sm-6 col-md-3'));
if ($columnClass === '') {
    $columnClass = 'col-sm-6 col-md-3';
}
?>
<style>
.alexhub-tile-col { margin-bottom: 12px; }
.alexhub-space-card {
    display: block;
    position: relative;
    background: #fff;
    border: 1px solid #e2e7ec;
    border-radius: 4px;
    overflow: hidden;
    min-height: 260px;
    color: inherit;
    text-decoration: none;
    box-shadow: 0 1px 0 rgba(0, 0, 0, 0.03);
}
.alexhub-space-card:hover,
.alexhub-space-card:focus {
    text-decoration: none;
    color: inherit;
    border-color: #c9d4de;
}
.alexhub-space-card.is-static { cursor: default; }
.alexhub-space-card-header {
    height: 86px;
    background: #dfe4e8;
    position: relative;
    overflow: hidden;
}
.alexhub-space-card-header img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.alexhub-space-card-icon {
    width: 64px;
    height: 64px;
    border-radius: 6px;
    border: 2px solid #fff;
    background: #30465d;
    color: #fff;
    position: absolute;
    top: 44px;
    left: 14px;
    z-index: 2;
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
    font-weight: 600;
    text-transform: uppercase;
}
.alexhub-space-card-icon img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}
.alexhub-space-card-body {
    padding: 30px 14px 14px;
}
.alexhub-space-card-title {
    font-size: 16px;
    line-height: 1.25;
    font-weight: 700;
    margin: 0 0 8px 0;
    color: #111;
}
.alexhub-space-card-subtitle {
    margin: 0;
    color: #51606d;
    font-size: 13px;
    line-height: 1.35;
}
.alexhub-space-card-members {
    position: absolute;
    top: 90px;
    right: 10px;
    color: #1ea8ca;
    font-size: 12px;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 4px;
}
</style>

<div class="row alexhub-section-spacer">
    <?php foreach ($tiles as $tile): ?>
        <?php
        $cardTitle = alexHubTileNormalizeText($tile['title'] ?? '');
        $cardSubtitle = alexHubTileNormalizeText($tile['subtitle'] ?? '');
        $cardHeaderImage = (string)($tile['headerImageUrl'] ?? '');
        $cardIconImage = (string)($tile['iconImageUrl'] ?? '');
        $cardIconText = alexHubTileNormalizeText($tile['iconText'] ?? '');
        $cardUrl = trim((string)($tile['url'] ?? ''));
        $hasMemberCount = !empty($tile['showMemberCount']) && array_key_exists('memberCount', $tile) && $tile['memberCount'] !== null;
        $memberCountValue = $hasMemberCount ? (int)$tile['memberCount'] : null;
        ?>
        <div class="<?php echo alexHubTileEncode($columnClass); ?> alexhub-tile-col">
            <?php if ($cardUrl !== ''): ?>
                <a class="alexhub-space-card" href="<?php echo alexHubTileEncode($cardUrl); ?>">
            <?php else: ?>
                <div class="alexhub-space-card is-static">
            <?php endif; ?>
                    <div class="alexhub-space-card-header">
                        <?php if ($cardHeaderImage !== ''): ?>
                            <img src="<?php echo alexHubTileEncode($cardHeaderImage); ?>" alt="<?php echo alexHubTileEncode($cardTitle !== '' ? $cardTitle : 'Tile'); ?>">
                        <?php endif; ?>
                    </div>
                    <?php if ($hasMemberCount): ?>
                        <span class="alexhub-space-card-members"><?php echo Icon::get('user'); ?><?php echo alexHubTileEncode((string)$memberCountValue); ?></span>
                    <?php endif; ?>
                    <span class="alexhub-space-card-icon">
                        <?php if ($cardIconImage !== ''): ?>
                            <img src="<?php echo alexHubTileEncode($cardIconImage); ?>" alt="<?php echo alexHubTileEncode($cardTitle !== '' ? $cardTitle : 'Icon'); ?>">
                        <?php else: ?>
                            <?php echo alexHubTileEncode($cardIconText !== '' ? $cardIconText : '?'); ?>
                        <?php endif; ?>
                    </span>
                    <div class="alexhub-space-card-body">
                        <h4 class="alexhub-space-card-title"><?php echo alexHubTileEncode($cardTitle !== '' ? $cardTitle : 'Untitled'); ?></h4>
                        <?php if ($cardSubtitle !== ''): ?>
                            <p class="alexhub-space-card-subtitle"><?php echo alexHubTileEncode($cardSubtitle); ?></p>
                        <?php endif; ?>
                    </div>
            <?php if ($cardUrl !== ''): ?>
                </a>
            <?php else: ?>
                </div>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>
