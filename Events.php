<?php

namespace humhub\modules\alexhubwelcome;

use humhub\modules\ui\menu\MenuLink;
use Yii;
use yii\base\Event;

class Events
{
    public static function onTopMenuInit(Event $event): void
    {
        $topMenu = $event->sender;

        $isActive = false;
        if (Yii::$app->controller !== null && Yii::$app->controller->module !== null) {
            $isActive = Yii::$app->controller->module->id === 'alexhubwelcome';
        }

        $topMenu->addEntry(new MenuLink([
            'id' => 'alexhubwelcome',
            'icon' => 'home',
            'label' => 'Willkommen',
            'url' => ['/alexhubwelcome/default/index'],
            'sortOrder' => 420,
            'isActive' => $isActive,
        ]));
    }
}
