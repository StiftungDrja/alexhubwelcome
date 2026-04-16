<?php

namespace humhub\modules\alexhubwelcome\controllers;

use humhub\components\Controller;

class DefaultController extends Controller
{
    public function actionIndex()
    {
        return $this->render('index');
    }

    public function actionFunnel()
    {
        return $this->render('funnel');
    }
}
