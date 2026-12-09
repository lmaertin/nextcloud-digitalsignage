<!DOCTYPE html>
<html lang="<?php p($_['lang'] ?? 'en'); ?>">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Digital Signage</title>
  <?php
    $urlGen = $_['url_generator'];
    $nonce = $_['cspNonce'];
    $assetVersion = static fn (string $relativePath): string => (string)@filemtime(__DIR__ . '/../' . $relativePath) ?: '0';
  ?>
  <link rel="icon" href="<?php p($urlGen->imagePath('core', 'favicon.ico')); ?>">
  <link rel="apple-touch-icon" href="<?php p($urlGen->imagePath('core', 'favicon-touch.png')); ?>">
  <link rel="stylesheet" href="<?php p($urlGen->linkTo('digitalsignage', 'css/display.css')); ?>?v=<?php p($assetVersion('css/display.css')); ?>">
  <style>
    :root {
      --primary-blue: <?php p($_['color_primary'] ?? '#0066cc'); ?>;
      --bg-primary: <?php p($_['color_bg'] ?? '#f8f9fa'); ?>;
      --text-primary: <?php p($_['color_text'] ?? '#2c3e50'); ?>;
      --gradient-start: <?php p($_['color_gradient_start'] ?? '#0066cc'); ?>;
      --gradient-end: <?php p($_['color_gradient_end'] ?? '#3399ff'); ?>;
      --instant-message-bg: <?php p($_['message_bg_color'] ?? '#0066cc'); ?>;
      --instant-message-color: <?php p($_['message_text_color'] ?? '#ffffff'); ?>;
      --instant-message-font-size: <?php p($_['message_font_size'] ?? '1.0'); ?>rem;
      --instant-message-width: <?php p($_['message_width_percent'] ?? '88'); ?>%;
<?php foreach (($_['text_size_css_variables'] ?? []) as $cssVariable => $value): ?>
      <?php p($cssVariable); ?>: <?php p($value); ?>;
<?php endforeach; ?>
      --content-split-ratio: <?php p($_['content_split_ratio'] ?? '50'); ?>%;
    }
  </style>
<?php if (trim($_['custom_css'] ?? '') !== ''): ?>
  <style id="custom-css">
<?php // `<` is never needed outside CSS strings; escaping it keeps `</style>` from closing the tag. ?>
<?php print_unescaped(str_replace('<', '\3c ', $_['custom_css'])); ?>

  </style>
<?php endif; ?>
</head>
<body data-is-public="<?php p(isset($_['token']) ? 'true' : 'false'); ?>"
      data-public-token="<?php p($_['token'] ?? ''); ?>"
      data-base-url="<?php p($urlGen->getAbsoluteURL('/index.php/')); ?>"
      data-message-position="<?php p($_['message_position'] ?? 'top'); ?>"
  data-fullscreen-title-enter="<?php p($_['fullscreen_title_enter'] ?? 'Fullscreen'); ?>"
  data-fullscreen-title-exit="<?php p($_['fullscreen_title_exit'] ?? 'Exit fullscreen'); ?>"
      class="<?php
        $bodyClasses = [];
        if (isset($_['fullscreen_slideshow']) && $_['fullscreen_slideshow'] === '1') {
          $bodyClasses[] = 'fullscreen-slideshow-mode';
        }
        if (!isset($_['show_display_name']) || $_['show_display_name'] === '1') {
          $bodyClasses[] = 'has-display-header';
        }
        if (isset($_['show_slideshow']) && $_['show_slideshow'] !== true) {
          $bodyClasses[] = 'widget-hidden-slideshow';
        }
        if (isset($_['show_weather']) && $_['show_weather'] !== true) {
          $bodyClasses[] = 'widget-hidden-weather';
        }
        if (isset($_['show_calendar']) && $_['show_calendar'] !== true) {
          $bodyClasses[] = 'widget-hidden-calendar';
        }
        p(implode(' ', $bodyClasses));
      ?>"><?php if (isset($_['fullscreen_slideshow']) && $_['fullscreen_slideshow'] === '1'): ?>
  <!-- Fullscreen slideshow mode - only show images -->
  <?php if ((!isset($_['show_display_name']) || $_['show_display_name'] === '1')): ?>
  <div class="display-header">
    <h1 id="display-title"><?php p(empty($_['display_name']) ? 'Digital Signage' : $_['display_name']); ?></h1>
    <button id="fullscreen-btn" class="fullscreen-button" title="<?php p($_['fullscreen_title_enter'] ?? 'Fullscreen'); ?>">⛶</button>
  </div>
  <?php else: ?>
  <button id="fullscreen-btn" class="fullscreen-button fullscreen-no-header" title="<?php p($_['fullscreen_title_enter'] ?? 'Fullscreen'); ?>">⛶</button>
  <?php endif; ?>
  <div class="slideshow loading" id="slideshow"></div>
<?php else: ?>
  <?php if ((!isset($_['show_display_name']) || $_['show_display_name'] === '1')): ?>
  <div class="display-header">
    <h1 id="display-title"><?php p(empty($_['display_name']) ? 'Digital Signage' : $_['display_name']); ?></h1>
    <button id="fullscreen-btn" class="fullscreen-button" title="<?php p($_['fullscreen_title_enter'] ?? 'Fullscreen'); ?>">⛶</button>
  </div>
  <?php else: ?>
  <button id="fullscreen-btn" class="fullscreen-button fullscreen-no-header" title="<?php p($_['fullscreen_title_enter'] ?? 'Fullscreen'); ?>">⛶</button>
  <?php endif; ?>

  <div class="container">
    <div class="left">
      <div class="slideshow-box">
        <div class="slideshow loading" id="slideshow"></div>
      </div>
      <div class="weather-box">
        <div class="weather-container">
          <div class="datetime-section glass-card">
            <div class="time-display" id="time-display">--:--</div>
            <div class="date-display" id="date-display">Loading...</div>
          </div>
          <div class="weather glass-card" id="weather">Loading weather...</div>
        </div>
      </div>
    </div>
    <?php if (!isset($_['show_calendar']) || $_['show_calendar'] === true): ?>
    <div class="right">
      <div class="calendar" id="calendar">Loading calendar...</div>
      <div class="calendar-media" id="calendar-media" hidden>
        <a class="calendar-media-link" id="calendar-media-link" target="_blank" rel="noopener noreferrer">
          <img class="calendar-image" id="calendar-image" alt="" />
        </a>
        <div class="calendar-media-text" id="calendar-media-text" hidden></div>
      </div>
    </div>
    <?php endif; ?>
  </div>
  <?php endif; ?>
  <script nonce="<?php p($nonce); ?>" src="<?php p($urlGen->linkTo('digitalsignage', 'js/ical.min.js')); ?>"></script>
  <script nonce="<?php p($nonce); ?>" src="<?php p($urlGen->linkTo('digitalsignage', 'js/qrcode.js')); ?>?v=<?php p($assetVersion('js/qrcode.js')); ?>"></script>
  <script nonce="<?php p($nonce); ?>" src="<?php p($urlGen->linkTo('digitalsignage', 'js/notification-sounds.js')); ?>?v=<?php p($assetVersion('js/notification-sounds.js')); ?>"></script>
  <script nonce="<?php p($nonce); ?>" src="<?php p($urlGen->linkTo('digitalsignage', 'js/display.js')); ?>?v=<?php p($assetVersion('js/display.js')); ?>" defer></script>
</body>
</html>
