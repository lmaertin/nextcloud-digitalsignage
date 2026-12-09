<?php

declare(strict_types=1);

namespace OCA\DigitalSignage\Tests\Unit\Controller;

use OCA\DigitalSignage\Controller\PresetController;
use OCA\DigitalSignage\Db\Preset;
use OCA\DigitalSignage\Db\PresetMapper;
use OCA\DigitalSignage\Db\TokenMapper;
use OCA\DigitalSignage\Service\CalendarImageService;
use OCA\DigitalSignage\Service\PresetService;
use OCP\Files\File;
use OCP\IRequest;
use PHPUnit\Framework\TestCase;

class PresetControllerTest extends TestCase {
    public function testCreateStoresTheSelectedCalendarImageFileId(): void {
        $request = $this->createMock(IRequest::class);
        $presetMapper = $this->createMock(PresetMapper::class);
        $presetMapper->method('findByNameForUser')->with('Logo', 'admin')->willReturn(null);
        $presetMapper->expects($this->once())
            ->method('insert')
            ->with($this->callback(static function (Preset $preset): bool {
                return $preset->getCalendarImageFileId() === 42;
            }))
            ->willReturnCallback(static fn (Preset $preset): Preset => $preset);

        $imageFile = $this->createMock(File::class);
        $imageFile->method('getId')->willReturn(42);
        $calendarImageService = $this->createMock(CalendarImageService::class);
        $calendarImageService->expects($this->once())
            ->method('findByPath')
            ->with('admin', '/Logos/logo.png')
            ->willReturn($imageFile);

        $presetService = $this->createMock(PresetService::class);
        $presetService->method('normalizeHeaderTitleSource')->willReturn('global');
        $presetService->method('normalizeCalendarNames')->willReturn('[]');
        $presetService->method('normalizeCalendarExclude')->willReturn('[]');
        $presetService->method('serializePreset')->willReturnCallback(
            static fn (Preset $preset): array => ['calendarImageFileId' => $preset->getCalendarImageFileId()]
        );

        $controller = new PresetController(
            'digitalsignage',
            $request,
            $presetMapper,
            $this->createMock(TokenMapper::class),
            $calendarImageService,
            $presetService,
            'admin'
        );
        $response = $controller->create(
            'Logo',
            '/Media',
            'cover',
            'shuffle',
            '0',
            '1',
            'global',
            '0',
            '0',
            '1',
            '0',
            '[]',
            '[]',
            10,
            '0',
            '/Logos/logo.png'
        );

        $this->assertSame(200, $response->getStatus());
        $this->assertSame(42, $response->getData()['calendarImageFileId']);
    }

    public function testCreateRejectsAnUnsupportedCalendarImage(): void {
        $request = $this->createMock(IRequest::class);
        $presetMapper = $this->createMock(PresetMapper::class);
        $presetMapper->method('findByNameForUser')->with('Logo', 'admin')->willReturn(null);
        $presetMapper->expects($this->never())->method('insert');
        $calendarImageService = $this->createMock(CalendarImageService::class);
        $calendarImageService->method('findByPath')->willReturn(null);
        $presetService = $this->createMock(PresetService::class);

        $controller = new PresetController(
            'digitalsignage',
            $request,
            $presetMapper,
            $this->createMock(TokenMapper::class),
            $calendarImageService,
            $presetService,
            'admin'
        );
        $response = $controller->create(
            'Logo',
            '/Media',
            'cover',
            'shuffle',
            '0',
            '1',
            'global',
            '1',
            '1',
            '1',
            '0',
            '[]',
            '[]',
            10,
            '0',
            '/Logos/logo.svg'
        );

        $this->assertSame(400, $response->getStatus());
    }

    public function testUpdateCanRemoveTheConfiguredCalendarImage(): void {
        $request = $this->createMock(IRequest::class);
        $preset = new Preset();
        $preset->setId(7);
        $preset->setName('Logo');
        $preset->setCalendarImageFileId(42);

        $presetMapper = $this->createMock(PresetMapper::class);
        $presetMapper->method('findForUser')->with(7, 'admin')->willReturn($preset);
        $presetMapper->method('findByNameForUser')->with('Logo', 'admin')->willReturn($preset);
        $presetMapper->expects($this->once())
            ->method('update')
            ->with($this->callback(static function (Preset $updatedPreset): bool {
                return $updatedPreset->getCalendarImageFileId() === null;
            }))
            ->willReturnCallback(static fn (Preset $updatedPreset): Preset => $updatedPreset);

        $calendarImageService = $this->createMock(CalendarImageService::class);
        $calendarImageService->expects($this->never())->method('findByPath');
        $presetService = $this->createMock(PresetService::class);
        $presetService->method('normalizeHeaderTitleSource')->willReturn('global');
        $presetService->method('normalizeCalendarNames')->willReturn('[]');
        $presetService->method('normalizeCalendarExclude')->willReturn('[]');
        $presetService->method('serializePreset')->willReturnCallback(
            static fn (Preset $updatedPreset): array => ['calendarImageFileId' => $updatedPreset->getCalendarImageFileId()]
        );

        $controller = new PresetController(
            'digitalsignage',
            $request,
            $presetMapper,
            $this->createMock(TokenMapper::class),
            $calendarImageService,
            $presetService,
            'admin'
        );
        $response = $controller->update(
            7,
            'Logo',
            '/Media',
            'cover',
            'shuffle',
            '0',
            '1',
            'global',
            '1',
            '1',
            '1',
            '0',
            '[]',
            '[]',
            10,
            '0',
            '',
            '1'
        );

        $this->assertSame(200, $response->getStatus());
        $this->assertNull($response->getData()['calendarImageFileId']);
    }

    public function testUpdateStoringQrContentReplacesTheCalendarImage(): void {
        $preset = new Preset();
        $preset->setId(7);
        $preset->setName('Logo');
        $preset->setCalendarImageFileId(42);

        $presetMapper = $this->createMock(PresetMapper::class);
        $presetMapper->method('findForUser')->willReturn($preset);
        $presetMapper->method('findByNameForUser')->willReturn($preset);
        $presetMapper->expects($this->once())
            ->method('update')
            ->willReturnCallback(static fn (Preset $updatedPreset): Preset => $updatedPreset);
        $presetService = $this->createMock(PresetService::class);
        $presetService->method('normalizeHeaderTitleSource')->willReturn('global');
        $presetService->method('normalizeCalendarNames')->willReturn('[]');
        $presetService->method('normalizeCalendarExclude')->willReturn('[]');
        $presetService->method('serializePreset')->willReturnCallback(
            static fn (Preset $updatedPreset): array => [
                'calendarImageFileId' => $updatedPreset->getCalendarImageFileId(),
                'calendarQrContent' => $updatedPreset->getCalendarQrContent(),
            ]
        );

        $controller = $this->createController($presetMapper, $presetService);
        $response = $controller->update(
            7, 'Logo', '/Media', 'cover', 'shuffle', '0', '1', 'global', '1', '1', '1', '0',
            '[]', '[]', 10, '0', '', '0', 25, ' https://example.com '
        );

        $this->assertSame(200, $response->getStatus());
        $this->assertNull($response->getData()['calendarImageFileId']);
        $this->assertSame('https://example.com', $response->getData()['calendarQrContent']);
    }

    public function testCreateRejectsTooLongQrContent(): void {
        $presetMapper = $this->createMock(PresetMapper::class);
        $presetMapper->method('findByNameForUser')->willReturn(null);
        $presetMapper->expects($this->never())->method('insert');

        $controller = $this->createController($presetMapper, $this->createMock(PresetService::class));
        $response = $controller->create(
            'Logo', '/Media', 'cover', 'shuffle', '0', '1', 'global', '1', '1', '1', '0',
            '[]', '[]', 10, '0', '', '0', 25, str_repeat('a', 301)
        );

        $this->assertSame(400, $response->getStatus());
    }

    public function testCreateRejectsTooLongImageText(): void {
        $presetMapper = $this->createMock(PresetMapper::class);
        $presetMapper->method('findByNameForUser')->willReturn(null);
        $presetMapper->expects($this->never())->method('insert');

        $controller = $this->createController($presetMapper, $this->createMock(PresetService::class));
        $response = $controller->create(
            'Logo', '/Media', 'cover', 'shuffle', '0', '1', 'global', '1', '1', '1', '0',
            '[]', '[]', 10, '0', '', '0', 25, '', str_repeat('a', 301)
        );

        $this->assertSame(400, $response->getStatus());
    }

    private function createController(PresetMapper $presetMapper, PresetService $presetService): PresetController {
        return new PresetController(
            'digitalsignage',
            $this->createMock(IRequest::class),
            $presetMapper,
            $this->createMock(TokenMapper::class),
            $this->createMock(CalendarImageService::class),
            $presetService,
            'admin'
        );
    }
}
