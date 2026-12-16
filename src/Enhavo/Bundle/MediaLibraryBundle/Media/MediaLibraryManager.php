<?php
/**
 * @author blutze-media
 * @since 2022-02-24
 */

namespace Enhavo\Bundle\MediaLibraryBundle\Media;

<<<<<<< HEAD
=======
use Doctrine\ORM\EntityManagerInterface;
use Enhavo\Bundle\AppBundle\Util\TokenGeneratorInterface;
>>>>>>> ac2bc4a (fix: generate unique tokens for used media library files (#2525))
use Enhavo\Bundle\MediaBundle\Model\FileInterface;
use Enhavo\Bundle\MediaLibraryBundle\Repository\FileRepository;
use Enhavo\Bundle\TaxonomyBundle\Repository\TermRepository;
use Symfony\Contracts\Translation\TranslatorInterface;

class MediaLibraryManager
{
<<<<<<< HEAD
    private array $contentTypes;
    private FileRepository $fileRepository;
    private TermRepository $termRepository;
=======
    public function __construct(
        private readonly array $contentTypes,
        private readonly FactoryInterface $itemFactory,
        private readonly TermRepository $termRepository,
        private readonly TranslatorInterface $translator,
        private readonly EntityManagerInterface $entityManager,
        private readonly TokenGeneratorInterface $tokenGenerator,
    ) {
    }
>>>>>>> ac2bc4a (fix: generate unique tokens for used media library files (#2525))

    private TranslatorInterface $translator;

    /**
     * @param array $contentTypes
     * @param FileRepository $fileRepository
     * @param TermRepository $termRepository
     * @param TranslatorInterface $translator
     */
    public function __construct(array $contentTypes, FileRepository $fileRepository, TermRepository $termRepository, TranslatorInterface $translator)
    {
        $this->contentTypes = $contentTypes;
        $this->fileRepository = $fileRepository;
        $this->termRepository = $termRepository;
        $this->translator = $translator;
    }

<<<<<<< HEAD
=======
    public function replaceFile(ItemInterface $item, FileInterface $file): void
    {
        $oldFile = $item->getFile();
        $usedFiles = $item->getUsedFiles();

        $oldFile->setChecksum($file->getChecksum());
        $oldFile->setToken($file->getToken());
        $oldFile->setContent($file->getContent());

        if ($oldFile instanceof File) {
            $formats = $oldFile->getFormats();
            foreach ($formats as $format) {
                $this->entityManager->remove($format);
            }
        }
        foreach ($usedFiles as $usedFile) {
            $usedFile->setChecksum($file->getChecksum());
            $usedFile->setToken($this->tokenGenerator->generateToken(10));
            $usedFile->setContent($file->getContent());
            if ($usedFile instanceof File) {
                $formats = $usedFile->getFormats();
                foreach ($formats as $format) {
                    $this->entityManager->remove($format);
                }
            }
        }
    }
>>>>>>> ac2bc4a (fix: generate unique tokens for used media library files (#2525))

    public function getTags()
    {
        return $this->termRepository->findByTaxonomy('media_library_tag');
    }

    public function getContentTypes()
    {
        $contentTypes = [];

        foreach ($this->contentTypes as $key => $config) {
            $contentTypes[$key] = $this->translator->trans($config['label'], [], 'EnhavoMediaLibraryBundle');
        }
        return $contentTypes;
    }

    public function getContentTypeIcon(?string $key) {
        if ($key && isset($this->contentTypes[$key]) && isset($this->contentTypes[$key]['icon'])) {
            return $this->contentTypes[$key]['icon'];
        }

        return '';
    }

    public function matchContentType(FileInterface $file): ?string
    {
        $mimeType = $file->getMimeType();
        foreach ($this->contentTypes as $key => $config) {
            $matchers = $config['mime_types'];
            foreach ($matchers as $matcher) {
                $regex = '%' . $matcher . '%';
                if (preg_match($regex, $mimeType)) {
                    return $key;
                }
            }
        }

        return null;
    }

}
