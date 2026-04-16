<?php

use humhub\modules\alexhubwelcome\Events;
use humhub\widgets\TopMenu;

return [
    'id' => 'alexhubwelcome',
    'class' => \humhub\modules\alexhubwelcome\Module::class,
    'namespace' => 'humhub\modules\alexhubwelcome',
    'events' => [
        [
            'class' => TopMenu::class,
            'event' => TopMenu::EVENT_INIT,
            'callback' => [Events::class, 'onTopMenuInit'],
        ],
    ],
];
