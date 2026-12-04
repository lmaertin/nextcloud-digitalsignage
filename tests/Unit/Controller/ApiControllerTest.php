<?php

declare(strict_types=1);

namespace OCA\DigitalSignage\Tests\Unit\Controller;

use OCA\DigitalSignage\Controller\ApiController;
use OCA\DigitalSignage\Tests\Unit\Util\StringableParameter;
use OCP\AppFramework\Http\JSONResponse;
use OCP\Calendar\IManager as ICalendarManager;
use OCP\Calendar\ICalendar;
use OCP\Files\FileInfo;
use OCP\Files\Folder;
use OCP\Files\IRootFolder;
use OCP\IConfig;
use OCP\IRequest;
use OCP\IUserSession;
use PHPUnit\Framework\TestCase;

class ApiControllerTest extends TestCase {
    public function testGetConfigKeepsSlideshowWidthBelowFiftyPercent(): void {
        $config = $this->createMock(IConfig::class);
        $config->method('getAppValue')
            ->willReturnCallback(static function (string $app, string $key, string $default): string {
                return $key === 'content_split_ratio' ? '35' : $default;
            });
        $config->method('getUserValue')->willReturn('en');

        $controller = new ApiController(
            'digitalsignage',
            $this->createMock(IRequest::class),
            $config,
            $this->createMock(IRootFolder::class),
            $this->createMock(ICalendarManager::class),
            $this->createMock(IUserSession::class),
            'testUser'
        );

        $response = $controller->getConfig();

        $this->assertSame(35, $response->getData()['contentSplitRatio']);
    }

    public function testGetFoldersListIncludesFoldersDeeperThanThreeLevels(): void {
        $folders = [];
        for ($level = 0; $level < 4; $level++) {
            $folders[$level] = $this->createMock(Folder::class);
        }
        foreach ($folders as $level => $folder) {
            $folder->method('getDirectoryListing')
                ->willReturn(isset($folders[$level + 1]) ? [$folders[$level + 1]] : []);
            $folder->method('getType')->willReturn(FileInfo::TYPE_FOLDER);
            $folder->method('getName')->willReturn('level' . ($level + 1));
        }

        $root = $this->createMock(Folder::class);
        $root->method('getDirectoryListing')->willReturn([$folders[0]]);
        $rootFolder = $this->createMock(IRootFolder::class);
        $rootFolder->method('getUserFolder')->with('testUser')->willReturn($root);

        $controller = new ApiController(
            'digitalsignage',
            $this->createMock(IRequest::class),
            $this->createMock(IConfig::class),
            $rootFolder,
            $this->createMock(ICalendarManager::class),
            $this->createMock(IUserSession::class),
            'testUser'
        );

        $response = $controller->getFoldersList();

        $this->assertSame([
            '/level1',
            '/level1/level2',
            '/level1/level2/level3',
            '/level1/level2/level3/level4',
        ], $response->getData());
    }

    public function testGetCalendarUsesTimerangeForRecurringEvents(): void {
        $calendar = $this->createMock(ICalendar::class);
        $calendar->method('getDisplayName')->willReturn('Team Calendar');
        $calendar->method('getKey')->willReturn('team-calendar');
        $calendar->expects($this->once())
            ->method('search')
            ->with(
                '',
                [],
                $this->callback(static function (array $options): bool {
                    return isset($options['timerange']['start'], $options['timerange']['end'])
                        && $options['timerange']['start'] instanceof \DateTimeInterface
                        && $options['timerange']['end'] instanceof \DateTimeInterface
                        && $options['types'] === ['VEVENT'];
                }),
                null,
                null
            )
            ->willReturn([]);

        $calendarManager = $this->createMock(ICalendarManager::class);
        $calendarManager->method('getCalendarsForPrincipal')
            ->with('principals/users/testUser')
            ->willReturn([$calendar]);

        $request = $this->createMock(IRequest::class);
        $config = $this->createMock(IConfig::class);
        $config->method('getAppValue')
            ->willReturnMap([
                ['digitalsignage', 'calendar_name', '', 'Team Calendar'],
            ]);

        $rootFolder = $this->createMock(IRootFolder::class);
        $userSession = $this->createMock(IUserSession::class);

        $controller = new ApiController(
            'digitalsignage',
            $request,
            $config,
            $rootFolder,
            $calendarManager,
            $userSession,
            'testUser'
        );

        $response = $controller->getCalendar();

        $this->assertInstanceOf(JSONResponse::class, $response);
        $this->assertSame('Team Calendar', $response->getData()['calendarName']);
    }

    public function testGetCalendarReturnsAllExpandedOccurrencesOfARecurringEvent(): void {
        $calendar = $this->createMock(ICalendar::class);
        $calendar->method('getDisplayName')->willReturn('Team Calendar');
        $calendar->method('getKey')->willReturn('team-calendar');

        // Simulates three expanded occurrences of a weekly recurring event,
        // as returned by ICalendar::search() with a timerange option.
        $occurrences = [];
        foreach (['2026-09-06', '2026-09-13', '2026-09-20'] as $day) {
            $start = new \DateTimeImmutable($day . ' 09:00:00', new \DateTimeZone('Europe/Berlin'));
            $end = new \DateTimeImmutable($day . ' 10:00:00', new \DateTimeZone('Europe/Berlin'));
            $occurrences[] = [
                'objects' => [[
                    'SUMMARY' => ['Weekly Standup'],
                    'DTSTART' => [$start, ['VALUE' => 'DATE-TIME']],
                    'DTEND' => [$end, ['VALUE' => 'DATE-TIME']],
                ]],
            ];
        }

        $calendar->method('search')->willReturn($occurrences);

        $calendarManager = $this->createMock(ICalendarManager::class);
        $calendarManager->method('getCalendarsForPrincipal')
            ->with('principals/users/testUser')
            ->willReturn([$calendar]);

        $request = $this->createMock(IRequest::class);
        $config = $this->createMock(IConfig::class);
        $config->method('getAppValue')
            ->willReturnMap([
                ['digitalsignage', 'calendar_name', '', 'Team Calendar'],
            ]);

        $rootFolder = $this->createMock(IRootFolder::class);
        $userSession = $this->createMock(IUserSession::class);

        $controller = new ApiController(
            'digitalsignage',
            $request,
            $config,
            $rootFolder,
            $calendarManager,
            $userSession,
            'testUser'
        );

        $response = $controller->getCalendar();
        $events = $response->getData()['calendar'];

        $this->assertCount(3, $events);
        $this->assertSame('2026-09-06T09:00:00+02:00', $events[0]['objects'][0]['DTSTART'][0]['date']);
        $this->assertSame('2026-09-13T09:00:00+02:00', $events[1]['objects'][0]['DTSTART'][0]['date']);
        $this->assertSame('2026-09-20T09:00:00+02:00', $events[2]['objects'][0]['DTSTART'][0]['date']);
    }

    /**
     * Regression test for https://github.com/lmaertin/nextcloud-digitalsignage/issues/20:
     * recurring all-day events must keep their calendar date stable for every expanded
     * occurrence, even when the underlying DateTimeInterface instances are not in UTC.
     */
    public function testGetCalendarReturnsAllDayRecurringOccurrencesWithoutTimezoneShift(): void {
        $calendar = $this->createMock(ICalendar::class);
        $calendar->method('getDisplayName')->willReturn('Team Calendar');
        $calendar->method('getKey')->willReturn('team-calendar');

        // Simulates three expanded occurrences of a weekly recurring all-day event.
        // VALUE is a Sabre\VObject\Parameter-like object here, as returned by the real
        // ICalendar::search() implementation, not a plain string.
        $occurrences = [];
        foreach (['2026-09-07', '2026-09-14', '2026-09-21'] as $day) {
            $start = new \DateTimeImmutable($day, new \DateTimeZone('America/New_York'));
            $end = new \DateTimeImmutable($day, new \DateTimeZone('America/New_York'));
            $occurrences[] = [
                'objects' => [[
                    'SUMMARY' => ['Team Off-Site'],
                    'DTSTART' => [$start, ['VALUE' => new StringableParameter('DATE')]],
                    'DTEND' => [$end, ['VALUE' => new StringableParameter('DATE')]],
                ]],
            ];
        }

        $calendar->method('search')->willReturn($occurrences);

        $calendarManager = $this->createMock(ICalendarManager::class);
        $calendarManager->method('getCalendarsForPrincipal')
            ->with('principals/users/testUser')
            ->willReturn([$calendar]);

        $request = $this->createMock(IRequest::class);
        $config = $this->createMock(IConfig::class);
        $config->method('getAppValue')
            ->willReturnMap([
                ['digitalsignage', 'calendar_name', '', 'Team Calendar'],
            ]);

        $rootFolder = $this->createMock(IRootFolder::class);
        $userSession = $this->createMock(IUserSession::class);

        $controller = new ApiController(
            'digitalsignage',
            $request,
            $config,
            $rootFolder,
            $calendarManager,
            $userSession,
            'testUser'
        );

        $response = $controller->getCalendar();
        $events = $response->getData()['calendar'];

        $this->assertCount(3, $events);
        $this->assertSame('2026-09-07', $events[0]['objects'][0]['DTSTART'][0]['date']);
        $this->assertSame('2026-09-14', $events[1]['objects'][0]['DTSTART'][0]['date']);
        $this->assertSame('2026-09-21', $events[2]['objects'][0]['DTSTART'][0]['date']);
    }

    /**
     * Regression test for https://github.com/lmaertin/nextcloud-digitalsignage/issues/18:
     * two calendars can share the same display name (e.g. a recreated calendar, or a
     * calendar shared by another user). Matching only by display name picks whichever
     * one happens to come first, silently showing the wrong (possibly empty) calendar.
     * Matching by the unique calendar key must always resolve the intended calendar.
     */
    public function testGetCalendarResolvesCorrectCalendarByKeyWhenDisplayNamesCollide(): void {
        $emptyCalendar = $this->createMock(ICalendar::class);
        $emptyCalendar->method('getDisplayName')->willReturn('Family');
        $emptyCalendar->method('getKey')->willReturn('family-old');
        $emptyCalendar->method('search')->willReturn([]);

        $realCalendar = $this->createMock(ICalendar::class);
        $realCalendar->method('getDisplayName')->willReturn('Family');
        $realCalendar->method('getKey')->willReturn('family-new');
        $realCalendar->method('search')->willReturn([
            [
                'objects' => [[
                    'SUMMARY' => ['Dentist appointment'],
                    'DTSTART' => [new \DateTimeImmutable('2026-09-25 09:00:00', new \DateTimeZone('UTC')), ['VALUE' => 'DATE-TIME']],
                ]],
            ],
        ]);

        $calendarManager = $this->createMock(ICalendarManager::class);
        $calendarManager->method('getCalendarsForPrincipal')
            ->with('principals/users/testUser')
            ->willReturn([$emptyCalendar, $realCalendar]);

        $request = $this->createMock(IRequest::class);
        $config = $this->createMock(IConfig::class);
        $config->method('getAppValue')
            ->willReturnMap([
                // The preset stores the unique calendar key, not the ambiguous display name.
                ['digitalsignage', 'calendar_name', '', 'family-new'],
            ]);

        $rootFolder = $this->createMock(IRootFolder::class);
        $userSession = $this->createMock(IUserSession::class);

        $controller = new ApiController(
            'digitalsignage',
            $request,
            $config,
            $rootFolder,
            $calendarManager,
            $userSession,
            'testUser'
        );

        $response = $controller->getCalendar();
        $events = $response->getData()['calendar'];

        $this->assertCount(1, $events);
        $this->assertSame('Dentist appointment', $events[0]['objects'][0]['SUMMARY'][0]);
    }
}
