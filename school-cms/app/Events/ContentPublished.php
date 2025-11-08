<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ContentPublished
{
    use Dispatchable, SerializesModels;

    public $content;
    public $wasRecentlyPublished;

    public function __construct($content, $wasRecentlyPublished = true)
    {
        $this->content = $content;
        $this->wasRecentlyPublished = $wasRecentlyPublished;
    }
}