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

        $entry = new MenuLink();
        $entry->setId('alexhubwelcome');
        $entry->setLabel('Willkommen');
        $entry->setUrl(['/alexhubwelcome/default/index']);
        $entry->setSortOrder(420);

        $isActive = false;
        if (Yii::$app->controller !== null && Yii::$app->controller->module !== null) {
            $isActive = Yii::$app->controller->module->id === 'alexhubwelcome';
        }
        $entry->setIsActive($isActive);

        $topMenu->addEntry($entry);
    }
}
