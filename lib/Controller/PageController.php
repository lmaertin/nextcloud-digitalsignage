<?php
namespace OCA\DigitalSignage\Controller;

use OCA\DigitalSignage\Util\TextSizeConfig;
use OCA\DigitalSignage\Service\NotificationSoundService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\IRequest;
use OCP\IConfig;
use OCP\L10N\IFactory;
use OCP\IURLGenerator;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;

class PageController extends Controller {
    private $config;
    private $userId;
    private $l10nFactory;
    private $urlGenerator;
    private NotificationSoundService $notificationSoundService;

    public function __construct(
        string $AppName,
        IRequest $request,
        IConfig $config,
        IFactory $l10nFactory,
        IURLGenerator $urlGenerator,
        NotificationSoundService $notificationSoundService,
        ?string $userId
    ) {
        parent::__construct($AppName, $request);
        $this->config = $config;
        $this->l10nFactory = $l10nFactory;
        $this->urlGenerator = $urlGenerator;
        $this->notificationSoundService = $notificationSoundService;
        $this->userId = $userId;
    }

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

    /**
     * @NoAdminRequired
     * @NoCSRFRequired
     */
    #[NoAdminRequired]
    #[NoCSRFRequired]
    public function index(): TemplateResponse {
        $userLanguage = $this->userId !== null
            ? $this->config->getUserValue($this->userId, 'core', 'lang', 'en')
            : 'en';
        $userLocale = $this->userId !== null
            ? $this->config->getUserValue($this->userId, 'core', 'locale', null)
            : null;

        // Load current settings for display in the form
        $messageSound = $this->getMessageSound();
        $messageSoundOwnerId = $this->config->getAppValue('digitalsignage', 'message_sound_owner_id', '');
        $messageSoundFileId = (int)$this->config->getAppValue('digitalsignage', 'message_sound_file_id', '0');
        $messageSoundFile = $messageSoundOwnerId !== '' && $messageSoundFileId > 0
            ? $this->notificationSoundService->findById($messageSoundOwnerId, $messageSoundFileId)
            : null;

        $serverVersion = (int)$this->config->getSystemValue('version', '');
        $pickerVersion = null;
        if ($serverVersion >= 25 && $serverVersion <= 27) {
            $pickerVersion = 4;
        } elseif ($serverVersion >= 28 && $serverVersion <= 30) {
            $pickerVersion = 5;
        } elseif ($serverVersion >= 31 && $serverVersion <= 34) {
            $pickerVersion = 7;
        } elseif ($serverVersion === 35) {
            $pickerVersion = 8;
        }

        $params = [
            'picker_version' => $pickerVersion,
            'l10n' => $this->l10nFactory->get('digitalsignage', $this->resolveAppLanguage($userLanguage, $userLocale)),
            'url_generator' => $this->urlGenerator,
            'translation_lang' => $this->resolveAppLanguage($userLanguage, $userLocale),
            'time_zones' => \DateTimeZone::listIdentifiers(),
            'auto_fullscreen_prompt' => $this->config->getAppValue('digitalsignage', 'auto_fullscreen_prompt', '0'),
            'content_split_ratio' => $this->config->getAppValue('digitalsignage', 'content_split_ratio', '50'),
            'image_folder' => $this->config->getAppValue('digitalsignage', 'image_folder', '/Fotos'),
            'slide_interval' => $this->config->getAppValue('digitalsignage', 'slide_interval', '10'),
            'image_refresh_interval_minutes' => $this->config->getAppValue('digitalsignage', 'image_refresh_interval_minutes', '15'),
            'image_fit_mode' => $this->config->getAppValue('digitalsignage', 'image_fit_mode', 'cover'),
            'text_sizes' => TextSizeConfig::getConfiguredSizes($this->config),
            'text_size_fields' => TextSizeConfig::getFieldDefinitions($this->config),
            'fullscreen_slideshow' => $this->config->getAppValue('digitalsignage', 'fullscreen_slideshow', '0'),
            'color_primary' => $this->config->getAppValue('digitalsignage', 'color_primary', '#0066cc'),
            'color_bg' => $this->config->getAppValue('digitalsignage', 'color_bg', '#f8f9fa'),
            'color_text' => $this->config->getAppValue('digitalsignage', 'color_text', '#2c3e50'),
            'color_gradient_start' => $this->config->getAppValue('digitalsignage', 'color_gradient_start', '#0066cc'),
            'color_gradient_end' => $this->config->getAppValue('digitalsignage', 'color_gradient_end', '#3399ff'),
            'show_titlebar' => $this->config->getAppValue('digitalsignage', 'show_titlebar', '1'),
            'message_bg_color' => $this->config->getAppValue('digitalsignage', 'message_bg_color', '#0066cc'),
            'message_bg_opacity' => $this->config->getAppValue('digitalsignage', 'message_bg_opacity', '50'),
            'message_text_color' => $this->config->getAppValue('digitalsignage', 'message_text_color', '#ffffff'),
            'message_font_size' => $this->config->getAppValue('digitalsignage', 'message_font_size', '1.0'),
            'message_width_percent' => $this->config->getAppValue('digitalsignage', 'message_width_percent', '88'),
            'message_position' => $this->config->getAppValue('digitalsignage', 'message_position', 'top'),
            'message_sound' => $messageSound,
            'message_sound_volume' => $this->config->getAppValue('digitalsignage', 'message_sound_volume', '100'),
            'message_sound_file_name' => $messageSoundFile !== null ? $messageSoundFile->getName() : '',
            'message_sound_file_missing' => $messageSound === 'custom' && ($messageSoundOwnerId !== '' || $messageSoundFileId > 0) && $messageSoundFile === null,
            'custom_css' => $this->config->getAppValue('digitalsignage', 'custom_css', ''),
        ];

        return new TemplateResponse(
            'digitalsignage',
            'index',
            $params
        );
    }

    private function getMessageSound(): string {
        $sound = $this->config->getAppValue('digitalsignage', 'message_sound', 'none');
        if ($sound !== '') {
            return $sound;
        }

        return 'none';
    }
}
