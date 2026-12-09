<?php
return [
    'routes' => [
        // Admin/User page routes
        ['name' => 'page#index', 'url' => '/', 'verb' => 'GET'],

        // Public display page (no auth required)
        ['name' => 'public#display', 'url' => '/public/{token}', 'verb' => 'GET'],
        // Short URL for typing on a TV remote; redirects to the token URL
        ['name' => 'shortUrl#resolve', 'url' => '/s/{slug}', 'verb' => 'GET'],

        // API routes
        ['name' => 'api#getConfig', 'url' => '/api/config', 'verb' => 'GET'],
        ['name' => 'api#getCalendarsList', 'url' => '/api/calendars', 'verb' => 'GET'],
        ['name' => 'api#getFoldersList', 'url' => '/api/folders', 'verb' => 'GET'],
        ['name' => 'api#getCalendar', 'url' => '/api/calendar', 'verb' => 'GET'],
        ['name' => 'api#getEventTitles', 'url' => '/api/event-titles', 'verb' => 'GET'],
        ['name' => 'api#getImages', 'url' => '/api/images', 'verb' => 'GET'],
        ['name' => 'api#getImage', 'url' => '/api/image', 'verb' => 'GET'],
        ['name' => 'location#search', 'url' => '/api/location/search', 'verb' => 'GET'],
        ['name' => 'location#timezone', 'url' => '/api/location/timezone', 'verb' => 'GET'],
        ['name' => 'preset#list', 'url' => '/api/presets', 'verb' => 'GET'],
        ['name' => 'preset#create', 'url' => '/api/presets', 'verb' => 'POST'],
        ['name' => 'preset#update', 'url' => '/api/presets/{id}', 'verb' => 'PUT'],
        ['name' => 'preset#delete', 'url' => '/api/presets/{id}', 'verb' => 'DELETE'],
        ['name' => 'preset#clone', 'url' => '/api/presets/{id}/clone', 'verb' => 'POST'],

        // Public API routes (with token)
        ['name' => 'publicApi#getConfig', 'url' => '/api/public/{token}/config', 'verb' => 'GET'],
        ['name' => 'publicApi#getWeather', 'url' => '/api/public/{token}/weather', 'verb' => 'GET'],
        ['name' => 'publicApi#getWeatherIcon', 'url' => '/api/public/{token}/weather-icon', 'verb' => 'GET'],
        ['name' => 'publicApi#getCalendar', 'url' => '/api/public/{token}/calendar', 'verb' => 'GET'],
        ['name' => 'publicApi#getImages', 'url' => '/api/public/{token}/images', 'verb' => 'GET'],
        ['name' => 'publicApi#getImage', 'url' => '/api/public/{token}/image', 'verb' => 'GET'],
        ['name' => 'publicApi#getMessages', 'url' => '/api/public/{token}/messages', 'verb' => 'GET'],
        ['name' => 'publicApi#getMessageSound', 'url' => '/api/public/{token}/message-sound', 'verb' => 'GET'],
        ['name' => 'publicApi#getCalendarImage', 'url' => '/api/public/{token}/calendar-image', 'verb' => 'GET'],
        ['name' => 'control#activatePreset', 'url' => '/api/control/{controlToken}/activate-preset', 'verb' => 'POST'],
        ['name' => 'control#sendMessage', 'url' => '/api/control/{controlToken}/message', 'verb' => 'POST'],

        // Token management
        ['name' => 'token#create', 'url' => '/api/token/create', 'verb' => 'POST'],
        ['name' => 'token#list', 'url' => '/api/token/list', 'verb' => 'GET'],
        ['name' => 'token#update', 'url' => '/api/token/{id}', 'verb' => 'PUT'],
        ['name' => 'token#clone', 'url' => '/api/token/{id}/clone', 'verb' => 'POST'],
        ['name' => 'token#activatePreset', 'url' => '/api/token/{id}/activate-preset', 'verb' => 'POST'],
        ['name' => 'token#delete', 'url' => '/api/token/delete/{id}', 'verb' => 'DELETE'],

        // Settings
        ['name' => 'settings#saveUser', 'url' => '/settings/user', 'verb' => 'POST'],
        ['name' => 'settings#previewSound', 'url' => '/settings/notification-sound/preview', 'verb' => 'GET'],
    ]
];
