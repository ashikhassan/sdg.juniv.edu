<?php

use App\Models\NewsletterSubscriber;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Delete newsletter sign-ups that were never confirmed (see config/newsletter.php).
Schedule::command('model:prune', ['--model' => [NewsletterSubscriber::class]])->daily();
