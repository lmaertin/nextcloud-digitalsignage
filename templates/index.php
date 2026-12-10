          <!-- Bereich 'Show title bar' entfernt, da durch Display-Name-Option ersetzt -->
<!-- Farbsynchronisation jetzt in settings.js ausgelagert (CSP-konform) -->
<?php
$l = $_['l10n'];
$assetVersion = static fn (string $relativePath): string => (string)@filemtime(__DIR__ . '/../' . $relativePath) ?: '0';
?>

<link rel="stylesheet" href="<?php p($_['url_generator']->linkTo('digitalsignage', 'css/settings.css')); ?>?v=<?php p($assetVersion('css/settings.css')); ?>" />
<?php if ($_['picker_version'] !== null): ?>
  <?php $pickerCss = 'js/picker-' . $_['picker_version'] . '.css'; ?>
  <link rel="stylesheet" href="<?php p($_['url_generator']->linkTo('digitalsignage', $pickerCss)); ?>?v=<?php p($assetVersion($pickerCss)); ?>" />
<?php endif; ?>

<div id="app-content">
  <div id="app-content-wrapper" class="ds-page-shell">
    <div class="ds-stack">
      <nav class="ds-section-nav" aria-label="<?php p($l->t('Settings sections')); ?>">
        <a href="#general-settings"><?php p($l->t('General')); ?></a>
        <a href="#stylesheet-settings"><?php p($l->t('Stylesheet')); ?></a>
        <a href="#instant-messages"><?php p($l->t('Instant messages')); ?></a>
        <a href="#presets"><?php p($l->t('Media / Slideshow presets')); ?></a>
        <a href="#displays"><?php p($l->t('Displays')); ?></a>
      </nav>

      <div class="section ds-section">
        <h3 class="ds-section-title"><?php p($l->t('Digital Signage')); ?></h3>
        <p class="ds-section-subtitle"><?php p($l->t('Configure your digital display')); ?></p>

        <!-- General Settings -->
        <div class="ds-subsection" id="general-settings">
          <h4 class="ds-subsection-title"><?php p($l->t('General')); ?></h4>
          <div class="ds-form-grid">
            <div class="ds-form-group">
              <div class="ds-checkbox-row">
                <input type="checkbox" id="auto_fullscreen_prompt" name="auto_fullscreen_prompt" value="1" <?php if (isset($_['auto_fullscreen_prompt']) && $_['auto_fullscreen_prompt'] === '1') print 'checked'; ?> />
                <label for="auto_fullscreen_prompt" class="ds-label"><?php p($l->t('Auto-prompt for fullscreen')); ?></label>
              </div>
              <span class="ds-hint"><?php p($l->t('Automatically ask to enter fullscreen mode when opening the display')); ?></span>
            </div>
            <div class="ds-form-group">
              <label for="image_refresh_interval_minutes" class="ds-label"><?php p($l->t('Image refresh interval (minutes)')); ?></label>
              <input type="number" id="image_refresh_interval_minutes" name="image_refresh_interval_minutes" value="<?php p($_['image_refresh_interval_minutes'] ?? '15'); ?>" min="0" step="1" class="ds-input" />
              <span class="ds-hint"><?php p($l->t('Refreshes the slideshow when the media folder changes. Set 0 to disable polling.')); ?></span>
            </div>
          </div>
        </div>

        <div class="ds-save-actions">
          <button type="button" class="button primary save-settings-btn"><?php p($l->t('Save')); ?></button>
          <span class="ds-message"></span>
        </div>

        <div class="ds-subsection" id="stylesheet-settings">
          <h4 class="ds-subsection-title"><?php p($l->t('Stylesheet')); ?></h4>

          <div class="ds-settings-group">
            <h5 class="ds-settings-group-title"><?php p($l->t('Layout')); ?></h5>
            <p class="ds-settings-group-subtitle"><?php p($l->t('Adjust column proportions for the display layout.')); ?></p>
            <div class="ds-form-grid">
              <div class="ds-form-group">
                <label for="content_split_ratio" class="ds-label">
                  <?php p($l->t('Slideshow width percent')); ?>
                  <output id="content-split-ratio-value" for="content_split_ratio" class="ds-hint"><?php p($_['content_split_ratio'] ?? '50'); ?>%</output>
                </label>
                <input type="range" id="content_split_ratio" name="content_split_ratio" value="<?php p($_['content_split_ratio'] ?? '50'); ?>" min="15" max="85" step="1" class="ds-input ds-range" />
                <span class="ds-hint">15% – 85%</span>
                <span class="ds-hint"><?php p($l->t('Width of the slideshow column. The remaining width is used for the calendar/weather column.')); ?></span>
              </div>
            </div>
            <div class="ds-subsection-actions ds-subsection-actions-end">
              <button type="button" id="reset-layout-btn" class="button ds-button-compact">
                <?php p($l->t('Reset to defaults')); ?>
              </button>
            </div>
          </div>

          <div class="ds-settings-group">
            <h5 class="ds-settings-group-title"><?php p($l->t('Colors')); ?></h5>
            <p class="ds-settings-group-subtitle"><?php p($l->t('Configure display colors. Gradient applies to title bar only.')); ?></p>
            <div class="ds-form-grid ds-form-grid-colors">
              <div class="ds-form-group ds-color-group">
                <label for="color_primary" class="ds-label"><?php p($l->t('Primary')); ?></label>
                <div class="ds-color-controls">
                  <input type="color" id="color_primary" name="color_primary" value="<?php p($_['color_primary'] ?? '#0066cc'); ?>" class="ds-input ds-color-picker" />
                  <input type="text" id="color_primary_hex" name="color_primary_hex" value="<?php p($_['color_primary'] ?? '#0066cc'); ?>" maxlength="7" class="ds-input ds-color-hex" />
                </div>
              </div>
              <div class="ds-form-group ds-color-group">
                <label for="color_bg" class="ds-label"><?php p($l->t('Background')); ?></label>
                <div class="ds-color-controls">
                  <input type="color" id="color_bg" name="color_bg" value="<?php p($_['color_bg'] ?? '#f8f9fa'); ?>" class="ds-input ds-color-picker" />
                  <input type="text" id="color_bg_hex" name="color_bg_hex" value="<?php p($_['color_bg'] ?? '#f8f9fa'); ?>" maxlength="7" class="ds-input ds-color-hex" />
                </div>
              </div>
              <div class="ds-form-group ds-color-group">
                <label for="color_text" class="ds-label"><?php p($l->t('Text')); ?></label>
                <div class="ds-color-controls">
                  <input type="color" id="color_text" name="color_text" value="<?php p($_['color_text'] ?? '#2c3e50'); ?>" class="ds-input ds-color-picker" />
                  <input type="text" id="color_text_hex" name="color_text_hex" value="<?php p($_['color_text'] ?? '#2c3e50'); ?>" maxlength="7" class="ds-input ds-color-hex" />
                </div>
              </div>
              <div class="ds-form-group ds-color-group">
                <label for="color_gradient_start" class="ds-label"><?php p($l->t('Gradient Start')); ?></label>
                <div class="ds-color-controls">
                  <input type="color" id="color_gradient_start" name="color_gradient_start" value="<?php p($_['color_gradient_start'] ?? '#0066cc'); ?>" class="ds-input ds-color-picker" />
                  <input type="text" id="color_gradient_start_hex" name="color_gradient_start_hex" value="<?php p($_['color_gradient_start'] ?? '#0066cc'); ?>" maxlength="7" class="ds-input ds-color-hex" />
                </div>
              </div>
              <div class="ds-form-group ds-color-group">
                <label for="color_gradient_end" class="ds-label"><?php p($l->t('Gradient End')); ?></label>
                <div class="ds-color-controls">
                  <input type="color" id="color_gradient_end" name="color_gradient_end" value="<?php p($_['color_gradient_end'] ?? '#3399ff'); ?>" class="ds-input ds-color-picker" />
                  <input type="text" id="color_gradient_end_hex" name="color_gradient_end_hex" value="<?php p($_['color_gradient_end'] ?? '#3399ff'); ?>" maxlength="7" class="ds-input ds-color-hex" />
                </div>
              </div>
            </div>
            <div class="ds-subsection-actions ds-subsection-actions-end">
              <button type="button" id="reset-colors-btn" class="button ds-button-compact">
                <?php p($l->t('Reset to defaults')); ?>
              </button>
            </div>
          </div>

          <div class="ds-settings-group">
            <h5 class="ds-settings-group-title"><?php p($l->t('Text sizes')); ?></h5>
            <p class="ds-settings-group-subtitle"><?php p($l->t('Set font sizes per text class using relative rem values.')); ?></p>
            <div class="ds-form-grid ds-form-grid-compact">
              <?php foreach (($_['text_size_fields'] ?? []) as $field): ?>
              <div class="ds-form-group">
                <label for="<?php p($field['configKey']); ?>" class="ds-label"><?php p($l->t($field['label'])); ?></label>
                <input type="number" id="<?php p($field['configKey']); ?>" name="<?php p($field['configKey']); ?>" value="<?php p($field['value']); ?>" placeholder="<?php p($field['default']); ?>" min="0.1" step="0.1" inputmode="decimal" class="ds-input" data-text-size-field="1" data-default-value="<?php p($field['default']); ?>" />
              </div>
              <?php endforeach; ?>
            </div>
            <div class="ds-subsection-actions ds-subsection-actions-end">
              <button type="button" id="reset-text-sizes-btn" class="button ds-button-compact">
                <?php p($l->t('Reset to defaults')); ?>
              </button>
            </div>
          </div>

          <div class="ds-settings-group">
            <h5 class="ds-settings-group-title"><?php p($l->t('Custom CSS')); ?></h5>
            <p class="ds-settings-group-subtitle"><?php p($l->t('Additional CSS applied to all displays after the built-in styles.')); ?></p>
            <div class="ds-form-group ds-form-group-full">
              <textarea id="custom_css" name="custom_css" rows="8" spellcheck="false" class="ds-input ds-code-input" placeholder=".slideshow-box { border-radius: 0; }"><?php p($_['custom_css'] ?? ''); ?></textarea>
            </div>
          </div>

        </div>

        <div class="ds-save-actions">
          <button type="button" class="button primary save-settings-btn"><?php p($l->t('Save')); ?></button>
          <span class="ds-message"></span>
        </div>

        <div class="ds-subsection" id="instant-messages">
          <h4 class="ds-subsection-title"><?php p($l->t('Instant messages')); ?></h4>

          <div class="ds-settings-group">
            <h5 class="ds-settings-group-title"><?php p($l->t('Instant message styling')); ?></h5>
            <p class="ds-settings-group-subtitle"><?php p($l->t('Configure how the overlay for instant messages (sent via the control API) is displayed on all screens.')); ?></p>
            <div class="ds-form-grid ds-form-grid-compact">
              <div class="ds-form-group ds-color-group">
                <label for="message_bg_color" class="ds-label"><?php p($l->t('Background')); ?></label>
                <div class="ds-color-controls">
                  <input type="color" id="message_bg_color" name="message_bg_color" value="<?php p($_['message_bg_color'] ?? '#0066cc'); ?>" class="ds-input ds-color-picker" />
                  <input type="text" id="message_bg_color_hex" name="message_bg_color_hex" value="<?php p($_['message_bg_color'] ?? '#0066cc'); ?>" maxlength="7" class="ds-input ds-color-hex" />
                </div>
              </div>
              <div class="ds-form-group">
                <label for="message_bg_opacity" class="ds-label"><?php p($l->t('Background opacity')); ?> <span id="message_bg_opacity_value" class="ds-hint"><?php p($_['message_bg_opacity'] ?? '50'); ?>%</span></label>
                <input type="range" id="message_bg_opacity" value="<?php p($_['message_bg_opacity'] ?? '50'); ?>" min="0" max="100" step="1" class="ds-input ds-range" />
              </div>
              <div class="ds-form-group ds-color-group">
                <label for="message_text_color" class="ds-label"><?php p($l->t('Text color')); ?></label>
                <div class="ds-color-controls">
                  <input type="color" id="message_text_color" name="message_text_color" value="<?php p($_['message_text_color'] ?? '#ffffff'); ?>" class="ds-input ds-color-picker" />
                  <input type="text" id="message_text_color_hex" name="message_text_color_hex" value="<?php p($_['message_text_color'] ?? '#ffffff'); ?>" maxlength="7" class="ds-input ds-color-hex" />
                </div>
              </div>
              <div class="ds-form-group">
                <label for="message_font_size" class="ds-label"><?php p($l->t('Font size (rem)')); ?></label>
                <input type="number" id="message_font_size" value="<?php p($_['message_font_size'] ?? '1.0'); ?>" min="0.5" max="4" step="0.1" inputmode="decimal" class="ds-input" />
              </div>
              <div class="ds-form-group">
                <label for="message_width_percent" class="ds-label"><?php p($l->t('Width (percent of screen)')); ?></label>
                <input type="number" id="message_width_percent" value="<?php p($_['message_width_percent'] ?? '88'); ?>" min="20" max="100" step="1" class="ds-input" />
              </div>
              <div class="ds-form-group">
                <label for="message_position" class="ds-label"><?php p($l->t('Position')); ?></label>
                <select id="message_position" class="ds-input">
                  <option value="top" <?php if (($_['message_position'] ?? 'top') === 'top') p('selected'); ?>><?php p($l->t('Top')); ?></option>
                  <option value="middle" <?php if (($_['message_position'] ?? 'top') === 'middle') p('selected'); ?>><?php p($l->t('Middle')); ?></option>
                  <option value="bottom" <?php if (($_['message_position'] ?? 'top') === 'bottom') p('selected'); ?>><?php p($l->t('Bottom')); ?></option>
                </select>
              </div>
            </div>
            <div class="ds-message-preview-screen" id="message-style-preview-screen">
              <div class="ds-message-preview-bubble" id="message-style-preview-bubble"><?php p($l->t('Live preview: the meeting room is reserved until 16:00.')); ?></div>
            </div>
            <div class="ds-form-grid ds-form-grid-compact">
              <div class="ds-form-group ds-form-group-full ds-notification-sound-select">
                <label for="message_sound" class="ds-label"><?php p($l->t('Notification sound')); ?></label>
                <div class="ds-input-row ds-notification-sound-select-row">
                  <select id="message_sound" name="message_sound" class="ds-input">
                    <option value="none" <?php if (($_['message_sound'] ?? 'none') === 'none') p('selected'); ?>><?php p($l->t('Disabled')); ?></option>
                    <option value="chime" <?php if (($_['message_sound'] ?? 'none') === 'chime') p('selected'); ?>><?php p($l->t('Chime')); ?></option>
                    <option value="double" <?php if (($_['message_sound'] ?? 'none') === 'double') p('selected'); ?>><?php p($l->t('Double beep')); ?></option>
                    <option value="bell" <?php if (($_['message_sound'] ?? 'none') === 'bell') p('selected'); ?>><?php p($l->t('Bell')); ?></option>
                    <option value="custom" <?php if (($_['message_sound'] ?? 'none') === 'custom') p('selected'); ?>><?php p($l->t('Custom sound file')); ?></option>
                  </select>
                  <button type="button" id="preview-message-sound-btn" class="button ds-button-compact" data-has-saved-sound="<?php p(!empty($_['message_sound_file_name']) && empty($_['message_sound_file_missing']) ? 'true' : 'false'); ?>" <?php if (($_['message_sound'] ?? 'none') === 'none' || (($_['message_sound'] ?? 'none') === 'custom' && (empty($_['message_sound_file_name']) || !empty($_['message_sound_file_missing'])))) p('disabled'); ?>><?php p($l->t('Preview')); ?></button>
                </div>
                <span id="message-sound-preview-status" class="ds-hint" aria-live="polite"></span>
              </div>
              <span class="ds-hint ds-form-group-full"><?php p($l->t('If audio is blocked, click the public display once. Unattended kiosks need an autoplay browser policy.')); ?></span>
              <input type="hidden" id="message_sound_file_path" value="" />
              <input type="hidden" id="message_sound_clear_file" value="0" />
              <div id="custom-sound-controls" class="ds-form-group-full ds-object-editor ds-notification-sound-controls" <?php if (($_['message_sound'] ?? 'none') !== 'custom') p('hidden'); ?>>
                <h6 class="ds-settings-group-title"><?php p($l->t('Custom sound file')); ?></h6>
                <p class="ds-settings-group-subtitle"><?php p($l->t('Supported formats: MP3 and WAV. Choose a sound appropriate for your audience.')); ?></p>
                <div class="ds-input-row ds-picker-row">
                  <button type="button" id="choose-message-sound-btn" class="button ds-button-compact"><?php p($l->t('Choose sound file')); ?></button>
                  <span id="message-sound-file-status" class="ds-hint ds-picker-status" aria-live="polite">
                    <?php if (!empty($_['message_sound_file_missing'])): ?>
                      <?php p($l->t('Selected sound file is unavailable.')); ?>
                    <?php elseif (!empty($_['message_sound_file_name'])): ?>
                      <?php p($_['message_sound_file_name']); ?>
                    <?php else: ?>
                      <?php p($l->t('No custom sound selected.')); ?>
                    <?php endif; ?>
                  </span>
                </div>
              </div>
              <div class="ds-form-group ds-form-group-full">
                <label for="message_sound_volume" class="ds-label">
                  <?php p($l->t('Notification volume')); ?>
                  <span id="message-sound-volume-value" class="ds-hint"><?php p($_['message_sound_volume'] ?? '100'); ?>%</span>
                </label>
                <input type="range" id="message_sound_volume" name="message_sound_volume" min="0" max="100" step="1" value="<?php p($_['message_sound_volume'] ?? '100'); ?>" class="ds-input ds-range" />
              </div>
            </div>
            <div class="ds-subsection-actions ds-subsection-actions-end">
              <button type="button" id="reset-message-style-btn" class="button ds-button-compact">
                <?php p($l->t('Reset to defaults')); ?>
              </button>
            </div>
          </div>
        </div>

        <div class="ds-save-actions">
          <button type="button" class="button primary save-settings-btn"><?php p($l->t('Save')); ?></button>
          <span class="ds-message"></span>
        </div>

        <div class="ds-subsection ds-preset-section" id="presets">
          <h4 class="ds-subsection-title"><?php p($l->t('Media / Slideshow presets')); ?></h4>
          <span class="ds-hint ds-section-hint"><?php p($l->t('Configure media, calendar, display and widget behavior for each preset.')); ?></span>
          <div class="ds-preset-list-heading"><?php p($l->t('Existing presets')); ?></div>
          <div id="presets-container" class="ds-tokens-list"><?php p($l->t('Loading...')); ?></div>
          <div class="ds-subsection ds-preset-create-section">
            <button class="button primary" id="new-preset-btn"><?php p($l->t('New preset')); ?></button>
          </div>
          <div class="ds-preset-editor ds-object-editor" id="preset-editor" hidden>
            <div class="ds-form-grid ds-form-grid-compact">
            <input type="hidden" id="preset-id" value="" />
            <div class="ds-preset-group-title"><?php p($l->t('Basics')); ?></div>
            <div class="ds-form-group">
              <label for="preset-name" class="ds-label"><?php p($l->t('Preset name')); ?></label>
              <input type="text" id="preset-name" placeholder="<?php p($l->t('Media / Slideshow preset name')); ?>" class="ds-input" />
            </div>

            <div class="ds-preset-group-title"><?php p($l->t('Media')); ?></div>
            <div class="ds-preset-folder-options ds-form-group-full">
              <div class="ds-form-group ds-preset-folder-field" role="group" aria-labelledby="preset-folder-label">
                <span id="preset-folder-label" class="ds-label"><?php p($l->t('Media folder')); ?></span>
                <input type="hidden" id="preset-image-folder" />
                <div class="ds-input-row ds-picker-row">
                  <button type="button" id="choose-preset-folder-btn" class="button ds-button-compact"><?php p($l->t('Select folder')); ?></button>
                  <span id="preset-folder-path" class="ds-hint ds-picker-status" aria-live="polite"></span>
                </div>
                <span id="preset-folder-status" class="ds-hint" aria-live="polite"></span>
              </div>
              <div class="ds-checkbox-row ds-preset-recursive-option">
                <input type="checkbox" id="preset-recursive-media" value="1" />
                <label for="preset-recursive-media" class="ds-label"><?php p($l->t('Include media from subfolders')); ?></label>
              </div>
            </div>

            <div class="ds-form-group">
              <label for="preset-image-order-mode" class="ds-label"><?php p($l->t('Playback order')); ?></label>
              <select id="preset-image-order-mode" class="ds-input">
                <option value="shuffle"><?php p($l->t('Shuffle')); ?></option>
                <option value="filename"><?php p($l->t('By filename')); ?></option>
              </select>
              <span class="ds-hint"><?php p($l->t('Shuffle mixes media files, By filename uses ascending filename order.')); ?></span>
            </div>

            <div class="ds-form-group">
              <label for="preset-slide-interval" class="ds-label"><?php p($l->t('Slide interval (seconds)')); ?></label>
              <input type="number" id="preset-slide-interval" value="10" min="5" max="300" class="ds-input" />
              <span class="ds-hint"><?php p($l->t('Duration per image. Videos play to completion automatically.')); ?></span>
            </div>

            <div class="ds-form-group">
              <label for="preset-image-fit-mode" class="ds-label"><?php p($l->t('Crop mode')); ?></label>
              <select id="preset-image-fit-mode" class="ds-input">
                <option value="cover"><?php p($l->t('Fill (crop if needed)')); ?></option>
                <option value="contain"><?php p($l->t('Fit complete (with background)')); ?></option>
              </select>
            </div>

            <div class="ds-preset-group-title"><?php p($l->t('Display behavior')); ?></div>
            <div class="ds-form-group">
              <label for="preset-header-title-source" class="ds-label"><?php p($l->t('Header title')); ?></label>
              <select id="preset-header-title-source" class="ds-input">
                <option value="global"><?php p($l->t('Display name')); ?></option>
                <option value="preset"><?php p($l->t('Preset name')); ?></option>
                <option value="none"><?php p($l->t('No title')); ?></option>
              </select>
              <span class="ds-hint"><?php p($l->t('Choose which title is shown in the display header for this preset')); ?></span>
            </div>

            <div class="ds-preset-group-title"><?php p($l->t('Calendar')); ?></div>
            <div class="ds-form-group ds-preset-calendar-field">
              <label for="preset-calendar-names" class="ds-label"><?php p($l->t('Calendar sources')); ?></label>
              <select id="preset-calendar-names" multiple class="ds-input ds-multiselect">
                <option value=""><?php p($l->t('Loading calendars...')); ?></option>
              </select>
              <span class="ds-hint"><?php p($l->t('Select the calendars shown when this preset is active.')); ?></span>
            </div>

            <div class="ds-form-group ds-preset-calendar-field">
              <label for="preset-calendar-exclude-input" class="ds-label"><?php p($l->t('Hide events')); ?></label>
              <div class="ds-tag-input-group">
                <select id="preset-calendar-exclude-direction" class="ds-input ds-exclude-match-select" title="<?php p($l->t('Rule type')); ?>">
                  <option value="hide"><?php p($l->t('Hide')); ?></option>
                  <option value="show"><?php p($l->t('Show only')); ?></option>
                </select>
                <select id="preset-calendar-exclude-match" class="ds-input ds-exclude-match-select" title="<?php p($l->t('Match mode')); ?>">
                  <option value="exact"><?php p($l->t('is exactly')); ?></option>
                  <option value="wildcard"><?php p($l->t('starts/ends with')); ?></option>
                  <option value="contains" selected><?php p($l->t('contains')); ?></option>
                </select>
                <input type="text" id="preset-calendar-exclude-input" list="event-titles-list" placeholder="<?php p($l->t('Enter term and press Enter')); ?>" class="ds-input" />
                <datalist id="event-titles-list"></datalist>
                <button type="button" id="add-exclude-btn" class="button"><?php p($l->t('+ Add')); ?></button>
              </div>
              <div id="preset-calendar-exclude-tags" class="ds-tag-container"></div>
              <input type="hidden" id="preset-calendar-exclude" value="[]" />
              <span class="ds-hint"><?php p($l->t('Events containing these terms will be hidden for this preset')); ?></span>
              <span class="ds-hint" id="exclude-inverse-hint" hidden><?php p($l->t('Green rules show only matching events. Red rules always hide events, even if a green rule matches.')); ?></span>
              <div id="exclude-preview" class="ds-exclude-preview" hidden>
                <span class="ds-hint"><?php p($l->t('Effect on current events:')); ?></span>
                <ul id="exclude-preview-list"></ul>
              </div>
            </div>

            <div class="ds-form-group">
              <div class="ds-checkbox-row">
                <input type="checkbox" id="preset-show-event-description" value="1" />
                <label for="preset-show-event-description" class="ds-label"><?php p($l->t('Show event descriptions')); ?></label>
              </div>
              <span class="ds-hint"><?php p($l->t('Show a short description below calendar events, limited to three lines')); ?></span>
            </div>

            <div class="ds-preset-group-title"><?php p($l->t('Widgets')); ?></div>
            <div class="ds-form-group ds-form-group-full ds-preset-widgets-field">
              <div class="ds-checkbox-row">
                <input type="checkbox" id="preset-show-slideshow" value="1" checked />
                <label for="preset-show-slideshow" class="ds-label"><?php p($l->t('Show slideshow')); ?></label>
              </div>
              <div class="ds-checkbox-row">
                <input type="checkbox" id="preset-show-weather" value="1" checked />
                <label for="preset-show-weather" class="ds-label"><?php p($l->t('Show weather')); ?></label>
              </div>
              <div class="ds-checkbox-row">
                <input type="checkbox" id="preset-show-calendar" value="1" checked />
                <label for="preset-show-calendar" class="ds-label"><?php p($l->t('Show calendar')); ?></label>
              </div>
              <span class="ds-hint"><?php p($l->t('Enable at least one widget for this preset')); ?></span>
            </div>
            <div class="ds-form-group ds-form-group-full">
              <label class="ds-label" for="preset-calendar-image-mode"><?php p($l->t('Image below calendar')); ?></label>
              <select id="preset-calendar-image-mode" class="ds-input">
                <option value="image"><?php p($l->t('Image from Files')); ?></option>
                <option value="qr"><?php p($l->t('QR code')); ?></option>
              </select>
              <div class="ds-input-row" id="calendar-image-source-image">
                <button type="button" id="choose-calendar-image-btn" class="button"><?php p($l->t('Choose image')); ?></button>
                <button type="button" id="remove-calendar-image-btn" class="button"><?php p($l->t('Remove image')); ?></button>
                <span id="calendar-image-file-status" class="ds-hint" aria-live="polite"><?php p($l->t('No image selected.')); ?></span>
              </div>
              <div id="calendar-image-source-qr" hidden>
                <input type="text" id="preset-calendar-qr-content" class="ds-input" maxlength="300" placeholder="https://example.com" />
                <span class="ds-hint"><?php p($l->t('Text or link encoded as QR code. Shorter content is easier to scan.')); ?></span>
              </div>
              <input type="hidden" id="preset-calendar-image-path" value="" />
              <input type="hidden" id="preset-calendar-image-clear-file" value="0" />
              <input type="hidden" id="preset-calendar-image-existing" value="0" />
              <span class="ds-hint"><?php p($l->t('The image is shown below the calendar while this preset is active.')); ?></span>
              <label class="ds-label" for="preset-calendar-image-text"><?php p($l->t('Text next to image or QR code')); ?></label>
              <textarea id="preset-calendar-image-text" class="ds-input" rows="3" maxlength="300"></textarea>
              <span class="ds-hint"><?php p($l->t('Optional. Shown beside the image or QR code. A QR code with a web address can also be clicked.')); ?></span>
              <label class="ds-label" for="preset-calendar-image-percent"><?php p($l->t('Image share of calendar area')); ?> <span id="preset-calendar-image-percent-value" class="ds-hint">25%</span></label>
              <input type="range" id="preset-calendar-image-percent" min="10" max="70" step="5" value="25" class="ds-input ds-range" />
            </div>
            <div class="ds-form-group ds-form-group-full">
              <div class="ds-checkbox-row">
                <input type="checkbox" id="preset-fullscreen-slideshow" value="1" />
                <label for="preset-fullscreen-slideshow" class="ds-label"><?php p($l->t('Edge-to-edge slideshow')); ?></label>
              </div>
              <span class="ds-hint"><?php p($l->t('Fill the screen with media, without margins or rounded corners; weather and calendar are hidden')); ?></span>
            </div>
            <div class="ds-editor-actions">
              <button class="button primary" id="save-preset-btn"><?php p($l->t('Save preset')); ?></button>
              <button class="button" id="cancel-preset-edit-btn" style="display:none;"><?php p($l->t('Cancel edit')); ?></button>
            </div>
          </div>
        </div>

      </div>

      </div>

      <div class="section ds-section ds-displays-section" id="displays">
        <h4 class="ds-subsection-title"><?php p($l->t('Displays')); ?></h4>
        <p class="ds-section-subtitle"><?php p($l->t('Create and manage public screens with their own name, location, timezone, weather settings and active preset.')); ?></p>

        <div class="ds-subsection ds-display-section">
          <h4 class="ds-subsection-title ds-subsection-title-plain"><?php p($l->t('Existing displays')); ?></h4>
          <datalist id="timezone-options">
            <?php foreach (($_['time_zones'] ?? []) as $timeZone): ?>
              <option value="<?php p($timeZone); ?>"></option>
            <?php endforeach; ?>
          </datalist>
          <div id="tokens-container" class="ds-tokens-list"><?php p($l->t('Loading...')); ?></div>
          <div class="ds-subsection ds-display-create-section">
            <button class="button primary" id="new-display-btn"><?php p($l->t('New display')); ?></button>
          </div>
          <div class="ds-display-create-editor ds-object-editor" id="display-create-editor" hidden>
            <label for="token-name" class="ds-label"><?php p($l->t('Display name')); ?></label>
            <input type="text" id="token-name" placeholder="<?php p($l->t('Internal display label (e.g. reception screen)')); ?>" class="ds-input" />
            <div class="token-row token-location-search-row">
              <label class="token-row-label" for="display-create-location"><?php p($l->t('Search location')); ?></label>
              <div class="token-location-search-controls">
                <input class="ds-input" id="display-create-location" data-create-location-query placeholder="<?php p($l->t('City or address')); ?>" />
                <small><?php p($l->t('Press Enter to search. Location data provided by')); ?> <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer">OpenStreetMap</a>.</small>
              </div>
            </div>
            <div class="token-row">
              <label class="token-row-label" for="display-create-timezone"><?php p($l->t('Display timezone')); ?></label>
              <input class="ds-input" id="display-create-timezone" data-create-timezone list="timezone-options" placeholder="<?php p($l->t('Nextcloud timezone')); ?>" />
            </div>
            <div class="token-row token-coordinate-row">
              <label class="token-row-label" for="display-create-latitude"><?php p($l->t('Weather latitude')); ?></label>
              <input class="ds-input" id="display-create-latitude" data-create-latitude type="number" min="-90" max="90" step="any" />
              <label class="token-row-label" for="display-create-longitude"><?php p($l->t('Weather longitude')); ?></label>
              <input class="ds-input" id="display-create-longitude" data-create-longitude type="number" min="-180" max="180" step="any" />
            </div>
            <div class="token-row">
              <label class="token-row-label" for="display-create-preset"><?php p($l->t('Active preset')); ?></label>
              <select class="ds-input" id="display-create-preset" data-create-preset></select>
            </div>
            <div class="display-editor-actions ds-editor-actions">
              <button class="button primary" id="create-token-btn"><?php p($l->t('Save')); ?></button>
              <button class="button" id="cancel-display-create-btn"><?php p($l->t('Cancel edit')); ?></button>
            </div>
          </div>
        </div>

      </div>
    </div>
  </div>
</div>

  <!-- Data attributes for JavaScript -->
  <div style="display:none;"
      data-list-url="<?php p($_['url_generator']->linkToRoute('digitalsignage.token.list')); ?>"
      data-create-url="<?php p($_['url_generator']->linkToRoute('digitalsignage.token.create')); ?>"
      data-update-url="<?php p($_['url_generator']->linkToRoute('digitalsignage.token.update', ['id' => 'DISPLAY_ID'])); ?>"
      data-clone-url="<?php p($_['url_generator']->linkToRoute('digitalsignage.token.clone', ['id' => 'DISPLAY_ID'])); ?>"
          data-activate-preset-url="<?php p($_['url_generator']->linkToRoute('digitalsignage.token.activatePreset', ['id' => 'DISPLAY_ID'])); ?>"
      data-delete-url="<?php p($_['url_generator']->linkToRoute('digitalsignage.token.delete', ['id' => 'TOKEN_ID'])); ?>"
          data-location-search-url="<?php p($_['url_generator']->linkToRoute('digitalsignage.location.search')); ?>"
          data-location-timezone-url="<?php p($_['url_generator']->linkToRoute('digitalsignage.location.timezone')); ?>"
          data-preset-list-url="<?php p($_['url_generator']->linkToRoute('digitalsignage.preset.list')); ?>"
          data-preset-create-url="<?php p($_['url_generator']->linkToRoute('digitalsignage.preset.create')); ?>"
          data-preset-update-url="<?php p($_['url_generator']->linkToRoute('digitalsignage.preset.update', ['id' => 'PRESET_ID'])); ?>"
          data-preset-delete-url="<?php p($_['url_generator']->linkToRoute('digitalsignage.preset.delete', ['id' => 'PRESET_ID'])); ?>"
          data-preset-clone-url="<?php p($_['url_generator']->linkToRoute('digitalsignage.preset.clone', ['id' => 'PRESET_ID'])); ?>"
          data-translation-display-timezone="<?php p($l->t('Display timezone')); ?>"
          data-translation-nextcloud-timezone="<?php p($l->t('Nextcloud timezone')); ?>"
          data-translation-weather-latitude="<?php p($l->t('Weather latitude')); ?>"
          data-translation-weather-longitude="<?php p($l->t('Weather longitude')); ?>"
          data-translation-nextcloud-weather-location="<?php p($l->t('Nextcloud Weather location')); ?>"
          data-translation-save-display-settings="<?php p($l->t('Save display settings')); ?>"
          data-translation-update-display="<?php p($l->t('Update display')); ?>"
          data-translation-saved="<?php p($l->t('Saved')); ?>"
          data-translation-error-saving-display-settings="<?php p($l->t('Error saving display settings')); ?>"
          data-translation-search-location="<?php p($l->t('Search location')); ?>"
          data-translation-city-or-address="<?php p($l->t('City or address')); ?>"
          data-translation-search="<?php p($l->t('Search')); ?>"
          data-translation-location-results="<?php p($l->t('Location results')); ?>"
          data-translation-select-location="<?php p($l->t('Select location')); ?>"
          data-translation-no-locations-found="<?php p($l->t('No locations found')); ?>"
          data-translation-location-search-failed="<?php p($l->t('Location search failed')); ?>"
          data-translation-location-data-provided-by="<?php p($l->t('Location data provided by')); ?>"
      data-csrf-token="<?php p($_['requesttoken']); ?>">
  </div>

  <?php \OCP\Util::addTranslations('digitalsignage'); ?>
  <?php if ($_['picker_version'] !== null): ?>
    <?php $pickerJs = 'js/picker-' . $_['picker_version'] . '.js'; ?>
    <script nonce="<?php p($_['cspNonce']); ?>" src="<?php p($_['url_generator']->linkTo('digitalsignage', $pickerJs)); ?>?v=<?php p($assetVersion($pickerJs)); ?>"></script>
  <?php endif; ?>
  <script nonce="<?php p($_['cspNonce']); ?>" src="<?php p($_['url_generator']->linkTo('digitalsignage', 'js/notification-sounds.js')); ?>?v=<?php p($assetVersion('js/notification-sounds.js')); ?>"></script>
  <script nonce="<?php p($_['cspNonce']); ?>" src="<?php p($_['url_generator']->linkTo('digitalsignage', 'js/settings.js')); ?>?v=<?php p($assetVersion('js/settings.js')); ?>"></script>
