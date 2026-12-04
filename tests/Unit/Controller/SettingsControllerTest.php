<?php

declare(strict_types=1);

namespace OCA\DigitalSignage\Tests\Unit\Controller;

use OCA\DigitalSignage\Controller\SettingsController;
use OCA\DigitalSignage\Service\NotificationSoundService;
use OCP\AppFramework\Http\JSONResponse;
use OCP\Files\File;
use OCP\IConfig;
use OCP\IRequest;
use PHPUnit\Framework\TestCase;

class SettingsControllerTest extends TestCase {
    public function testSaveUserPersistsSlideshowWidthBelowFiftyPercent(): void {
        $savedValues = [];
        $config = $this->createMock(IConfig::class);
        $config->method('getAppValue')
            ->willReturnCallback(static fn (string $app, string $key, string $default): string => $default);
        $config->method('setAppValue')
            ->willReturnCallback(static function (string $app, string $key, string $value) use (&$savedValues): void {
                $savedValues[$key] = $value;
            });

        $controller = new SettingsController(
            'digitalsignage',
            $this->createMock(IRequest::class),
            $config,
            $this->createMock(NotificationSoundService::class),
            'admin'
        );

        $response = $controller->saveUser(content_split_ratio: '35');

        $this->assertSame(200, $response->getStatus());
        $this->assertSame('35', $savedValues['content_split_ratio']);
    }

    public function testSaveUserPersistsClampedNotificationVolume(): void {
        $savedValues = [];
        $config = $this->createMock(IConfig::class);
        $config->method('getAppValue')
            ->willReturnCallback(static fn (string $app, string $key, string $default): string => $default);
        $config->method('setAppValue')
            ->willReturnCallback(static function (string $app, string $key, string $value) use (&$savedValues): void {
                $savedValues[$key] = $value;
            });

        $controller = new SettingsController(
            'digitalsignage',
            $this->createMock(IRequest::class),
            $config,
            $this->createMock(NotificationSoundService::class),
            'admin'
        );

        $response = $controller->saveUser(message_sound_volume: '150');

        $this->assertInstanceOf(JSONResponse::class, $response);
        $this->assertSame(200, $response->getStatus());
        $this->assertSame('100', $savedValues['message_sound_volume']);
    }

    public function testSaveUserRejectsNonIntegerNotificationVolume(): void {
        $config = $this->createMock(IConfig::class);
        $config->expects($this->never())->method('setAppValue');

        $controller = new SettingsController(
            'digitalsignage',
            $this->createMock(IRequest::class),
            $config,
            $this->createMock(NotificationSoundService::class),
            'admin'
        );

        $response = $controller->saveUser(message_sound_volume: '12.5');

        $this->assertSame(400, $response->getStatus());
    }

    /**
     * @dataProvider customSoundWithoutFileStates
     */
    public function testSaveUserRejectsCustomSoundWithoutAFile(string $fileId, string $ownerId, string $clearFile): void {
        $config = $this->createMock(IConfig::class);
        $config->method('getAppValue')
            ->willReturnCallback(static function (string $app, string $key, string $default) use ($fileId, $ownerId): string {
                return ['message_sound_file_id' => $fileId, 'message_sound_owner_id' => $ownerId][$key] ?? $default;
            });
        $config->expects($this->never())->method('setAppValue');
        $config->expects($this->never())->method('deleteAppValue');
        $soundService = $this->createMock(NotificationSoundService::class);
        $soundService->expects($this->never())->method('findByPath');
        $controller = new SettingsController(
            'digitalsignage',
            $this->createMock(IRequest::class),
            $config,
            $soundService,
            'admin'
        );

        $response = $controller->saveUser(message_sound: 'custom', message_sound_file_path: '', message_sound_clear_file: $clearFile);

        $this->assertSame(400, $response->getStatus());
        $this->assertSame('Select an MP3 or WAV file for the custom sound.', $response->getData()['error']);
    }

    public function customSoundWithoutFileStates(): array {
        return [
            'no saved file' => ['', '', '0'],
            'saved file explicitly deselected' => ['42', 'admin', '1'],
        ];
    }

    public function testSaveUserAcceptsNewCustomSoundFile(): void {
        $config = $this->createMock(IConfig::class);
        $config->method('getAppValue')
            ->willReturnCallback(static fn (string $app, string $key, string $default): string => $default);
        $savedValues = [];
        $config->method('setAppValue')
            ->willReturnCallback(static function (string $app, string $key, string $value) use (&$savedValues): void {
                $savedValues[$key] = $value;
            });
        $file = $this->createMock(File::class);
        $file->method('getId')->willReturn(42);
        $soundService = $this->createMock(NotificationSoundService::class);
        $soundService->expects($this->once())->method('findByPath')->with('admin', '/tone.mp3')->willReturn($file);
        $controller = new SettingsController(
            'digitalsignage',
            $this->createMock(IRequest::class),
            $config,
            $soundService,
            'admin'
        );

        $response = $controller->saveUser(message_sound: 'custom', message_sound_file_path: '/tone.mp3');

        $this->assertSame(200, $response->getStatus());
        $this->assertSame('42', $savedValues['message_sound_file_id']);
        $this->assertSame('admin', $savedValues['message_sound_owner_id']);
    }

    public function testSaveUserAllowsDisabledSoundAfterDeselectingFile(): void {
        $config = $this->createMock(IConfig::class);
        $config->method('getAppValue')
            ->willReturnCallback(static function (string $app, string $key, string $default): string {
                return ['message_sound_file_id' => '42', 'message_sound_owner_id' => 'admin'][$key] ?? $default;
            });
        $savedValues = [];
        $deletedKeys = [];
        $config->method('setAppValue')
            ->willReturnCallback(static function (string $app, string $key, string $value) use (&$savedValues): void {
                $savedValues[$key] = $value;
            });
        $config->method('deleteAppValue')
            ->willReturnCallback(static function (string $app, string $key) use (&$deletedKeys): void {
                $deletedKeys[] = $key;
            });
        $controller = new SettingsController(
            'digitalsignage',
            $this->createMock(IRequest::class),
            $config,
            $this->createMock(NotificationSoundService::class),
            'admin'
        );

        $response = $controller->saveUser(message_sound: 'none', message_sound_clear_file: '1');

        $this->assertSame(200, $response->getStatus());
        $this->assertSame('none', $savedValues['message_sound']);
        $this->assertContains('message_sound_file_id', $deletedKeys);
        $this->assertContains('message_sound_owner_id', $deletedKeys);
    }

    public function testSaveUserKeepsExistingCustomSoundFile(): void {
        $savedValues = [];
        $config = $this->createMock(IConfig::class);
        $config->method('getAppValue')
            ->willReturnCallback(static function (string $app, string $key, string $default): string {
                return ['message_sound_file_id' => '42', 'message_sound_owner_id' => 'admin'][$key] ?? $default;
            });
        $config->method('setAppValue')
            ->willReturnCallback(static function (string $app, string $key, string $value) use (&$savedValues): void {
                $savedValues[$key] = $value;
            });
        $controller = new SettingsController(
            'digitalsignage',
            $this->createMock(IRequest::class),
            $config,
            $this->createMock(NotificationSoundService::class),
            'admin'
        );

        $response = $controller->saveUser(message_sound: 'custom');

        $this->assertSame(200, $response->getStatus());
        $this->assertSame('42', $savedValues['message_sound_file_id']);
        $this->assertSame('admin', $savedValues['message_sound_owner_id']);
    }
}
