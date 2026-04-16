<?php

namespace humhub\modules\alexhubwelcome;

use humhub\modules\alexhubwelcome\models\WelcomeSettings;
use humhub\components\Module as BaseModule;
use Yii;
use yii\helpers\FileHelper;
use yii\helpers\Url;

class Module extends BaseModule
{
    public const UPLOAD_SUBDIR = 'uploads/alexhubwelcome';

    public function getConfigUrl(): string
    {
        return Url::to(['/alexhubwelcome/config/index']);
    }

    public function getUploadPath(): string
    {
        return Yii::getAlias('@webroot/' . self::UPLOAD_SUBDIR);
    }

    public function getUploadUrl(): string
    {
        return rtrim(Yii::getAlias('@web') . '/' . self::UPLOAD_SUBDIR, '/');
    }

    public function ensureUploadPath(): void
    {
        FileHelper::createDirectory($this->getUploadPath(), 0775, true);
    }

    public function getDefaultPlaceholderImageUrl(): string
    {
        return WelcomeSettings::DEFAULT_PLACEHOLDER_IMAGE_URL;
    }
}
