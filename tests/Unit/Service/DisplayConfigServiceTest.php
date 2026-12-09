<?php

declare(strict_types=1);

namespace OCA\DigitalSignage\Tests\Unit\Service;

use OCA\DigitalSignage\Db\PresetMapper;
use OCA\DigitalSignage\Db\Preset;
use OCA\DigitalSignage\Db\Token;
use OCA\DigitalSignage\Service\DisplayConfigService;
use OCP\IConfig;
use PHPUnit\Framework\TestCase;

class DisplayConfigServiceTest extends TestCase {
    public function testEffectiveConfigIncludesPresetCalendarImageFileId(): void {
        $config = $this->createMock(IConfig::class);
        $config->method('getAppValue')
            ->willReturnCallback(static fn (string $app, string $key, string $default): string => $default);
        $config->method('getUserValue')->willReturn('en');
        $display = new Token();
        $display->setUserId('admin');
        $display->setActivePresetId(5);

        $preset = new Preset();
        $preset->setImageFolder('/Media');
        $preset->setImageFitMode('cover');
        $preset->setImageOrderMode('shuffle');
        $preset->setRecursiveMedia('0');
        $preset->setSlideInterval(10);
        $preset->setFullscreenSlideshow('0');
        $preset->setShowDisplayName('1');
        $preset->setHeaderTitleSource('global');
        $preset->setName('Default');
        $preset->setShowSlideshow('1');
        $preset->setShowWeather('1');
        $preset->setShowCalendar('1');
        $preset->setShowEventDescription('0');
        $preset->setCalendarNames('[]');
        $preset->setCalendarExclude('[]');
        $preset->setCalendarImageFileId(42);

        $presetMapper = $this->createMock(PresetMapper::class);
        $presetMapper->expects($this->once())->method('findForUser')->with(5, 'admin')->willReturn($preset);
        $service = new DisplayConfigService($config, $presetMapper);

        $this->assertSame(42, $service->getEffectiveConfig($display)['calendarImageFileId']);
    }

    public function testEffectiveConfigKeepsSlideshowWidthBelowFiftyPercent(): void {
        $config = $this->createMock(IConfig::class);
        $config->method('getAppValue')
            ->willReturnCallback(static function (string $app, string $key, string $default): string {
                return $key === 'content_split_ratio' ? '35' : $default;
            });
        $config->method('getUserValue')->willReturn('en');
        $display = new Token();
        $display->setUserId('admin');
        $service = new DisplayConfigService($config, $this->createMock(PresetMapper::class));

        $this->assertSame(35, $service->getEffectiveConfig($display)['contentSplitRatio']);
    }

    public function testCustomSoundWithoutAFileIsSilent(): void {
        $config = $this->createMock(IConfig::class);
        $config->method('getAppValue')
            ->willReturnCallback(static function (string $app, string $key, string $default): string {
                return $key === 'message_sound' ? 'custom' : $default;
            });
        $config->method('getUserValue')->willReturn('en');
        $display = new Token();
        $display->setUserId('admin');
        $service = new DisplayConfigService($config, $this->createMock(PresetMapper::class));

        $this->assertSame('none', $service->getEffectiveConfig($display)['messageSound']);
    }

    public function testCustomSoundWithAFileRemainsEnabled(): void {
        $config = $this->createMock(IConfig::class);
        $config->method('getAppValue')
            ->willReturnCallback(static function (string $app, string $key, string $default): string {
                return [
                    'message_sound' => 'custom',
                    'message_sound_file_id' => '42',
                    'message_sound_owner_id' => 'admin',
                ][$key] ?? $default;
            });
        $config->method('getUserValue')->willReturn('en');
        $display = new Token();
        $display->setUserId('admin');
        $service = new DisplayConfigService($config, $this->createMock(PresetMapper::class));

        $this->assertSame('custom', $service->getEffectiveConfig($display)['messageSound']);
    }
}
