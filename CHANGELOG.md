# Changelog

<!-- markdownlint-disable MD024 -->

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [0.9.12] - 2026-12-30

### Changed

- Add the missing release notes for versions 0.9.10 and 0.9.11.
- Update the app release metadata.

## [0.9.11] - 2026-12-30

### Security

- Fix transitive dependency vulnerabilities in `uuid`, `fast-xml-parser`, and `minimatch` (#48).

### Contributors

- Thanks to [@Rene-Auberger](https://github.com/Rene-Auberger) for fixing the transitive dependency vulnerabilities (#48).

## [0.9.10] - 2026-12-13

### Fixed

- Fix black gaps between slideshow images with crossfades and next-media preloading (#47).
- Allow browsers to cache slideshow media so images are not downloaded again on every display (#47).

### Contributors

- Thanks to [@Rene-Auberger](https://github.com/Rene-Auberger) for fixing the slideshow gaps and media caching (#47).

## [0.9.9] - 2026-12-10

### Added

- Allow each preset to display an optional, horizontally centered image inside the calendar widget, below the calendar, with an adjustable share of the calendar area (#35).
- Allow the image below the calendar to be a QR code generated in the browser from a text or link (up to 300 characters); QR codes containing a web address are clickable (#35).
- Allow an optional text (up to 300 characters) beside the image or QR code below the calendar.

### Changed

- Replace the slideshow width input with a 15–85% slider while preserving existing settings (#40).
- Make the display layout more compact and give the weather widget the same card styling as the calendar.

### Fixed

- Apply the configured slideshow width when displaying media with weather or calendar (#40).
- Fix the display location search by proxying OpenStreetMap and Open-Meteo requests through the Nextcloud server instead of calling them from the browser.
- Suggest matching locations while typing in the display location search; selecting one fills coordinates and timezone.
- Adapt weather and calendar layouts to narrow columns and small screens without overlapping text.

## [0.9.6] - 2026-12-04

### Fixed

- Allow slideshow widths below 50% while keeping the configured range between 15% and 85%.
- Browse and select media folders at any depth without loading the complete folder tree.
- Use version-compatible Nextcloud file pickers for media folders and notification sounds.

### Changed

- The minimum supported Nextcloud version is now 25.

## [0.9.5] - 2026-11-30

### Added

- **Short URLs for displays** (#36): Assign a unique, easy-to-type slug to a display and redirect it to the full view URL. The README documents optional web-server redirects for root paths such as `/signage/lobby`.
- **Nextcloud controller attributes** (#37): Added PHP attributes alongside existing docblock annotations to prevent deprecation warnings on newer Nextcloud releases while retaining compatibility with older supported versions.
- Custom MP3/WAV notification sounds, preview and adjustable volume for instant messages. Missing files leave messages visible but silent.
- Copyable per-display cURL commands and optional per-message sound suppression.

### Fixed

- Prevent cached instant-message polling responses from replaying stale messages.

### Security

- Public display tokens can only stream supported media files from the active preset's configured media folder, respecting its recursive media setting.

### Contributors

- Thanks to [@ringe](https://github.com/ringe) for contributing both the short URL feature (#36) and the controller-attribute updates (#37).

## [0.9.3] - 2026-11-10

### Added

- Rule-based event filtering for "Hide events" (#29): Each rule has a type (*Hide* or *Show only*) and a match mode (*is exactly*, *starts/ends with*, *contains*). A `*` in the term also enables pattern matching (e.g. `Vacation*` matches titles starting with "Vacation"). Hide rules always win over "show only" rules.
- Live preview below the "Hide events" rules showing the effect on current calendar events.

### Fixed

- Event exclusion terms match substrings of event titles again, as described in the settings UI and expected from earlier versions (#29). Previously, only an exact title match hid an event.
- Event title autocomplete in the preset settings returned no suggestions because the calendar search was missing the `VEVENT` type filter that the event feed already used.

## [0.9.2] - 2026-11-04

### Added

- Custom CSS setting under Stylesheet, applied to all displays after the built-in styles.
- Per-preset “Edge-to-edge slideshow” option that fills the screen with media without margins, borders or rounded corners. It brings back the media-only full-screen mode, which the backend still supported but the settings form no longer showed.
- Norwegian Bokmål translation.

### Changed

- Nextcloud 35 compatibility (#31): Extended maximum supported version to Nextcloud 35.

## [0.9.0] - 2026-09-28

### Added

- Configurable notification sounds for instant messages: disabled, chime, double chime, and bell.
- A responsive settings section menu for General, Stylesheet, Instant messages, Presets and Displays.
- Save actions at the end of each global settings section.

### Changed

- The settings interface now follows the native Nextcloud layout more closely, with a persistent section menu on desktop and a two-row menu on mobile.
- The notification sound is disabled by default and is reset to disabled with the message styling defaults.

## [0.8.12] - 2026-09-25

### Fixed

- The 0.8.10 calendar-key migration could permanently lock a preset onto the wrong calendar when several calendars shared the same display name, by guessing the first match. Ambiguous display names are now left untouched by the migration instead of guessed, matching prior behavior for that case (#18).

## [0.8.11] - 2026-09-24

### Fixed

- Instant message overlay width used 720px as an upper cap instead of a minimum, so it could shrink too narrow on smaller displays. Width now uses a 720px floor with the configured percentage as the effective size in between. Centering now uses a calculated `left` position instead of a horizontal `transform`, per feedback in #11.

## [0.8.10] - 2026-09-24

### Fixed

- Preset calendar selection could silently show the wrong calendar (or none) when two calendars shared the same display name, e.g. after deleting and recreating one. Presets now store the calendar's unique key instead of its display name. Fixes #18.

## [0.8.9] - 2026-09-24

### Fixed

- All-day calendar events could appear one day earlier for displays in timezones behind UTC. Sabre returns the VALUE parameter as an object rather than a plain string, so the all-day check never matched. Fixes #20.

## [0.8.8] - 2026-09-21

### Added

- Backend-configured styling for instant popup messages: background color and opacity, text color, font size, width and screen position, applied to all displays without editing code (#11).

### Fixed

- Style of dialogues in admin panel.
- Save button floating again.

## [0.8.6] - 2026-09-19

### Added

- Optional recursive media search per preset. When enabled, supported images and videos in subfolders of the selected media folder are included in the slideshow.

## [0.8.5] - 2026-09-19

### Added

- Per-display names, IANA timezones and weather coordinates, including OpenStreetMap location search with automatic coordinate and timezone detection.
- Per-preset calendar selection and event exclusion filters.
- Preset and display cloning, with active-preset assignment per display.
- A redesigned administration interface with shared editor patterns for presets and displays, responsive layouts and copy controls for public URLs and control tokens.

### Changed

- Display configuration is now separated from preset configuration: displays own identity, timezone and weather location, while presets own media, widgets, calendars and filters.
- Weather resolution uses the display location and timezone, with Nextcloud Weather as the fallback when no custom location is configured.
- Calendar handling includes all-day, multi-day, recurring and currently running events with corrected date-only and timezone treatment.
- Translation catalogs were synchronized across English, German, French, Dutch, Spanish and Italian, and obsolete translation keys were removed.
- Documentation, asset cache versions and app metadata were updated for the `0.8.5` release.

### Fixed

- Date-only calendar values no longer shift to the previous day in western timezones.
- Hidden widgets no longer leave transient loading placeholders on public displays.
- Preset and display editor actions now restore correctly after saving or cancelling.

## [0.7.9] - 2026-09-09

### Added

- **Fixed [#11](https://github.com/lmaertin/nextcloud-digitalsignage/issues/11)**: Control-token clients can send a short-lived plain-text overlay to one display, while view-token clients can poll and receive it without interrupting the existing display content.
- Instant messages support a configurable duration from 5 to 300 seconds, with a default of 15 seconds.

### Changed

- Only the latest pending message is retained for each display; a newer message replaces the previous one.
- Instant messages are stored in the distributed cache and do not require a database migration.

### Security

- Messages are scoped to the display identified by the control or view token, reject HTML, and are rendered using `textContent`.

## [0.7.8] - 2026-09-09

### Fixed

- **Fixed [#18](https://github.com/lmaertin/nextcloud-digitalsignage/issues/18)**: Calendar displays now include all-day events, currently running and multi-day events, and recurring event occurrences with the correct end time.
- Calendar searches now ignore `VTODO` entries from calendars that also contain task lists.
- Events using `DURATION` instead of `DTEND` are normalized before they reach the display.

### Known limitation

- A currently running event can only be displayed if Nextcloud returns it for the requested timerange. If the calendar backend filters solely by `DTSTART`, an event that started before the timerange begins may not be returned even though its `DTEND` is still in the future.

## [0.7.7] - 2026-09-03

- **Fixed [#14](https://github.com/lmaertin/nextcloud-digitalsignage/issues/14)**: Recurring event times were off by several hours because the timezone of expanded occurrences was ignored; times are now converted to unambiguous instants before reaching the display.

## [0.7.6] - 2026-09-03

- **Fixed**: Saving settings failed with a 400 error because the refresh interval was sent as a number instead of a string.
- **Changed**: The media refresh interval field now only accepts whole minutes.

## [0.7.5] - 2026-08-30

- **Fixed [#14](https://github.com/lmaertin/nextcloud-digitalsignage/issues/14)**: Recurring calendar entries are now included in the display.
- **Fixed [#15](https://github.com/lmaertin/nextcloud-digitalsignage/issues/15)**: Displays refresh their media list when files are added, removed, or changed; the interval is configurable in minutes.
- **Upgrade note**: Existing second-based values migrate automatically to minutes. API consumers must use `imageRefreshIntervalMinutes`.

## [0.7.3] - 2026-08-23

### Changed

- **Nextcloud Weather integration** ([#10](https://github.com/lmaertin/nextcloud-digitalsignage/issues/10)): Removed the redundant manual weather implementation and use the official Nextcloud Weather Status infrastructure and its weather API data and icons instead.
- **Location configuration**: Weather locations and temperature units are taken from the Nextcloud Weather Status settings. For displays that need a specific location, use a dedicated Nextcloud dashboard user with that location configured.
- **Weather display**: Show a compact daily forecast with official Weather Status icons, daily minimum and maximum temperatures, and locale-based Fahrenheit conversion.
- **Clock layout**: Refined the clock layout, including compact alignment of the AM/PM indicator to preserve space for the weather and calendar widgets.
- **Code cleanup**: Removed obsolete weather configuration, provider fallbacks, UI fields, translation entries and unused styling.

## [0.7.0] - 2026-08-15

### Added

- **Widget selection** ([#6](https://github.com/lmaertin/nextcloud-digitalsignage/issues/6)): Configure slideshow, weather, and calendar visibility independently per preset.
- **Event descriptions per preset** ([#7](https://github.com/lmaertin/nextcloud-digitalsignage/issues/7)): Choose independently for each preset whether calendar descriptions are displayed.
- **Header title source**: Choose the global display name, the preset name or no title per preset.
- **Image prefetching**: The next slideshow image is loaded in the background to reduce flickering and visible image buildup during transitions.
- **Adaptive layouts**: The public display adjusts its layout to the selected widgets, including asymmetric weather columns and full-height single-widget layouts.
- **Backward-compatible preset migration**: Existing presets receive all three widgets enabled by default.
- **Calendar event descriptions**: Added an opt-in setting to show sanitized event descriptions below calendar details.

### Changed

- **Responsive public display**: Hidden widgets no longer leave loading placeholders or consume layout space.
- **Preset summaries**: The settings UI now shows which widgets are active for each preset.
- **Asset cache handling**: Updated display and settings assets are loaded with release cache-busting while preserving Nextcloud translations.
- **Calendar layout protection**: Event descriptions are limited to three visible lines to keep displays readable.

### Technical

- Added preset fields `show_slideshow`, `show_weather` and `show_calendar`.
- Added preset field `header_title_source` with backward-compatible `global`, `preset` and `none` values.
- Added database migration `Version1400Date20260815000000`.
- Added database migration `Version1500Date20260815000000` for per-preset event descriptions.
- Added database migration `Version1600Date20260815000000` for per-preset header title sources.
- Added widget-aware layout combinations for desktop and portrait/mobile displays.
- Thanks to [@FahrJo](https://github.com/FahrJo) for the first contribution to the project in [PR #5](https://github.com/lmaertin/nextcloud-digitalsignage/pull/5), which introduced image prefetching for smoother slideshow transitions.

### Fixed

- **Nextcloud 34 compatibility** ([#8](https://github.com/lmaertin/nextcloud-digitalsignage/issues/8)): Replaced deprecated global server lookups with injected public APIs.
- **Controller user ID injection**: Renamed the deprecated `UserId` service alias to `userId`.
- **Public display security values**: Use Nextcloud-provided request tokens and CSP nonces in templates.
- **Preset update state**: Widget selections remain unchanged when an existing preset is updated.
- **Hidden widget placeholders**: Disabled widgets no longer show their initial loading messages.
- **Responsive overflow**: Prevented calendar content and mobile layouts from creating an oversized lower page margin.

## [0.6.1] - 2026-04-21

### Fixed

- **Settings save error**: Fixed JavaScript error that prevented saving settings due to reference to removed `show_display_name` checkbox element

## [0.6.0] - 2026-04-21

### Added

- **Video support**: Display MP4, WebM, MOV, and MKV video files in slideshows
  - Videos play automatically and advance to the next item when finished
  - Mix images and videos in the same folder seamlessly
  - Native HTML5 video playback with muted autoplay
  - Videos respect crop mode settings (fill/fit) using CSS object-fit
  - Supported video formats: `.mp4`, `.webm`, `.mov`, `.mkv`
- **Nextcloud 34 compatibility**: Extended maximum supported version to Nextcloud 34

### Changed

- **UI terminology update**: Replaced "Images" with "Media" throughout the interface to reflect video support

### Technical

- Enhanced `PublicApiController::getImages()` to detect video file extensions and return `type` field (`image` or `video`)
- Rewritten `display.js` slideshow engine:
  - Dynamic element creation (video elements vs. background images)
  - Event-driven auto-advance for videos (`ended`, `error` events)
  - Separate timing logic for images (interval-based) and videos (self-timed)
  - Proper cleanup of video elements and timers on transition
- Added error handling to skip to next item if video fails to load
- Supported image formats (unchanged): `.jpg`, `.jpeg`, `.png`, `.gif`, `.webp`

## [0.5.8] - 2026-04-20

### Added

- German formal variant (de_DE) for formal "Sie" address form alongside informal "du" variant (de)
- Screenshot URLs in info.xml for proper App Store presentation
- Documentation links in info.xml for user and admin guides
- Enhanced app description with feature highlights and use cases

### Changed

- Modernized app store description with emojis and better formatting

### Fixed

- Removed incorrect `<repair-steps>` from info.xml (database migrations are auto-detected, not repair steps)

## [0.5.6] - 2026-04-20

### Changed

- Display name visibility setting moved from global app config to per-preset configuration
- Each preset can now independently control whether to show or hide the display name

### Fixed

- Fixed null pointer errors in fullscreen slideshow mode when weather or calendar elements are not present in the DOM
- Fullscreen slideshow mode no longer throws JavaScript errors when weather or calendar data fails to load

## [0.5.4] - 2026-04-15

### Fixed

- Migration index names were shortened to avoid MySQL/MariaDB identifier-length errors during schema updates.
- Locale fallback now resolves reliably to English for unsupported app languages.
- Fullscreen labels and prompt texts are now fully localized through the app l10n pipeline.

### Added

- Spanish and Italian translation catalogs were added (es, it).

## [0.5.1] - 2026-04-06

### Added

- Per-text-class font size settings for display title, clock, weather and calendar content
- Style settings grouped into layout, colors and text sizes with dedicated reset actions
- Runtime font-size CSS variables so already open public displays can apply typography changes directly

### Changed

- Default split layout width is now 50 percent for a balanced standard layout
- Layout wording in the settings UI was tightened and aligned with the remaining width-based configuration
- README and app metadata were refreshed for the current preset, layout and typography feature set

### Fixed

- Resetting text sizes now restores the configured base defaults instead of legacy scaled values
- Legacy text-scaling paths and outdated translation strings were removed from settings, runtime config and API payloads
- The main settings header no longer uses an emoji label

## [0.5.0] - 2026-04-06

### Added

- Preset management for image and slideshow settings
- French translation updated and aligned with the current feature set
- Dutch translation added for the current feature set
- Separate view token and control token per display
- Remote preset switching through a public control API
- Per-display active preset assignment in the settings UI
- Playback order setting for presets with shuffle and filename order
- Display revision polling so public displays reload after remote changes
- Public config responses including active preset and revision information
- Configurable slideshow width percentage for the standard split layout
- Runtime application of layout changes on already open public displays
- New preset entity, mapper, service and controller
- New display config service to resolve effective settings from global config and active preset
- Database migrations for presets, control tokens, active preset assignment, revision tracking and image order mode
- Unit tests for presets and extended token handling

### Changed

- The visible display title is now defined globally; display entries only use internal labels in the admin UI
- Image and slideshow settings were moved out of the global settings section into presets
- Public display rendering now uses the active preset for image folder, crop mode, interval, fullscreen slideshow mode and playback order
- The settings UI now distinguishes global settings, slideshow presets and displays more clearly
- The settings UI now uses a more consistent layout, title treatment and translation coverage

### Fixed

- JSON error handling for preset requests now returns readable API errors instead of HTML fallbacks
- Broken or missing preset image order values are normalized automatically
- Localization files for German and English were repaired after malformed prefixes caused translation fallback issues
- Display slideshow behavior now supports stable sequential playback by filename and reshuffled playback cycles
- Invalid translation JSON files were repaired so server-side localization works reliably again
- Missing translations for display-management texts were added to English and German catalogs

## [0.0.7] - 2026-02-01

### Added

- Fullscreen toggle button integrated into display header
- Optional auto-prompt for fullscreen mode on page load (configurable setting)
- Chrome/Safari compatibility with webkit fullscreen API prefixes
- Internationalized fullscreen dialog using Nextcloud user language
- Auto-hide functionality for fullscreen button with mouse movement detection

## [0.0.6] - 2026-02-01

### Added

- Autocomplete for event exclusion based on actual calendar event titles
- Customizable display colors (Primary, Background, Text, Gradient Start/End)
- Toggle to show/hide display name on screen

## [0.0.5] - 2026-01-30

### Changed

- Version bump, updated README/Changelog
- Removed: appinfo/database.xml (no longer supported by Nextcloud)

## [0.0.4] - 2026-01-27

### Changed

- Metadata clean up

## [0.0.3] - 2026-01-26

### Added

- Small thumbnail for main screenshot (App Store preview loads faster)
- Further screenshots for app store

## [0.0.2] - 2026-01-26

### Added

- Automated and API-compliant App Store upload via GitHub Actions
- Nightly/pre-release support for App Store uploads
- PNG screenshots optimized and added to app description

### Changed

- Internal scripts and obsolete files removed from release package
- Build and signing process improved and documented

## [0.0.1] - 2026-01-24

### Added

- Initial public release for Nextcloud App Store
