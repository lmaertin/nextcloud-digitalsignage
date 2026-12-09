<?php

declare(strict_types=1);

namespace OCA\DigitalSignage\Tests\Unit\Service;

use OCA\DigitalSignage\Service\CalendarImageService;
use OCP\Constants;
use OCP\Files\File;
use OCP\Files\Folder;
use OCP\Files\IRootFolder;
use PHPUnit\Framework\TestCase;

class CalendarImageServiceTest extends TestCase {
    public function testFindByPathReturnsAccessibleRasterImage(): void {
        $file = $this->createMock(File::class);
        $file->method('getPermissions')->willReturn(Constants::PERMISSION_READ);
        $file->method('getMimeType')->willReturn('image/png');

        $userFolder = $this->createMock(Folder::class);
        $userFolder->expects($this->once())->method('get')->with('/Logos/logo.png')->willReturn($file);
        $rootFolder = $this->createMock(IRootFolder::class);
        $rootFolder->expects($this->once())->method('getUserFolder')->with('owner')->willReturn($userFolder);

        $service = new CalendarImageService($rootFolder);

        $this->assertSame($file, $service->findByPath('owner', '/Logos/logo.png'));
    }

    public function testFindByIdRejectsSvgImages(): void {
        $file = $this->createMock(File::class);
        $file->method('getPermissions')->willReturn(Constants::PERMISSION_READ);
        $file->method('getMimeType')->willReturn('image/svg+xml');

        $userFolder = $this->createMock(Folder::class);
        $userFolder->expects($this->once())->method('getById')->with(42)->willReturn([$file]);
        $rootFolder = $this->createMock(IRootFolder::class);
        $rootFolder->expects($this->once())->method('getUserFolder')->with('owner')->willReturn($userFolder);

        $service = new CalendarImageService($rootFolder);

        $this->assertNull($service->findById('owner', 42));
    }

    public function testFindByIdRejectsFilesWithoutReadPermission(): void {
        $file = $this->createMock(File::class);
        $file->method('getPermissions')->willReturn(0);
        $file->method('getMimeType')->willReturn('image/jpeg');

        $userFolder = $this->createMock(Folder::class);
        $userFolder->expects($this->once())->method('getById')->with(42)->willReturn([$file]);
        $rootFolder = $this->createMock(IRootFolder::class);
        $rootFolder->method('getUserFolder')->with('owner')->willReturn($userFolder);

        $service = new CalendarImageService($rootFolder);

        $this->assertNull($service->findById('owner', 42));
    }
}
