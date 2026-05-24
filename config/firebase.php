<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Firebase Cloud Messaging (HTTP v1)
    |--------------------------------------------------------------------------
    |
    | Place your Google service account JSON on the server (never commit it).
    | FIREBASE_CREDENTIALS may be an absolute path or a path relative to the
    | project base directory, e.g. storage/app/firebase/service-account.json
    |
    */

    'credentials' => env('FIREBASE_CREDENTIALS'),

    'project_id' => env('FIREBASE_PROJECT_ID'),

    /*
    |--------------------------------------------------------------------------
    | Notification sound
    |--------------------------------------------------------------------------
    |
    | Android: sound file name in res/raw (without extension) or "default".
    | iOS: sound file in the app bundle or "default".
    |
    */

    'sound' => env('FIREBASE_NOTIFICATION_SOUND', 'default'),

    /*
    |--------------------------------------------------------------------------
    | Android notification channel
    |--------------------------------------------------------------------------
    |
    | Must match a channel created in the mobile app (high importance for sound).
    |
    */

    'android_channel_id' => env('FIREBASE_ANDROID_CHANNEL_ID', 'high_importance'),

];
