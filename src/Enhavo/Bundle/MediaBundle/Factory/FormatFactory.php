<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\MediaBundle\Factory;

use Enhavo\Bundle\MediaBundle\Checksum\ChecksumGeneratorInterface;
use Enhavo\Bundle\MediaBundle\Content\Content;
use Enhavo\Bundle\MediaBundle\Content\PathContent;
use Enhavo\Bundle\MediaBundle\Exception\FileException;
use Enhavo\Bundle\MediaBundle\Model\FileInterface;
use Enhavo\Bundle\MediaBundle\Model\FormatInterface;
use Enhavo\Bundle\ResourceBundle\Factory\Factory;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class FormatFactory extends Factory
{
    use GuessTrait;

    public function __construct(
        string $className,
        private readonly ChecksumGeneratorInterface $checksumGenerator,
    ) {
        parent::__construct($className);
    }

    public function createFromUploadedFile(string $name, FileInterface $file, UploadedFile $uploadedFile): FormatInterface
    {
        /** @var FormatInterface $newFile */
        $format = $this->createNew();

        $format->mimeType = $uploadedFile->getMimeType();
        $format->extension = $uploadedFile->guessClientExtension();
        $format->content = new PathContent($uploadedFile->getRealPath());

        $this->updateFile($name, $file, $format);

        return $format;
    }

    public function createFromPath(string $name, FileInterface $file, string $path): FormatInterface
    {
        if (!is_readable($path)) {
            throw new FileException(sprintf('File "%s" not found or not readable.', $path));
        }

        $fileInfo = pathinfo($path);

        /** @var FormatInterface $format */
        $format = $this->createNew();

        $format->mimeType = $this->guessMimeType($path);
        $format->extension = $fileInfo['extension'] ?? null;
        $format->content = new PathContent($path);

        $this->updateFile($name, $file, $format);

        return $format;
    }

    public function createFromMediaFile(string $name, FileInterface $file): FormatInterface
    {
        /** @var FormatInterface $format */
        $format = $this->createNew();

        $format->mimeType = $file->mimeType;
        $format->extension = $file->extension;
        $format->parameters = $file->getParameters();
        $format->file = $file;

        $content = new Content($file->content->getContent());
        $format->content = $content;

        $this->updateFile($name, $file, $format);

        return $format;
    }

    private function updateFile(string $name, FileInterface $file, FormatInterface $format): void
    {
        $format->checksum = $this->checksumGenerator->getChecksum($format->content);
        $format->name = $name;
        $format->file = $file;
    }
}
