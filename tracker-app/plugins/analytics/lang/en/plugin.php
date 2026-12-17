<?php

// Keys are the English text: plugin.json's description and setting labels and help,
// plus labels the plugin registers. See docs/LOCALIZATION.md.

return [
    'Analytics service' => 'Analytics service',
    'Clarity project ID' => 'Clarity project ID',
    'From the Clarity project\'s Settings > Setup. Leave empty to use CLARITY_PROJECT_ID from the .env file; with neither, Clarity isn\'t used.' => 'From the Clarity project\'s Settings > Setup. Leave empty to use CLARITY_PROJECT_ID from the .env file; with neither, Clarity isn\'t used.',
    'From the PostHog project\'s settings (it starts with phc_). It is visible in each page. Leave empty to use POSTHOG_KEY from the .env file; with neither, PostHog isn\'t used.' => 'From the PostHog project\'s settings (it starts with phc_). It is visible in each page. Leave empty to use POSTHOG_KEY from the .env file; with neither, PostHog isn\'t used.',
    'Hide page text in recordings' => 'Hide page text in recordings',
    'Link visits to the trooper' => 'Link visits to the trooper',
    'PostHog host' => 'PostHog host',
    'PostHog project token' => 'PostHog project token',
    'Recordings show the layout, clicks and scrolling with the text blocked out, so names, emails and phone numbers on the page are not sent. What members type in forms is never recorded either way.' => 'Recordings show the layout, clicks and scrolling with the text blocked out, so names, emails and phone numbers on the page are not sent. What members type in forms is never recorded either way.',
    'Sends the trooper\'s id number and role (never their name or email), so one member\'s visits can be followed across pages and devices.' => 'Sends the trooper\'s id number and role (never their name or email), so one member\'s visits can be followed across pages and devices.',
    'Shows how members use the site: the pages they visit, what they click and, where the service records them, replays of their visits. Works with PostHog and Microsoft Clarity, one or both.' => 'Shows how members use the site: the pages they visit, what they click and, where the service records them, replays of their visits. Works with PostHog and Microsoft Clarity, one or both.',
    'https://us.i.posthog.com for a US project, https://eu.i.posthog.com for an EU one. Leave empty to use POSTHOG_HOST from the .env file, then the US host.' => 'https://us.i.posthog.com for a US project, https://eu.i.posthog.com for an EU one. Leave empty to use POSTHOG_HOST from the .env file, then the US host.',
];
