<?php

namespace humhub\modules\alexhubwelcome\widgets;

use humhub\modules\alexhubwelcome\services\WelcomePageService;
use yii\base\Widget;

class WelcomePageWidget extends Widget
{
    public array $settings = [];
    public string $variant = 'home';

    public function run()
    {
        $service = new WelcomePageService();

        if ($this->normalizeVariant($this->variant) === 'funnel') {
            return $this->render('funnel-page', $service->buildFunnelPageData($this->settings));
        }

        return $this->render('welcome-page', $service->buildPageData($this->settings));
    }

    private function normalizeVariant(string $variant): string
    {
        $variant = strtolower(trim($variant));
        return $variant === 'funnel' ? 'funnel' : 'home';
    }

}
