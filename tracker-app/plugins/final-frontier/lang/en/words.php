<?php

// Words swapped across the site for the day: the word on the page => what it becomes. Matched as
// whole words, ignoring case, and written back in the same case (TROOPS => AWAY MISSIONS). A
// language without its own list uses this one, which only finds English words. A replacement
// must not contain a word in the list, or it would be swapped again.

return [
    'Command Staff' => 'Bridge Crew',
    'Troopers' => 'Crew',
    'Trooper' => 'Crew Member',
    'Troops' => 'Away Missions',
    'Troop' => 'Away Mission',
    'Events' => 'Away Missions',
    'Event' => 'Away Mission',
    'Garrisons' => 'Starbases',
    'Garrison' => 'Starbase',
    'Squads' => 'Away Teams',
    'Squad' => 'Away Team',
    'Costumes' => 'Uniforms',
    'Costume' => 'Uniform',
    'Handlers' => 'Red Shirts',
    'Handler' => 'Red Shirt',
    'Sign Up' => 'Engage',
    'Log In' => 'Beam Aboard',
    'Login' => 'Beam Aboard',
    'Log Out' => 'Beam Out',
    'Logout' => 'Beam Out',
    'Search' => 'Scan',
    'Notifications' => 'Subspace Messages',
    'Awards' => 'Commendations',
    'Award' => 'Commendation',
    'Donations' => 'Latinum',
    'Donate' => 'Send Latinum',
    'Photos' => 'Holo-Images',
    'Map' => 'Star Chart',
    'Blasters' => 'Phasers',
    'Blaster' => 'Phaser',
    'Lightsabers' => 'Phasers',
    'Lightsaber' => 'Phaser',
];
