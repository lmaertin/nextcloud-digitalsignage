<?php

declare(strict_types=1);

namespace OCA\DigitalSignage\Service;

use OCP\Constants;
use OCP\Files\File;
use OCP\Files\IRootFolder;
use OCP\Files\NotFoundException;
use OCP\Files\NotPermittedException;

class CalendarImageService {
    private IRootFolder $rootFolder;

    private const SUPPORTED_MIME_TYPES = [
        'image/gif',
        'image/jpeg',
        'image/png',
        'image/webp',
    ];

    public function __construct(IRootFolder $rootFolder) {
        $this->rootFolder = $rootFolder;
    }

    public function findByPath(string $userId, string $path): ?File {
        if ($userId === '' || trim($path) === '') {
            return null;
        }

        try {
            $node = $this->rootFolder->getUserFolder($userId)->get($path);
        } catch (NotFoundException | NotPermittedException $e) {
            return null;
        }

        return $this->supportedFile($node);
    }

    public function findById(string $userId, int $fileId): ?File {
        if ($userId === '' || $fileId < 1) {
            return null;
        }

        try {
            $nodes = $this->rootFolder->getUserFolder($userId)->getById($fileId);
        } catch (NotFoundException | NotPermittedException $e) {
            return null;
        }

        foreach ($nodes as $node) {
            $file = $this->supportedFile($node);
            if ($file !== null) {
                return $file;
            }
        }

        return null;
    }

    private function supportedFile($node): ?File {
        if (!($node instanceof File)
            || ($node->getPermissions() & Constants::PERMISSION_READ) === 0
            || !in_array($node->getMimeType(), self::SUPPORTED_MIME_TYPES, true)
        ) {
            return null;
        }

        return $node;
    }
}
