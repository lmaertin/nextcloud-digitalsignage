<?php
namespace OCA\DigitalSignage\Controller;

use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\JSONResponse;
use OCP\AppFramework\Http\Response;
use OCP\AppFramework\Http\StreamResponse;
use OCP\AppFramework\Http\ContentSecurityPolicy;
use OCP\IRequest;
use OCP\IConfig;
use OCP\App\IAppManager;
use OCP\Files\IRootFolder;
use OCP\Http\Client\IClientService;
use OCP\Config\IUserConfig;
use OCP\IUserManager;
use OCP\Calendar\IManager as ICalendarManager;
use OCA\DigitalSignage\Db\TokenMapper;
use OCA\DigitalSignage\Service\DisplayConfigService;
use OCA\DigitalSignage\Service\InstantMessageService;
use OCA\DigitalSignage\Service\NotificationSoundService;
use OCA\DigitalSignage\Service\CalendarImageService;
use OCA\DigitalSignage\Util\CalendarEventNormalizer;
use OCP\L10N\IFactory;
use OCP\IURLGenerator;
use OCP\AppFramework\Http\Attribute\PublicPage;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\Files\File;
use OCP\Files\Folder;

class PublicApiController extends Controller {
    private const ALLOWED_MEDIA_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'mp4', 'webm', 'mov', 'mkv'];

    private $config;
    private $rootFolder;
    private $calendarManager;
    private $tokenMapper;
    private $displayConfigService;
    private $l10nFactory;
    private $appManager;
    private $clientService;
    private $userConfig;
    private $userManager;
    private $urlGenerator;
    private $instantMessageService;
    private NotificationSoundService $notificationSoundService;
    private CalendarImageService $calendarImageService;

    private function resolveAppLanguage(?string $language, ?string $locale = null): string {
        if (is_string($language) && $language !== '' && $this->l10nFactory->languageExists('digitalsignage', $language)) {
            return $language;
        }

        if (is_string($locale) && $locale !== '') {
            $localeLanguage = $this->l10nFactory->findLanguageFromLocale('digitalsignage', str_replace('-', '_', $locale));
            if (is_string($localeLanguage) && $localeLanguage !== '') {
                return $localeLanguage;
            }
        }

        return 'en';
    }

    public function __construct(
        string $AppName,
        IRequest $request,
        IConfig $config,
        IRootFolder $rootFolder,
        ICalendarManager $calendarManager,
        TokenMapper $tokenMapper,
        DisplayConfigService $displayConfigService,
        IFactory $l10nFactory,
        IAppManager $appManager,
        IClientService $clientService,
        IUserConfig $userConfig,
        IUserManager $userManager,
        IURLGenerator $urlGenerator,
        InstantMessageService $instantMessageService,
        NotificationSoundService $notificationSoundService,
        CalendarImageService $calendarImageService
    ) {
        parent::__construct($AppName, $request);
        $this->config = $config;
        $this->rootFolder = $rootFolder;
        $this->calendarManager = $calendarManager;
        $this->tokenMapper = $tokenMapper;
        $this->displayConfigService = $displayConfigService;
        $this->l10nFactory = $l10nFactory;
        $this->appManager = $appManager;
        $this->clientService = $clientService;
        $this->userConfig = $userConfig;
        $this->userManager = $userManager;
        $this->urlGenerator = $urlGenerator;
        $this->instantMessageService = $instantMessageService;
        $this->notificationSoundService = $notificationSoundService;
        $this->calendarImageService = $calendarImageService;
    }

    /**
     * @PublicPage
     * @NoCSRFRequired
     */
    #[PublicPage]
    #[NoCSRFRequired]
    public function getWeather(string $token): JSONResponse {
        $display = $this->validateToken($token);
        if (!$display) {
            return new JSONResponse(['error' => 'Invalid token'], 403);
        }

        $userId = $display->getUserId();
        $user = $this->userManager->get($userId);
        if ($user === null || !$this->appManager->isEnabledForUser('weather_status', $user)) {
            return new JSONResponse(['error' => 'Nextcloud Weather app is not enabled'], 503);
        }

        $effectiveConfig = $this->displayConfigService->getEffectiveConfig($display);
        $latitude = $effectiveConfig['weatherLatitude'] ?? null;
        $longitude = $effectiveConfig['weatherLongitude'] ?? null;
        if ($latitude === null || $longitude === null) {
            $latitude = $this->userConfig->getValueFloat($userId, 'weather_status', 'lat');
            $longitude = $this->userConfig->getValueFloat($userId, 'weather_status', 'lon');
        }
        $altitude = $this->userConfig->getValueFloat($userId, 'weather_status', 'altitude');
        if ($latitude === 0.0 || $longitude === 0.0) {
            return new JSONResponse(['error' => 'Weather location is not configured'], 503);
        }

        try {
            $timeZone = $effectiveConfig['timeZone'] !== ''
                ? new \DateTimeZone($effectiveConfig['timeZone'])
                : new \DateTimeZone('UTC');
            $client = $this->clientService->newClient();
            $response = $client->get('https://api.met.no/weatherapi/locationforecast/2.0/compact', [
                'query' => [
                    'lat' => number_format($latitude, 2, '.', ''),
                    'lon' => number_format($longitude, 2, '.', ''),
                    'altitude' => $altitude,
                ],
                'headers' => [
                    'User-Agent' => 'NextcloudDigitalSignage weather integration',
                ],
            ]);
            $weather = json_decode($response->getBody(), true);
            $timeseries = $weather['properties']['timeseries'] ?? [];
            if (!is_array($timeseries) || $timeseries === []) {
                return new JSONResponse(['error' => 'No weather forecast available'], 502);
            }

            $days = [];
            foreach ($timeseries as $entry) {
                $details = $entry['data']['instant']['details'] ?? [];
                $nextHour = $entry['data']['next_1_hours'] ?? $entry['data']['next_6_hours'] ?? [];
                $symbol = $nextHour['summary']['symbol_code'] ?? 'fair_day';
                if (isset($details['air_temperature']) && isset($entry['time'])) {
                    $date = (new \DateTimeImmutable((string)$entry['time']))
                        ->setTimezone($timeZone)
                        ->format('Y-m-d');
                    if (!isset($days[$date])) {
                        $days[$date] = [
                            'date' => $date,
                            'minTemperature' => (float)$details['air_temperature'],
                            'maxTemperature' => (float)$details['air_temperature'],
                            'iconCode' => (string)$symbol,
                        ];
                    } else {
                        $days[$date]['minTemperature'] = min($days[$date]['minTemperature'], (float)$details['air_temperature']);
                        $days[$date]['maxTemperature'] = max($days[$date]['maxTemperature'], (float)$details['air_temperature']);
                        if (substr($days[$date]['iconCode'], -6) === '_night' && substr((string)$symbol, -6) !== '_night') {
                            $days[$date]['iconCode'] = (string)$symbol;
                        }
                    }
                }
            }
            $forecast = array_slice(array_values($days), 0, 4);

            if ($forecast === []) {
                return new JSONResponse(['error' => 'No weather forecast available'], 502);
            }

            return new JSONResponse([
                'source' => 'weather_status',
                'unit' => 'celsius',
                'forecast' => $forecast,
            ]);
        } catch (\Throwable $e) {
            return new JSONResponse(['error' => 'Unable to load weather forecast'], 502);
        }
    }

    /**
     * @PublicPage
     * @NoCSRFRequired
     */
    #[PublicPage]
    #[NoCSRFRequired]
    public function getWeatherIcon(string $token): StreamResponse {
        if (!$this->validateToken($token)) {
            http_response_code(403);
            die('Invalid token');
        }

        $icon = (string)$this->request->getParam('icon');
        if (!preg_match('/^[a-z0-9_]+$/', $icon)) {
            http_response_code(400);
            die('Invalid weather icon');
        }

        $iconPath = $this->appManager->getAppPath('weather_status') . '/img/met.no.icons/' . $icon . '.svg';
        if (!is_file($iconPath)) {
            http_response_code(404);
            die('Weather icon not found');
        }

        $response = new StreamResponse(fopen($iconPath, 'rb'));
        $response->addHeader('Content-Type', 'image/svg+xml');
        $response->addHeader('Content-Security-Policy', "default-src 'none'; img-src 'self' data:");
        $response->addHeader('Cache-Control', 'public, max-age=3600');
        return $response;
    }

    private function validateToken(string $token): ?\OCA\DigitalSignage\Db\Token {
        try {
            $tokenEntity = $this->tokenMapper->findByToken($token);
            if (!$tokenEntity) {
                return null;
            }
            return $tokenEntity;
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * @PublicPage
     * @NoCSRFRequired
     */
    #[PublicPage]
    #[NoCSRFRequired]
    public function getConfig(string $token): JSONResponse {
        $display = $this->validateToken($token);
        if (!$display) {
            return new JSONResponse(['error' => 'Invalid token'], 403);
        }

        $userId = $display->getUserId();
        $effectiveConfig = $this->displayConfigService->getEffectiveConfig($display);

        $response = new JSONResponse([
            'displayName' => $effectiveConfig['displayName'],
            'locale' => $effectiveConfig['locale'],
            'timeZone' => $effectiveConfig['timeZone'],
            'contentSplitRatio' => $effectiveConfig['contentSplitRatio'],
            'slideInterval' => $effectiveConfig['slideInterval'],
            'imageRefreshIntervalMinutes' => $effectiveConfig['imageRefreshIntervalMinutes'],
            'calendarExclude' => $effectiveConfig['calendarExclude'],
            'showEventDescription' => $effectiveConfig['showEventDescription'],
            'autoFullscreenPrompt' => $effectiveConfig['autoFullscreenPrompt'],
            'imageFitMode' => $effectiveConfig['imageFitMode'],
            'imageOrderMode' => $effectiveConfig['imageOrderMode'],
            'recursiveMedia' => $effectiveConfig['recursiveMedia'],
            'textSizes' => $effectiveConfig['textSizes'],
            'textSizeCssVariables' => $effectiveConfig['textSizeCssVariables'],
            'fullscreenSlideshow' => $effectiveConfig['fullscreenSlideshow'],
            'showSlideshow' => $effectiveConfig['showSlideshow'],
            'showWeather' => $effectiveConfig['showWeather'],
            'showCalendar' => $effectiveConfig['showCalendar'],
            'calendarImageUrl' => !empty($effectiveConfig['calendarImageFileId'])
                ? $this->urlGenerator->linkToRouteAbsolute('digitalsignage.publicApi.getCalendarImage', [
                    'token' => $token,
                    'v' => (int)$effectiveConfig['calendarImageFileId'],
                ])
                : null,
            'calendarImagePercent' => $effectiveConfig['calendarImagePercent'],
            'calendarQrContent' => $effectiveConfig['calendarQrContent'],
            'calendarImageText' => $effectiveConfig['calendarImageText'],
            'headerTitleSource' => $effectiveConfig['headerTitleSource'],
            'activePresetId' => $effectiveConfig['activePresetId'],
            'activePresetName' => $effectiveConfig['activePresetName'],
            'revision' => $effectiveConfig['revision'],
            'messagePosition' => $effectiveConfig['messagePosition'],
            'messageStyleCssVariables' => [
                '--instant-message-bg' => $effectiveConfig['messageBgColorRgba'],
                '--instant-message-color' => $effectiveConfig['messageTextColor'],
                '--instant-message-font-size' => $effectiveConfig['messageFontSize'] . 'rem',
                '--instant-message-width' => $effectiveConfig['messageWidthPercent'] . '%',
            ],
            'messageSound' => $effectiveConfig['messageSound'],
            'messageSoundVolume' => $effectiveConfig['messageSoundVolume'],
            'messageSoundUrl' => $effectiveConfig['messageSound'] === 'custom'
                ? $this->urlGenerator->linkToRouteAbsolute('digitalsignage.publicApi.getMessageSound', ['token' => $token])
                : null,
            'i18n' => [
                'fullscreenPromptTitle' => $this->getTranslation('fullscreenPromptTitle', $userId),
                'fullscreenPromptYes' => $this->getTranslation('fullscreenPromptYes', $userId),
                'fullscreenPromptNo' => $this->getTranslation('fullscreenPromptNo', $userId),
                'weatherLocationRequired' => $this->getTranslation('weatherLocationRequired', $userId),
                'weatherUnavailable' => $this->getTranslation('weatherUnavailable', $userId),
                'slideshowRefreshFailed' => $this->getTranslation('slideshowRefreshFailed', $userId),
                'slideshowError' => $this->getTranslation('slideshowError', $userId),
                'slideshowCheckConsole' => $this->getTranslation('slideshowCheckConsole', $userId),
            ]
        ]);

        $policy = new ContentSecurityPolicy();
        $response->setContentSecurityPolicy($policy);

        return $response;
    }

    /**
     * @PublicPage
     * @NoCSRFRequired
     */
    #[PublicPage]
    #[NoCSRFRequired]
    public function getMessages(string $token): JSONResponse {
        $display = $this->validateToken($token);
        if (!$display) {
            return new JSONResponse(['error' => 'Invalid token'], 403);
        }

        $since = $this->request->getParam('since');
        $cursor = is_string($since) ? $since : null;

        $response = new JSONResponse($this->instantMessageService->pollMessages((int)$display->getId(), $cursor));
        $response->addHeader('Cache-Control', 'no-store');

        return $response;
    }

    /**
     * @PublicPage
     * @NoCSRFRequired
     */
    public function getMessageSound(string $token): Response {
        if (!$this->validateToken($token)) {
            return new JSONResponse(['error' => 'Invalid token'], 403);
        }

        if ($this->config->getAppValue('digitalsignage', 'message_sound', 'none') !== 'custom') {
            return new JSONResponse(['error' => 'No custom sound is configured'], 404);
        }

        $ownerId = $this->config->getAppValue('digitalsignage', 'message_sound_owner_id', '');
        $fileId = (int)$this->config->getAppValue('digitalsignage', 'message_sound_file_id', '0');
        $file = $this->notificationSoundService->findById($ownerId, $fileId);
        if ($file === null) {
            return new JSONResponse(['error' => 'The selected sound file is unavailable'], 404);
        }

        try {
            $response = new StreamResponse($file->fopen('r'));
        } catch (\OCP\Files\NotFoundException | \OCP\Files\NotPermittedException $e) {
            return new JSONResponse(['error' => 'The selected sound file is unavailable'], 404);
        }

        $response->addHeader('Content-Type', $file->getMimeType());
        $response->addHeader('Content-Length', (string)$file->getSize());
        $response->addHeader('Cache-Control', 'no-store');
        $response->addHeader('X-Content-Type-Options', 'nosniff');
        return $response;
    }

    /**
     * @PublicPage
     * @NoCSRFRequired
     */
    #[PublicPage]
    #[NoCSRFRequired]
    public function getCalendarImage(string $token): Response {
        $display = $this->validateToken($token);
        if (!$display) {
            return new JSONResponse(['error' => 'Invalid token'], 403);
        }

        $effectiveConfig = $this->displayConfigService->getEffectiveConfig($display);
        $fileId = (int)($effectiveConfig['calendarImageFileId'] ?? 0);
        if ($fileId < 1 || ($effectiveConfig['showCalendar'] ?? false) !== true) {
            return new JSONResponse(['error' => 'No calendar image is configured'], 404);
        }

        $file = $this->calendarImageService->findById($display->getUserId(), $fileId);
        if ($file === null) {
            return new JSONResponse(['error' => 'The selected calendar image is unavailable'], 404);
        }

        try {
            $response = new StreamResponse($file->fopen('r'));
        } catch (\OCP\Files\NotFoundException | \OCP\Files\NotPermittedException $e) {
            return new JSONResponse(['error' => 'The selected calendar image is unavailable'], 404);
        }

        $response->addHeader('Content-Type', $file->getMimeType());
        $response->addHeader('Content-Length', (string)$file->getSize());
        $response->addHeader('Cache-Control', 'no-store');
        $response->addHeader('X-Content-Type-Options', 'nosniff');
        return $response;
    }

    private function getTranslation(string $key, string $userId): string {
        $userLang = $this->config->getUserValue($userId, 'core', 'lang', 'en');
        $userLocale = $this->config->getUserValue($userId, 'core', 'locale', null);
        $appLanguage = $this->resolveAppLanguage($userLang, $userLocale);
        $l10n = $this->l10nFactory->get('digitalsignage', $appLanguage, $userLocale);

        return match ($key) {
            'fullscreenPromptTitle' => $l10n->t('Activate fullscreen mode?'),
            'fullscreenPromptYes' => $l10n->t('Yes'),
            'fullscreenPromptNo' => $l10n->t('No'),
            'weatherLocationRequired' => $l10n->t('Weather location not configured'),
            'weatherUnavailable' => $l10n->t('Weather forecast unavailable'),
            'slideshowRefreshFailed' => $l10n->t('Slideshow image refresh failed'),
            'slideshowError' => $l10n->t('Slideshow Error'),
            'slideshowCheckConsole' => $l10n->t('Check console for details'),
            default => $key,
        };
    }

    /**
     * @PublicPage
     * @NoCSRFRequired
     */
    #[PublicPage]
    #[NoCSRFRequired]
    public function getCalendar(string $token): JSONResponse {
        $display = $this->validateToken($token);
        if (!$display) {
            return new JSONResponse(['error' => 'Invalid token'], 403);
        }

        $userId = $display->getUserId();

        try {
            $effectiveConfig = $this->displayConfigService->getEffectiveConfig($display);
            $calendarNames = $effectiveConfig['calendarNames'];

            if (empty($calendarNames) || !is_array($calendarNames)) {
                return new JSONResponse(['error' => 'No calendars configured'], 400);
            }

            $calendars = $this->calendarManager->getCalendarsForPrincipal('principals/users/' . $userId);
            $allEvents = [];

            // Iterate through each configured calendar name
            foreach ($calendarNames as $calendarName) {
                $targetCalendar = null;

                foreach ($calendars as $calendar) {
                    if ($calendar->getDisplayName() === $calendarName || $calendar->getKey() === $calendarName) {
                        $targetCalendar = $calendar;
                        break;
                    }
                }

                if (!$targetCalendar) {
                    // Skip calendar if not found instead of returning error
                    continue;
                }

                $start = new \DateTime('today');
                $end = new \DateTime();
                $end->modify('+30 days');

                $searchResult = $targetCalendar->search('', [], [
                    'timerange' => ['start' => $start, 'end' => $end],
                    'types' => ['VEVENT'],
                ], null, null);

                foreach ($searchResult as $eventData) {
                    $allEvents[] = CalendarEventNormalizer::normalize($eventData);
                }
            }

            return new JSONResponse([
                'calendar' => $allEvents,
                'calendarName' => implode(', ', $calendarNames)
            ]);
        } catch (\Exception $e) {
            return new JSONResponse(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * @PublicPage
     * @NoCSRFRequired
     */
    #[PublicPage]
    #[NoCSRFRequired]
    public function getImages(string $token): JSONResponse {
        $display = $this->validateToken($token);
        if (!$display) {
            return new JSONResponse(['error' => 'Invalid token'], 403);
        }

        $userId = $display->getUserId();

        try {
            $effectiveConfig = $this->displayConfigService->getEffectiveConfig($display);
            $imageFolder = $effectiveConfig['imageFolder'];

            if (empty($imageFolder)) {
                return new JSONResponse(['error' => 'No image folder configured'], 400);
            }

            $userFolder = $this->rootFolder->getUserFolder($userId);

            try {
                $folder = $userFolder->get($imageFolder);
            } catch (\OCP\Files\NotFoundException $e) {
                return new JSONResponse(['error' => 'Image folder not found: ' . $imageFolder], 404);
            }

            if (!$folder instanceof \OCP\Files\Folder) {
                return new JSONResponse(['error' => 'Path is not a folder'], 400);
            }

            $images = [];
            $allowedExtensions = self::ALLOWED_MEDIA_EXTENSIONS;
            $videoExtensions = ['mp4', 'webm', 'mov', 'mkv'];
            $this->collectMediaFiles(
                $folder,
                $effectiveConfig['recursiveMedia'] === true,
                $allowedExtensions,
                $videoExtensions,
                $images
            );

            return new JSONResponse(['images' => $images]);
        } catch (\Exception $e) {
            return new JSONResponse(['error' => $e->getMessage()], 500);
        }
    }

    private function collectMediaFiles(
        \OCP\Files\Folder $folder,
        bool $recursive,
        array $allowedExtensions,
        array $videoExtensions,
        array &$images
    ): void {
        foreach ($folder->getDirectoryListing() as $file) {
            if ($file instanceof \OCP\Files\Folder) {
                if ($recursive) {
                    $this->collectMediaFiles($file, true, $allowedExtensions, $videoExtensions, $images);
                }
                continue;
            }

            if ($file->getType() !== \OCP\Files\FileInfo::TYPE_FILE) {
                continue;
            }

            $extension = strtolower(pathinfo($file->getName(), PATHINFO_EXTENSION));
            if (!in_array($extension, $allowedExtensions, true)) {
                continue;
            }

            $images[] = [
                'id' => $file->getId(),
                'name' => $file->getName(),
                'path' => $file->getPath(),
                'size' => $file->getSize(),
                'mtime' => $file->getMTime(),
                'type' => in_array($extension, $videoExtensions, true) ? 'video' : 'image'
            ];
        }
    }

    /**
     * @PublicPage
     * @NoCSRFRequired
     */
    #[PublicPage]
    #[NoCSRFRequired]
    public function getImage(string $token): Response {
        $display = $this->validateToken($token);
        if (!$display) {
            return new JSONResponse(['error' => 'Invalid token'], 403);
        }

        try {
            $fileId = $this->request->getParam('id');
            if ((!is_int($fileId) && !is_string($fileId))
                || !ctype_digit((string)$fileId)
                || (int)$fileId < 1) {
                return new JSONResponse(['error' => 'Invalid file ID'], 400);
            }

            $effectiveConfig = $this->displayConfigService->getEffectiveConfig($display);
            $imageFolder = $effectiveConfig['imageFolder'] ?? '';
            if (!is_string($imageFolder) || $imageFolder === '') {
                return new JSONResponse(['error' => 'No image folder configured'], 404);
            }

            $userFolder = $this->rootFolder->getUserFolder($display->getUserId());
            try {
                $folder = $userFolder->get($imageFolder);
            } catch (\OCP\Files\NotFoundException $e) {
                return new JSONResponse(['error' => 'Image folder not found'], 404);
            }

            if (!$folder instanceof Folder) {
                return new JSONResponse(['error' => 'Image folder is not a folder'], 404);
            }

            $recursive = ($effectiveConfig['recursiveMedia'] ?? false) === true;
            $file = null;
            foreach ($userFolder->getById((int)$fileId) as $candidate) {
                if (!$candidate instanceof File || !$folder->isSubNode($candidate)) {
                    continue;
                }

                if (!$recursive && $candidate->getParent()->getId() !== $folder->getId()) {
                    continue;
                }

                if (!in_array(strtolower($candidate->getExtension()), self::ALLOWED_MEDIA_EXTENSIONS, true)) {
                    continue;
                }

                $file = $candidate;
                break;
            }

            if ($file === null) {
                return new JSONResponse(['error' => 'File not found'], 404);
            }

            $response = new StreamResponse($file->fopen('r'));
            $response->addHeader('Content-Type', $file->getMimeType());
            $response->addHeader('Content-Length', $file->getSize());
            $response->addHeader('Content-Disposition', 'inline; filename="' . $file->getName() . '"');
            // The display requests media with ?v=<mtime>, so a changed file gets a new URL.
            $response->addHeader('Cache-Control', 'private, max-age=86400');

            return $response;
        } catch (\Exception $e) {
            return new JSONResponse(['error' => 'Unable to retrieve image'], 500);
        }
    }
}
