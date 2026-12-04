<?php
namespace OCA\DigitalSignage\Controller;

use OCA\DigitalSignage\Util\TextSizeConfig;
use OCA\DigitalSignage\Service\NotificationSoundService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\JSONResponse;
use OCP\AppFramework\Http\Response;
use OCP\AppFramework\Http\StreamResponse;
use OCP\IRequest;
use OCP\IConfig;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;

class SettingsController extends Controller {
    private $config;
    private NotificationSoundService $notificationSoundService;
    private ?string $userId;

    private const DEFAULT_IMAGE_REFRESH_INTERVAL_MINUTES = 15;

    public function __construct(
        string $AppName,
        IRequest $request,
        IConfig $config,
        NotificationSoundService $notificationSoundService,
        ?string $userId
    ) {
        parent::__construct($AppName, $request);
        $this->config = $config;
        $this->notificationSoundService = $notificationSoundService;
        $this->userId = $userId;
    }

    /**
     * @NoAdminRequired
     * @NoCSRFRequired
     */
    #[NoAdminRequired]
    #[NoCSRFRequired]
    public function saveUser(
        string $auto_fullscreen_prompt = '0',
        string $content_split_ratio = '50',
        string $slide_interval = '60',
        string $image_refresh_interval_minutes = '15',
        string $image_folder = '',
        string $color_primary = '#0066cc',
        string $color_bg = '#f8f9fa',
        string $color_text = '#2c3e50',
        string $color_gradient_start = '#0066cc',
        string $color_gradient_end = '#3399ff',
        string $show_titlebar = '1',
        string $image_fit_mode = 'cover',
        string $text_size_display_title = '',
        string $text_size_clock_time = '',
        string $text_size_clock_date = '',
        string $text_size_weather_temperature = '',
        string $text_size_weather_day = '',
        string $text_size_appointments_title = '',
        string $text_size_appointments_time = '',
        string $text_size_appointments_location = '',
        string $fullscreen_slideshow = '0',
        string $message_bg_color = '#0066cc',
        string $message_bg_opacity = '50',
        string $message_text_color = '#ffffff',
        string $message_font_size = '1.0',
        string $message_width_percent = '88',
        string $message_position = 'top',
        string $message_sound = 'none',
        string $message_sound_volume = '100',
        string $message_sound_file_path = '',
        string $custom_css = '',
        string $message_sound_clear_file = '0'
    ): JSONResponse {
        $normalizedContentSplitRatio = (string)max(15, min(85, (int)$content_split_ratio ?: 50));
        $imageRefreshValue = (int)$image_refresh_interval_minutes;
        $normalizedImageRefreshInterval = (string)($imageRefreshValue >= 0 ? $imageRefreshValue : self::DEFAULT_IMAGE_REFRESH_INTERVAL_MINUTES);
        $normalizedMessageFontSize = (string)max(0.5, min(4.0, (float)$message_font_size ?: 1.0));
        $normalizedMessageWidthPercent = (string)max(20, min(100, (int)$message_width_percent ?: 88));
        $normalizedMessageBgOpacity = (string)max(0, min(100, (int)$message_bg_opacity));
        $normalizedMessagePosition = in_array($message_position, ['top', 'middle', 'bottom'], true) ? $message_position : 'top';
        $normalizedMessageSound = in_array($message_sound, ['none', 'chime', 'bell', 'double', 'custom'], true)
            ? $message_sound
            : 'none';
        $messageSoundVolumeValue = filter_var($message_sound_volume, FILTER_VALIDATE_INT);
        if ($messageSoundVolumeValue === false) {
            return new JSONResponse(['status' => 'error', 'error' => 'Notification sound volume must be an integer'], 400);
        }
        $normalizedMessageSoundVolume = (string)max(0, min(100, $messageSoundVolumeValue));
        $messageSoundFileId = $this->config->getAppValue('digitalsignage', 'message_sound_file_id', '');
        $messageSoundOwnerId = $this->config->getAppValue('digitalsignage', 'message_sound_owner_id', '');

        if ($normalizedMessageSound === 'custom') {
            if (trim($message_sound_file_path) !== '') {
                if ($this->userId === null) {
                    return new JSONResponse(['status' => 'error', 'error' => 'A signed-in user is required to select a sound file'], 401);
                }

                $selectedFile = $this->notificationSoundService->findByPath($this->userId, $message_sound_file_path);
                if ($selectedFile === null) {
                    return new JSONResponse(['status' => 'error', 'error' => 'Select an accessible MP3 or WAV file'], 400);
                }

                $messageSoundFileId = (string)$selectedFile->getId();
                $messageSoundOwnerId = $this->userId;
            } elseif ($message_sound_clear_file === '1' || $messageSoundFileId === '' || $messageSoundOwnerId === '') {
                return new JSONResponse(['status' => 'error', 'error' => 'Select an MP3 or WAV file for the custom sound.'], 400);
            }
        }

        $this->config->setAppValue('digitalsignage', 'auto_fullscreen_prompt', $auto_fullscreen_prompt);
        $this->config->setAppValue('digitalsignage', 'content_split_ratio', $normalizedContentSplitRatio);
        $this->config->deleteAppValue('digitalsignage', 'left_column_split_ratio');
        $this->config->setAppValue('digitalsignage', 'slide_interval', $slide_interval);
        $this->config->setAppValue('digitalsignage', 'image_refresh_interval_minutes', $normalizedImageRefreshInterval);
        $this->config->setAppValue('digitalsignage', 'image_folder', $image_folder);
        $this->config->setAppValue('digitalsignage', 'color_primary', $color_primary);
        $this->config->setAppValue('digitalsignage', 'color_bg', $color_bg);
        $this->config->setAppValue('digitalsignage', 'color_text', $color_text);
        $this->config->setAppValue('digitalsignage', 'color_gradient_start', $color_gradient_start);
        $this->config->setAppValue('digitalsignage', 'color_gradient_end', $color_gradient_end);
        $this->config->setAppValue('digitalsignage', 'show_titlebar', $show_titlebar);
        $this->config->setAppValue('digitalsignage', 'image_fit_mode', $image_fit_mode);
        TextSizeConfig::saveConfiguredSizes($this->config, [
            'display_title' => $text_size_display_title,
            'clock_time' => $text_size_clock_time,
            'clock_date' => $text_size_clock_date,
            'weather_temperature' => $text_size_weather_temperature,
            'weather_day' => $text_size_weather_day,
            'appointments_title' => $text_size_appointments_title,
            'appointments_time' => $text_size_appointments_time,
            'appointments_location' => $text_size_appointments_location,
        ]);
        $this->config->setAppValue('digitalsignage', 'fullscreen_slideshow', $fullscreen_slideshow);
        $this->config->setAppValue('digitalsignage', 'message_bg_color', $message_bg_color);
        $this->config->setAppValue('digitalsignage', 'message_bg_opacity', $normalizedMessageBgOpacity);
        $this->config->setAppValue('digitalsignage', 'message_text_color', $message_text_color);
        $this->config->setAppValue('digitalsignage', 'message_font_size', $normalizedMessageFontSize);
        $this->config->setAppValue('digitalsignage', 'message_width_percent', $normalizedMessageWidthPercent);
        $this->config->setAppValue('digitalsignage', 'message_position', $normalizedMessagePosition);
        $this->config->setAppValue('digitalsignage', 'message_sound', $normalizedMessageSound);
        $this->config->setAppValue('digitalsignage', 'message_sound_volume', $normalizedMessageSoundVolume);
        if ($normalizedMessageSound === 'custom' && $messageSoundFileId !== '' && $messageSoundOwnerId !== '') {
            $this->config->setAppValue('digitalsignage', 'message_sound_file_id', $messageSoundFileId);
            $this->config->setAppValue('digitalsignage', 'message_sound_owner_id', $messageSoundOwnerId);
        } else {
            $this->config->deleteAppValue('digitalsignage', 'message_sound_file_id');
            $this->config->deleteAppValue('digitalsignage', 'message_sound_owner_id');
        }
        $this->config->setAppValue('digitalsignage', 'custom_css', $custom_css);
        return new JSONResponse(['status' => 'success']);
    }

    /**
     * @NoAdminRequired
     * @NoCSRFRequired
     */
    public function previewSound(string $path = ''): Response {
        if (trim($path) !== '') {
            if ($this->userId === null) {
                return new JSONResponse(['error' => 'A signed-in user is required to preview a sound'], 401);
            }
            $file = $this->notificationSoundService->findByPath($this->userId, $path);
        } else {
            $ownerId = $this->config->getAppValue('digitalsignage', 'message_sound_owner_id', '');
            $fileId = (int)$this->config->getAppValue('digitalsignage', 'message_sound_file_id', '0');
            $file = $this->notificationSoundService->findById($ownerId, $fileId);
        }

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
     * @NoAdminRequired
     */
    #[NoAdminRequired]
    public function getUser(): JSONResponse {
        $auto_fullscreen_prompt = $this->config->getAppValue('digitalsignage', 'auto_fullscreen_prompt', '0');
        $content_split_ratio = $this->config->getAppValue('digitalsignage', 'content_split_ratio', '50');
        $slide_interval = $this->config->getAppValue('digitalsignage', 'slide_interval', '60');
        $image_refresh_interval_minutes = $this->config->getAppValue('digitalsignage', 'image_refresh_interval_minutes', '15');
        $image_folder = $this->config->getAppValue('digitalsignage', 'image_folder', '');
        $color_primary = $this->config->getAppValue('digitalsignage', 'color_primary', '#0066cc');
        $color_bg = $this->config->getAppValue('digitalsignage', 'color_bg', '#f8f9fa');
        $color_text = $this->config->getAppValue('digitalsignage', 'color_text', '#2c3e50');
        $color_gradient_start = $this->config->getAppValue('digitalsignage', 'color_gradient_start', '#0066cc');
        $color_gradient_end = $this->config->getAppValue('digitalsignage', 'color_gradient_end', '#3399ff');
        $show_titlebar = $this->config->getAppValue('digitalsignage', 'show_titlebar', '1');
        $image_fit_mode = $this->config->getAppValue('digitalsignage', 'image_fit_mode', 'cover');
        $text_sizes = TextSizeConfig::getConfiguredSizes($this->config);
        $fullscreen_slideshow = $this->config->getAppValue('digitalsignage', 'fullscreen_slideshow', '0');
        $message_bg_color = $this->config->getAppValue('digitalsignage', 'message_bg_color', '#0066cc');
        $message_bg_opacity = $this->config->getAppValue('digitalsignage', 'message_bg_opacity', '50');
        $message_text_color = $this->config->getAppValue('digitalsignage', 'message_text_color', '#ffffff');
        $message_font_size = $this->config->getAppValue('digitalsignage', 'message_font_size', '1.0');
        $message_width_percent = $this->config->getAppValue('digitalsignage', 'message_width_percent', '88');
        $message_position = $this->config->getAppValue('digitalsignage', 'message_position', 'top');
        $message_sound = $this->config->getAppValue('digitalsignage', 'message_sound', 'none');
        $message_sound_volume = $this->config->getAppValue('digitalsignage', 'message_sound_volume', '100');
        $custom_css = $this->config->getAppValue('digitalsignage', 'custom_css', '');

        return new JSONResponse([
            'auto_fullscreen_prompt' => $auto_fullscreen_prompt,
            'content_split_ratio' => $content_split_ratio,
            'slide_interval' => $slide_interval,
            'image_refresh_interval_minutes' => $image_refresh_interval_minutes,
            'image_folder' => $image_folder,
            'color_primary' => $color_primary,
            'color_bg' => $color_bg,
            'color_text' => $color_text,
            'color_gradient_start' => $color_gradient_start,
            'color_gradient_end' => $color_gradient_end,
            'show_titlebar' => $show_titlebar,
            'image_fit_mode' => $image_fit_mode,
            'text_sizes' => $text_sizes,
            'fullscreen_slideshow' => $fullscreen_slideshow,
            'message_bg_color' => $message_bg_color,
            'message_bg_opacity' => $message_bg_opacity,
            'message_text_color' => $message_text_color,
            'message_font_size' => $message_font_size,
            'message_width_percent' => $message_width_percent,
            'message_position' => $message_position,
            'message_sound' => $message_sound,
            'message_sound_volume' => $message_sound_volume,
            'custom_css' => $custom_css,
        ]);
    }
}
