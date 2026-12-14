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
use Enhavo\Component\Mailjet\ApiManager;
use Enhavo\Component\Mailjet\ApiManagerInterface;
use Enhavo\Component\Mailjet\Exception\RequestException;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class MailjetClient
{
    private ?ApiManagerInterface $apiManager = null;

    public function __construct(
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly ?HttpClientInterface $httpClient = null,
        private readonly ?LoggerInterface $logger = null,
    ) {
    }

    public function init(string $clientKey, string $clientSecret)
    {
        if (null === $this->apiManager) {
            $this->apiManager = $this->createApiManager($clientKey, $clientSecret);
        }
    }

    protected function createApiManager(string $clientKey, string $clientSecret): ApiManagerInterface
    {
        return new ApiManager($clientKey, $clientSecret, $this->httpClient, $this->logger);
    }

    /**
     * @throws InsertException
     */
    public function saveSubscriber(SubscriberInterface $subscriber)
    {
        $event = new StorageEvent(StorageEvent::EVENT_MAILJET_PRE_STORE, $subscriber, []);
        $this->eventDispatcher->dispatch($event);

        try {
            $contact = $this->apiManager->createContact($subscriber->email);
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
            $this->apiManager->addContactToList($subscriberArray['ID'], $groupId);
        } catch (RequestException) {
            return false;
        }

        return true;
    }

    public function removeFromGroup(SubscriberInterface $subscriber, $groupId): bool
    {
        $subscriberArray = $this->getSubscriber($subscriber->confirmationToken);

        try {
            $this->apiManager->removeContactFromList($subscriberArray['ID'], $groupId);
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
        $contact = $this->apiManager->getContact($id);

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
            $this->apiManager->deleteContact($subscriberArray['ID']);
        } catch (RequestException) {
            return false;
        }

        return true;
    }
}
