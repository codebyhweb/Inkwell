<?php

declare(strict_types=1);

namespace app\controllers\site;

class LegalController extends SiteController
{
    public function privacy(): never
    {
        $this->page('legal/privacy', ['title' => 'Privacy Policy', 'updated' => '26 October 2026']);
    }

    public function terms(): never
    {
        $this->page('legal/terms', ['title' => 'Terms of Service', 'updated' => '26 October 2026']);
    }

    public function cookies(): never
    {
        $this->page('legal/cookies', ['title' => 'Cookie Policy', 'updated' => '26 October 2026']);
    }

    public function guidelines(): never
    {
        $this->page('legal/guidelines', ['title' => 'Community Guidelines', 'updated' => '26 October 2026']);
    }

    public function copyright(): never
    {
        $this->page('legal/copyright', ['title' => 'Copyright & DMCA Policy', 'updated' => '26 October 2026']);
    }

    public function contentPolicy(): never
    {
        $this->page('legal/content-policy', ['title' => 'Content Policy', 'updated' => '26 October 2026']);
    }

    public function acceptableUse(): never
    {
        $this->page('legal/acceptable-use', ['title' => 'Acceptable Use Policy', 'updated' => '26 October 2026']);
    }

    public function refunds(): never
    {
        $this->page('legal/refunds', ['title' => 'Refunds & Cancellation', 'updated' => '26 October 2026']);
    }

    public function dataDeletion(): never
    {
        $this->page('legal/data-deletion', ['title' => 'Data Deletion Request', 'updated' => '26 October 2026']);
    }

    public function childSafety(): never
    {
        $this->page('legal/child-safety', ['title' => 'Child Safety Standards', 'updated' => '26 October 2026']);
    }
}
