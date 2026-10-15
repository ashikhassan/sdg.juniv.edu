<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Newsletter subscriptions
    |--------------------------------------------------------------------------
    |
    | Contact shown on the newsletter privacy policy, the date that policy was
    | last changed, and how long unconfirmed sign-ups are kept before pruning.
    |
    */

    'contact_email' => env('NEWSLETTER_CONTACT_EMAIL'),

    'policy_updated_at' => env('NEWSLETTER_POLICY_UPDATED_AT', '2026-10-14'),

    'prune_unconfirmed_after_days' => (int) env('NEWSLETTER_PRUNE_UNCONFIRMED_AFTER_DAYS', 30),

];
