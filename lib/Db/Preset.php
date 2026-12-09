<?php

declare(strict_types=1);

namespace OCA\DigitalSignage\Db;

use OCP\AppFramework\Db\Entity;
use OCP\DB\Types;

/**
 * @method string getUserId()
 * @method void setUserId(string $userId)
 * @method string getName()
 * @method void setName(string $name)
 * @method string getImageFolder()
 * @method void setImageFolder(string $imageFolder)
 * @method string getImageFitMode()
 * @method void setImageFitMode(string $imageFitMode)
 * @method string getImageOrderMode()
 * @method void setImageOrderMode(string $imageOrderMode)
 * @method string getRecursiveMedia()
 * @method void setRecursiveMedia(string $recursiveMedia)
 * @method string getFullscreenSlideshow()
 * @method void setFullscreenSlideshow(string $fullscreenSlideshow)
 * @method string getShowDisplayName()
 * @method void setShowDisplayName(string $showDisplayName)
 * @method string getHeaderTitleSource()
 * @method void setHeaderTitleSource(string $headerTitleSource)
 * @method string getShowSlideshow()
 * @method void setShowSlideshow(string $showSlideshow)
 * @method string getShowWeather()
 * @method void setShowWeather(string $showWeather)
 * @method string getShowCalendar()
 * @method void setShowCalendar(string $showCalendar)
 * @method string getShowEventDescription()
 * @method void setShowEventDescription(string $showEventDescription)
 * @method string getCalendarNames()
 * @method void setCalendarNames(string $calendarNames)
 * @method string getCalendarExclude()
 * @method void setCalendarExclude(string $calendarExclude)
 * @method int|null getCalendarImageFileId()
 * @method void setCalendarImageFileId(?int $calendarImageFileId)
 * @method int getCalendarImagePercent()
 * @method void setCalendarImagePercent(int $calendarImagePercent)
 * @method string|null getCalendarQrContent()
 * @method void setCalendarQrContent(?string $calendarQrContent)
 * @method string|null getCalendarImageText()
 * @method void setCalendarImageText(?string $calendarImageText)
 * @method int getSlideInterval()
 * @method void setSlideInterval(int $slideInterval)
 * @method int getCreatedAt()
 * @method void setCreatedAt(int $createdAt)
 * @method int getUpdatedAt()
 * @method void setUpdatedAt(int $updatedAt)
 */
class Preset extends Entity {
    protected $userId;
    protected $name;
    protected $imageFolder;
    protected $imageFitMode;
    protected $imageOrderMode;
    protected $recursiveMedia;
    protected $fullscreenSlideshow;
    protected $showDisplayName;
    protected $headerTitleSource;
    protected $showSlideshow;
    protected $showWeather;
    protected $showCalendar;
    protected $showEventDescription;
    protected $calendarNames;
    protected $calendarExclude;
    protected $calendarImageFileId;
    protected $calendarImagePercent;
    protected $calendarQrContent;
    protected $calendarImageText;
    protected $timeZone;
    protected $slideInterval;
    protected $createdAt;
    protected $updatedAt;

    public function __construct() {
        $this->addType('userId', 'string');
        $this->addType('name', 'string');
        $this->addType('imageFolder', 'string');
        $this->addType('imageFitMode', 'string');
        $this->addType('imageOrderMode', 'string');
        $this->addType('recursiveMedia', 'string');
        $this->addType('fullscreenSlideshow', 'string');
        $this->addType('showDisplayName', 'string');
        $this->addType('headerTitleSource', 'string');
        $this->addType('showSlideshow', 'string');
        $this->addType('showWeather', 'string');
        $this->addType('showCalendar', 'string');
        $this->addType('showEventDescription', 'string');
        $this->addType('calendarNames', 'string');
        $this->addType('calendarExclude', 'string');
        $this->addType('calendarImageFileId', Types::BIGINT);
        $this->addType('calendarImagePercent', 'integer');
        $this->addType('calendarQrContent', 'string');
        $this->addType('calendarImageText', 'string');
        $this->addType('timeZone', 'string');
        $this->addType('slideInterval', 'integer');
        $this->addType('createdAt', 'integer');
        $this->addType('updatedAt', 'integer');
    }
}
