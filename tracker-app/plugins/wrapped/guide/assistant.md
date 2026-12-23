<!--
Notes for the Ask plugin, read while this plugin is enabled. Format: see
plugins/assistant/README.md ("Notes from other plugins"). :opens_on, :menu_until and
:minimum_troops are replaced with this plugin's settings.
-->

## wrapped
route: plugins.wrapped.index
label: Your Wrapped
who: member

Wrapped is a Star Wars themed recap of a trooper's year, played as animated story slides: their
troops, hours in armor, charity raised, busiest months, most-worn costumes, troop squad (who they
trooped with most), milestones and where they stand in the garrison. This page lists every year
they can watch; press Watch. Each year opens on :opens_on (month-day) of that year, and the member
is notified once, through their own notification choices, when theirs is ready.
- Where to find it: in season a glowing "<year> Wrapped" item (for example "2026 Wrapped") sits in the menu bar (on phones,
  beside the menu button) until :menu_until (month-day) of the next year, and a glowing star in
  the bottom corner of every page replays it. Past years are always on this page and on a
  Wrapped button on their service record.
- Who gets one: it takes at least :minimum_troops troop(s) that year, recorded on this tracker.
  Troops from linked trackers (HoloNet) don't count. Troops count the same way as on the service
  record. "No Wrapped yet" means no troop that year so far.
- Numbers update until about a week after the year ends, so late-December troops and late
  "Made It" confirmations still count.
- Sound is off until they press the speaker button.
- Sharing, on the last slides: "Share to your story" makes an image of their year and opens the
  phone's share sheet (Instagram, Facebook and others offer "Add to story" there). Where sharing
  isn't offered, such as on a computer, the image opens full size to screenshot or
  Download. "Save as video" makes a video of the story to save or share. It records as it plays,
  so it takes about a minute; a countdown under the button shows the seconds left. They should keep the
  screen open until it's done: switching apps or letting the phone lock skips part of the video.

### moderator
When an administrator has turned on "Command Staff preview" in the Wrapped plugin's settings,
command staff can watch this year's Wrapped before it opens, to check it ("Command Staff preview:
troopers can watch this from ..."). Troopers and their notifications still wait for the opening
day.
