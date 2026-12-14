<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\CalendarBundle\Export;

use Doctrine\ORM\EntityManager;
use Enhavo\Bundle\CalendarBundle\Entity\Appointment;
use Jsvrcek\ICS\CalendarExport;
use Jsvrcek\ICS\CalendarStream;
use Jsvrcek\ICS\Model\Calendar;
use Jsvrcek\ICS\Model\CalendarEvent;
use Jsvrcek\ICS\Model\Description\Geo;
use Jsvrcek\ICS\Model\Description\Location;
use Jsvrcek\ICS\Utility\Formatter;

class CalendarExporter
{
    /**
     * @var string
     */
    protected $calendarExportName;

    /**
     * @var EntityManager
     */
    protected $em;

    public function __construct($calendarExportName, $em)
    {
        $this->calendarExportName = $calendarExportName;
        $this->em = $em;
    }

    public function export(): string
    {
        $appointments = $this->em->getRepository(Appointment::class)->findAll();

        $calendar = new Calendar();
        $calendar->setProdId($this->calendarExportName.' calendar')->setTimezone(new \DateTimeZone('Europe/Berlin'));
        /** @var Appointment $appointment */
        foreach ($appointments as $appointment) {
            $event = new CalendarEvent();
            $event->setUid(str_pad($appointment->getId(), 32, 0, STR_PAD_LEFT).'_'.$this->calendarExportName);
            if ($appointment->dateFrom) {
                $event->setStart($appointment->dateFrom);
            }
            if ($appointment->title) {
                $event->setSummary($appointment->title);
            }
            if ($appointment->teaser) {
                $event->setDescription($appointment->teaser);
            }
            if ($this->getLocationInstance($appointment)) {
                $event->addLocation($this->getLocationInstance($appointment));
            }
            if ($this->getGeoInstance($appointment)) {
                $event->setGeo($this->getGeoInstance($appointment));
            }
            if ($appointment->dateTo) {
                $event->setEnd($appointment->dateTo);
            }
            $calendar->addEvent($event);
        }
        $calendarExport = new CalendarExport(new CalendarStream(), new Formatter());
        $calendarExport->addCalendar($calendar);

        return $calendarExport->getStream();
    }

    protected function getLocationInstance(Appointment $appointment)
    {
        $location = new Location();
        $newline = '\\n';
        $locationString = 'Location: '.$appointment->locationName.$newline.
            'Street: '.$appointment->locationStreet.$newline.
            'Zip: '.$appointment->locationZip.$newline.
            'City: '.$appointment->locationCity.$newline.
            'Country: '.$appointment->locationCountry.$newline;
        $location->setName($locationString);

        return $location;
    }

    protected function getGeoInstance(Appointment $appointment)
    {
        $geo = new Geo();
        $geo->setLatitude($appointment->locationLatitude);
        $geo->setLongitude($appointment->locationLongitude);

        return $geo;
    }
}
