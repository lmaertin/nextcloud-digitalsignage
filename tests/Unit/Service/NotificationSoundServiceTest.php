<?php

declare(strict_types=1);

namespace OCA\DigitalSignage\Tests\Unit\Service;

use OCA\DigitalSignage\Service\NotificationSoundService;
use OCP\Constants;
use OCP\Files\File;
use OCP\Files\Folder;
use OCP\Files\IRootFolder;
use PHPUnit\Framework\TestCase;

class NotificationSoundServiceTest extends TestCase {
    public function testFindByIdReturnsAccessibleSupportedAudioFile(): void {
        $file = $this->createMock(File::class);
        $file->method('getPermissions')->willReturn(Constants::PERMISSION_READ);
        $file->method('getMimeType')->willReturn('audio/mpeg');

        $userFolder = $this->createMock(Folder::class);
        $userFolder->expects($this->once())->method('getById')->with(42)->willReturn([$file]);

        $rootFolder = $this->createMock(IRootFolder::class);
        $rootFolder->expects($this->once())->method('getUserFolder')->with('owner')->willReturn($userFolder);

        $service = new NotificationSoundService($rootFolder);

        $this->assertSame($file, $service->findById('owner', 42));
    }

    public function testFindByIdReturnsNullWhenTheFileWasDeleted(): void {
        $userFolder = $this->createMock(Folder::class);
        $userFolder->expects($this->once())->method('getById')->with(42)->willReturn([]);

        $rootFolder = $this->createMock(IRootFolder::class);
        $rootFolder->method('getUserFolder')->with('owner')->willReturn($userFolder);

        $service = new NotificationSoundService($rootFolder);

        $this->assertNull($service->findById('owner', 42));
    }

    public function testFindByPathAcceptsWavAudio(): void {
        $file = $this->createMock(File::class);
        $file->method('getPermissions')->willReturn(Constants::PERMISSION_READ);
        $file->method('getMimeType')->willReturn('audio/x-wav');

        $userFolder = $this->createMock(Folder::class);
        $userFolder->expects($this->once())->method('get')->with('/Sounds/alert.wav')->willReturn($file);

        $rootFolder = $this->createMock(IRootFolder::class);
        $rootFolder->method('getUserFolder')->with('owner')->willReturn($userFolder);

        $service = new NotificationSoundService($rootFolder);

        $this->assertSame($file, $service->findByPath('owner', '/Sounds/alert.wav'));
    }

    public function testFindByPathRejectsUnsupportedAudioMimeType(): void {
        $file = $this->createMock(File::class);
        $file->method('getPermissions')->willReturn(Constants::PERMISSION_READ);
        $file->method('getMimeType')->willReturn('audio/ogg');

        $userFolder = $this->createMock(Folder::class);
        $userFolder->expects($this->once())->method('get')->with('/Sounds/alert.ogg')->willReturn($file);

        $rootFolder = $this->createMock(IRootFolder::class);
        $rootFolder->method('getUserFolder')->with('owner')->willReturn($userFolder);

        $service = new NotificationSoundService($rootFolder);

        $this->assertNull($service->findByPath('owner', '/Sounds/alert.ogg'));
    }
}
