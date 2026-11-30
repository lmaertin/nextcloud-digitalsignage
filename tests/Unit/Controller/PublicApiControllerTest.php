<?php

declare(strict_types=1);

namespace OCA\DigitalSignage\Tests\Unit\Controller;

use OCA\DigitalSignage\Controller\PublicApiController;
use OCA\DigitalSignage\Db\Token;
use OCA\DigitalSignage\Db\TokenMapper;
use OCA\DigitalSignage\Service\DisplayConfigService;
use OCA\DigitalSignage\Service\InstantMessageService;
use OCP\App\IAppManager;
use OCP\AppFramework\Http\JSONResponse;
use OCP\AppFramework\Http\Response;
use OCP\AppFramework\Http\StreamResponse;
use OCP\Calendar\IManager as ICalendarManager;
use OCP\Config\IUserConfig;
use OCP\Files\File;
use OCP\Files\Folder;
use OCP\Files\IRootFolder;
use OCP\Http\Client\IClientService;
use OCP\IConfig;
use OCP\IRequest;
use OCP\IURLGenerator;
use OCP\IUserManager;
use OCP\L10N\IFactory;
use PHPUnit\Framework\TestCase;

class PublicApiControllerTest extends TestCase {
    public function testGetMessagesRejectsInvalidToken(): void {
        $request = $this->createMock(IRequest::class);
        $tokenMapper = $this->createMock(TokenMapper::class);
        $tokenMapper->method('findByToken')->with('invalid-token')->willReturn(null);

        $controller = $this->createController($request, $tokenMapper, $this->createMock(InstantMessageService::class));
        $response = $controller->getMessages('invalid-token');

        $this->assertInstanceOf(JSONResponse::class, $response);
        $this->assertSame(403, $response->getStatus());
    }

    public function testGetMessagesUsesDisplayScopeAndCursor(): void {
        $request = $this->createMock(IRequest::class);
        $request->method('getParam')->with('since')->willReturn('cursor-1');

        $display = new Token();
        $display->setId(9);

        $tokenMapper = $this->createMock(TokenMapper::class);
        $tokenMapper->method('findByToken')->with('public-token')->willReturn($display);

        $instantMessageService = $this->createMock(InstantMessageService::class);
        $instantMessageService->expects($this->once())
            ->method('pollMessages')
            ->with(9, 'cursor-1')
            ->willReturn([
                'messages' => [[
                    'id' => 'next-message',
                    'message' => 'Reminder',
                    'duration' => 15,
                    'expiresAt' => time() + 15,
                ]],
                'nextSince' => 'next-message',
            ]);

        $controller = $this->createController($request, $tokenMapper, $instantMessageService);
        $response = $controller->getMessages('public-token');

        $this->assertInstanceOf(JSONResponse::class, $response);
        $this->assertSame(200, $response->getStatus());
        $this->assertCount(1, $response->getData()['messages']);
        $this->assertSame('next-message', $response->getData()['nextSince']);
    }

    public function testGetImageStreamsMediaFromConfiguredFolder(): void {
        $file = $this->createMock(File::class);
        $response = $this->requestImage($file, true, false);

        $this->assertInstanceOf(StreamResponse::class, $response);
        $this->assertSame(200, $response->getStatus());
    }

    public function testGetImageRejectsFilesOutsideConfiguredFolder(): void {
        $file = $this->createMock(File::class);
        $response = $this->requestImage($file, false, false);

        $this->assertInstanceOf(JSONResponse::class, $response);
        $this->assertSame(404, $response->getStatus());
    }

    public function testGetImageOnlyAllowsNestedMediaWhenRecursiveMediaIsEnabled(): void {
        $file = $this->createMock(File::class);

        $nonRecursiveResponse = $this->requestImage($file, true, false, 11);
        $this->assertInstanceOf(JSONResponse::class, $nonRecursiveResponse);
        $this->assertSame(404, $nonRecursiveResponse->getStatus());

        $recursiveResponse = $this->requestImage($file, true, true, 11);
        $this->assertInstanceOf(StreamResponse::class, $recursiveResponse);
    }

    public function testGetImageRejectsUnsupportedFileTypes(): void {
        $file = $this->createMock(File::class);
        $response = $this->requestImage($file, true, false, 10, 'pdf');

        $this->assertInstanceOf(JSONResponse::class, $response);
        $this->assertSame(404, $response->getStatus());
    }

    private function requestImage(
        File $file,
        bool $isSubNode,
        bool $recursive,
        int $parentFolderId = 10,
        string $extension = 'jpg'
    ): Response {
        $request = $this->createMock(IRequest::class);
        $request->method('getParam')->with('id')->willReturn('55');

        $display = new Token();
        $display->setUserId('test-user');

        $tokenMapper = $this->createMock(TokenMapper::class);
        $tokenMapper->method('findByToken')->with('public-token')->willReturn($display);

        $displayConfigService = $this->createMock(DisplayConfigService::class);
        $displayConfigService->method('getEffectiveConfig')->with($display)->willReturn([
            'imageFolder' => '/Media',
            'recursiveMedia' => $recursive,
        ]);

        $rootFolder = $this->createMock(IRootFolder::class);
        $userFolder = $this->createMock(Folder::class);
        $mediaFolder = $this->createMock(Folder::class);
        $parentFolder = $this->createMock(Folder::class);

        $rootFolder->method('getUserFolder')->with('test-user')->willReturn($userFolder);
        $userFolder->method('get')->with('/Media')->willReturn($mediaFolder);
        $userFolder->method('getById')->with(55)->willReturn([$file]);
        $mediaFolder->method('isSubNode')->with($file)->willReturn($isSubNode);
        $mediaFolder->method('getId')->willReturn(10);
        $parentFolder->method('getId')->willReturn($parentFolderId);

        $file->method('getParent')->willReturn($parentFolder);
        $file->method('getExtension')->willReturn($extension);
        $file->method('getMimeType')->willReturn('image/jpeg');
        $file->method('getSize')->willReturn(12);
        $file->method('getName')->willReturn('image.jpg');
        $stream = fopen('php://memory', 'r');
        $file->method('fopen')->willReturn($stream);

        $controller = $this->createController(
            $request,
            $tokenMapper,
            $this->createMock(InstantMessageService::class),
            $rootFolder,
            $displayConfigService
        );

        $response = $controller->getImage('public-token');
        fclose($stream);

        return $response;
    }

    private function createController(
        IRequest $request,
        TokenMapper $tokenMapper,
        InstantMessageService $instantMessageService,
        ?IRootFolder $rootFolder = null,
        ?DisplayConfigService $displayConfigService = null
    ): PublicApiController {
        return new PublicApiController(
            'digitalsignage',
            $request,
            $this->createMock(IConfig::class),
            $rootFolder ?? $this->createMock(IRootFolder::class),
            $this->createMock(ICalendarManager::class),
            $tokenMapper,
            $displayConfigService ?? $this->createMock(DisplayConfigService::class),
            $this->createMock(IFactory::class),
            $this->createMock(IAppManager::class),
            $this->createMock(IClientService::class),
            $this->createMock(IUserConfig::class),
            $this->createMock(IUserManager::class),
            $this->createMock(IURLGenerator::class),
            $instantMessageService
        );
    }
}
