<?php

namespace humhub\modules\alexhubwelcome\controllers;

use humhub\modules\alexhubwelcome\forms\ConfigureForm;
use humhub\modules\alexhubwelcome\Module;
use humhub\modules\admin\components\Controller as AdminController;
use Yii;
use yii\web\BadRequestHttpException;
use yii\web\UploadedFile;

class ConfigController extends AdminController
{
    public function actionIndex()
    {
        $module = Yii::$app->getModule('alexhubwelcome');

        if (!$module instanceof Module) {
            throw new BadRequestHttpException('The alexhubwelcome module is not available.');
        }

        $model = ConfigureForm::loadFromModule($module);
        $spaceOptions = ConfigureForm::buildSpaceOptions();

        if ($model->load(Yii::$app->request->post())) {
            for ($index = 0; $index < ConfigureForm::TILE_COUNT; $index++) {
                $headerProperty = ConfigureForm::tileHeaderUploadPropertyName($index);
                $iconProperty = ConfigureForm::tileIconUploadPropertyName($index);

                $model->$headerProperty = UploadedFile::getInstanceByName($model->formName() . '[' . $headerProperty . ']');
                $model->$iconProperty = UploadedFile::getInstanceByName($model->formName() . '[' . $iconProperty . ']');
            }

            $model->funnelTileHeaderUploads = UploadedFile::getInstancesByName($model->formName() . '[funnelTileHeaderUploads]');
            $model->funnelTileIconUploads = UploadedFile::getInstancesByName($model->formName() . '[funnelTileIconUploads]');

            if ($model->saveToModule($module)) {
                Yii::$app->session->setFlash('success', 'Settings saved successfully.');
                return $this->redirect($module->getConfigUrl());
            }
        }

        return $this->render('index', [
            'model' => $model,
            'module' => $module,
            'spaceOptions' => $spaceOptions,
        ]);
    }
}
