# Digital Signage for Nextcloud

A Nextcloud app for displaying digital info monitors with calendar events and media slideshows.

[![Support me on Ko-fi](https://ko-fi.com/img/githubbutton_sm.svg)](https://ko-fi.com/lmaertin)

Short App Store summary: Public information screens for Nextcloud with calendars, event descriptions, weather, media slideshows (images & videos), presets and remote switching.

Current version: **0.9.6**

![Digital Signage Display](img/screenshot-display.png)

## Features

- **Calendar integration**: Display upcoming, currently running and multi-day events from multiple Nextcloud calendars, including recurring events and all-day events
- **Event descriptions**: Optionally show sanitized calendar descriptions below events, limited to three lines
- **Calendar image**: Select an image from Nextcloud Files per preset; it appears centered below the calendar inside the calendar widget and is hidden together with it; a slider sets the image's share (10–70%) of the calendar area; alternatively show a QR code generated in the browser from a text or link (max. 300 characters, clickable for web addresses); an optional text can be shown beside it
- **Preset-based slideshow control**: Switch media folder, crop mode, playback order, interval and display name visibility via presets
- **Preset widget selection**: Enable or disable the slideshow, weather and calendar independently for each preset
- **Adaptive widget layouts**: Automatically give the remaining widgets the available space; weather is displayed in a narrow vertical column when paired with the slideshow or calendar
- **Media slideshow**: Automated slideshow from a Nextcloud folder with images (JPG, PNG, GIF, WebP) and videos (MP4, WebM, MOV, MKV)
- **Optional recursive media search**: Include supported media files from subfolders of the selected folder independently per preset
- **Video playback**: Native HTML5 video support with muted autoplay and auto-advance to next item after video ends
- **Fullscreen mode**: One-click fullscreen toggle with optional auto-prompt on page load
- **Flexible layout and appearance**: Configure slideshow width, colors and per-text-class font sizes
- **Smart event filtering**: Rule-based event exclusion with match modes (exact, starts/ends with, contains), optional "show only" inversion, autocomplete from actual calendar titles and a live preview of the effect on current events
- **Weather information**: Real-time weather data and icons for a location configured per display
- **Location search**: Search locations through OpenStreetMap; coordinates and the matching IANA timezone are filled automatically
- **Display and control tokens**: Separate public view token and control token per display
- **Remote preset switching**: Activate presets through the control API without opening the settings UI
- **Instant display messages**: Show short-lived overlay messages per display via API without interrupting slideshow, weather or calendar widgets
- **Notification sound**: Play a built-in tone or an MP3/WAV file selected from Nextcloud Files when a new instant message appears
- **Multi-language support**: English, German (informal/formal), French, Dutch, Spanish, Italian and Norwegian Bokmål translations
- **Per-display settings**: Configure the display name, timezone, weather location and active preset independently

See [CHANGELOG.md](CHANGELOG.md) for all release notes.

### Calendar limitation

The display requests calendar entries for the current time through the next 30 days. Currently running events are shown when the Nextcloud calendar backend returns entries that overlap this period. Some calendar backends may filter only by the event start time; in that case, an event that started before the requested period and is still running cannot be displayed because it is not returned by Nextcloud. Events that start within the requested period are not affected.

Instant messages are delivered to one display at a time. The control token is used to send a message, while the matching view token is used by the public display to poll it. Messages are plain text, are limited to 500 characters, and automatically expire after 5 to 300 seconds (15 seconds by default). Only the latest pending message per display is retained.

## Installation

### Requirements

- Nextcloud 25–35
- PHP 7.4 or higher

### Installing in Nextcloud

1. Download the app from the Nextcloud App Store

2. Or clone the app into your Nextcloud `apps/` folder:

   ```bash
   cd /path/to/nextcloud/apps/
   git clone https://github.com/lmaertin/nextcloud-digitalsignage.git
   ```

3. Enable the app in Nextcloud settings or via CLI:
   - UI: **Settings** > **Apps** > "Digital Signage" > **Enable**
   - CLI: `php occ app:enable digitalsignage`

### Configuration

1. Open the **Digital Signage** app in Nextcloud (App overview) – settings are integrated directly on the app page.

2. Configure the following settings (via UI, no file edits needed):

   **Global Display Settings:**
      - **Auto-prompt for fullscreen**: When enabled, displays an optional dialog asking users to activate fullscreen mode when opening the display
      - Useful for kiosk setups and dedicated display devices
      - Can be declined without affecting functionality
      - **Slideshow width in percent**: Use the slider to set the image area's width in the standard split layout (15–85%); the remaining space is used by calendar and weather. Existing width settings are retained.
      - **Media refresh interval (minutes)**: How often the display checks the media folder for changes; use `0` to disable this check

   **Color Customization:**
   - **Primary Color**: Main accent color for UI elements
   - **Background Color**: Display background color
   - **Text Color**: Color for event and information text
   - **Gradient Start/End**: Header gradient colors for title bar
   - Colors can be reset to defaults with one click

   **Instant Message Styling:**
   - **Notification sound**: Choose Disabled, Chime, Bell, Double beep or an MP3/WAV file from Nextcloud Files. Use **Preview** to listen to a built-in tone or the selected file before saving. Adjust playback volume from 0 to 100%; the setting applies to built-in and custom sounds but does not normalize or boost quiet source files. MP3 offers the broadest browser support; WAV is suitable for short sounds but uses more bandwidth. File size and duration are not limited. The selected file is served to public displays, so choose audio suitable for that audience. The file is not copied; if it is deleted or becomes unavailable, messages continue to display without sound. Interact once with the public display after loading to enable sound; for unattended kiosks, allow autoplay for that site in the browser policy.

   **Content Sources:**
   - **Text Sizes**: Configure display, clock, weather and calendar typography per text class

   **Displays:**
   - **Display Name**: Name shown in the display header when the active preset uses the display title
   - **Display timezone**: IANA timezone used by the display clock, date and timed calendar entries
   - **Weather location**: Search for a location with OpenStreetMap; latitude, longitude and timezone are filled automatically
   - **Nextcloud Weather fallback**: If no custom weather coordinates are configured, the user's Nextcloud Weather location is used
   - **Active Preset**: Choose the preset that controls media and widget visibility for this display

   **Media / Slideshow Presets:**
   - **Preset Name**: Administrative name for the preset
   - **Media Folder**: Browse and select any folder depth in your Nextcloud file tree (for example `/Photos/Info-Monitor` or `/Media/Signage`); folders are loaded as you navigate
   - Supports images (JPG, PNG, GIF, WebP) and videos (MP4, WebM, MOV, MKV)
   - **Include media from subfolders**: Optionally search supported media files recursively below the selected folder
   - **Crop Mode**: Choose whether media fills the area or is fully contained with background
   - **Playback Order**: Shuffle media files or play them in ascending filename order
   - **Slide Interval (seconds)**: Duration per image in slideshow (videos play to completion automatically)
   - **Widgets**: Choose whether the slideshow, weather and calendar are shown; at least one widget must remain enabled
   - **Event descriptions**: Choose whether calendar event descriptions are shown for this preset; descriptions are limited to three visible lines
   - **Header title**: Choose whether the display name, the preset name or no title is shown in the display header
   - **Calendar Sources**: Select the calendars shown while this preset is active
   - **Image below calendar**: Optionally select a JPEG, PNG, GIF or WebP image from Nextcloud Files; it is not copied and is served to anyone with the display's public URL
   - **Hide Events**: Rule-based event filtering per preset with autocomplete suggestions from actual calendar titles
     - **Rule type**: *Hide* removes matching events; *Show only* keeps only matching events (hide rules always win)
     - **Match mode**: *is exactly* (full title), *starts/ends with* (anchor pattern like `Ferien*` or `*fest`), or *contains* (substring anywhere; a `*` in the term also enables pattern matching)
     - A live preview shows the effect of the configured rules on current calendar events

   **Display tokens:**
   - **Create new display** creates a dedicated screen entry with its own public view token and control token
   - **Internal display label** is only used to distinguish displays in the admin UI
   - Each display has a **view token** for the public screen URL
   - Each display has a **control token** for remote preset switching
   - Each display can be assigned an active preset

3. Save the settings

![Settings Screen 1](img/screenshot-settings-1.png)
![Settings Screen 2](img/screenshot-settings-2.png)
![Settings Screen 3](img/screenshot-settings-3.png)

## Usage

### Creating a Display

1. Open the Digital Signage app in Nextcloud
2. In the **Displays** section, enter an internal label (for example, "Entrance Monitor")
3. Click **Create Display**
4. Copy the generated view URL and open it on your display device (kiosk mode recommended)
5. Optionally copy the control token for remote preset switching
6. Select the active preset for that display in the admin UI

The display entry also has compact **Preset cURL** and **Message cURL** buttons that copy ready-to-edit commands for its control token.

![Token Management](img/screenshot-tokens.png)

### Short URLs

A full view URL is too long to type on a TV remote. Give a display a **Short URL** in its edit form, for example `lobby`, and open:

```
https://cloud.example.com/apps/digitalsignage/s/lobby
```

It redirects to the display's full view URL. Short URLs are unique across the instance and may contain lowercase letters, digits and hyphens. Uppercase letters typed on the TV are accepted.

Nextcloud only lets its own core apps register URLs outside `/apps/<app>/`, so a root URL such as `/signage/lobby` needs a redirect in the web server:

```apache
# Apache (.htaccess or vhost)
RewriteRule ^/?signage/([A-Za-z0-9-]+)/?$ /apps/digitalsignage/s/$1 [R=302,L]
```

```nginx
# nginx (server block)
location ~ ^/signage/([A-Za-z0-9-]+)/?$ {
    return 302 /apps/digitalsignage/s/$1;
}
```

Without pretty URLs, redirect to `/index.php/apps/digitalsignage/s/$1` instead. Nextcloud's `.htaccess` is regenerated on updates, so put the Apache rule in the vhost config or re-add it after upgrades.

A short URL is easy to guess. Anyone who guesses it can view the display, the same as with the full view URL. Leave the field empty on displays that show sensitive content. Failed lookups are throttled by Nextcloud's brute force protection.

The public image API only streams supported media files from the active preset's configured folder, and includes subfolders only when recursive media is enabled. The optional calendar image is also served read-only to visitors who have the display's public URL. A public view URL cannot be used to retrieve other files from the display owner's account.

### Display View

The public display URL opens a full-screen view without login. This can be opened on a Raspberry Pi, Android tablet, or other device in kiosk mode.

In the default layout, the slideshow and the calendar/weather area share the screen using the configured slideshow width percentage. Changes to the active preset or the display layout config are picked up automatically by connected displays.

When widgets are disabled in a preset, the public display adapts automatically:

- **Slideshow only**: Uses the full available height and width
- **Weather only or calendar only**: Uses the full available display area
- **Slideshow and weather**: Slideshow uses the configured width and weather uses the remaining space
- **Slideshow and calendar**: Slideshow uses the configured width and calendar uses the remaining space
- **Weather and calendar**: Weather uses a narrow vertical column and calendar receives the remaining space
- **All widgets**: Uses the standard slideshow, weather and calendar layout

The weather forecast and calendar adapt to the available width. On small or portrait screens, the layout becomes vertical and the display or individual panels can scroll when needed. On normal landscape displays, overflowing content is clipped without scrollbars.

**Fullscreen Features:**

- **Manual Toggle**: Click the fullscreen button (⛶) in the top-right corner of the header to enter/exit fullscreen mode
- **Auto-prompt**: If enabled in settings, a dialog will appear asking to activate fullscreen mode when the page loads
- **Keyboard Shortcut**: Press `ESC` to exit fullscreen mode
- **Browser Compatibility**: Works in Chrome, Firefox, Safari, and Edge with webkit prefix support

**Kiosk Mode Tips:**

- Enable "Auto-prompt for fullscreen" in settings for automatic fullscreen activation
- Use browser kiosk mode for dedicated displays (e.g., `chromium-browser --kiosk --app=URL`)
- Fullscreen button auto-hides after 5 seconds of inactivity and reappears on mouse movement

#### Allowing notification audio without a user interaction

Browsers may block audio autoplay until someone interacts with the public display. For an unattended Chrome/Chromium kiosk, configure the browser to allow autoplay for the display site:

1. Find the origin of the public display URL, such as `https://nextcloud.example.org` (do not include the display token).
2. Set Chrome's `AutoplayAllowlist` policy to that origin. For example:

   ```json
   {
     "AutoplayAllowlist": [
       "https://nextcloud.example.org"
     ]
   }
   ```

   Apply the policy through your browser/device management system, such as Chrome Enterprise, Group Policy or an MDM profile. `AutoplayAllowlist` is narrower than setting `AutoplayAllowed` to `true`, which allows autoplay on all sites. If the Nextcloud origin also hosts unrelated sites, use a matching URL path pattern where supported. See Google's [URL pattern format](https://chromeenterprise.google/policies/url-patterns/).

3. Reopen the display tab after applying the policy. Chrome applies policy changes to newly opened tabs; check `chrome://policy` to confirm that the policy is active.

For a dedicated, unmanaged Chromium kiosk, the startup flag `--autoplay-policy=no-user-gesture-required` is another option, for example:

```bash
chromium-browser --kiosk --app="YOUR_PUBLIC_DISPLAY_URL" --autoplay-policy=no-user-gesture-required
```

This flag affects the whole browser instance, so use it only for a dedicated signage kiosk. See Google's [AutoplayAllowed](https://chromeenterprise.google/policies/#AutoplayAllowed) and [AutoplayAllowlist](https://chromeenterprise.google/policies/#AutoplayAllowlist) policy references.

### Presets and Displays

- **Global settings** define shared behavior such as colors, layout and text scaling.
- **Layout settings** define how much horizontal space the image area gets in the standard split view.
- **Presets** define media, widget and calendar behavior such as folder, crop mode, playback order, interval, fullscreen slideshow mode, widget selection and event filtering.
- **Displays** own the public view URL, control token, display name, timezone, weather location and active preset.

This separation makes it possible to keep common settings global while switching display modes remotely.

## App Store Meta

- Name: Digital Signage
- Summary: Public information screens for Nextcloud with selectable calendars, weather, media slideshows, presets and remote switching.
- Highlights:
   Selectable calendar, weather and slideshow widgets on public displays without login; presets for widget and slideshow behavior; per-display view and control tokens; configurable layout, colors and text sizes.

## Development

### Local Development

```bash
# Clone Repository
git clone https://github.com/lmaertin/nextcloud-digitalsignage.git
cd digitalsignage

# Configure Git hooks (required for pre-commit checks)
git config core.hooksPath .githooks

# Create symlink in Nextcloud
ln -s $(pwd) /path/to/nextcloud/apps/digitalsignage

# Enable in Nextcloud
cd /path/to/nextcloud
php occ app:enable digitalsignage
```

### Pre-Commit Hooks

Before committing, the following checks are automatically executed:

1. **PHP Syntax Check** - validates all PHP files for syntax errors
2. **PHPUnit Tests** (optional) - runs unit tests if Docker container is available

The pre-commit hook requires:

- PHP CLI (always required)
- Docker and Nextcloud container (optional, tests will be skipped if unavailable)

To skip the hooks (not recommended):

```bash
git commit --no-verify
```

### Database Schema

- No manual database setup required.
- When enabling or updating the app, Nextcloud automatically runs migrations and creates or updates the token and preset tables required for display and preset management.
- Version `0.7.0` adds the `show_slideshow`, `show_weather` and `show_calendar` preset fields. Existing presets receive `1` for all three fields, so the existing layout remains unchanged after upgrading.
- Version `0.7.5` stores the media refresh interval in minutes. Existing values in seconds are migrated automatically during the app update.

## Architecture (overview)

### Backend (PHP)

- PageController: main app page with settings UI
- ApiController: API endpoints for authenticated users
- PublicController: public display page (token-based)
- PublicApiController: API for public displays using the active display preset
- TokenController: display management and preset activation in the authenticated UI
- PresetController: preset CRUD endpoints
- ControlController: public control API for remote preset switching
- SettingsController: settings management
- DisplayConfigService: resolves effective display config from global settings plus active preset
- PresetService: default preset creation and preset serialization

### Frontend (JavaScript)

- display.js: main display view logic, slideshow management, playback order handling, weather API integration, calendar rendering and revision polling for remote preset changes
- settings.js: settings UI logic for preset CRUD, display management, preset assignment and control-token handling

### Data flow

1. Admin configures settings in the app
2. User creates one or more displays in the app
3. Admin creates presets for different slideshow modes
4. A display is assigned an active preset
5. Display opens public URL with the view token
6. PublicApiController validates the token and returns effective config:
    - Global settings
    - Active preset values
    - Calendar entries from Nextcloud Calendar API
    - Image list from Nextcloud Files API
7. display.js loads the content and polls for revision changes
8. Control API can switch presets remotely and trigger a display reload

## APIs

### Authenticated APIs

- `GET /apps/digitalsignage/api/config`
   Returns the authenticated user's global configuration.
- `GET /apps/digitalsignage/api/calendars`
   Lists available Nextcloud calendars.
- `GET /apps/digitalsignage/api/folders`
   Lists available folders for slideshow selection.
- `GET /apps/digitalsignage/api/calendar`
   Returns configured calendar entries.
- `GET /apps/digitalsignage/api/event-titles`
   Returns event titles for autocomplete-based filtering.
- `GET /apps/digitalsignage/api/images`
   Returns images from the configured source folder.
- `GET /apps/digitalsignage/api/image?id=<file_id>`
   Streams a single authenticated image.
- `POST /apps/digitalsignage/settings/user`
   Saves global app settings.

### Display Management APIs

- `POST /apps/digitalsignage/api/token/create`
   Creates a display with internal label, view token, control token and default preset.
- `GET /apps/digitalsignage/api/token/list`
   Lists existing displays, internal labels, view URLs, control tokens and active presets.
- `POST /apps/digitalsignage/api/token/{id}/activate-preset`
   Activates a preset for a display from the authenticated UI.
- `DELETE /apps/digitalsignage/api/token/delete/{id}`
   Deletes a display.

### Preset APIs

- `GET /apps/digitalsignage/api/presets`
   Lists presets for the current user.
- `POST /apps/digitalsignage/api/presets`
   Creates a preset.
- `PUT /apps/digitalsignage/api/presets/{id}`
   Updates a preset.
- `DELETE /apps/digitalsignage/api/presets/{id}`
   Deletes a preset.

Preset payload fields:

- `name`
- `image_folder`
- `image_fit_mode` with values `cover` or `contain`
- `image_order_mode` with values `shuffle` or `filename`
- `slide_interval`
- `fullscreen_slideshow`
- `show_slideshow`
- `show_weather`
- `show_calendar`
- `header_title_source` with values `global`, `preset` or `none`

The widget fields default to `1`. Existing presets are migrated with all three widgets enabled, preserving the previous display behavior.

### Public Display APIs (View token required)

- `GET /apps/digitalsignage/api/public/{token}/config`
   Returns the effective config for the display, including active preset, revision, slideshow settings and widget visibility.
- `GET /apps/digitalsignage/api/public/{token}/calendar`
   Returns calendar data for the public display.
- `GET /apps/digitalsignage/api/public/{token}/images`
   Returns image metadata from the preset's image folder.
- `GET /apps/digitalsignage/api/public/{token}/image?id=<file_id>`
   Streams a single image for the public display.
- `GET /apps/digitalsignage/api/public/{token}/messages?since=<message-id>`
   Returns the current unexpired instant message for the addressed display (or an empty result when no message is pending). Messages are rendered as non-blocking text overlays and automatically disappear after their configured duration.

   The overlay's background color, text color, font size, width and screen position (top, middle or bottom) apply to all displays and are configured in the app settings under "Instant message styling".

### Public Control API (Control token required)

- `POST /apps/digitalsignage/api/control/{controlToken}/activate-preset`
   Activates a preset remotely and increments the display revision so the public display reloads automatically.
- `POST /apps/digitalsignage/api/control/{controlToken}/message`
   Sends an instant overlay message to exactly one display (the one identified by the control token). Multi-display delivery is done by repeating the request for each display control token.

Request body:

- `message` (string, required)
   Plain-text message (max 500 characters).
- `duration` (integer seconds, optional, default `15`)
   Display duration. Allowed range: `5` to `300` seconds.
- `playSound` (boolean, optional)
   `false` suppresses the sound for this message only. If omitted or `true`, the display follows the global notification sound setting; a globally disabled sound remains disabled.

Request body:

- `presetId`
   Activate by numeric preset ID.
- `presetName`
   Activate by preset name.

Example:

```bash
curl -X POST \
   -H "Content-Type: application/json" \
   -d '{"presetName":"Slides"}' \
   "https://example.com/index.php/apps/digitalsignage/api/control/<control-token>/activate-preset"
```

Instant message example:

```bash
curl -X POST \
   -H "Content-Type: application/json" \
   -d '{"message":"The meeting room is reserved until 16:00.","duration":15,"playSound":true}' \
   "https://example.com/index.php/apps/digitalsignage/api/control/<control-token>/message"
```

## Example: Remote Control via IR with a Raspberry

See [IRCONTROL.md](IRCONTROL.md) for instructions how to setup a profile switcher via a IR remote on a Raspberry Pi.

## Security

### Token Security

- View and control tokens are generated using cryptographically secure random bytes
- Each token is unique and user-specific
- View tokens are intended for display devices
- Control tokens are intended for automation and remote preset switching
- Displays can be revoked by deleting them in the UI
- Optional short URLs are guessable by design; unknown short URLs are throttled by brute force protection

### API Security

- All authenticated endpoints require Nextcloud user login
- Public display APIs require a valid view token
- Public control API requires a valid control token
- CSRF tokens are validated on all state-changing operations
- Content Security Policy restricts external API access to whitelisted domains

### Best Practices

- Do not share display tokens in unsecured channels
- Rotate tokens regularly if compromised
- Use HTTPS in production for all display URLs
- Consider network isolation for production displays

## Troubleshooting

### Display shows blank

- Check calendar configuration is saved
- Verify calendar has events
- Check image folder is selected and contains images
- Open browser console (F12) for API errors

### Weather not loading

- Verify latitude/longitude are set correctly
- Weather API requires HTTPS connection

### Images not loading

- Ensure folder path is correct (`/path/to/folder`)
- Verify user has read permissions to folder
- Check images are in supported format (JPG, PNG, GIF, WebP)

### Token issues

- Verify the correct view token or control token is being used
- Ensure the display has not been deleted
- Check that the public display URL includes the correct view token
- Check that control API calls use the control token, not the view token

## Publishing to App Store

See [CODE_SIGNING.md](CODE_SIGNING.md) for instructions on code signing and publishing to the Nextcloud App Store.

### Checklist for App Store Submission

- [ ] Code signing certificate generated and CSR submitted
- [ ] Screenshots added to `img/` folder (see [img/SCREENSHOTS.md](img/SCREENSHOTS.md))
- [ ] Version number updated in `appinfo/info.xml`
- [ ] CHANGELOG.md updated with release notes
- [ ] Release tagged in Git
- [ ] App archive created and signed
- [ ] Submitted to <https://apps.nextcloud.com/>

## GitHub Secrets for Release and App Store Upload

For automated releases and App Store uploads, the following GitHub Secrets are required:

- **CODESIGN_KEY**: Private key for code signing (content of `certificates/digitalsignage.key`). Used in the release workflow to sign the release archive. Never make this public.
- **NC_APPSTORE_TOKEN**: API token for the Nextcloud App Store (generate in the App Store developer portal). Used in the upload workflow to automatically upload the signed release.

**Function:**

- `CODESIGN_KEY` is written to a file in the workflow and used by OpenSSL for signing.
- `NC_APPSTORE_TOKEN` is passed as an environment variable to the upload script and authenticates the API request to the App Store.

**How to set the secrets:**

- GitHub Repository → Settings → Secrets and variables → Actions → New repository secret
- Name: `CODESIGN_KEY`, Value: (content of `digitalsignage.key`)
- Name: `NC_APPSTORE_TOKEN`, Value: (your App Store API token)

The secrets are never stored in the repository and are only accessible to GitHub Actions.

## License

AGPL-3.0 - See [LICENSE](LICENSE) file for details.

## Support

If you have questions or encounter issues:

- Open an issue: <https://github.com/lmaertin/nextcloud-digitalsignage/issues>
- Check documentation in this README
- Review the [CHANGELOG](CHANGELOG.md) for recent changes
- See Troubleshooting section above

## Contributing

Contributions are welcome! Please:

1. Fork the repository
2. Create a feature branch
3. Make your changes with clear commit messages
4. Submit a pull request

## Authors

See [AUTHORS](AUTHORS) file for list of contributors.
