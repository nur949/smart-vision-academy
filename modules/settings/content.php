<?php

return [
    'integrations' => [
        'title' => 'YouTube and Google reviews', 'icon' => 'youtube',
        'fields' => [
            'youtube_channel_id' => ['type' => 'text', 'label' => 'YouTube channel ID', 'help' => 'Starts with UC, 24 characters. YouTube Studio, Settings, Channel, Advanced settings. The latest videos show on the home page; leave empty to hide the section.'],
            'youtube_video_count' => ['type' => 'number', 'label' => 'Videos to show', 'default' => 3, 'help' => '3 to 6.'],
            'google_place_id' => ['type' => 'text', 'label' => 'Google Place ID', 'help' => 'Find it with the Google Place ID Finder. Leave empty to hide the reviews widget.'],
            'google_places_api_key' => ['type' => 'text', 'label' => 'Google Places API key', 'secret' => true, 'help' => 'Restrict the key to the Places API in Google Cloud. The saved key is never shown here; type a new one to replace it.'],
        ],
    ],
];
