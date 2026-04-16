<?php

namespace humhub\modules\alexhubwelcome\models;

use humhub\modules\alexhubwelcome\Module;
use Yii;
use yii\base\Model;
use yii\helpers\ArrayHelper;
use yii\web\UploadedFile;

class WelcomeSettings extends Model
{
    public const TILE_COUNT = 4;
    public const TILES_SCHEMA_VERSION = 2;
    public const FUNNEL_TILES_SCHEMA_VERSION = 1;
    public const DEFAULT_PLACEHOLDER_IMAGE_URL = 'data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22600%22 height=%22340%22 viewBox=%220 0 600 340%22%3E%3Crect width=%22600%22 height=%22340%22 fill=%22%23e9eef2%22/%3E%3Ctext x=%2250%25%22 y=%2250%25%22 dominant-baseline=%22middle%22 text-anchor=%22middle%22 font-family=%22Arial,Helvetica,sans-serif%22 font-size=%2230%22 fill=%22%23707b86%22%3EPlaceholder%3C/text%3E%3C/svg%3E';
    public const DEFAULT_PLACEHOLDER_ICON_URL = 'data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22120%22 height=%22120%22 viewBox=%220 0 120 120%22%3E%3Crect width=%22120%22 height=%22120%22 rx=%2214%22 ry=%2214%22 fill=%22%23344f6b%22/%3E%3Ctext x=%2250%25%22 y=%2254%25%22 dominant-baseline=%22middle%22 text-anchor=%22middle%22 font-family=%22Arial,Helvetica,sans-serif%22 font-size=%2234%22 fill=%22%23ffffff%22%3E%3F%3C/text%3E%3C/svg%3E';

    private const TILE_SOURCE_MODES = ['space', 'curated', 'funnel'];
    private const ALLOWED_IMAGE_EXTENSIONS = ['png', 'jpg', 'jpeg', 'gif', 'webp', 'svg'];

    public $pageTitle = '';
    public $mainTopHtml = '';
    public $bottomHeadline = '';
    public $mainBottomHtml = '';
    public $sidebarTopHtml = '';
    public $sidebarBottomHtml = '';
    public $footerHtml = '';
    public $eventsFutureDays = 365;
    public $eventsLimit = 5;
    public $eventsPaginationEnabled = true;
    public $maxEventDescriptionLength = 140;

    public $funnelPageTitle = '';
    public $funnelMainTopHtml = '';
    public $funnelBottomHtml = '';

    /**
     * @var array<int, array<string, mixed>>
     */
    public $tiles = [];

    /**
     * @var array<int, array<string, mixed>>
     */
    public $funnelTiles = [];

    public $tileHeaderUpload0;
    public $tileHeaderUpload1;
    public $tileHeaderUpload2;
    public $tileHeaderUpload3;

    public $tileIconUpload0;
    public $tileIconUpload1;
    public $tileIconUpload2;
    public $tileIconUpload3;

    public $funnelHeaderUpload = [];
    public $funnelIconUpload = [];
    public $funnelTileHeaderUploads = [];
    public $funnelTileIconUploads = [];

    public function init(): void
    {
        parent::init();
        $this->tiles = $this->normalizeTiles($this->tiles);
        $this->funnelTiles = $this->normalizeFunnelTiles($this->funnelTiles);
    }

    public function rules(): array
    {
        return [
            [['pageTitle', 'bottomHeadline'], 'string', 'max' => 255],
            ['funnelPageTitle', 'string', 'max' => 255],
            [['mainTopHtml', 'mainBottomHtml', 'sidebarTopHtml', 'sidebarBottomHtml', 'footerHtml'], 'string'],
            [['funnelMainTopHtml', 'funnelBottomHtml'], 'string'],
            [['eventsFutureDays', 'eventsLimit', 'maxEventDescriptionLength'], 'integer', 'min' => 1],
            ['eventsPaginationEnabled', 'boolean'],
            [
                [
                    'tileHeaderUpload0', 'tileHeaderUpload1', 'tileHeaderUpload2', 'tileHeaderUpload3',
                    'tileIconUpload0', 'tileIconUpload1', 'tileIconUpload2', 'tileIconUpload3',
                ],
                'file',
                'skipOnEmpty' => true,
                'extensions' => self::ALLOWED_IMAGE_EXTENSIONS,
                'checkExtensionByMimeType' => false,
            ],
            ['tiles', 'validateTiles'],
            ['funnelTiles', 'validateFunnelTiles'],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'pageTitle' => 'Page title',
            'mainTopHtml' => 'Main top HTML',
            'bottomHeadline' => 'Bottom headline',
            'mainBottomHtml' => 'Main bottom HTML',
            'sidebarTopHtml' => 'Sidebar top HTML',
            'sidebarBottomHtml' => 'Sidebar bottom HTML',
            'footerHtml' => 'Footer HTML',
            'eventsFutureDays' => 'Future range in days',
            'eventsLimit' => 'Number of events to show',
            'eventsPaginationEnabled' => 'Enable event pagination',
            'maxEventDescriptionLength' => 'Max event description length',
            'funnelPageTitle' => 'Funnel page title',
            'funnelMainTopHtml' => 'Funnel intro HTML',
            'funnelBottomHtml' => 'Funnel bottom HTML',
            'tiles' => 'Tiles',
            'funnelTiles' => 'Funnel tiles',
        ];
    }

    public static function loadFromModule(Module $module): self
    {
        $model = new static();
        $settings = $module->settings;

        $model->pageTitle = (string)$settings->get('pageTitle', $model->pageTitle);
        $model->mainTopHtml = (string)$settings->get('mainTopHtml', (string)$settings->get('introHtml', $model->mainTopHtml));
        $model->bottomHeadline = (string)$settings->get('bottomHeadline', $model->bottomHeadline);
        $model->mainBottomHtml = (string)$settings->get('mainBottomHtml', (string)$settings->get('bottomHtml', $model->mainBottomHtml));
        $model->sidebarTopHtml = (string)$settings->get('sidebarTopHtml', (string)$settings->get('sidebarIntroHtml', $model->sidebarTopHtml));
        $model->sidebarBottomHtml = (string)$settings->get('sidebarBottomHtml', $model->sidebarBottomHtml);
        $model->footerHtml = (string)$settings->get('footerHtml', $model->footerHtml);
        $model->eventsFutureDays = (int)$settings->get('eventsFutureDays', $model->eventsFutureDays);
        $model->eventsLimit = (int)$settings->get('eventsLimit', $model->eventsLimit);
        $model->eventsPaginationEnabled = (bool)$settings->get('eventsPaginationEnabled', $model->eventsPaginationEnabled);
        $model->maxEventDescriptionLength = (int)$settings->get('maxEventDescriptionLength', $model->maxEventDescriptionLength);

        $model->funnelPageTitle = (string)$settings->get('funnelPageTitle', $model->funnelPageTitle);
        $model->funnelMainTopHtml = (string)$settings->get('funnelMainTopHtml', $model->funnelMainTopHtml);
        $model->funnelBottomHtml = (string)$settings->get('funnelBottomHtml', $model->funnelBottomHtml);

        $schemaVersion = (int)$settings->get('tilesSchemaVersion', 0);
        if ($schemaVersion === self::TILES_SCHEMA_VERSION) {
            $model->tiles = $model->decodeTilesSetting($settings->get('tiles', null));
        } else {
            // One-time reset for legacy payloads.
            $model->tiles = $model->normalizeTiles($model->defaultTiles());
        }

        $funnelSchemaVersion = (int)$settings->get('funnelTilesSchemaVersion', 0);
        if ($funnelSchemaVersion === self::FUNNEL_TILES_SCHEMA_VERSION) {
            $model->funnelTiles = $model->decodeFunnelTilesSetting($settings->get('funnelTiles', null));
        } else {
            $model->funnelTiles = $model->normalizeFunnelTiles([]);
        }

        return $model;
    }

    public function saveToModule(Module $module): bool
    {
        if (!$this->validate()) {
            return false;
        }

        $this->tiles = $this->normalizeTiles($this->tiles);
        $this->funnelTiles = $this->normalizeFunnelTiles($this->funnelTiles);
        $this->storeUploadedTileImages($module);
        $this->storeUploadedFunnelTileImages($module);

        $settings = $module->settings;
        $settings->set('pageTitle', trim((string)$this->pageTitle));
        $settings->set('mainTopHtml', (string)$this->mainTopHtml);
        $settings->set('bottomHeadline', trim((string)$this->bottomHeadline));
        $settings->set('mainBottomHtml', (string)$this->mainBottomHtml);
        $settings->set('sidebarTopHtml', (string)$this->sidebarTopHtml);
        $settings->set('sidebarBottomHtml', (string)$this->sidebarBottomHtml);
        $settings->set('footerHtml', (string)$this->footerHtml);
        $settings->set('eventsFutureDays', max(1, (int)$this->eventsFutureDays));
        $settings->set('eventsLimit', max(1, (int)$this->eventsLimit));
        $settings->set('eventsPaginationEnabled', (bool)$this->eventsPaginationEnabled);
        $settings->set('maxEventDescriptionLength', max(1, (int)$this->maxEventDescriptionLength));
        $settings->set('tilesSchemaVersion', self::TILES_SCHEMA_VERSION);
        $settings->set('tiles', $this->encodeTilesSetting($this->tiles));

        $settings->set('funnelPageTitle', trim((string)$this->funnelPageTitle));
        $settings->set('funnelMainTopHtml', (string)$this->funnelMainTopHtml);
        $settings->set('funnelBottomHtml', (string)$this->funnelBottomHtml);
        $settings->set('funnelTilesSchemaVersion', self::FUNNEL_TILES_SCHEMA_VERSION);
        $settings->set('funnelTiles', $this->encodeTilesSetting($this->funnelTiles));

        return true;
    }

    public function validateTiles(?string $attribute = null, $params = null): void
    {
        $this->tiles = $this->normalizeTiles($this->tiles);
        $this->validateTileCollection($this->tiles, 'tiles');
    }

    public function validateFunnelTiles(?string $attribute = null, $params = null): void
    {
        $this->funnelTiles = $this->normalizeFunnelTiles($this->funnelTiles);
        $this->validateTileCollection($this->funnelTiles, 'funnelTiles');
    }

    protected function validateTileCollection(array $tiles, string $attributePrefix): void
    {
        foreach ($tiles as $index => $tile) {
            $sourceMode = (string)$tile['sourceMode'];

            if (!in_array($sourceMode, self::TILE_SOURCE_MODES, true)) {
                $this->addError($attributePrefix . '[' . $index . '][sourceMode]', 'Tile source mode must be Existing Space, Link, or Funnel page.');
                continue;
            }

            if ($sourceMode === 'space') {
                $spaceId = filter_var($tile['spaceId'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                if ($spaceId === false || !$this->doesSpaceExist((int)$spaceId)) {
                    $this->addError($attributePrefix . '[' . $index . '][spaceId]', 'Please select an existing space for this tile.');
                }
            }

            if ($sourceMode === 'curated') {
                $url = trim((string)$tile['url']);
                if ($url === '') {
                    $this->addError($attributePrefix . '[' . $index . '][url]', 'Link tiles require a URL.');
                } elseif (!$this->isAcceptablePathOrUrl($url)) {
                    $this->addError($attributePrefix . '[' . $index . '][url]', 'Tile link must be a relative path or a valid URL.');
                }
            }

            if (!$this->isAcceptablePathOrUrl((string)$tile['headerImageUrl'], true)) {
                $this->addError($attributePrefix . '[' . $index . '][headerImageUrl]', 'Header image URL must be a relative path, a valid URL, or a data URI.');
            }

            if (!$this->isAcceptablePathOrUrl((string)$tile['iconImageUrl'], true)) {
                $this->addError($attributePrefix . '[' . $index . '][iconImageUrl]', 'Icon image URL must be a relative path, a valid URL, or a data URI.');
            }

            foreach (['title', 'subtitle', 'headerImageFileId', 'iconImageFileId'] as $key) {
                $value = (string)$tile[$key];
                $length = function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
                if ($length > 255) {
                    $this->addError($attributePrefix . '[' . $index . '][' . $key . ']', ucfirst($key) . ' must not exceed 255 characters.');
                }
            }

            foreach (['url', 'headerImageUrl', 'iconImageUrl'] as $key) {
                $value = (string)$tile[$key];
                $length = function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
                if ($length > 2048) {
                    $this->addError($attributePrefix . '[' . $index . '][' . $key . ']', ucfirst($key) . ' must not exceed 2048 characters.');
                }
            }
        }
    }

    public function normalizeTiles($tiles): array
    {
        $normalized = [];
        $defaults = $this->defaultTiles();

        if (!is_array($tiles)) {
            $tiles = [];
        }

        for ($index = 0; $index < self::TILE_COUNT; $index++) {
            $tile = is_array($tiles[$index] ?? null) ? $tiles[$index] : [];
            $normalized[$index] = array_merge($defaults[$index], array_intersect_key($tile, $defaults[$index]));
            $normalized[$index]['sourceMode'] = in_array((string)$normalized[$index]['sourceMode'], self::TILE_SOURCE_MODES, true)
                ? (string)$normalized[$index]['sourceMode']
                : 'curated';
            $normalized[$index]['spaceId'] = $this->normalizeSpaceId($normalized[$index]['spaceId']);
            $normalized[$index]['title'] = trim((string)$normalized[$index]['title']);
            $normalized[$index]['subtitle'] = trim((string)$normalized[$index]['subtitle']);
            $normalized[$index]['url'] = trim((string)$normalized[$index]['url']);
            $normalized[$index]['headerImageUrl'] = trim((string)$normalized[$index]['headerImageUrl']);
            $normalized[$index]['iconImageUrl'] = trim((string)$normalized[$index]['iconImageUrl']);
            $normalized[$index]['headerImageFileId'] = trim((string)$normalized[$index]['headerImageFileId']);
            $normalized[$index]['iconImageFileId'] = trim((string)$normalized[$index]['iconImageFileId']);
        }

        return $normalized;
    }

    public function normalizeFunnelTiles($tiles): array
    {
        if (!is_array($tiles)) {
            return [];
        }

        $normalized = [];
        foreach (array_values($tiles) as $tile) {
            if (!is_array($tile)) {
                continue;
            }

            $defaults = $this->defaultFunnelTile();
            $normalizedTile = array_merge($defaults, array_intersect_key($tile, $defaults));
            $normalizedTile['sourceMode'] = in_array((string)$normalizedTile['sourceMode'], self::TILE_SOURCE_MODES, true)
                ? (string)$normalizedTile['sourceMode']
                : 'curated';
            $normalizedTile['spaceId'] = $this->normalizeSpaceId($normalizedTile['spaceId']);
            $normalizedTile['title'] = trim((string)$normalizedTile['title']);
            $normalizedTile['subtitle'] = trim((string)$normalizedTile['subtitle']);
            $normalizedTile['url'] = trim((string)$normalizedTile['url']);
            $normalizedTile['headerImageUrl'] = trim((string)$normalizedTile['headerImageUrl']);
            $normalizedTile['iconImageUrl'] = trim((string)$normalizedTile['iconImageUrl']);
            $normalizedTile['headerImageFileId'] = trim((string)$normalizedTile['headerImageFileId']);
            $normalizedTile['iconImageFileId'] = trim((string)$normalizedTile['iconImageFileId']);

            $normalized[] = $normalizedTile;
        }

        return $normalized;
    }

    public function defaultTiles(): array
    {
        return [
            [
                'sourceMode' => 'curated',
                'spaceId' => null,
                'title' => 'Methoden & Praxis',
                'subtitle' => 'Umfangreiche Toolbox fur interkulturelle Bildung und digitale Formate.',
                'url' => '/s/methoden-praxis',
                'headerImageUrl' => self::DEFAULT_PLACEHOLDER_IMAGE_URL,
                'headerImageFileId' => '',
                'iconImageUrl' => self::DEFAULT_PLACEHOLDER_ICON_URL,
                'iconImageFileId' => '',
            ],
            [
                'sourceMode' => 'curated',
                'spaceId' => null,
                'title' => 'Projektplanung & Qualitaet',
                'subtitle' => 'Alles rund um gute und partnerschaftliche Projektplanung.',
                'url' => '/s/projektplanung-qualitaet',
                'headerImageUrl' => self::DEFAULT_PLACEHOLDER_IMAGE_URL,
                'headerImageFileId' => '',
                'iconImageUrl' => self::DEFAULT_PLACEHOLDER_ICON_URL,
                'iconImageFileId' => '',
            ],
            [
                'sourceMode' => 'curated',
                'spaceId' => null,
                'title' => 'Laenderwissen & Fachbeitraege',
                'subtitle' => 'Partnerregionen, Bildungskooperationen und aktuelle Fachthemen.',
                'url' => '/s/laenderwissen',
                'headerImageUrl' => self::DEFAULT_PLACEHOLDER_IMAGE_URL,
                'headerImageFileId' => '',
                'iconImageUrl' => self::DEFAULT_PLACEHOLDER_ICON_URL,
                'iconImageFileId' => '',
            ],
            [
                'sourceMode' => 'funnel',
                'spaceId' => null,
                'title' => 'Austausch & Vernetzung',
                'subtitle' => 'Impulse fur Begegnung, Kooperation und gemeinsame Entwicklung.',
                'url' => '',
                'headerImageUrl' => self::DEFAULT_PLACEHOLDER_IMAGE_URL,
                'headerImageFileId' => '',
                'iconImageUrl' => self::DEFAULT_PLACEHOLDER_ICON_URL,
                'iconImageFileId' => '',
            ],
        ];
    }

    public function defaultFunnelTile(): array
    {
        return [
            'sourceMode' => 'curated',
            'spaceId' => null,
            'title' => '',
            'subtitle' => '',
            'url' => '',
            'headerImageUrl' => self::DEFAULT_PLACEHOLDER_IMAGE_URL,
            'headerImageFileId' => '',
            'iconImageUrl' => self::DEFAULT_PLACEHOLDER_ICON_URL,
            'iconImageFileId' => '',
        ];
    }

    public function resolveTileHeaderImageUrl(int $index, ?Module $module = null): string
    {
        $tile = $this->tiles[$index] ?? [];
        $imageFileId = trim((string)ArrayHelper::getValue($tile, 'headerImageFileId', ''));
        $imageUrl = trim((string)ArrayHelper::getValue($tile, 'headerImageUrl', ''));

        $resolvedFileUrl = $this->resolveStoredTileFileUrl($imageFileId, $module);
        if ($resolvedFileUrl !== '') {
            return $resolvedFileUrl;
        }

        if ($imageUrl !== '') {
            return $imageUrl;
        }

        return self::DEFAULT_PLACEHOLDER_IMAGE_URL;
    }

    public function resolveTileIconImageUrl(int $index, ?Module $module = null): string
    {
        $tile = $this->tiles[$index] ?? [];
        $imageFileId = trim((string)ArrayHelper::getValue($tile, 'iconImageFileId', ''));
        $imageUrl = trim((string)ArrayHelper::getValue($tile, 'iconImageUrl', ''));

        $resolvedFileUrl = $this->resolveStoredTileFileUrl($imageFileId, $module);
        if ($resolvedFileUrl !== '') {
            return $resolvedFileUrl;
        }

        if ($imageUrl !== '') {
            return $imageUrl;
        }

        return self::DEFAULT_PLACEHOLDER_ICON_URL;
    }

    public function resolveFunnelTileHeaderImageUrl(int $index, ?Module $module = null): string
    {
        $tile = $this->funnelTiles[$index] ?? [];
        $imageFileId = trim((string)ArrayHelper::getValue($tile, 'headerImageFileId', ''));
        $imageUrl = trim((string)ArrayHelper::getValue($tile, 'headerImageUrl', ''));

        $resolvedFileUrl = $this->resolveStoredTileFileUrl($imageFileId, $module);
        if ($resolvedFileUrl !== '') {
            return $resolvedFileUrl;
        }

        if ($imageUrl !== '') {
            return $imageUrl;
        }

        return self::DEFAULT_PLACEHOLDER_IMAGE_URL;
    }

    public function resolveFunnelTileIconImageUrl(int $index, ?Module $module = null): string
    {
        $tile = $this->funnelTiles[$index] ?? [];
        $imageFileId = trim((string)ArrayHelper::getValue($tile, 'iconImageFileId', ''));
        $imageUrl = trim((string)ArrayHelper::getValue($tile, 'iconImageUrl', ''));

        $resolvedFileUrl = $this->resolveStoredTileFileUrl($imageFileId, $module);
        if ($resolvedFileUrl !== '') {
            return $resolvedFileUrl;
        }

        if ($imageUrl !== '') {
            return $imageUrl;
        }

        return self::DEFAULT_PLACEHOLDER_ICON_URL;
    }

    protected function storeUploadedTileImages(Module $module): void
    {
        $module->ensureUploadPath();

        for ($index = 0; $index < self::TILE_COUNT; $index++) {
            $headerProperty = $this->tileHeaderUploadPropertyName($index);
            $headerFile = $this->$headerProperty ?? null;
            if ($headerFile instanceof UploadedFile) {
                $storedHeaderFileId = $this->saveUploadedTileImageForCollection($module, $this->tiles, $index, 'headerImageFileId', $headerFile, 'tile');
                if ($storedHeaderFileId !== null) {
                    $this->tiles[$index]['headerImageFileId'] = $storedHeaderFileId;
                }
            }

            $iconProperty = $this->tileIconUploadPropertyName($index);
            $iconFile = $this->$iconProperty ?? null;
            if ($iconFile instanceof UploadedFile) {
                $storedIconFileId = $this->saveUploadedTileImageForCollection($module, $this->tiles, $index, 'iconImageFileId', $iconFile, 'tile');
                if ($storedIconFileId !== null) {
                    $this->tiles[$index]['iconImageFileId'] = $storedIconFileId;
                }
            }
        }
    }

    protected function storeUploadedFunnelTileImages(Module $module): void
    {
        $module->ensureUploadPath();

        foreach (array_keys($this->funnelTiles) as $index) {
            $index = (int)$index;

            $headerFile = $this->resolveFunnelTileUpload($index, 'header');
            if ($headerFile instanceof UploadedFile) {
                $storedHeaderFileId = $this->saveUploadedTileImageForCollection($module, $this->funnelTiles, $index, 'headerImageFileId', $headerFile, 'funnel-tile');
                if ($storedHeaderFileId !== null) {
                    $this->funnelTiles[$index]['headerImageFileId'] = $storedHeaderFileId;
                }
            }

            $iconFile = $this->resolveFunnelTileUpload($index, 'icon');
            if ($iconFile instanceof UploadedFile) {
                $storedIconFileId = $this->saveUploadedTileImageForCollection($module, $this->funnelTiles, $index, 'iconImageFileId', $iconFile, 'funnel-tile');
                if ($storedIconFileId !== null) {
                    $this->funnelTiles[$index]['iconImageFileId'] = $storedIconFileId;
                }
            }
        }
    }

    protected function resolveFunnelTileUpload(int $index, string $slot): ?UploadedFile
    {
        $slot = strtolower(trim($slot));
        if (!in_array($slot, ['header', 'icon'], true)) {
            return null;
        }

        $formName = $this->formName();
        $nameCandidates = [];

        if ($slot === 'header') {
            $nameCandidates = [
                $formName . '[funnelHeaderUpload][' . $index . ']',
                $formName . '[funnelHeaderUploads][' . $index . ']',
                $formName . '[funnelTileHeaderUploads][' . $index . ']',
                $formName . '[funnelTiles][' . $index . '][headerUpload]',
                $formName . '[funnelTiles][' . $index . '][headerImageUpload]',
            ];
        } else {
            $nameCandidates = [
                $formName . '[funnelIconUpload][' . $index . ']',
                $formName . '[funnelIconUploads][' . $index . ']',
                $formName . '[funnelTileIconUploads][' . $index . ']',
                $formName . '[funnelTiles][' . $index . '][iconUpload]',
                $formName . '[funnelTiles][' . $index . '][iconImageUpload]',
            ];
        }

        foreach ($nameCandidates as $uploadFieldName) {
            $file = UploadedFile::getInstanceByName($uploadFieldName);
            if ($file instanceof UploadedFile) {
                return $file;
            }
        }

        $propertyNames = $slot === 'header'
            ? ['funnelTileHeaderUploads', 'funnelHeaderUpload']
            : ['funnelTileIconUploads', 'funnelIconUpload'];

        foreach ($propertyNames as $propertyName) {
            if (property_exists($this, $propertyName) && is_array($this->$propertyName)) {
                $candidate = $this->{$propertyName}[$index] ?? null;
                if ($candidate instanceof UploadedFile) {
                    return $candidate;
                }
            }
        }

        return null;
    }

    protected function saveUploadedTileImageForCollection(Module $module, array &$tileCollection, int $index, string $targetKey, UploadedFile $file, string $prefix): ?string
    {
        $extension = strtolower((string)$file->extension);
        if ($extension === '') {
            $extension = strtolower((string)pathinfo((string)$file->name, PATHINFO_EXTENSION));
        }
        if ($extension === 'jpeg') {
            $extension = 'jpg';
        }
        if (!in_array($extension, self::ALLOWED_IMAGE_EXTENSIONS, true)) {
            return null;
        }

        $slotName = $targetKey === 'iconImageFileId' ? 'icon' : 'header';
        $safeBaseName = $prefix . '-' . $index . '-' . $slotName . '-' . Yii::$app->security->generateRandomString(12);
        $fileName = $safeBaseName . '.' . $extension;
        $targetPath = rtrim($module->getUploadPath(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $fileName;

        if (!$file->saveAs($targetPath, false)) {
            return null;
        }

        $existingFileId = trim((string)ArrayHelper::getValue($tileCollection[$index] ?? [], $targetKey, ''));
        if ($existingFileId !== '' && $existingFileId !== $fileName) {
            $existingRelativePath = ltrim($existingFileId, '/\\');
            if (str_starts_with($existingRelativePath, Module::UPLOAD_SUBDIR . '/')) {
                $existingRelativePath = substr($existingRelativePath, strlen(Module::UPLOAD_SUBDIR . '/'));
            }

            $existingPath = rtrim($module->getUploadPath(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $existingRelativePath;
            if (is_file($existingPath)) {
                @unlink($existingPath);
            }
        }

        return '/' . trim(Module::UPLOAD_SUBDIR, '/\\') . '/' . $fileName;
    }

    public static function tileHeaderUploadPropertyName(int $index): string
    {
        return 'tileHeaderUpload' . $index;
    }

    public static function tileIconUploadPropertyName(int $index): string
    {
        return 'tileIconUpload' . $index;
    }

    public static function buildSpaceOptions(): array
    {
        $options = [];
        $spaceClass = '\\humhub\\modules\\space\\models\\Space';

        if (!class_exists($spaceClass)) {
            return $options;
        }

        try {
            $spaces = $spaceClass::find()->orderBy(['name' => SORT_ASC])->all();
            if (!is_array($spaces) && !$spaces instanceof \Traversable) {
                return $options;
            }

            foreach ($spaces as $space) {
                if (!is_object($space)) {
                    continue;
                }

                $spaceId = null;
                foreach (['id', 'space_id'] as $property) {
                    if (isset($space->$property)) {
                        $spaceId = (int)$space->$property;
                        break;
                    }
                }

                if (!$spaceId) {
                    continue;
                }

                $spaceName = '';
                if (isset($space->name)) {
                    $spaceName = trim((string)$space->name);
                } elseif (method_exists($space, 'getDisplayName')) {
                    $spaceName = trim((string)$space->getDisplayName());
                }

                if ($spaceName === '') {
                    $spaceName = 'Space #' . $spaceId;
                }

                $options[$spaceId] = $spaceName . ' (#' . $spaceId . ')';
            }
        } catch (\Throwable $e) {
            return [];
        }

        return $options;
    }

    protected function doesSpaceExist(int $spaceId): bool
    {
        $spaceClass = '\\humhub\\modules\\space\\models\\Space';

        if ($spaceId <= 0 || !class_exists($spaceClass)) {
            return false;
        }

        try {
            return $spaceClass::find()->where(['id' => $spaceId])->exists();
        } catch (\Throwable $e) {
            return false;
        }
    }

    protected function normalizeSpaceId($value): ?int
    {
        $spaceId = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return $spaceId === false ? null : (int)$spaceId;
    }

    protected function isAcceptablePathOrUrl(string $value, bool $allowDataUri = false): bool
    {
        $value = trim($value);

        if ($value === '') {
            return true;
        }

        if ($allowDataUri && str_starts_with($value, 'data:image/')) {
            return true;
        }

        if ($value[0] === '/' || $value[0] === '#' || $value[0] === '?') {
            return true;
        }

        return (bool)filter_var($value, FILTER_VALIDATE_URL);
    }

    protected function encodeTilesSetting(array $tiles): string
    {
        $json = json_encode(array_values($tiles), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if (is_string($json)) {
            return $json;
        }

        return '[]';
    }

    protected function decodeTilesSetting($rawTiles): array
    {
        if (is_array($rawTiles)) {
            return $this->normalizeTiles($rawTiles);
        }

        if (is_string($rawTiles)) {
            $trimmed = trim($rawTiles);

            if ($trimmed !== '') {
                $decoded = json_decode($trimmed, true);

                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                    return $this->normalizeTiles($decoded);
                }

                $unserialized = @unserialize($trimmed);

                if (is_array($unserialized)) {
                    return $this->normalizeTiles($unserialized);
                }
            }
        }

        return $this->normalizeTiles($this->defaultTiles());
    }

    protected function decodeFunnelTilesSetting($rawTiles): array
    {
        if (is_array($rawTiles)) {
            return $this->normalizeFunnelTiles($rawTiles);
        }

        if (is_string($rawTiles)) {
            $trimmed = trim($rawTiles);

            if ($trimmed !== '') {
                $decoded = json_decode($trimmed, true);

                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                    return $this->normalizeFunnelTiles($decoded);
                }

                $unserialized = @unserialize($trimmed);

                if (is_array($unserialized)) {
                    return $this->normalizeFunnelTiles($unserialized);
                }
            }
        }

        return $this->normalizeFunnelTiles([]);
    }

    protected function resolveStoredTileFileUrl(string $imageFileId, ?Module $module = null): string
    {
        if ($imageFileId === '') {
            return '';
        }

        if ($module !== null) {
            $relativePath = ltrim($imageFileId, '/\\');
            if (str_starts_with($relativePath, Module::UPLOAD_SUBDIR . '/')) {
                $relativePath = substr($relativePath, strlen(Module::UPLOAD_SUBDIR . '/'));
            }

            if ($relativePath !== '') {
                $filePath = rtrim($module->getUploadPath(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $relativePath;
                if (is_file($filePath)) {
                    $segments = array_map('rawurlencode', explode('/', str_replace('\\', '/', $relativePath)));
                    return rtrim($module->getUploadUrl(), '/') . '/' . implode('/', $segments);
                }
            }
        }

        if (preg_match('/^https?:\/\//i', $imageFileId) || str_starts_with($imageFileId, '/')) {
            return $imageFileId;
        }

        return '';
    }
}
