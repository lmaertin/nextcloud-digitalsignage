<?php

declare(strict_types=1);

namespace OCA\DigitalSignage\Tests\Unit\Controller;

use OCA\DigitalSignage\Controller\PageController;
use OCA\DigitalSignage\Service\NotificationSoundService;
use OCP\IConfig;
use OCP\IL10N;
use OCP\IRequest;
use OCP\IURLGenerator;
use OCP\L10N\IFactory;
use PHPUnit\Framework\TestCase;

class PageControllerTest extends TestCase {
    /**
     * @dataProvider pickerVersions
     */
    public function testSelectsPickerForNextcloudVersion(string $serverVersion, ?int $pickerVersion): void {
        $config = $this->createMock(IConfig::class);
        $config->method('getSystemValue')->with('version', '')->willReturn($serverVersion);
        $config->method('getAppValue')
            ->willReturnCallback(static fn (string $app, string $key, string $default): string => $default);
        $factory = $this->createMock(IFactory::class);
        $factory->method('get')->willReturn($this->createMock(IL10N::class));
        $controller = new PageController(
            'digitalsignage',
            $this->createMock(IRequest::class),
            $config,
            $factory,
            $this->createMock(IURLGenerator::class),
            $this->createMock(NotificationSoundService::class),
            null
        );

        $this->assertSame($pickerVersion, $controller->index()->getParams()['picker_version']);
    }

    public function pickerVersions(): array {
        return [
            ['24.0.0', null],
            ['25.0.0', 4],
            ['27.1.0', 4],
            ['28.0.0', 5],
            ['29.0.0', 5],
            ['30.0.0', 5],
            ['31.0.0', 7],
            ['34.0.6', 7],
            ['35.0.0', 8],
            ['36.0.0', null],
            ['', null],
        ];
    }

    /**
     * @dataProvider customSoundFileStates
     */
    public function testCustomSoundFileStatus(string $fileId, string $ownerId, bool $missing): void {
        $config = $this->createMock(IConfig::class);
        $config->method('getAppValue')
            ->willReturnCallback(static function (string $app, string $key, string $default) use ($fileId, $ownerId): string {
                return [
                    'message_sound' => 'custom',
                    'message_sound_file_id' => $fileId,
                    'message_sound_owner_id' => $ownerId,
                ][$key] ?? $default;
            });
        $factory = $this->createMock(IFactory::class);
        $factory->method('get')->willReturn($this->createMock(IL10N::class));
        $controller = new PageController(
            'digitalsignage',
            $this->createMock(IRequest::class),
            $config,
            $factory,
            $this->createMock(IURLGenerator::class),
            $this->createMock(NotificationSoundService::class),
            null
        );

        $params = $controller->index()->getParams();

        $this->assertSame('custom', $params['message_sound']);
        $this->assertSame('', $params['message_sound_file_name']);
        $this->assertSame($missing, $params['message_sound_file_missing']);
    }

    public function customSoundFileStates(): array {
        return [
            'no file selected' => ['', '', false],
            'selected file unavailable' => ['42', 'admin', true],
        ];
    }
}
