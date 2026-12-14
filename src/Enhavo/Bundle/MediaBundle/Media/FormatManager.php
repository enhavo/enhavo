<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\MediaBundle\Media;

use Doctrine\ORM\EntityManagerInterface;
use Enhavo\Bundle\AppBundle\Type\TypeCollector;
use Enhavo\Bundle\MediaBundle\Cache\CacheInterface;
use Enhavo\Bundle\MediaBundle\Checksum\ChecksumGeneratorInterface;
use Enhavo\Bundle\MediaBundle\Entity\Format;
use Enhavo\Bundle\MediaBundle\Exception\FormatException;
use Enhavo\Bundle\MediaBundle\Factory\FormatFactory;
use Enhavo\Bundle\MediaBundle\Filter\FilterInterface;
use Enhavo\Bundle\MediaBundle\Model\FileInterface;
use Enhavo\Bundle\MediaBundle\Model\FilterSetting;
use Enhavo\Bundle\MediaBundle\Model\FormatInterface;
use Enhavo\Bundle\MediaBundle\Repository\FormatRepository;
use Enhavo\Bundle\ResourceBundle\Resource\ResourceManager;

/**
 * @author gseidel
 */
class FormatManager
{
    public const LOCK_TIMEOUT = 60; // seconds

    public function __construct(
        private readonly array $formats,
        private readonly ResourceManager $resourceManager,
        private readonly FormatRepository $formatRepository,
        private readonly FormatFactory $formatFactory,
        private readonly TypeCollector $filterCollector,
        private readonly EntityManagerInterface $em,
        private readonly CacheInterface $cache,
        private readonly ChecksumGeneratorInterface $checksumGenerator,
    ) {
    }

    private function createFormat(FileInterface $file, string $name, $parameters = []): FormatInterface
    {
        $format = $this->formatFactory->createFromMediaFile($name, $file);
        $format->parameters = $parameters;

        return $format;
    }

    public function getFormat(FileInterface $file, $format, $parameters = []): FormatInterface
    {
        if (!$this->existsFormat($format)) {
            throw new FormatException(sprintf('Format "%s" does not exist', $format));
        }

        /** @var FormatInterface|null $fileFormat */
        $fileFormat = $this->formatRepository->findByFormatNameAndFile($format, $file);

        if (null === $fileFormat) {
            $fileFormat = $this->createFormat($file, $format, $parameters);
            $this->lockFormat($fileFormat); // will flush entity
            try {
                $this->saveFormat(
                    $this->applyFilter($fileFormat, $parameters)
                );
            } catch (\Exception $e) {
                $this->unlockFormat($fileFormat);
                $this->deleteFormat($fileFormat);
                throw new FormatException(sprintf('Can\'t create format: "%s"', $e->getMessage()), 0, $e);
            }
            $this->unlockFormat($fileFormat);
            $this->cache->refresh($fileFormat->file, $fileFormat->name);

            return $fileFormat;
        }

        // Check if someone lock the file, so we wait
        $result = $this->waitForLock($fileFormat);
        if (!$result) {
            // timeout handling
            $this->cleanUpTimedOutLockFormats();
            throw new FormatException('Timeout while someone creating format');
        }

        return $fileFormat;
    }

    public function applyFormat(FileInterface $file, $format, $parameters = []): FormatInterface
    {
        if (!$this->existsFormat($format)) {
            throw new FormatException(sprintf('Format "%s" does not exist', $format));
        }

        /** @var Format $fileFormat */
        $fileFormat = $this->formatRepository->findByFormatNameAndFile($format, $file);

        $new = false;
        if (null === $fileFormat) {
            $new = true;
            $fileFormat = $this->createFormat($file, $format, $parameters);
        }

        try {
            $this->lockFormat($fileFormat); // will flush entity
            $this->saveFormat(
                $this->applyFilter($fileFormat, $parameters)
            );
            $this->unlockFormat($fileFormat);
            $this->cache->refresh($fileFormat->file, $fileFormat->name);
        } catch (\Exception $e) {
            $this->unlockFormat($fileFormat);
            if ($new) {
                $this->deleteFormat($fileFormat);
            }
            throw new FormatException(sprintf('Can\'t create format: "%s"', $e->getMessage()), 0, $e);
        }

        return $fileFormat;
    }

    public function applyFormats(FileInterface $file): void
    {
        /** @var Format[] $fileFormats */
        $fileFormats = $this->formatRepository->findBy([
            'file' => $file,
        ]);

        foreach ($fileFormats as $fileFormat) {
            $this->applyFormat($file, $fileFormat->name);
        }
    }

    public function getFilter(string $type): FilterInterface
    {
        /** @var FilterInterface $filter */
        $filter = $this->filterCollector->getType($type);

        return $filter;
    }

    public function applyFilter(FormatInterface $fileFormat, $parameters = []): FormatInterface
    {
        $parameters = array_merge($fileFormat->parameters, $parameters);
        $settings = $this->getFormatSettings($fileFormat->name, $parameters);

        $newFileFormat = $this->formatFactory->createFromMediaFile($fileFormat->name, $fileFormat->file);
        $fileFormat->content = $newFileFormat->content;

        foreach ($settings as $setting) {
            $filter = $this->getFilter($setting->type);
            $filter->apply($fileFormat, $setting);
        }

        return $fileFormat;
    }

    private function saveFormat(FormatInterface $fileFormat): FormatInterface
    {
        $fileFormat->checksum = $this->checksumGenerator->getChecksum($fileFormat->content);

        $this->resourceManager->save($fileFormat);

        return $fileFormat;
    }

    /**
     * Return true if waiting was finish successfully, otherwise the lock timeout was exceeded
     */
    private function waitForLock(?FormatInterface $fileFormat): bool
    {
        $timeoutThreshold = new \DateTime(self::LOCK_TIMEOUT.' seconds ago');

        // No lock, just return format
        if (null === $fileFormat->lockAt) {
            return true;
        }

        // Lock is timed out, assume error on build
        if ($fileFormat->lockAt < $timeoutThreshold) {
            return false;
        }

        // Wait for operation to finish
        while (null !== $fileFormat->lockAt && ($fileFormat->lockAt >= $timeoutThreshold)) {
            sleep(1);
            $this->em->refresh($fileFormat);

            $timeoutThreshold = new \DateTime(self::LOCK_TIMEOUT.' seconds ago');
            // Lock is timed out, assume error on build
            if ($fileFormat->lockAt < $timeoutThreshold) {
                return false;
            }
        }

        // Operation finished, return format
        if (null === $fileFormat->lockAt) {
            return true;
        }

        // Timeout while waiting
        return false;
    }

    private function lockFormat(FormatInterface $fileFormat)
    {
        $fileFormat->lockAt = new \DateTime();
        $this->em->flush();
    }

    private function unlockFormat(FormatInterface $fileFormat)
    {
        $fileFormat->lockAt = null;
        $this->em->flush();
    }

    public function deleteFormat(FormatInterface $format, bool $flush = true): void
    {
        $this->em->remove($format);
        if ($flush) {
            $this->em->flush();
        }
        $this->resourceManager->delete($format);
    }

    public function existsFormat(string $formatName): bool
    {
        return in_array($formatName, array_keys($this->formats));
    }

    /** @return FilterSetting[] */
    public function getFormatSettings(string $format, array $parameters = []): array
    {
        if (!is_array($this->formats) || !isset($this->formats[$format])) {
            throw new \Exception(sprintf('format "%s" not available', $format));
        }

        $settings = [];
        $formatSettings = $this->formats[$format];

        // look for chain
        if (isset($formatSettings[0]) && is_array($formatSettings[0])) {
            foreach ($formatSettings as $index => $chainSettings) {
                if (!isset($chainSettings['type'])) {
                    throw new FormatException(sprintf('No filter type was set for format "%s" in chain with index "%s"', $format, $index));
                }
                $formatSetting = new FilterSetting();
                $formatSetting->type = $chainSettings['type'];
                $formatSetting->settings = array_merge($chainSettings, $parameters);
                $settings[] = $formatSetting;
            }
        } else {
            // add single filter
            if (!isset($formatSettings['type'])) {
                throw new FormatException(sprintf('No filter type was set for format "%s"', $format));
            }
            $formatSetting = new FilterSetting();
            $formatSetting->type = $formatSettings['type'];
            $formatSetting->settings = array_merge($formatSettings, $parameters);
            $settings[] = $formatSetting;
        }

        return $settings;
    }

    private function cleanUpTimedOutLockFormats(): void
    {
        $timedOutFormats = $this->formatRepository->findByTimedOutLock(self::LOCK_TIMEOUT);
        foreach ($timedOutFormats as $format) {
            $this->em->remove($format);
            $this->em->flush();
            // Associated files are NOT deleted, since they might be part of a later format creation that did not timeout
        }
    }
}
