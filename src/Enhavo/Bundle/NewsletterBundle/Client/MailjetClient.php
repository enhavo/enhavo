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
use Enhavo\Bundle\NewsletterBundle\Exception\InsertException;
use Enhavo\Bundle\NewsletterBundle\Model\SubscriberInterface;
use Enhavo\Component\Mailjet\Client\MailjetClient as ApiClient;
use Enhavo\Component\Mailjet\Exception\RequestException;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class MailjetClient
{
    private ?ApiClient $apiClient = null;

    public function __construct(
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly HttpClientInterface $httpClient,
        private readonly ?LoggerInterface $logger = null,
    ) {
    }

    public function init(string $clientKey, string $clientSecret)
    {
        if (null === $this->apiClient) {
            $this->apiClient = $this->createApiClient($clientKey, $clientSecret);
        }
    }

    protected function createApiClient(string $clientKey, string $clientSecret): ApiClient
    {
        return new ApiClient($this->httpClient, $clientKey, $clientSecret, $this->logger);
    }

    /**
     * @throws InsertException
     */
    public function saveSubscriber(SubscriberInterface $subscriber)
    {
        $event = new StorageEvent(StorageEvent::EVENT_MAILJET_PRE_STORE, $subscriber, []);
        $this->eventDispatcher->dispatch($event);

        try {
            $contact = $this->apiClient->createContact($subscriber->email);
        } catch (RequestException $exception) {
            throw new InsertException(sprintf('Insertion of contact "%s" failed.', $subscriber->email), 0, $exception);
        }

        if (isset($contact['ID']) && $subscriber->email === $contact['Email']) {
            $subscriber->confirmationToken = $contact['ID'];

            return;
        }

        throw new InsertException(sprintf('Insertion of contact "%s" failed.', $subscriber->email));
    }

    public function addToGroup(SubscriberInterface $subscriber, $groupId): bool
    {
        $subscriberArray = $this->getSubscriber($subscriber->confirmationToken);

        try {
            $this->apiClient->addContactToList($subscriberArray['ID'], $groupId);
        } catch (RequestException) {
            return false;
        }

        return true;
    }

    public function removeFromGroup(SubscriberInterface $subscriber, $groupId): bool
    {
        $subscriberArray = $this->getSubscriber($subscriber->confirmationToken);

        try {
            $this->apiClient->removeContactFromList($subscriberArray['ID'], $groupId);
        } catch (RequestException) {
            return false;
        }

        return true;
    }

    /**
     * @throws RequestException
     */
    public function getSubscriber($id): ?array
    {
        $contact = $this->apiClient->getContact($id);

        if (null !== $contact && ($contact['ID'] == $id || $contact['Email'] == $id)) {
            return $contact;
        }

        return null;
    }

    /**
     * @throws RequestException
     */
    public function exists($id, $group): bool
    {
        $subscriber = $this->getSubscriber($id);

        // ToDo: Check if subscriber is in group
        return null !== $subscriber;
    }

    public function gdprDelete(SubscriberInterface $subscriber): bool
    {
        $subscriberArray = $this->getSubscriber($subscriber->confirmationToken);

        try {
            $this->apiClient->deleteContact($subscriberArray['ID']);
        } catch (RequestException) {
            return false;
        }

        return true;
    }
}
