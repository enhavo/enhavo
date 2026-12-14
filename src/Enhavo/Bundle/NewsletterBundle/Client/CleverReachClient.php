<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\NewsletterBundle\Client;

use Enhavo\Bundle\NewsletterBundle\Event\StorageEvent;
use Enhavo\Bundle\NewsletterBundle\Exception\ActivateException;
use Enhavo\Bundle\NewsletterBundle\Exception\InsertException;
use Enhavo\Bundle\NewsletterBundle\Exception\NotFoundException;
use Enhavo\Bundle\NewsletterBundle\Exception\RemoveException;
use Enhavo\Bundle\NewsletterBundle\Exception\UpdateException;
use Enhavo\Bundle\NewsletterBundle\Model\SubscriberInterface;
use Enhavo\Component\CleverReach\Client\CleverReachClient as ApiClient;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\PropertyAccess\PropertyAccessor;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class CleverReachClient
{
    private ?ApiClient $apiClient = null;

    /** @var array */
    private $attributes;

    /** @var array */
    private $globalAttributes;

    /** @var bool */
    private $initialized = false;

    public function __construct(
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly HttpClientInterface $httpClient,
        private readonly ?LoggerInterface $logger = null,
    ) {
    }

    public function init(string $clientId, string $clientSecret, array $attributes, array $globalAttributes)
    {
        if (!$this->initialized) {
            $this->attributes = $attributes;
            $this->globalAttributes = $globalAttributes;

            $this->apiClient = $this->createApiClient();
            $this->apiClient->authorize($clientId, $clientSecret);
            $this->initialized = true;
        }
    }

    protected function createApiClient(): ApiClient
    {
        return new ApiClient($this->httpClient, $this->logger);
    }

    /**
     * @throws InsertException
     */
    public function saveSubscriber(SubscriberInterface $subscriber, $groupId)
    {
        $attributes = $this->createAttributes($subscriber, $this->attributes);
        $globalAttributes = $this->createAttributes($subscriber, $this->globalAttributes);

        $event = new StorageEvent(StorageEvent::EVENT_CLEVERREACH_PRE_STORE, $subscriber, [
            'attributes' => $attributes,
            'global_attributes' => $globalAttributes,
        ]);
        $this->eventDispatcher->dispatch($event);

        $data = $event->getDataArray();
        $attributes = $data['attributes'];
        $globalAttributes = $data['global_attributes'];

        $response = $this->getApiClient()->createSubscriber(
            $subscriber->email,
            intval($groupId),
            true,
            $attributes,
            $globalAttributes
        );

        if (!isset($response['id'])) {
            throw new InsertException(sprintf('Insertion into group "%s" failed.', $groupId));
        }
    }

    /**
     * @throws UpdateException
     */
    public function updateSubscriber(SubscriberInterface $subscriber, $groupId)
    {
        $attributes = $this->createAttributes($subscriber, $this->attributes);
        $globalAttributes = $this->createAttributes($subscriber, $this->globalAttributes);

        $event = new StorageEvent(StorageEvent::EVENT_CLEVERREACH_PRE_STORE, $subscriber, [
            'attributes' => $attributes,
            'global_attributes' => $globalAttributes,
        ]);
        $this->eventDispatcher->dispatch($event);

        $data = $event->getDataArray();
        $attributes = $data['attributes'];
        $globalAttributes = $data['global_attributes'];

        $response = $this->getApiClient()->updateSubscriber(
            $subscriber->email,
            intval($groupId),
            $attributes,
            $globalAttributes
        );

        if (!isset($response['id'])) {
            throw new UpdateException(sprintf('Update within group "%s" failed.', $groupId));
        }
    }

    /**
     * @throws ActivateException
     */
    public function activateSubscriber(SubscriberInterface $subscriber, $groupId)
    {
        $response = $this->getApiClient()->activateSubscriber($subscriber->email, intval($groupId));

        if (true !== $response) {
            throw new ActivateException(sprintf('Activation in group "%s" failed.', $groupId));
        }
    }

    /**
     * @throws RemoveException
     */
    public function removeSubscriber(SubscriberInterface $subscriber, $groupId)
    {
        $response = $this->getApiClient()->deleteSubscriber(
            $subscriber->email,
            intval($groupId)
        );

        if (true !== $response) {
            throw new RemoveException(sprintf('Removal from group "%s" failed.', $groupId));
        }
    }

    public function getSubscriber(string $email)
    {
        $response = $this->getApiClient()->getSubscriber($email);

        if (isset($response['error'])) {
            throw new NotFoundException(sprintf('No user found with e-mail "%s"', $email));
        }

        return $response;
    }

    /**
     * @return bool
     */
    public function exists($eMail, $groupId)
    {
        $response = $this->getApiClient()->getSubscriber($eMail, intval($groupId));

        if (isset($response['id'])) {
            return true;
        }

        return false;
    }

    public function getGroup($groupId)
    {
        return $this->getApiClient()->getGroup(intval($groupId));
    }

    public function getGroups()
    {
        return $this->getApiClient()->getGroups();
    }

    private function createAttributes(SubscriberInterface $subscriber, array $attributes)
    {
        $data = [];

        if (count($attributes)) {
            $propertyAccessor = new PropertyAccessor();

            foreach ($attributes as $postKey => $postValue) {
                $subData = [];

                if (is_array($postValue)) {
                    foreach ($postValue as $key => $value) {
                        $property = $propertyAccessor->getValue($subscriber, $value);
                        $subData[$key] = $property;
                    }
                } else {
                    $subData = $propertyAccessor->getValue($subscriber, $postValue);
                }

                $data[$postKey] = $subData;
            }
        }

        return $data;
    }

    protected function getApiClient(): ApiClient
    {
        return $this->apiClient;
    }
}
