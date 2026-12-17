<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\AiBundle\Endpoint\Type;

use Enhavo\Bundle\AiBundle\Manager\AiManager;
use Enhavo\Bundle\AiBundle\Model\MessageInterface;
use Enhavo\Bundle\AiBundle\Model\SessionInterface;
use Enhavo\Bundle\AiBundle\Tool\ToolboxFactory;
use Enhavo\Bundle\ApiBundle\Data\Data;
use Enhavo\Bundle\ApiBundle\Endpoint\AbstractEndpointType;
use Enhavo\Bundle\ApiBundle\Endpoint\Context;
use Enhavo\Bundle\ResourceBundle\Endpoint\Trait\ResourceApiTrait;
use Enhavo\Bundle\ResourceBundle\Resource\ResourceManager;
use Symfony\AI\Platform\Message\Message;
use Symfony\AI\Platform\Message\MessageBag;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\OptionsResolver\OptionsResolver;

class MessageAddEndpointType extends AbstractEndpointType
{
    use ResourceApiTrait;

    public function __construct(
        private readonly ResourceManager $resourceManager,
        private readonly AiManager $aiManager,
        private readonly ToolboxFactory $toolboxFactory,
    ) {
    }

    public function handleRequest($options, Request $request, Data $data, Context $context): void
    {
        /** @var SessionInterface $session */
        $session = $this->findResource(['resource' => 'enhavo_ai.session'], $request);

        /** @var MessageInterface $message */
        $message = $this->resourceManager->getFactory('enhavo_ai.message')->createNew();
        $message->role = MessageInterface::ROLE_USER;

        if (!$this->populateResource($message, ['resource' => 'enhavo_ai.message', 'populate_groups' => ['endpoint.populate']], $request, $data, $context)) {
            return;
        }

        $session->addMessage($message);
        $this->resourceManager->save($session);

        $toolbox = $this->toolboxFactory->getToolbox($options['tool_groups'], $options['tools']);
        $result = $this->aiManager->call($session->agent ?? 'default', $this->createMessageBag($session), $toolbox);

        /** @var MessageInterface $reply */
        $reply = $this->resourceManager->getFactory('enhavo_ai.message')->createNew();
        $reply->role = MessageInterface::ROLE_ASSISTANT;
        $content = $result->getContent();
        $reply->content = null === $content || is_string($content) ? $content : json_encode($content);

        $session->addMessage($reply);
        $this->resourceManager->save($session);

        $data['message'] = $this->normalize($message, null, ['groups' => ['endpoint']]);
        $data['reply'] = $this->normalize($reply, null, ['groups' => ['endpoint']]);
    }

    private function createMessageBag(SessionInterface $session): MessageBag
    {
        $bag = new MessageBag();
        foreach ($session->messages as $message) {
            match ($message->role) {
                MessageInterface::ROLE_SYSTEM => $bag->add(Message::forSystem((string) $message->content)),
                MessageInterface::ROLE_USER => $bag->add(Message::ofUser((string) $message->content)),
                MessageInterface::ROLE_ASSISTANT => $bag->add(Message::ofAssistant((string) $message->content)),
                default => null,
            };
        }

        return $bag;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'tool_groups' => null,
            'tools' => null,
        ]);
        $resolver->setAllowedTypes('tool_groups', ['null', 'string', 'string[]', 'bool']);
        $resolver->setAllowedTypes('tools', ['null', 'string[]']);
    }

    public static function getName(): ?string
    {
        return 'ai_message_add';
    }
}
