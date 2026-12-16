<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\MediaBundle\Endpoint\Type;

use Enhavo\Bundle\ApiBundle\Data\Data;
use Enhavo\Bundle\ApiBundle\Documentation\Model\Path;
use Enhavo\Bundle\ApiBundle\Endpoint\AbstractEndpointType;
use Enhavo\Bundle\ApiBundle\Endpoint\Context;
use Enhavo\Bundle\MediaBundle\Exception\StorageException;
use Enhavo\Bundle\MediaBundle\Factory\FileFactory;
use Enhavo\Bundle\ResourceBundle\Resource\ResourceManager;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class FileUploadEndpointType extends AbstractEndpointType
{
    use FileTrait;

    public function __construct(
        private readonly FileFactory $fileFactory,
        private readonly ResourceManager $resourceManager,
        private readonly ValidatorInterface $validator,
    ) {
    }

    public function handleRequest($options, Request $request, Data $data, Context $context): void
    {
        $storedFiles = [];
        foreach ($request->files as $file) {
            $uploadedFiles = is_array($file) ? $file : [$file];
            /** @var $uploadedFile UploadedFile */
            foreach ($uploadedFiles as $uploadedFile) {
                try {
                    $errors = $this->getErrors($options, $uploadedFile);
                    if (count($errors)) {
                        foreach ($storedFiles as $storedFile) {
                            $this->resourceManager->delete($storedFile);
                        }

                        $response = new JsonResponse([
                            'success' => false,
                            'errors' => $errors,
                        ], 400);
                        $context->setResponse($response);

                        return;
                    }
                    $file = $this->fileFactory->createFromUploadedFile($uploadedFile);

                    $file->setGarbage($options['garbage']);

                    $this->resourceManager->save($file);
                    $storedFiles[] = $file;
                } catch (StorageException $exception) {
                    foreach ($storedFiles as $file) {
                        $this->resourceManager->delete($file);
                    }

                    $context->setResponse(new JsonResponse([
                        'success' => false,
                        'errors' => ['Error while storing file'],
                    ], 400));

                    return;
                }
            }
        }

        $context->set('files', $storedFiles);
        $context->setResponse($this->createFileResponse($storedFiles), false);
    }

    public function describe($options, Path $path): void
    {
        $path->method('post')
            ->tags(['enhavo_media.file'])
            ->requestBody()
                ->required()
                ->content('multipart/form-data')
                    ->schema()
                        ->object()
                            ->property('files', 'array')
                                ->items()
                                    ->string()->contentMediaType('application/octet-stream')->end()
                                ->end()
                            ->end()
                        ->end()
                    ->end()
                ->end()
            ->end()
            ->response('200')
                ->description('Uploaded files')
                ->content()
                    ->schema()
                        ->array()
                            ->items()
                                ->ref($path->getDocumentation()->components()->ref('MediaFile'))
                            ->end()
                        ->end()
                    ->end()
                ->end()
            ->end()
            ->response('400')
                ->description('Validation error')
                ->content()
                    ->schema()
                        ->object()
                            ->property('success', 'boolean')->end()
                            ->property('errors', 'array')
                                ->items()
                                    ->string()->end()
                                ->end()
                            ->end()
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'garbage' => true,
            'validation_groups' => ['media_upload'],
        ]);
    }

    public static function getName(): ?string
    {
        return 'media_file_upload';
    }
}
