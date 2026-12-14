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
use Enhavo\Bundle\NewsletterBundle\Model\SubscriberInterface;
use Enhavo\Component\Mailchimp\ApiManager;
use Enhavo\Component\Mailchimp\ApiManagerInterface;
use Enhavo\Component\Mailchimp\Exception\RequestException;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\PropertyAccess\PropertyAccessor;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class MailChimpClient
{
    private ?ApiManagerInterface $apiManager = null;

    private array $bodyParameters = [];

    public function __construct(
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly ?HttpClientInterface $httpClient = null,
        private readonly ?LoggerInterface $logger = null,
    ) {
    }

    /**
     * @throws RequestException
     */
    public function init(string $serverPrefix, string $apiKey, array $bodyParameters)
    {
        if (null === $this->apiManager) {
            $this->bodyParameters = $bodyParameters;
            $this->apiManager = $this->createApiManager($serverPrefix, $apiKey);
            $this->apiManager->ping();
        }
    }

    protected function createApiManager(string $serverPrefix, string $apiKey): ApiManagerInterface
    {
        return new ApiManager($apiKey, $serverPrefix, $this->httpClient, $this->logger);
    }

    /**
     * @throws RequestException
     */
    public function saveSubscriber(SubscriberInterface $subscriber, string $groupId)
    {
        $bodyParameters = $this->createBodyParameters($subscriber, $this->bodyParameters);

        $event = new StorageEvent(StorageEvent::EVENT_MAILCHIMP_PRE_STORE, $subscriber, []);
        $this->eventDispatcher->dispatch($event);
        $this->apiManager->setListMember($groupId, $subscriber->email, [
            'email_address' => $subscriber->email,
            'status_if_new' => 'subscribed',
        ]);
    }

    /**
     * @throws RequestException
     */
    public function exists($email, string $groupId): bool
    {
        return null !== $this->apiManager->getListMember($groupId, $email);
    }

    private function createBodyParameters(SubscriberInterface $subscriber, array $bodyParameters)
    {
        $data = [];

        if (count($bodyParameters)) {
            $propertyAccessor = new PropertyAccessor();

            foreach ($bodyParameters as $postKey => $postValue) {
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
}
