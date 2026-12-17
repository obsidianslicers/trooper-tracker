<?php

// Keys are the English text: plugin.json's description and setting labels and help,
// plus labels the plugin registers. See docs/LOCALIZATION.md.

return [
    'Adds an Ask button to the navbar. Members type a question about the tracker and get a short answer from Claude, built from the FAQ and the tracker\'s own settings, with a button that opens the right page.' => 'Adds an Ask button to the navbar. Members type a question about the tracker and get a short answer from Claude, built from the FAQ and the tracker\'s own settings, with a button that opens the right page.',
    'An "Ask a question" box at the top of the FAQ page, for questions the FAQ doesn\'t answer.' => 'An "Ask a question" box at the top of the FAQ page, for questions the FAQ doesn\'t answer.',
    'An Anthropic API key used only by this plugin. Give it its own spend limit in the Anthropic Console. Leave empty to use ANTHROPIC_API_KEY from the .env file.' => 'An Anthropic API key used only by this plugin. Give it its own spend limit in the Anthropic Console. Leave empty to use ANTHROPIC_API_KEY from the .env file.',
    'An Ask button beside the other member links, on every page.' => 'An Ask button beside the other member links, on every page.',
    'Ask: a Claude API key is set' => 'Ask: a Claude API key is set',
    'Ask: the anthropic-ai/sdk package is installed' => 'Ask: the anthropic-ai/sdk package is installed',
    'Ask may read the sign-ups and costumes of the member asking, and why they can or can\'t sign up for an event, to answer questions about them. It never sees other members\' records, and is never on for members under 18. Say so in your privacy policy before turning it on.' => 'Ask may read the sign-ups and costumes of the member asking, and why they can or can\'t sign up for an event, to answer questions about them. It never sees other members\' records, and is never on for members under 18. Say so in your privacy policy before turning it on.',
    'Claude API key' => 'Claude API key',
    'Let Ask look up the member\'s own records' => 'Let Ask look up the member\'s own records',
    'Model' => 'Model',
    'Monthly spending cap (US dollars)' => 'Monthly spending cap (US dollars)',
    'Questions per member per day' => 'Questions per member per day',
    'Questions per member per minute' => 'Questions per member per minute',
    'Show Ask in the navbar' => 'Show Ask in the navbar',
    'Show Ask on the FAQ page' => 'Show Ask on the FAQ page',
    'The Claude model that answers: claude-haiku-5-5 (cheapest), claude-sonnet-5-5 (default) or claude-opus-5-5.' => 'The Claude model that answers: claude-haiku-5-5 (cheapest), claude-sonnet-5-5 (default) or claude-opus-5-5.',
    'When the month\'s estimated cost reaches this, Ask stops answering until the 1st of next month. 0 turns Ask off.' => 'When the month\'s estimated cost reaches this, Ask stops answering until the 1st of next month. 0 turns Ask off.',
];
