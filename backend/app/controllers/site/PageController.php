<?php

declare(strict_types=1);

namespace app\controllers\site;

class PageController extends SiteController
{
    public function home(): never
    {
        $this->page('home', [
            'featured' => $this->featured(),
            'genres' => $this->genreList(),
            'title' => $this->setting('site_tagline', 'Every Story Begins Here'),
        ]);
    }

    public function features(): never
    {
        $this->page('features', [
            'title' => 'Features — everything you need to read and publish',
        ]);
    }

    public function readers(): never
    {
        $this->page('readers', [
            'title' => 'For Readers — a library that keeps up with you',
        ]);
    }

    public function writers(): never
    {
        $this->page('writers', [
            'title' => 'For Writers — publish serialised fiction',
        ]);
    }

    public function genres(): never
    {
        $this->page('genres', [
            'title' => 'Browse by genre',
            'genres' => $this->genreList(),
            'featured' => $this->featured(),
        ]);
    }

    public function community(): never
    {
        $this->page('community', [
            'title' => 'Community — read together',
        ]);
    }

    public function mobile(): never
    {
        $this->page('mobile', [
            'title' => 'Get the Inkwell app',
        ]);
    }

    public function premium(): never
    {
        $this->page('premium', [
            'title' => 'Inkwell Premium',
        ]);
    }

    public function about(): never
    {
        $this->page('about', [
            'title' => 'About Inkwell',
        ]);
    }

    public function careers(): never
    {
        $this->page('careers', [
            'title' => 'Careers at Inkwell',
        ]);
    }

    public function press(): never
    {
        $this->page('press', [
            'title' => 'Press & media',
        ]);
    }

    public function blog(): never
    {
        $this->page('blog', [
            'title' => 'The Inkwell Journal',
        ]);
    }

    public function help(): never
    {
        $this->page('help', [
            'title' => 'Help Centre',
        ]);
    }

    public function contact(): never
    {
        $this->page('contact', [
            'title' => 'Contact us',
        ]);
    }

    public function accessibility(): never
    {
        $this->page('accessibility', [
            'title' => 'Accessibility',
        ]);
    }
}
