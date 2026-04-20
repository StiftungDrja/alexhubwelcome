<?php

use humhub\modules\alexhubwelcome\assets\ConfigAssetBundle;
use humhub\modules\alexhubwelcome\forms\ConfigureForm;
use humhub\modules\alexhubwelcome\models\WelcomeSettings;
use humhub\modules\alexhubwelcome\Module;
use yii\helpers\Html;
use yii\widgets\ActiveForm;

/**
 * @var ConfigureForm $model
 * @var Module $module
 * @var array<int, string> $spaceOptions
 */

ConfigAssetBundle::register($this);

$formName = $model->formName();
$inputId = static function (string $name): string {
    return Html::getInputIdByName($name);
};
$fieldName = static function (int $tileIndex, string $field) use ($formName): string {
    return $formName . '[tiles][' . $tileIndex . '][' . $field . ']';
};
$headerUploadName = static function (int $tileIndex) use ($formName): string {
    return $formName . '[' . ConfigureForm::tileHeaderUploadPropertyName($tileIndex) . ']';
};
$iconUploadName = static function (int $tileIndex) use ($formName): string {
    return $formName . '[' . ConfigureForm::tileIconUploadPropertyName($tileIndex) . ']';
};
$modelHasProperty = static function (string $property) use ($model): bool {
    if (method_exists($model, 'canGetProperty')) {
        return $model->canGetProperty($property);
    }

    return property_exists($model, $property);
};
$modelValue = static function (string $property, $default = null) use ($model, $modelHasProperty) {
    if (!$modelHasProperty($property)) {
        return $default;
    }

    try {
        return $model->$property;
    } catch (\Throwable $e) {
        return $default;
    }
};
$placeholderHeaderUrl = WelcomeSettings::DEFAULT_PLACEHOLDER_IMAGE_URL;
$placeholderIconUrl = WelcomeSettings::DEFAULT_PLACEHOLDER_ICON_URL;

$normalizeFunnelTile = static function ($tile): array {
    $tile = is_array($tile) ? $tile : [];

    $sourceMode = (string)($tile['sourceMode'] ?? 'curated');
    if (!in_array($sourceMode, ['space', 'curated', 'funnel'], true)) {
        $sourceMode = 'curated';
    }

    $spaceId = filter_var($tile['spaceId'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

    return [
        'sourceMode' => $sourceMode,
        'spaceId' => $spaceId === false ? null : (int)$spaceId,
        'title' => trim((string)($tile['title'] ?? '')),
        'subtitle' => trim((string)($tile['subtitle'] ?? '')),
        'url' => trim((string)($tile['url'] ?? '')),
        'headerImageUrl' => trim((string)($tile['headerImageUrl'] ?? '')),
        'headerImageFileId' => trim((string)($tile['headerImageFileId'] ?? '')),
        'iconImageUrl' => trim((string)($tile['iconImageUrl'] ?? '')),
        'iconImageFileId' => trim((string)($tile['iconImageFileId'] ?? '')),
    ];
};
$resolvePreviewUrl = static function (array $tile, string $fileKey, string $urlKey, string $placeholder): string {
    $fileValue = trim((string)($tile[$fileKey] ?? ''));
    if ($fileValue !== '') {
        return $fileValue;
    }

    $urlValue = trim((string)($tile[$urlKey] ?? ''));
    if ($urlValue !== '') {
        return $urlValue;
    }

    return $placeholder;
};

$funnelTilesRaw = $modelValue('funnelTiles', []);
$funnelTilesRaw = is_array($funnelTilesRaw) ? array_values($funnelTilesRaw) : [];
$funnelTiles = [];
foreach ($funnelTilesRaw as $tile) {
    $funnelTiles[] = $normalizeFunnelTile($tile);
}
if (empty($funnelTiles)) {
    $funnelTiles[] = $normalizeFunnelTile([]);
}

$funnelPageTitle = (string)$modelValue('funnelPageTitle', '');
$funnelMainTopHtml = (string)$modelValue('funnelMainTopHtml', '');
$funnelBottomHtml = (string)$modelValue('funnelBottomHtml', '');

$renderFunnelRow = static function ($rowIndex, array $tile, bool $isTemplate = false) use (
    $formName,
    $inputId,
    $spaceOptions,
    $placeholderHeaderUrl,
    $placeholderIconUrl,
    $resolvePreviewUrl
): string {
    $templateIndex = '__index__';
    $indexToken = (string)$rowIndex;
    $labelSuffix = $isTemplate ? '__human_index__' : (string)(((int)$rowIndex) + 1);

    $fieldTemplate = static function (string $field) use ($formName, $templateIndex): string {
        return $formName . '[funnelTiles][' . $templateIndex . '][' . $field . ']';
    };
    $funnelFieldName = static function (string $field) use ($formName, $indexToken): string {
        return $formName . '[funnelTiles][' . $indexToken . '][' . $field . ']';
    };
    $headerUploadTemplate = $formName . '[funnelTileHeaderUploads][' . $templateIndex . ']';
    $headerUploadName = $formName . '[funnelTileHeaderUploads][' . $indexToken . ']';
    $iconUploadTemplate = $formName . '[funnelTileIconUploads][' . $templateIndex . ']';
    $iconUploadName = $formName . '[funnelTileIconUploads][' . $indexToken . ']';

    $headerPreview = $isTemplate
        ? $placeholderHeaderUrl
        : $resolvePreviewUrl($tile, 'headerImageFileId', 'headerImageUrl', $placeholderHeaderUrl);
    $iconPreview = $isTemplate
        ? $placeholderIconUrl
        : $resolvePreviewUrl($tile, 'iconImageFileId', 'iconImageUrl', $placeholderIconUrl);

    ob_start();
    ?>
    <div class="card alexhub-funnel-tile-config" data-row-index="<?php echo Html::encode($indexToken); ?>">
        <div class="card-header">
            <strong data-role="funnel-row-label">Funnel card <?php echo Html::encode($labelSuffix); ?></strong>
            <button type="button" class="btn btn-sm btn-danger float-end js-funnel-remove-row">Remove</button>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-4">
                    <div class="mb-3">
                        <label class="form-label">Header preview</label>
                        <div>
                            <img src="<?php echo Html::encode($headerPreview); ?>" alt="Header preview" data-role="header-preview" data-fallback-src="<?php echo Html::encode($headerPreview); ?>" style="max-width: 100%; height: auto; border: 1px solid #ddd; border-radius: 4px;">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Icon preview</label>
                        <div>
                            <img src="<?php echo Html::encode($iconPreview); ?>" alt="Icon preview" data-role="icon-preview" data-fallback-src="<?php echo Html::encode($iconPreview); ?>" style="width: 70px; height: 70px; object-fit: cover; border: 1px solid #ddd; border-radius: 6px;">
                        </div>
                    </div>
                    <?php if (!$isTemplate && (!empty($tile['headerImageFileId']) || !empty($tile['iconImageFileId']))): ?>
                        <p class="text-muted" data-role="stored-file-note" style="margin-bottom: 0;">
                            Stored files:
                            <?php if (!empty($tile['headerImageFileId'])): ?>
                                Header <?php echo Html::encode((string)$tile['headerImageFileId']); ?>
                            <?php endif; ?>
                            <?php if (!empty($tile['iconImageFileId'])): ?>
                                <?php echo !empty($tile['headerImageFileId']) ? ' | ' : ''; ?>
                                Icon <?php echo Html::encode((string)$tile['iconImageFileId']); ?>
                            <?php endif; ?>
                        </p>
                    <?php endif; ?>
                </div>
                <div class="col-md-8">
                    <?php
                    $sourceName = $funnelFieldName('sourceMode');
                    $sourceTemplate = $fieldTemplate('sourceMode');
                    ?>
                    <div class="mb-3">
                        <?php echo Html::label('Source mode', $inputId($sourceName), ['class' => 'form-label']); ?>
                        <?php echo Html::dropDownList(
                            $sourceName,
                            (string)($tile['sourceMode'] ?? 'curated'),
                            ['space' => 'Existing Space', 'curated' => 'Link', 'funnel' => 'Funnel page'],
                            ['class' => 'form-control js-source-mode', 'data-role' => 'source-mode', 'data-name-template' => $sourceTemplate, 'data-id-template' => $inputId($sourceTemplate)]
                        ); ?>
                    </div>
                    <?php
                    $spaceName = $funnelFieldName('spaceId');
                    $spaceTemplate = $fieldTemplate('spaceId');
                    ?>
                    <div class="mb-3 js-space-fields">
                        <?php echo Html::label('Space', $inputId($spaceName), ['class' => 'form-label']); ?>
                        <?php echo Html::dropDownList(
                            $spaceName,
                            $tile['spaceId'] ?? null,
                            $spaceOptions,
                            ['class' => 'form-control', 'prompt' => 'Select a space', 'data-name-template' => $spaceTemplate, 'data-id-template' => $inputId($spaceTemplate)]
                        ); ?>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <?php $titleName = $funnelFieldName('title'); $titleTemplate = $fieldTemplate('title'); ?>
                            <div class="mb-3">
                                <?php echo Html::label('Title', $inputId($titleName), ['class' => 'form-label']); ?>
                                <?php echo Html::textInput($titleName, (string)($tile['title'] ?? ''), ['class' => 'form-control', 'data-name-template' => $titleTemplate, 'data-id-template' => $inputId($titleTemplate)]); ?>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <?php $subtitleName = $funnelFieldName('subtitle'); $subtitleTemplate = $fieldTemplate('subtitle'); ?>
                            <div class="mb-3">
                                <?php echo Html::label('Subtitle', $inputId($subtitleName), ['class' => 'form-label']); ?>
                                <?php echo Html::textInput($subtitleName, (string)($tile['subtitle'] ?? ''), ['class' => 'form-control', 'data-name-template' => $subtitleTemplate, 'data-id-template' => $inputId($subtitleTemplate)]); ?>
                            </div>
                        </div>
                    </div>
                    <?php $urlName = $funnelFieldName('url'); $urlTemplate = $fieldTemplate('url'); ?>
                    <div class="mb-3 js-link-fields">
                        <?php echo Html::label('Link URL', $inputId($urlName), ['class' => 'form-label']); ?>
                        <?php echo Html::textInput($urlName, (string)($tile['url'] ?? ''), ['class' => 'form-control', 'data-name-template' => $urlTemplate, 'data-id-template' => $inputId($urlTemplate)]); ?>
                    </div>
                    <p class="text-muted js-funnel-mode-note" style="display:none; margin-top: -6px;">
                        Funnel page mode ignores Link URL and routes to the internal funnel page.
                    </p>
                    <div class="row">
                        <div class="col-md-6">
                            <?php $headerUrlName = $funnelFieldName('headerImageUrl'); $headerUrlTemplate = $fieldTemplate('headerImageUrl'); ?>
                            <div class="mb-3">
                                <?php echo Html::label('Header image URL', $inputId($headerUrlName), ['class' => 'form-label']); ?>
                                <?php echo Html::textInput($headerUrlName, (string)($tile['headerImageUrl'] ?? ''), ['class' => 'form-control', 'data-role' => 'header-url', 'data-name-template' => $headerUrlTemplate, 'data-id-template' => $inputId($headerUrlTemplate)]); ?>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <?php echo Html::label('Header upload', $inputId($headerUploadName), ['class' => 'form-label']); ?>
                                <?php echo Html::fileInput($headerUploadName, null, ['class' => 'form-control', 'data-role' => 'header-upload', 'data-name-template' => $headerUploadTemplate, 'data-id-template' => $inputId($headerUploadTemplate)]); ?>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <?php $iconUrlName = $funnelFieldName('iconImageUrl'); $iconUrlTemplate = $fieldTemplate('iconImageUrl'); ?>
                            <div class="mb-3">
                                <?php echo Html::label('Icon image URL', $inputId($iconUrlName), ['class' => 'form-label']); ?>
                                <?php echo Html::textInput($iconUrlName, (string)($tile['iconImageUrl'] ?? ''), ['class' => 'form-control', 'data-role' => 'icon-url', 'data-name-template' => $iconUrlTemplate, 'data-id-template' => $inputId($iconUrlTemplate)]); ?>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <?php echo Html::label('Icon upload', $inputId($iconUploadName), ['class' => 'form-label']); ?>
                                <?php echo Html::fileInput($iconUploadName, null, ['class' => 'form-control', 'data-role' => 'icon-upload', 'data-name-template' => $iconUploadTemplate, 'data-id-template' => $inputId($iconUploadTemplate)]); ?>
                            </div>
                        </div>
                    </div>
                    <?php
                    $headerFileName = $funnelFieldName('headerImageFileId');
                    $headerFileTemplate = $fieldTemplate('headerImageFileId');
                    $iconFileName = $funnelFieldName('iconImageFileId');
                    $iconFileTemplate = $fieldTemplate('iconImageFileId');
                    ?>
                    <?php echo Html::hiddenInput($headerFileName, (string)($tile['headerImageFileId'] ?? ''), ['data-name-template' => $headerFileTemplate, 'data-id-template' => $inputId($headerFileTemplate)]); ?>
                    <?php echo Html::hiddenInput($iconFileName, (string)($tile['iconImageFileId'] ?? ''), ['data-name-template' => $iconFileTemplate, 'data-id-template' => $inputId($iconFileTemplate)]); ?>
                </div>
            </div>
        </div>
    </div>
    <?php
    return (string)ob_get_clean();
};
?>

<div class="card">
    <div class="card-header">
        <strong>alexhubwelcome module settings</strong>
    </div>
    <div class="card-body">
        <?php if ($model->hasErrors()): ?>
            <div class="alert alert-danger"><?php echo Html::errorSummary($model); ?></div>
        <?php endif; ?>

        <?php if (Yii::$app->session->hasFlash('success')): ?>
            <div class="alert alert-success"><?php echo Html::encode(Yii::$app->session->getFlash('success')); ?></div>
        <?php endif; ?>

        <p class="text-muted">
            Uploaded images are stored in <code>@webroot/<?php echo Html::encode(Module::UPLOAD_SUBDIR); ?></code>.
            Image precedence is upload file, then image URL, then the placeholder seeded in settings.
        </p>

        <?php $form = ActiveForm::begin(['options' => ['enctype' => 'multipart/form-data']]); ?>

        <div class="row">
            <div class="col-md-6">
                <div class="mb-3">
                    <?php echo Html::label('Page title', $inputId($formName . '[pageTitle]'), ['class' => 'form-label']); ?>
                    <?php echo Html::textInput($formName . '[pageTitle]', $model->pageTitle, ['class' => 'form-control']); ?>
                </div>
            </div>
            <div class="col-md-6">
                <div class="mb-3">
                    <?php echo Html::label('Bottom headline', $inputId($formName . '[bottomHeadline]'), ['class' => 'form-label']); ?>
                    <?php echo Html::textInput($formName . '[bottomHeadline]', $model->bottomHeadline, ['class' => 'form-control']); ?>
                </div>
            </div>
        </div>

        <div class="mb-3">
            <?php echo Html::label('Main top HTML', $inputId($formName . '[mainTopHtml]'), ['class' => 'form-label']); ?>
            <?php echo Html::textarea($formName . '[mainTopHtml]', $model->mainTopHtml, ['class' => 'form-control', 'rows' => 6]); ?>
        </div>

        <div class="mb-3">
            <?php echo Html::label('Main bottom HTML', $inputId($formName . '[mainBottomHtml]'), ['class' => 'form-label']); ?>
            <?php echo Html::textarea($formName . '[mainBottomHtml]', $model->mainBottomHtml, ['class' => 'form-control', 'rows' => 6]); ?>
        </div>

        <hr>

        <h4>Funnel page content</h4>

        <div class="mb-3">
            <?php echo Html::label('Funnel page title', $inputId($formName . '[funnelPageTitle]'), ['class' => 'form-label']); ?>
            <?php echo Html::textInput($formName . '[funnelPageTitle]', $funnelPageTitle, ['class' => 'form-control']); ?>
        </div>

        <div class="mb-3">
            <?php echo Html::label('Funnel intro HTML', $inputId($formName . '[funnelMainTopHtml]'), ['class' => 'form-label']); ?>
            <?php echo Html::textarea($formName . '[funnelMainTopHtml]', $funnelMainTopHtml, ['class' => 'form-control', 'rows' => 6]); ?>
        </div>

        <div class="mb-3">
            <?php echo Html::label('Funnel bottom HTML (optional)', $inputId($formName . '[funnelBottomHtml]'), ['class' => 'form-label']); ?>
            <?php echo Html::textarea($formName . '[funnelBottomHtml]', $funnelBottomHtml, ['class' => 'form-control', 'rows' => 5]); ?>
        </div>

        <div class="mb-3">
            <?php echo Html::label('Sidebar top HTML', $inputId($formName . '[sidebarTopHtml]'), ['class' => 'form-label']); ?>
            <?php echo Html::textarea($formName . '[sidebarTopHtml]', $model->sidebarTopHtml, ['class' => 'form-control', 'rows' => 7]); ?>
        </div>

        <div class="mb-3">
            <?php echo Html::label('Sidebar bottom HTML', $inputId($formName . '[sidebarBottomHtml]'), ['class' => 'form-label']); ?>
            <?php echo Html::textarea($formName . '[sidebarBottomHtml]', $model->sidebarBottomHtml, ['class' => 'form-control', 'rows' => 6]); ?>
        </div>

        <div class="mb-3">
            <?php echo Html::label('Footer HTML', $inputId($formName . '[footerHtml]'), ['class' => 'form-label']); ?>
            <?php echo Html::textarea($formName . '[footerHtml]', $model->footerHtml, ['class' => 'form-control', 'rows' => 5]); ?>
        </div>

        <div class="row">
            <div class="col-md-3">
                <div class="mb-3">
                    <?php echo Html::label('Future range in days', $inputId($formName . '[eventsFutureDays]'), ['class' => 'form-label']); ?>
                    <?php echo Html::input('number', $formName . '[eventsFutureDays]', $model->eventsFutureDays, ['class' => 'form-control', 'min' => 1]); ?>
                </div>
            </div>
            <div class="col-md-3">
                <div class="mb-3">
                    <?php echo Html::label('Number of events to show', $inputId($formName . '[eventsLimit]'), ['class' => 'form-label']); ?>
                    <?php echo Html::input('number', $formName . '[eventsLimit]', $model->eventsLimit, ['class' => 'form-control', 'min' => 1]); ?>
                </div>
            </div>
            <div class="col-md-3">
                <div class="mb-3">
                    <?php echo Html::label('Max description length', $inputId($formName . '[maxEventDescriptionLength]'), ['class' => 'form-label']); ?>
                    <?php echo Html::input('number', $formName . '[maxEventDescriptionLength]', $model->maxEventDescriptionLength, ['class' => 'form-control', 'min' => 1]); ?>
                </div>
            </div>
            <div class="col-md-3">
                <div class="mb-3" style="margin-top: 27px;">
                    <div class="form-check">
                        <?php echo Html::hiddenInput($formName . '[eventsPaginationEnabled]', 0); ?>
                        <?php echo Html::input(
                            'check' . 'box',
                            $formName . '[eventsPaginationEnabled]',
                            1,
                            [
                                'id' => $inputId($formName . '[eventsPaginationEnabled]'),
                                'checked' => (bool)$model->eventsPaginationEnabled,
                                'class' => 'form-check-input',
                            ]
                        ); ?>
                        <?php echo Html::label('Enable pagination', $inputId($formName . '[eventsPaginationEnabled]'), ['class' => 'form-check-label']); ?>
                    </div>
                </div>
            </div>
        </div>

        <hr>

        <h4>Homepage tiles</h4>
        <p class="text-muted">Source mode options: Existing Space, Link, Funnel page.</p>

        <?php for ($index = 0; $index < ConfigureForm::TILE_COUNT; $index++): ?>
            <?php $tile = $model->tiles[$index] ?? []; ?>
            <?php $sourceMode = (string)($tile['sourceMode'] ?? 'curated'); ?>
            <?php if (!in_array($sourceMode, ['space', 'curated', 'funnel'], true)) { $sourceMode = 'curated'; } ?>
            <?php $sourceModeInputName = $fieldName($index, 'sourceMode'); ?>
            <div class="card alexhub-tile-config" data-tile-index="<?php echo $index; ?>">
                <div class="card-header"><strong>Tile <?php echo $index + 1; ?></strong></div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Header preview</label>
                                <div><img src="<?php echo Html::encode($model->resolveTileHeaderImageUrl($index, $module)); ?>" alt="Header preview" style="max-width: 100%; height: auto; border: 1px solid #ddd; border-radius: 4px;"></div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Icon preview</label>
                                <div><img src="<?php echo Html::encode($model->resolveTileIconImageUrl($index, $module)); ?>" alt="Icon preview" style="width: 70px; height: 70px; object-fit: cover; border: 1px solid #ddd; border-radius: 6px;"></div>
                            </div>
                        </div>
                        <div class="col-md-8">
                            <div class="mb-3">
                                <?php echo Html::label('Source mode', $inputId($sourceModeInputName), ['class' => 'form-label']); ?>
                                <?php echo Html::dropDownList($sourceModeInputName, $sourceMode, ['space' => 'Existing Space', 'curated' => 'Link', 'funnel' => 'Funnel page'], ['class' => 'form-control js-source-mode', 'data-role' => 'source-mode']); ?>
                            </div>
                            <div class="js-space-fields">
                                <div class="mb-3">
                                    <?php echo Html::label('Space', $inputId($fieldName($index, 'spaceId')), ['class' => 'form-label']); ?>
                                    <?php echo Html::dropDownList($fieldName($index, 'spaceId'), $tile['spaceId'] ?? null, $spaceOptions, ['class' => 'form-control', 'prompt' => 'Select a space']); ?>
                                </div>
                            </div>
                            <div class="js-curated-fields">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <?php echo Html::label('Title', $inputId($fieldName($index, 'title')), ['class' => 'form-label']); ?>
                                            <?php echo Html::textInput($fieldName($index, 'title'), (string)($tile['title'] ?? ''), ['class' => 'form-control']); ?>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <?php echo Html::label('Subtitle', $inputId($fieldName($index, 'subtitle')), ['class' => 'form-label']); ?>
                                            <?php echo Html::textInput($fieldName($index, 'subtitle'), (string)($tile['subtitle'] ?? ''), ['class' => 'form-control']); ?>
                                        </div>
                                    </div>
                                </div>
                                <div class="mb-3 js-link-fields">
                                    <?php echo Html::label('Link URL', $inputId($fieldName($index, 'url')), ['class' => 'form-label']); ?>
                                    <?php echo Html::textInput($fieldName($index, 'url'), (string)($tile['url'] ?? ''), ['class' => 'form-control']); ?>
                                </div>
                                <p class="text-muted js-funnel-mode-note" style="display:none; margin-top: -6px;">Funnel page mode ignores Link URL and routes internally.</p>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <?php echo Html::label('Header image URL', $inputId($fieldName($index, 'headerImageUrl')), ['class' => 'form-label']); ?>
                                            <?php echo Html::textInput($fieldName($index, 'headerImageUrl'), (string)($tile['headerImageUrl'] ?? ''), ['class' => 'form-control']); ?>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <?php echo Html::label('Header upload', $inputId($headerUploadName($index)), ['class' => 'form-label']); ?>
                                            <?php echo Html::fileInput($headerUploadName($index), null, ['class' => 'form-control']); ?>
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <?php echo Html::label('Icon image URL', $inputId($fieldName($index, 'iconImageUrl')), ['class' => 'form-label']); ?>
                                            <?php echo Html::textInput($fieldName($index, 'iconImageUrl'), (string)($tile['iconImageUrl'] ?? ''), ['class' => 'form-control']); ?>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <?php echo Html::label('Icon upload', $inputId($iconUploadName($index)), ['class' => 'form-label']); ?>
                                            <?php echo Html::fileInput($iconUploadName($index), null, ['class' => 'form-control']); ?>
                                        </div>
                                    </div>
                                </div>
                                <?php echo Html::hiddenInput($fieldName($index, 'headerImageFileId'), (string)($tile['headerImageFileId'] ?? '')); ?>
                                <?php echo Html::hiddenInput($fieldName($index, 'iconImageFileId'), (string)($tile['iconImageFileId'] ?? '')); ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endfor; ?>

        <hr>

        <h4>Funnel cards</h4>
        <p class="text-muted">Add/remove rows. Each row supports source mode, space, title/subtitle, URL, header/icon URL + upload, previews, and stored file ids.</p>

        <div id="alexhub-funnel-tiles">
            <?php foreach ($funnelTiles as $rowIndex => $tile): ?>
                <?php echo $renderFunnelRow($rowIndex, $tile); ?>
            <?php endforeach; ?>
        </div>

        <div class="mb-3">
            <button type="button" class="btn btn-secondary" id="alexhub-add-funnel-row">Add funnel card</button>
        </div>

        <div class="mb-3">
            <?php echo Html::submitButton('Save settings', ['class' => 'btn btn-primary']); ?>
            <?php echo Html::a('Cancel', $module->getConfigUrl(), ['class' => 'btn btn-secondary']); ?>
        </div>

        <?php ActiveForm::end(); ?>
    </div>
</div>

<template id="alexhub-funnel-row-template">
<?php echo $renderFunnelRow('__index__', $normalizeFunnelTile([]), true); ?>
</template>
