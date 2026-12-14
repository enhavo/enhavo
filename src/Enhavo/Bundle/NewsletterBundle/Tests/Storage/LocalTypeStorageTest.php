<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\NewsletterBundle\Tests\Storage;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Enhavo\Bundle\BlockBundle\Model\NodeInterface;
use Enhavo\Bundle\MediaBundle\Model\FileInterface;
use Enhavo\Bundle\NewsletterBundle\Entity\Group;
use Enhavo\Bundle\NewsletterBundle\Entity\LocalSubscriber;
use Enhavo\Bundle\NewsletterBundle\Entity\Newsletter;
use Enhavo\Bundle\NewsletterBundle\Entity\Receiver;
use Enhavo\Bundle\NewsletterBundle\Exception\NoGroupException;
use Enhavo\Bundle\NewsletterBundle\Factory\LocalSubscriberFactory;
use Enhavo\Bundle\NewsletterBundle\Factory\LocalSubscriberFactoryInterface;
use Enhavo\Bundle\NewsletterBundle\Model\NewsletterInterface;
use Enhavo\Bundle\NewsletterBundle\Model\Subscriber;
use Enhavo\Bundle\NewsletterBundle\Model\SubscriberInterface;
use Enhavo\Bundle\NewsletterBundle\Storage\Storage;
use Enhavo\Bundle\NewsletterBundle\Storage\Type\LocalStorageType;
use Enhavo\Bundle\NewsletterBundle\Storage\Type\StorageType;
use Enhavo\Bundle\NewsletterBundle\Tests\Mocks\GroupAwareSubscriberMock;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class LocalTypeStorageTest extends TestCase
{
    private function createDependencies(): LocalTypeStorageTestDependencies
    {
        $dependencies = new LocalTypeStorageTestDependencies();
        $dependencies->entityManager = $this->getMockBuilder(EntityManagerInterface::class)->getMock();
        $dependencies->subscriberRepository = $this->getMockBuilder(EntityRepository::class)->disableOriginalConstructor()->getMock();
        $dependencies->groupRepository = $this->getMockBuilder(EntityRepository::class)->disableOriginalConstructor()->getMock();
        $dependencies->subscriberFactory = $this->getMockBuilder(LocalSubscriberFactoryInterface::class)->getMock();

        return $dependencies;
    }

    private function createInstance($type, $parents, $options): Storage
    {
        return new Storage($type, $parents, $options);
    }

    public function testAddSubscriber()
    {
        $dependencies = $this->createDependencies();
        $localSubscriber = new LocalSubscriber();
        $localSubscriber->email = 'to@enhavo.com';
        $localSubscriber->subscription = 'default';
        $group = new Group();
        $group->code = 'local';
        $dependencies->subscriberRepository->expects($this->once())->method('findOneBy')->willReturn($localSubscriber);
        $dependencies->subscriberFactory->expects($this->never())->method('createFrom');
        $dependencies->groupRepository->expects($this->once())->method('findOneBy')->willReturnCallback(function ($criteria) use ($group) {
            $this->assertEquals(['code' => 'local'], $criteria);
            if ('local' !== $criteria['code']) {
                return null;
            }

            return $group;
        });
        $dependencies->entityManager->expects($this->once())->method('persist');
        $dependencies->entityManager->expects($this->once())->method('flush');
        $storage = $this->createInstance(new LocalStorageType($dependencies->entityManager, $dependencies->subscriberRepository, $dependencies->groupRepository, $dependencies->subscriberFactory), [new StorageType()], [
            'groups' => [
                'local',
            ],
        ]);
        /** @var SubscriberInterface|MockObject $subscriberMock */
        $subscriberMock = $this->getMockBuilder(Subscriber::class)->getMock();
        $subscriberMock->email = 'to@enhavo.com';
        $subscriberMock->subscription = 'default';

        $storage->saveSubscriber($subscriberMock);

        $dependencies = $this->createDependencies();
        $dependencies->subscriberRepository->expects($this->once())->method('findOneBy')->willReturn(null);
        $dependencies->subscriberFactory = new LocalSubscriberFactory(LocalSubscriber::class, $dependencies->groupRepository);
        $dependencies->groupRepository->expects($this->once())->method('findOneBy')->willReturn($group);
        $dependencies->entityManager->expects($this->once())->method('persist')->willReturnCallback(function ($subscriber): void {
            /* @var $subscriber LocalSubscriber */
            $this->assertInstanceOf(LocalSubscriber::class, $subscriber);
            $this->assertEquals('to@enhavo.com', $subscriber->email);
            $this->assertEquals('default', $subscriber->subscription);
            $this->assertNotNull($subscriber->createdAt);
        });
        $storage = $this->createInstance(new LocalStorageType($dependencies->entityManager, $dependencies->subscriberRepository, $dependencies->groupRepository, $dependencies->subscriberFactory), [new StorageType()], [
            'groups' => [$group],
        ]);

        $storage->saveSubscriber($subscriberMock);

        $dependencies = $this->createDependencies();
        $dependencies->subscriberRepository->expects($this->once())->method('findOneBy')->willReturn(null);
        $dependencies->subscriberFactory->expects($this->once())->method('createFrom')->willReturn($localSubscriber);
        $storage = $this->createInstance(new LocalStorageType($dependencies->entityManager, $dependencies->subscriberRepository, $dependencies->groupRepository, $dependencies->subscriberFactory), [new StorageType()], [
            'groups' => [],
        ]);
        $this->expectException(NoGroupException::class);
        $storage->saveSubscriber($subscriberMock);
    }

    public function testExists()
    {
        $dependencies = $this->createDependencies();
        $localSubscriber = new LocalSubscriber();
        $localSubscriber->email = 'to@enhavo.com';
        $localSubscriber->subscription = 'default';
        $group = new Group();
        $group->code = 'local';
        $localSubscriber->addGroup($group);
        $dependencies->subscriberRepository->expects($this->exactly(3))->method('findOneBy')->willReturn($localSubscriber);
        $dependencies->subscriberFactory->expects($this->never())->method('createFrom');
        $dependencies->groupRepository->expects($this->exactly(2))->method('findOneBy')->willReturnCallback(function ($criteria) use ($group) {
            $this->assertEquals(['code' => 'local'], $criteria);
            if ('local' !== $criteria['code']) {
                return null;
            }

            return $group;
        });

        $storage = $this->createInstance(new LocalStorageType($dependencies->entityManager, $dependencies->subscriberRepository, $dependencies->groupRepository, $dependencies->subscriberFactory), [new StorageType()], [
            'groups' => [
                'local',
            ],
        ]);
        /** @var SubscriberInterface|MockObject $subscriberMock */
        $subscriberMock = $this->getMockBuilder(Subscriber::class)->getMock();
        $subscriberMock->email = 'to@enhavo.com';
        $subscriberMock->subscription = 'default';

        $this->assertTrue($storage->exists($subscriberMock));

        $localSubscriber->removeGroup($group);
        $this->assertFalse($storage->exists($subscriberMock));

        $localSubscriber->addGroup(new Group());
        $this->assertFalse($storage->exists($subscriberMock));
    }

    public function testGetReceivers()
    {
        $dependencies = $this->createDependencies();

        $storage = $this->createInstance(new LocalStorageType($dependencies->entityManager, $dependencies->subscriberRepository, $dependencies->groupRepository, $dependencies->subscriberFactory), [new StorageType()], [
            'groups' => [
                'local',
            ],
        ]);

        $newsletter = new Newsletter();
        $group = new Group();
        $group->code = 'local';
        $subscriber = new LocalSubscriber();
        $subscriber->email = 'to@enhavo.com';
        $subscriber->subscription = 'default';
        $subscriber->token = '__TOKEN__';
        $group->addSubscriber($subscriber);
        $newsletter->addGroup($group);

        $receivers = $storage->getReceivers($newsletter);
        $this->assertCount(1, $receivers);
        /** @var Receiver $receiver */
        $receiver = $receivers[0];
        $this->assertEquals($receiver->email, $subscriber->email);
        $this->assertEquals([
            'token' => $subscriber->token,
            'type' => $subscriber->subscription,
        ], $receiver->parameters);
        $this->assertEquals($subscriber->email, $receiver->email);

        $this->expectException(\InvalidArgumentException::class);
        $storage->getReceivers(new NotNewsletter());
    }

    public function testRemoveSubscriber()
    {
        $group = new Group();
        $group->code = 'local';

        $dependencies = $this->createDependencies();
        $dependencies->groupRepository->expects($this->once())->method('findOneBy')->willReturn($group);
        $dependencies->entityManager->expects($this->once())->method('remove');
        $dependencies->entityManager->expects($this->exactly(2))->method('flush');
        $dependencies->subscriberRepository->expects($this->exactly(3))->method('findOneBy')->willReturnCallback(function ($criteria) use ($group) {
            if ('missing' === $criteria['subscription']) {
                return null;
            } elseif ('found' === $criteria['subscription']) {
                return new LocalSubscriber();
            } elseif ('groups' === $criteria['subscription']) {
                $subscriber = new LocalSubscriber();
                $subscriber->addGroup($group);

                return $subscriber;
            }
        });

        $storage = $this->createInstance(new LocalStorageType($dependencies->entityManager, $dependencies->subscriberRepository, $dependencies->groupRepository, $dependencies->subscriberFactory), [new StorageType()], [
            'groups' => [],
        ]);

        $subscriber = new Subscriber();
        $subscriber->email = 'to@enhavo.com';
        $subscriber->subscription = 'missing';

        $result = $storage->removeSubscriber($subscriber);
        $this->assertEquals(false, $result);

        $subscriber->subscription = 'found';

        $result = $storage->removeSubscriber($subscriber);
        $this->assertEquals(true, $result);

        $subscriber = new GroupAwareSubscriberMock();
        $subscriber->email = 'to@enhavo.com';
        $subscriber->subscription = 'groups';
        $subscriber->addGroup($group);
        $result = $storage->removeSubscriber($subscriber);
        $this->assertEquals(true, $result);
    }
}

class NotNewsletter implements NewsletterInterface
{
    public ?\DateTime $createdAt = null;
    public ?string $subject = null;
    public ?string $template = null;
    public string $state = '';
    public ?\DateTime $startAt = null;
    public ?\DateTime $finishAt = null;

    public function getId()
    {
    }

    public function getSlug()
    {
    }

    public function setSlug($slug)
    {
    }

    public function setContent(NodeInterface $content)
    {
    }

    public function getContent()
    {
    }

    public function isPrepared()
    {
    }

    public function isSent()
    {
    }

    public function addReceiver(Receiver $receiver)
    {
    }

    public function removeReceiver(Receiver $receiver)
    {
    }

    public function getReceivers()
    {
        return [];
    }

    public function addAttachment(FileInterface $attachments)
    {
    }

    public function removeAttachment(FileInterface $attachments)
    {
    }

    public function getAttachments()
    {
        return [];
    }
}

class LocalTypeStorageTestDependencies
{
    /**
     * @var EntityManagerInterface|MockObject
     */
    public $entityManager;

    /**
     * @var RepositoryInterface|MockObject
     */
    public $subscriberRepository;

    /**
     * @var RepositoryInterface|MockObject
     */
    public $groupRepository;

    /** @var LocalSubscriberFactoryInterface|MockObject */
    public $subscriberFactory;
}
