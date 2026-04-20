<?php

use yii\helpers\Html;

if (!function_exists('alexHubEncode')) {
    function alexHubEncode($value)
    {
        return Html::encode((string)$value);
    }
}

$pageData = [
    'pageTitle' => $pageTitle ?? '',
    'mainTopHtml' => $mainTopHtml ?? ($introHtml ?? ''),
    'mainBottomHtml' => $mainBottomHtml ?? ($bottomHtml ?? ''),
    'footerHtml' => $footerHtml ?? '',
    'tiles' => $tiles ?? [],
];
?>
<style>
.alexhub-welcome-page { margin: 8px auto 0; max-width: 1170px; padding: 0 15px; }
.alexhub-section-spacer { margin-top: 12px; }
.alexhub-welcome-page .card { margin-bottom: 0; border-color: #e6e9ec; box-shadow: none; background-color: #fff; }
.alexhub-welcome-page .card-body { padding: 12px 14px; background-color: #fff; }
.alexhub-footer-section { margin-top: 12px; }
</style>

<div class="alexhub-welcome-page">
    <div class="card">
        <div class="card-body">
            <?php if (trim((string)$pageData['pageTitle']) !== ''): ?>
                <h3 style="margin-top: 0;"><?php echo alexHubEncode($pageData['pageTitle']); ?></h3>
            <?php endif; ?>

            <?php echo $pageData['mainTopHtml']; ?>

            <?php echo $this->render('_tile-grid', [
                'tiles' => $pageData['tiles'],
                'columnClass' => 'col-sm-6 col-md-4',
            ]); ?>

            <?php if (trim((string)$pageData['mainBottomHtml']) !== ''): ?>
                <div class="alexhub-section-spacer">
                    <?php echo $pageData['mainBottomHtml']; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php if (trim((string)$pageData['footerHtml']) !== ''): ?>
        <div class="card alexhub-footer-section">
            <div class="card-body">
                <?php echo $pageData['footerHtml']; ?>
            </div>
        </div>
    <?php endif; ?>
</div>
