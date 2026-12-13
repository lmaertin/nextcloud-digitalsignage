const DEFAULT_IMAGE_REFRESH_INTERVAL_MINUTES = 15;

// Configuration variables - read from body data attributes
const bodyEl = document.body;
const IS_PUBLIC = bodyEl.getAttribute('data-is-public') === 'true';
const PUBLIC_TOKEN = bodyEl.getAttribute('data-public-token') || null;
const BASE_URL = bodyEl.getAttribute('data-base-url') || window.location.origin + '/';
const API_BASE = IS_PUBLIC
  ? BASE_URL + 'apps/digitalsignage/api/public/' + PUBLIC_TOKEN
  : BASE_URL + 'apps/digitalsignage/api';

function parseCalendarDate(dateValue, isAllDay) {
  if (isAllDay && /^\d{4}-\d{2}-\d{2}$/.test(dateValue)) {
    const [year, month, day] = dateValue.split('-').map(Number);
    return new Date(year, month - 1, day);
  }

  return new Date(dateValue);
}

function addCalendarDays(date, days) {
  const result = new Date(date);
  result.setDate(result.getDate() + days);
  return result;
}

function getAllDayEndDate(startDate, endDate) {
  if (!endDate || endDate <= startDate) {
    return addCalendarDays(startDate, 1);
  }

  return endDate;
}

// Normalize a calendar exclude entry to a rule object. Legacy plain strings
// are treated as case-insensitive substring rules that hide matching events.
function normalizeExcludeRule(entry) {
  if (typeof entry === 'string') {
    return { term: entry, match: 'contains', inverse: false };
  }
  if (entry && typeof entry === 'object') {
    return {
      term: typeof entry.term === 'string' ? entry.term : '',
      match: ['contains', 'exact', 'wildcard'].includes(entry.match) ? entry.match : 'contains',
      inverse: entry.inverse === true
    };
  }
  return null;
}

function excludeRuleMatches(title, rule) {
  const term = rule.term.toLowerCase().trim();
  if (term === '') {
    return false;
  }
  if (rule.match === 'exact') {
    return title === term;
  }
  // A * in the term switches to wildcard matching regardless of the mode
  if (rule.match === 'wildcard' || term.includes('*')) {
    const pattern = term.split('*').map(s => s.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')).join('.*');
    return new RegExp(`^${pattern}$`).test(title);
  }
  return title.includes(term);
}

// Hide rules always win over "only show" rules. Without any inverse rule,
// everything not hidden is shown; with at least one inverse rule, only
// events matching an inverse rule are shown.
function isEventExcluded(title, calendarExclude) {
  if (!Array.isArray(calendarExclude)) {
    return false;
  }
  const rules = calendarExclude.map(normalizeExcludeRule).filter(rule => rule && rule.term.trim() !== '');
  const hideRules = rules.filter(rule => !rule.inverse);
  const showRules = rules.filter(rule => rule.inverse);
  if (hideRules.some(rule => excludeRuleMatches(title, rule))) {
    return true;
  }
  return showRules.length > 0 && !showRules.some(rule => excludeRuleMatches(title, rule));
}

function isCurrentOrFutureEvent(event, now) {
  if (!(event.startDate instanceof Date) || Number.isNaN(event.startDate.getTime())) {
    return false;
  }

  if (!(event.endDate instanceof Date) || Number.isNaN(event.endDate.getTime())) {
    return false;
  }

  if (!event.isAllDay) {
    return event.endDate > now;
  }

  // All-day DTEND values are exclusive and represent calendar dates, not instants.
  const today = new Date(now.getFullYear(), now.getMonth(), now.getDate());
  return event.endDate > today;
}

let config = null;
let configRevision = null;
let latestInstantMessageId = null;
let instantMessageHideTimer = null;
let notificationAudioContext = null;
let notificationAudioUnlocked = false;
let audioUnlockWarningShown = false;
let customNotificationAudioUrl = null;
let customNotificationAudioBuffer = null;

function getNotificationAudioContext() {
  if (notificationAudioContext) {
    return notificationAudioContext;
  }

  const AudioContextConstructor = window.AudioContext || window.webkitAudioContext;
  if (!AudioContextConstructor) {
    console.warn('[Digital Signage audio] This browser does not support AudioContext');
    return null;
  }

  notificationAudioContext = new AudioContextConstructor();
  notificationAudioContext.addEventListener('statechange', () => {
    if (notificationAudioUnlocked && notificationAudioContext.state !== 'running') {
      console.warn('[Digital Signage audio] AudioContext is no longer running:', notificationAudioContext.state);
    }
  });
  return notificationAudioContext;
}

async function unlockNotificationSound() {
  const audioContext = getNotificationAudioContext();
  if (!audioContext) {
    return;
  }

  const previousState = audioContext.state;
  const wasUnlocked = notificationAudioUnlocked;
  try {
    if (audioContext.state !== 'running') {
      await audioContext.resume();
    }
    notificationAudioUnlocked = audioContext.state === 'running';
    if (notificationAudioUnlocked) {
      audioUnlockWarningShown = false;
    }
    if (!wasUnlocked || previousState !== audioContext.state) {
      console.info('[Digital Signage audio] User interaction audio unlock:', {
        state: audioContext.state,
        unlocked: notificationAudioUnlocked
      });
    }
  } catch (error) {
    console.warn('Notification sound could not be enabled:', error);
  }
}

function setupNotificationSound() {
  document.addEventListener('pointerdown', unlockNotificationSound, {passive: true});
  document.addEventListener('keydown', unlockNotificationSound);
}

async function playInstantMessageSound() {
  const sound = config?.messageSound;
  const soundPlayer = window.DigitalSignageNotificationSounds;
  if (!soundPlayer) {
    console.error('[Digital Signage audio] Shared notification sound library is not loaded');
    return;
  }

  const volume = soundPlayer.normalizeVolume(config?.messageSoundVolume);
  if (!sound || sound === 'none') {
    return;
  }
  if (volume === 0) {
    return;
  }
  if (!notificationAudioUnlocked) {
    if (!audioUnlockWarningShown) {
      console.warn('[Digital Signage audio] Skipping playback: interact with the display to enable audio');
      audioUnlockWarningShown = true;
    }
    return;
  }

  const audioContext = getNotificationAudioContext();
  if (!audioContext) {
    return;
  }
  if (audioContext.state !== 'running') {
    return;
  }

  if (sound === 'custom') {
    const soundUrl = config?.messageSoundUrl;
    if (!soundUrl) {
      console.warn('[Digital Signage audio] Custom sound URL is missing');
      return;
    }

    try {
      if (customNotificationAudioUrl !== soundUrl) {
        const response = await fetch(soundUrl, {cache: 'no-store'});
        if (!response.ok) {
          console.warn('[Digital Signage audio] Custom sound request failed:', response.status);
          return;
        }
        customNotificationAudioBuffer = await audioContext.decodeAudioData(await response.arrayBuffer());
        customNotificationAudioUrl = soundUrl;
      }

      const source = audioContext.createBufferSource();
      const gainNode = audioContext.createGain();
      gainNode.gain.value = soundPlayer.normalizeVolume(config?.messageSoundVolume);
      source.buffer = customNotificationAudioBuffer;
      source.connect(gainNode);
      gainNode.connect(audioContext.destination);
      source.start();
    } catch (error) {
      console.warn('Custom notification sound could not be played:', error);
    }
    return;
  }

  try {
    soundPlayer.play(sound, audioContext, config?.messageSoundVolume);
  } catch (error) {
    console.warn('[Digital Signage audio] Built-in notification sound could not be played:', error);
  }
}

function getHttpUrl(value) {
  try {
    const url = new URL(value);
    return url.protocol === 'http:' || url.protocol === 'https:' ? url.href : '';
  } catch (error) {
    return '';
  }
}

function createQrDataUrl(content) {
  if (typeof qrcode !== 'function') {
    return '';
  }
  try {
    qrcode.stringToBytes = qrcode.stringToBytesFuncs['UTF-8'];
    const qr = qrcode(0, 'M');
    qr.addData(content);
    qr.make();
    return `data:image/svg+xml;charset=utf-8,${encodeURIComponent(qr.createSvgTag({ cellSize: 4, margin: 16 }))}`;
  } catch (error) {
    console.error('Could not create QR code:', error);
    return '';
  }
}

function applyRuntimeConfig() {
  if (!config) {
    return;
  }

  const displayName = config.displayName || 'Digital Signage';
  const titleEl = document.getElementById('display-title');
  if (titleEl) {
    titleEl.textContent = displayName;
  }
  document.title = displayName;

  const splitRatio = Number.parseInt(config.contentSplitRatio, 10);
  if (Number.isFinite(splitRatio) && splitRatio >= 15 && splitRatio <= 85) {
    document.documentElement.style.setProperty('--content-split-ratio', `${splitRatio}%`);
  }

  if (config.textSizeCssVariables && typeof config.textSizeCssVariables === 'object') {
    Object.entries(config.textSizeCssVariables).forEach(([cssVariable, value]) => {
      if (typeof value === 'string' && value.trim() !== '') {
        document.documentElement.style.setProperty(cssVariable, value);
      }
    });
  }

  if (config.messageStyleCssVariables && typeof config.messageStyleCssVariables === 'object') {
    Object.entries(config.messageStyleCssVariables).forEach(([cssVariable, value]) => {
      if (typeof value === 'string' && value.trim() !== '') {
        document.documentElement.style.setProperty(cssVariable, value);
      }
    });
  }

  const showSlideshow = config.showSlideshow !== false;
  const showWeather = config.showWeather !== false;
  const showCalendar = config.showCalendar !== false;
  const calendarImage = document.getElementById('calendar-image');
  const calendarMedia = document.getElementById('calendar-media');
  const calendarMediaLink = document.getElementById('calendar-media-link');
  const calendarMediaText = document.getElementById('calendar-media-text');
  const qrContent = showCalendar && typeof config.calendarQrContent === 'string' ? config.calendarQrContent : '';
  const imagePercent = Math.max(qrContent !== '' ? 20 : 10, Math.min(70, Number(config.calendarImagePercent) || 25));
  document.querySelector('.right')?.style.setProperty('--calendar-image-share', `${imagePercent}%`);
  if (calendarImage && calendarMedia && calendarMediaLink && calendarMediaText) {
    const imageUrl = qrContent !== ''
      ? createQrDataUrl(qrContent)
      : (showCalendar && typeof config.calendarImageUrl === 'string' ? config.calendarImageUrl : '');
    const text = showCalendar && typeof config.calendarImageText === 'string' ? config.calendarImageText : '';
    const linkUrl = getHttpUrl(qrContent);
    if (linkUrl !== '') {
      calendarMediaLink.setAttribute('href', linkUrl);
    } else {
      calendarMediaLink.removeAttribute('href');
    }
    calendarMediaText.textContent = text;
    calendarMediaText.hidden = text === '';
    if (imageUrl === '') {
      calendarMedia.hidden = true;
      calendarImage.onload = null;
      calendarImage.onerror = null;
      calendarImage.removeAttribute('src');
    } else if (calendarImage.getAttribute('src') !== imageUrl) {
      calendarMedia.hidden = true;
      calendarImage.onload = () => { calendarMedia.hidden = false; };
      calendarImage.onerror = () => { calendarMedia.hidden = true; };
      calendarImage.src = imageUrl;
    }
  }
  const visibleWidgets = [showSlideshow, showWeather, showCalendar].filter(Boolean).length;
  const combination = showSlideshow && showWeather && showCalendar
    ? 'all'
    : showSlideshow && showWeather
      ? 'slideshow-weather'
      : showSlideshow && showCalendar
        ? 'slideshow-calendar'
        : showWeather && showCalendar
          ? 'weather-calendar'
          : showSlideshow
            ? 'slideshow'
            : showWeather
              ? 'weather'
              : 'calendar';
  const layout = visibleWidgets === 1
    ? 'single'
    : showSlideshow && showWeather && showCalendar
      ? 'all'
      : 'partial';

  document.body.classList.toggle('widget-hidden-slideshow', !showSlideshow);
  document.body.classList.toggle('widget-hidden-weather', !showWeather);
  document.body.classList.toggle('widget-hidden-calendar', !showCalendar);
  document.body.dataset.widgetLayout = layout;
  document.body.dataset.widgetCombination = combination;
}

function sortImagesByFilename(images) {
  return [...images].sort((left, right) => left.name.localeCompare(right.name, undefined, {
    numeric: true,
    sensitivity: 'base'
  }));
}

function shuffleImages(images) {
  const shuffled = [...images];

  for (let index = shuffled.length - 1; index > 0; index -= 1) {
    const swapIndex = Math.floor(Math.random() * (index + 1));
    [shuffled[index], shuffled[swapIndex]] = [shuffled[swapIndex], shuffled[index]];
  }

  return shuffled;
}

// Centralized date formatter functions
function normalizeLocale(locale) {
  const raw = (locale || '').trim();
  if (!raw) {
    return 'en-US';
  }

  const normalized = raw.replace('_', '-');
  const candidate = normalized;

  try {
    const [canonical] = Intl.getCanonicalLocales(candidate);
    return canonical || 'en-US';
  } catch (error) {
    return 'en-US';
  }
}

function getLocale() {
  const configuredLocale = config && typeof config.locale === 'string' ? config.locale.trim() : '';
  if (configuredLocale) {
    return normalizeLocale(configuredLocale);
  }

  const htmlLang = (document.documentElement.lang || '').trim();
  if (htmlLang) {
    return normalizeLocale(htmlLang);
  }

  return normalizeLocale(navigator.language || 'en-US');
}

function getDisplayTimeZone() {
  const configuredTimeZone = config && typeof config.timeZone === 'string'
    ? config.timeZone.trim()
    : '';
  return configuredTimeZone || null;
}

function getDateKey(date, timeZone = getDisplayTimeZone()) {
  const formatter = new Intl.DateTimeFormat('en-CA', {
    timeZone: timeZone || undefined,
    year: 'numeric',
    month: '2-digit',
    day: '2-digit'
  });
  const parts = Object.fromEntries(formatter.formatToParts(date).map((part) => [part.type, part.value]));
  return `${parts.year}-${parts.month}-${parts.day}`;
}

function getI18nText(key, fallback) {
  const value = config?.i18n?.[key];
  return typeof value === 'string' && value.trim() ? value : fallback;
}

function getSlideshowRefreshIntervalMs() {
  let configuredMinutes = Number(config?.imageRefreshIntervalMinutes ?? DEFAULT_IMAGE_REFRESH_INTERVAL_MINUTES);

  if (!Number.isFinite(configuredMinutes) || configuredMinutes < 0) {
    configuredMinutes = DEFAULT_IMAGE_REFRESH_INTERVAL_MINUTES;
  }

  if (configuredMinutes === 0) {
    return 0; // Polling disabled
  }

  return Math.max(1000, configuredMinutes * 60 * 1000);
}

function getDateFormatter(locale, options, timeZone = getDisplayTimeZone()) {
  try {
    const formatterOptions = {...options};
    if (timeZone) {
      formatterOptions.timeZone = timeZone;
    }
    return new Intl.DateTimeFormat(normalizeLocale(locale || getLocale()), formatterOptions);
  } catch (error) {
    return new Intl.DateTimeFormat('en-US', options);
  }
}

function formatAllDayDate(date, locale, options) {
  const timeZone = getDisplayTimeZone();
  if (!timeZone) {
    return getDateFormatter(locale, options).format(date);
  }

  const dateAtNoonUtc = new Date(Date.UTC(
    date.getFullYear(),
    date.getMonth(),
    date.getDate(),
    12
  ));
  // Date-only values have no timezone. UTC keeps their calendar date stable.
  return getDateFormatter(locale, options, 'UTC').format(dateAtNoonUtc);
}

function getShortDateFormatter(locale) {
  return getDateFormatter(locale, {
    weekday: 'short',
    day: 'numeric',
    month: 'short'
  });
}

function getClockDateFormatter(locale) {
  return getDateFormatter(locale, {
    weekday: 'short',
    day: 'numeric',
    month: 'long'
  });
}

// Remove trailing dots from weekday abbreviations for consistent display
function removeDots(text) {
  return text.replace(/^([\p{L}]{1,5})\./u, '$1');
}

function getCalendarText(value) {
  if (!Array.isArray(value) || value.length === 0) {
    return '';
  }

  const rawText = String(value[0] ?? '');
  const parsedText = new DOMParser().parseFromString(rawText, 'text/html').body.textContent || '';
  return parsedText.replace(/\s+/g, ' ').trim();
}

async function loadConfig() {
  try {
    const response = await fetch(API_BASE + '/config');

    if (!response.ok) {
      throw new Error(`HTTP ${response.status}: Configuration API not available`);
    }

    config = await response.json();
    configRevision = config.revision ?? null;
    console.log('Configuration loaded successfully');
    applyRuntimeConfig();
  } catch (error) {
    console.error('Configuration loading error:', error);
    throw new Error(`Failed to load configuration: ${error.message}`);
  }
}

async function pollConfigChanges() {
  if (!IS_PUBLIC) {
    return;
  }

  try {
    const response = await fetch(API_BASE + '/config');
    if (!response.ok) {
      return;
    }

    const nextConfig = await response.json();
    const nextRevision = nextConfig.revision ?? null;

    if (configRevision !== null && nextRevision !== null && nextRevision !== configRevision) {
      window.location.reload();
      return;
    }

    config = nextConfig;
    configRevision = nextRevision;
    applyRuntimeConfig();
  } catch (error) {
    console.error('Config polling error:', error);
  }
}

function getInstantMessageOverlay() {
  let overlay = document.getElementById('instant-message-overlay');
  if (overlay) {
    return overlay;
  }

  overlay = document.createElement('div');
  overlay.id = 'instant-message-overlay';
  overlay.className = 'instant-message-overlay';

  const content = document.createElement('div');
  content.className = 'instant-message-content';
  content.setAttribute('role', 'status');
  content.setAttribute('aria-live', 'polite');
  content.setAttribute('aria-atomic', 'true');
  overlay.appendChild(content);
  document.body.appendChild(overlay);

  return overlay;
}

function hideInstantMessage() {
  const overlay = document.getElementById('instant-message-overlay');
  if (!overlay) {
    return;
  }

  overlay.classList.remove('visible');
}

function positionInstantMessageOverlay(overlay) {
  const position = config?.messagePosition === 'middle' || config?.messagePosition === 'bottom'
    ? config.messagePosition
    : 'top';

  document.body.dataset.messagePosition = position;

  if (position !== 'top') {
    // Positioning for 'middle'/'bottom' is handled entirely via CSS attribute selectors.
    overlay.style.top = '';
    overlay.style.transform = '';
    return;
  }

  const header = document.querySelector('.display-header');
  if (!header) {
    // Horizontal centering is handled entirely via CSS (left: calc(...)).
    overlay.style.top = '0.5rem';
    overlay.style.transform = 'none';
    return;
  }

  overlay.style.top = `${header.getBoundingClientRect().height / 2}px`;
  overlay.style.transform = 'translateY(-50%)';
}


function showInstantMessage(message, duration) {
  const overlay = getInstantMessageOverlay();
  const content = overlay.querySelector('.instant-message-content');
  if (!content) {
    return;
  }

  positionInstantMessageOverlay(overlay);
  content.textContent = message;
  overlay.classList.add('visible');

  if (instantMessageHideTimer) {
    clearTimeout(instantMessageHideTimer);
  }
  instantMessageHideTimer = setTimeout(hideInstantMessage, Math.max(1, duration) * 1000);
}

async function pollInstantMessages() {
  if (!IS_PUBLIC) {
    return;
  }

  const messageUrl = latestInstantMessageId
    ? `${API_BASE}/messages?since=${encodeURIComponent(latestInstantMessageId)}`
    : `${API_BASE}/messages`;

  try {
    const response = await fetch(messageUrl, {cache: 'no-store'});
    if (!response.ok) {
      return;
    }

    const data = await response.json();
    if (typeof data?.nextSince === 'string' && data.nextSince.trim() !== '') {
      latestInstantMessageId = data.nextSince;
    }

    if (!data || !Array.isArray(data.messages) || data.messages.length === 0) {
      return;
    }

    const nextMessage = data.messages[0];
    if (!nextMessage || typeof nextMessage.id !== 'string' || typeof nextMessage.message !== 'string') {
      return;
    }

    const duration = Number.parseInt(nextMessage.duration, 10);
    const safeDuration = Number.isFinite(duration) ? duration : 15;

    latestInstantMessageId = nextMessage.id;
    if (nextMessage.playSound !== false) {
      playInstantMessageSound();
    }
    showInstantMessage(nextMessage.message, safeDuration);
  } catch (error) {
    console.warn('Instant message polling error:', error);
  }
}

let slideshowState = null;

function getImageSignature(images) {
  if (!Array.isArray(images)) {
    return '';
  }

  return images.map((image) => `${image.id}:${image.name}:${image.mtime ?? 0}:${image.path ?? ''}`).join('|');
}

async function pollImageChanges() {
  if (!slideshowState || !config) {
    return;
  }

  try {
    const response = await fetch(API_BASE + '/images');
    if (!response.ok) {
      return;
    }

    const data = await response.json();
    if (data.error || !Array.isArray(data.images)) {
      return;
    }

    const nextImages = data.images;
    const nextSignature = getImageSignature(nextImages);

    if (nextSignature === slideshowState.signature) {
      return;
    }

    const playbackMode = config.imageOrderMode === 'filename' ? 'filename' : 'shuffle';
    slideshowState.images = nextImages;
    slideshowState.signature = nextSignature;
    slideshowState.playbackMode = playbackMode;
    slideshowState.playbackImages = playbackMode === 'filename'
      ? sortImagesByFilename(nextImages)
      : shuffleImages(nextImages);
    slideshowState.currentIndex = 0;

    console.log('Slideshow image list changed, refreshing queue:', nextImages.length);

    if (slideshowState.slideTimer) {
      clearTimeout(slideshowState.slideTimer);
      slideshowState.slideTimer = null;
    }

    slideshowState.show();
  } catch (error) {
    console.warn(getI18nText('slideshowRefreshFailed', 'Slideshow image refresh failed:') + ' ', error);
  }
}

async function initSlideshow() {
  const el = document.getElementById('slideshow');

  try {
    console.log('Initializing slideshow...');

    const res = await fetch(API_BASE + '/images');
    const data = await res.json();

    if (data.error) {
      throw new Error(data.error);
    }

    const images = data.images;
    console.log('Images found:', images.length);

    if (!images || images.length === 0) {
      throw new Error('No images found');
    }

    const playbackMode = config.imageOrderMode === 'filename' ? 'filename' : 'shuffle';
    const state = {
      images,
      signature: getImageSignature(images),
      playbackMode,
      playbackImages: playbackMode === 'filename' ? sortImagesByFilename(images) : shuffleImages(images),
      currentIndex: 0,
      slideTimer: null,
      showId: 0,
      prefetched: null,
      show: null,
    };
    slideshowState = state;

    function getNextImage() {
      if (state.playbackImages.length === 0) {
        return null;
      }

      if (state.currentIndex >= state.playbackImages.length) {
        state.playbackImages = state.playbackMode === 'filename'
          ? sortImagesByFilename(state.images)
          : shuffleImages(state.images);
        state.currentIndex = 0;
      }

      const nextImage = state.playbackImages[state.currentIndex];
      state.currentIndex += 1;

      return nextImage;
    }

    // The mtime in the URL gives a changed file a new URL, so the long-lived HTTP cache never serves stale media.
    function getMediaUrl(item) {
      return API_BASE + '/image?id=' + item.id + '&v=' + (item.mtime || 0);
    }

    // Resolves with a detached .slide-layer once the media is loaded and, for images, decoded.
    function loadLayer(item) {
      const url = getMediaUrl(item);
      const layer = document.createElement('div');
      layer.className = 'slide-layer';

      if (item.type === 'video') {
        const video = document.createElement('video');
        video.muted = true;
        video.playsInline = true;
        video.src = url;
        layer.appendChild(video);

        return new Promise((resolve, reject) => {
          video.addEventListener('loadeddata', () => resolve(layer), {once: true});
          video.addEventListener('error', () => reject(new Error('Video load error')), {once: true});
        });
      }

      const img = new Image();
      img.src = url;
      layer.preloadedImage = img; // keep the decoded bitmap alive until the layer is shown
      const ready = typeof img.decode === 'function'
        ? img.decode()
        : new Promise((resolve, reject) => {
          img.onload = resolve;
          img.onerror = () => reject(new Error('Image load error'));
        });

      return ready.then(() => {
        layer.style.backgroundImage = `url('${url}')`;
        return layer;
      });
    }

    function prefetchNext() {
      const nextItem = state.playbackImages[state.currentIndex];
      if (!nextItem || nextItem.type === 'video') {
        return;
      }

      const url = getMediaUrl(nextItem);
      if (state.prefetched && state.prefetched.url === url) {
        return;
      }

      const promise = loadLayer(nextItem);
      promise.catch(() => {}); // failures are handled when the item is shown
      state.prefetched = {url, promise};
      console.log('Prefetching next image:', nextItem.name);
    }

    async function showItem(item, run) {
      const interval = config.slideInterval * 1000;
      let layer;

      try {
        const prefetched = state.prefetched && state.prefetched.url === getMediaUrl(item) ? state.prefetched : null;
        state.prefetched = null;
        layer = await (prefetched ? prefetched.promise : loadLayer(item));
      } catch (error) {
        console.warn('Media load failed, skipping:', item.name, error);
        if (run === state.showId) {
          state.slideTimer = setTimeout(state.show, interval);
        }
        return;
      }

      if (run !== state.showId) {
        return;
      }

      const isVideo = item.type === 'video';
      el.className = `slideshow fit-${config.imageFitMode || 'cover'}`;
      if (isVideo) {
        const video = layer.firstChild;
        video.style.objectFit = config.imageFitMode || 'cover';
        video.addEventListener('ended', () => {
          console.log('Video ended, advancing to next...');
          state.show();
        }, {once: true});
        video.addEventListener('error', () => state.show(), {once: true});
        Promise.resolve(video.play()).catch(() => {});
      }

      // Crossfade: the new layer fades in over the old one, which is removed afterwards.
      el.appendChild(layer);
      void layer.offsetWidth;
      layer.classList.add('visible');
      setTimeout(() => {
        while (layer.previousElementSibling) {
          layer.previousElementSibling.remove();
        }
      }, 700);

      if (!isVideo) {
        state.slideTimer = setTimeout(state.show, interval);
      }
      prefetchNext();
    }

    function show() {
      const item = getNextImage();
      if (!item) {
        throw new Error('No images found');
      }

      console.log(`Showing ${item.type === 'video' ? 'video' : 'image'}:`, item.name);

      if (state.slideTimer) {
        clearTimeout(state.slideTimer);
        state.slideTimer = null;
      }

      showItem(item, ++state.showId);
    }

    state.show = show;

    show();

    console.log('Slideshow started successfully (supports images and videos)');
  } catch (error) {
    console.error(getI18nText('slideshowError', 'Slideshow Error') + ':', error);
    el.className = 'slideshow';
    el.innerHTML = `<div class="error-message">
      <div>
        <h3>${getI18nText('slideshowError', 'Slideshow Error')}</h3>
        <p>${error.message}</p>
        <p style="font-size: 0.9rem; margin-top: 1rem;">${getI18nText('slideshowCheckConsole', 'Check console for details')}</p>
      </div>
    </div>`;
  }
}

async function loadWeather() {
  const weatherEl = document.getElementById('weather');
  if (!weatherEl) {
    return;
  }

  try {
    const locale = normalizeLocale(getLocale());
    const useFahrenheit = ['en', 'en-us', 'en-mh', 'en-fm', 'en-pw', 'en-ky', 'en-lr'].includes(locale.toLowerCase());
    const localizeTemperature = (temp) => useFahrenheit ? (Number(temp) * 9 / 5) + 32 : Number(temp);
    const formatLocalizedTemperature = (temp) => {
      const value = localizeTemperature(temp);
      const hasFraction = Math.abs(value % 1) > Number.EPSILON;
      try {
        return new Intl.NumberFormat(locale, {
          minimumFractionDigits: hasFraction ? 1 : 0,
          maximumFractionDigits: 1
        }).format(value);
      } catch (error) {
        return String(value);
      }
    };

    const weatherStatusResponse = await fetch(API_BASE + '/weather');
    const weatherStatus = await weatherStatusResponse.json();
    if (!weatherStatusResponse.ok || !Array.isArray(weatherStatus.forecast)) {
      throw new Error(weatherStatus.error || `HTTP ${weatherStatusResponse.status}`);
    }

    const formatter = getDateFormatter(locale, {weekday: 'short'}, 'UTC');
    const today = getDateKey(new Date());
    const getDayName = (date) => {
      const dateText = String(date || '');
      try {
        const dateParts = dateText.match(/^(\d{4})-(\d{2})-(\d{2})$/);
        if (!dateParts) {
          return dateText;
        }
        const dayDate = new Date(Date.UTC(
          Number(dateParts[1]),
          Number(dateParts[2]) - 1,
          Number(dateParts[3]),
          12
        ));
        if (Number.isNaN(dayDate.getTime())) {
          return dateText;
        }
        if (dateText === today && typeof Intl.RelativeTimeFormat === 'function') {
          return new Intl.RelativeTimeFormat(locale, {numeric: 'auto'}).format(0, 'day');
        }
        return formatter.format(dayDate);
      } catch (error) {
        return dateText;
      }
    };
    const forecastCards = await Promise.all(weatherStatus.forecast.map(async (entry) => {
      const iconResponse = await fetch(`${API_BASE}/weather-icon?icon=${encodeURIComponent(entry.iconCode)}`);
      const iconSvg = iconResponse.ok ? await iconResponse.text() : '';
      return `
          <div class="forecast-day">
            <div class="day-name">${getDayName(entry.date)}</div>
            <div class="day-icon">${iconSvg}</div>
            <div class="day-temp">${formatLocalizedTemperature(entry.minTemperature)}°–${formatLocalizedTemperature(entry.maxTemperature)}°</div>
          </div>`;
    }));
    weatherEl.innerHTML = `
      <div class="forecast-grid">
        ${forecastCards.join('')}
      </div>`;
  } catch (error) {
    console.error('Error loading weather:', error);
    if (weatherEl) {
      const weatherI18n = config?.i18n || {};
      const locationMissing = error.message === 'Weather location is not configured';
      const message = locationMissing
        ? (weatherI18n.weatherLocationRequired || 'Weather location not configured')
        : (weatherI18n.weatherUnavailable || 'Weather forecast unavailable');
      weatherEl.innerHTML = `
        <div class="weather-error">
          <span class="error-icon">⚠️</span>
          <p>${message}</p>
        </div>`;
    }
  }
}

async function loadICS() {
  const cal = document.getElementById('calendar');
  if (!cal) {
    return;
  }

  try {
    console.log('Loading calendar from Nextcloud...');

    const res = await fetch(API_BASE + '/calendar');
    const data = await res.json();

    if (data.error) {
      throw new Error(data.error);
    }

    const calendarData = data.calendar;
    console.log('Calendar data received:', calendarData.length, 'events');

    // Parse calendar events from JSON format
    const events = [];
    for (const eventData of calendarData) {
      try {
        // eventData is already parsed JSON from the API
        // Extract event properties from the objects array
        if (eventData.objects && eventData.objects.length > 0) {
          const obj = eventData.objects[0];
          const isAllDay = Boolean(obj.DTSTART && obj.DTSTART[1] && obj.DTSTART[1].VALUE === 'DATE');
          const startDate = obj.DTSTART ? parseCalendarDate(obj.DTSTART[0].date, isAllDay) : new Date();
          const parsedEndDate = obj.DTEND
            ? parseCalendarDate(obj.DTEND[0].date, isAllDay)
            : null;
          const endDate = isAllDay
            ? getAllDayEndDate(startDate, parsedEndDate)
            : (parsedEndDate || startDate);

          // Create a simple event object
          const event = {
            summary: obj.SUMMARY ? obj.SUMMARY[0] : 'Untitled Event',
            description: getCalendarText(obj.DESCRIPTION),
            startDate,
            endDate,
            location: obj.LOCATION ? obj.LOCATION[0] : null,
            isAllDay
          };

          events.push(event);
        }
      } catch (e) {
        console.warn('Failed to parse event:', e, eventData);
      }
    }

    console.log('Total events found:', events.length);

    const now = new Date();
    console.log('Current date:', now);

    const upcoming = events.filter(e => {
      const eventTitle = e.summary.toLowerCase();

      // Check if event should be excluded based on the configured rules
      const shouldExclude = isEventExcluded(eventTitle, config.calendarExclude);

      const isCurrentOrFuture = isCurrentOrFutureEvent(e, now);
      console.log('Event:', e.summary, 'End date:', e.endDate, 'Is current or future:', isCurrentOrFuture, 'Excluded:', shouldExclude);

      return isCurrentOrFuture && !shouldExclude;
    }).sort((a,b) => a.startDate - b.startDate)
      .slice(0,10);

    console.log('Upcoming events:', upcoming.length);

    const locale = getLocale();
    const fmtWithTime = getDateFormatter(locale, {
      weekday: 'short',
      day: 'numeric',
      month: 'short',
      hour: '2-digit',
      minute: '2-digit'
    });
    const fmtDateOnly = getDateFormatter(locale, {
      weekday: 'short',
      day: 'numeric',
      month: 'short'
    });
    if (upcoming.length === 0) {
      cal.innerHTML = '<p>No upcoming events</p>';
    } else {
      const list = document.createElement('ul');
      upcoming.forEach((event) => {
        const listItem = document.createElement('li');
        const eventDate = event.startDate;
        const isAllDay = event.isAllDay;
        const timeStr = removeDots(isAllDay
          ? formatAllDayDate(eventDate, locale, {weekday: 'short', day: 'numeric', month: 'short'})
          : fmtWithTime.format(eventDate));
        const title = document.createElement('div');
        title.className = 'event-title';
        title.textContent = event.summary;
        listItem.appendChild(title);

        const details = document.createElement('div');
        details.className = 'event-details';
        const time = document.createElement('div');
        time.className = 'event-time';
        time.textContent = timeStr;
        details.appendChild(time);

        if (event.location) {
          const location = document.createElement('div');
          location.className = 'event-location';
          location.textContent = event.location;
          details.appendChild(location);
        }
        listItem.appendChild(details);

        if (config.showEventDescription && event.description) {
          const description = document.createElement('div');
          description.className = 'event-description';
          description.textContent = event.description;
          listItem.appendChild(description);
        }

        list.appendChild(listItem);
      });
      cal.replaceChildren(list);
    }
  } catch (error) {
    console.error('Error loading calendar:', error);
    if (cal) {
      cal.innerHTML = `<p>Error loading calendar: ${error.message}</p>`;
    }
  }
}

// Initialize and update date/time display
function initDateTime() {
  const timeEl = document.getElementById('time-display');
  const dateEl = document.getElementById('date-display');

  if (!timeEl || !dateEl) return;

  function updateDateTime() {
    const now = new Date();
    const locale = getLocale();

    // Format time based on locale
    const timeFormat = getDateFormatter(locale, {
      hour: '2-digit',
      minute: '2-digit'
    });

    // Format date - use centralized short date formatter
    const dateFormat = getShortDateFormatter(locale);

    if (typeof timeFormat.formatToParts === 'function') {
      const timeParts = timeFormat.formatToParts(now);
      timeEl.replaceChildren(...timeParts.map((part, index) => {
        if (part.type === 'literal' && /^\s+$/.test(part.value) && timeParts[index + 1]?.type === 'dayPeriod') {
          return document.createTextNode('');
        }

        if (part.type !== 'dayPeriod') {
          return document.createTextNode(part.value);
        }

        const dayPeriod = document.createElement('span');
        dayPeriod.className = 'time-day-period';
        dayPeriod.textContent = part.value;
        return dayPeriod;
      }));
    } else {
      timeEl.textContent = timeFormat.format(now);
    }
    dateEl.textContent = removeDots(dateFormat.format(now));
  }

  // Update immediately
  updateDateTime();

  // Update every minute (no seconds displayed)
  setInterval(updateDateTime, 60000);

  console.log('Date/Time display initialized');
}

async function init() {
  try {
    console.log('Initializing Digital Signage...');
    setupNotificationSound();
    await loadConfig();
    console.log('Config loaded:', config);

    if (config.showSlideshow !== false) {
      console.log('Starting slideshow...');
      await initSlideshow();
    }

    if (config.showWeather !== false) {
      console.log('Loading weather...');
      await loadWeather();
    }

    if (config.showCalendar !== false) {
      console.log('Loading calendar...');
      await loadICS();
    }

    // Set up intervals
    if (config.showWeather !== false) {
      setInterval(loadWeather, 3600000); // 1 hour
    }
    if (config.showCalendar !== false) {
      setInterval(loadICS, 600000); // 10 minutes
    }
    setInterval(pollConfigChanges, 15000); // 15 seconds
    setInterval(pollInstantMessages, 5000); // 5 seconds

    const imageRefreshIntervalMs = getSlideshowRefreshIntervalMs();
    if (imageRefreshIntervalMs > 0) {
      setInterval(pollImageChanges, imageRefreshIntervalMs);
    }

    // Initialize date and time display
    initDateTime();

    if (IS_PUBLIC) {
      await pollInstantMessages();
    }

    // Initialize fullscreen button
    initFullscreenButton();

    // Auto-prompt for fullscreen if enabled
    if (config.autoFullscreenPrompt) {
      promptFullscreen();
    }

    console.log('Digital Signage initialized successfully!');
  } catch(e){
    console.error('Initialization error:', e);
    alert('Error: ' + e.message);
  }
}

// Auto-prompt for fullscreen
function promptFullscreen() {
  // Only prompt if not already in fullscreen
  const isFullscreen = document.fullscreenElement || document.webkitFullscreenElement;
  if (isFullscreen) return;

  // Get internationalized texts from config
  const title = config.i18n?.fullscreenPromptTitle || 'Activate fullscreen mode?';
  const yesText = config.i18n?.fullscreenPromptYes || 'Yes';
  const noText = config.i18n?.fullscreenPromptNo || 'No';

  // Create custom dialog (not blocking, preserves user gesture)
  const overlay = document.createElement('div');
  overlay.className = 'fullscreen-prompt-overlay';

  const dialog = document.createElement('div');
  dialog.className = 'fullscreen-prompt';
  dialog.innerHTML = `
    <h3>${title}</h3>
    <div class="fullscreen-prompt-buttons">
      <button class="btn-yes">${yesText}</button>
      <button class="btn-no">${noText}</button>
    </div>
  `;

  document.body.appendChild(overlay);
  document.body.appendChild(dialog);

  const closeDialog = () => {
    overlay.remove();
    dialog.remove();
  };

  // Yes button - direct user interaction
  dialog.querySelector('.btn-yes').addEventListener('click', async () => {
    closeDialog();
    const fullscreenLabels = getFullscreenButtonLabels();

    const elem = document.documentElement;
    try {
      if (elem.requestFullscreen) {
        await elem.requestFullscreen();
      } else if (elem.webkitRequestFullscreen) {
        await elem.webkitRequestFullscreen();
      }

      const btn = document.getElementById('fullscreen-btn');
      if (btn) {
        btn.textContent = '⤢';
        btn.classList.add('in-fullscreen');
        btn.title = fullscreenLabels.exit;
      }
    } catch (err) {
      console.error('Fullscreen error:', err);
    }
  });

  // No button
  dialog.querySelector('.btn-no').addEventListener('click', closeDialog);
  overlay.addEventListener('click', closeDialog);
}

function getFullscreenButtonLabels() {
  const body = document.body;

  return {
    enter: config.i18n?.fullscreenButtonEnter || body?.dataset?.fullscreenTitleEnter || 'Fullscreen',
    exit: config.i18n?.fullscreenButtonExit || body?.dataset?.fullscreenTitleExit || 'Exit fullscreen'
  };
}

// Fullscreen functionality
function initFullscreenButton() {
  const btn = document.getElementById('fullscreen-btn');
  if (!btn) return;
  const fullscreenLabels = getFullscreenButtonLabels();

  let hideTimeout;

  // Auto-hide button after 5 seconds
  const hideButton = () => {
    clearTimeout(hideTimeout);
    hideTimeout = setTimeout(() => {
      btn.classList.add('hidden');
    }, 5000);
  };

  // Show button on mouse movement
  document.addEventListener('mousemove', () => {
    btn.classList.remove('hidden');
    hideButton();
  });

  // Initial hide after 5 seconds
  hideButton();

  // Toggle fullscreen on button click (Chrome-kompatibel)
  btn.addEventListener('click', async () => {
    try {
      const isFullscreen = document.fullscreenElement || document.webkitFullscreenElement;

      if (!isFullscreen) {
        const elem = document.documentElement;
        if (elem.requestFullscreen) {
          await elem.requestFullscreen();
        } else if (elem.webkitRequestFullscreen) {
          await elem.webkitRequestFullscreen();
        }
        btn.textContent = '⤢';
        btn.classList.add('in-fullscreen');
        btn.title = fullscreenLabels.exit;
      } else {
        if (document.exitFullscreen) {
          await document.exitFullscreen();
        } else if (document.webkitExitFullscreen) {
          await document.webkitExitFullscreen();
        }
        btn.textContent = '⛶';
        btn.classList.remove('in-fullscreen');
        btn.title = fullscreenLabels.enter;
      }
    } catch (error) {
      console.error('Fullscreen toggle error:', error);
    }
  });

  // Handle fullscreen changes (e.g., ESC key) - Chrome-kompatibel
  const handleFullscreenChange = () => {
    const isFullscreen = document.fullscreenElement || document.webkitFullscreenElement;
    if (!isFullscreen) {
      btn.textContent = '⛶';
      btn.classList.remove('in-fullscreen');
      btn.title = fullscreenLabels.enter;
    } else {
      btn.textContent = '⤢';
      btn.classList.add('in-fullscreen');
      btn.title = fullscreenLabels.exit;
    }
  };

  document.addEventListener('fullscreenchange', handleFullscreenChange);
  document.addEventListener('webkitfullscreenchange', handleFullscreenChange);
}

// Wait for DOM to be ready before initializing
if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', init);
} else {
  init();
}
