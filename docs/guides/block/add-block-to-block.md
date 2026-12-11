## Add block to block

Blocks can contain other blocks, e.g. a column block contains a list of
blocks. Add a node relation to your block, like you would to an entity. For
nested blocks, the node type is `list` and the parent is the node of your
block.

```php
<?php
// src/Entity/Block/BoxBlock.php

namespace App\Entity\Block;

use Doctrine\ORM\Mapping as ORM;
use Enhavo\Bundle\BlockBundle\Entity\AbstractBlock;
use Enhavo\Bundle\BlockBundle\Model\NodeInterface;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity]
#[ORM\Table(name: 'app_block_box')]
class BoxBlock extends AbstractBlock
{
    #[ORM\OneToOne(targetEntity: NodeInterface::class, cascade: ['persist', 'refresh', 'remove'])]
    #[Groups(['endpoint.block'])]
    private ?NodeInterface $content = null;

    public function getContent(): ?NodeInterface
    {
        return $this->content;
    }

    public function setContent(?NodeInterface $content): void
    {
        $this->content = $content;
        if ($content) {
            $content->setType(NodeInterface::TYPE_LIST);
            $content->setProperty('content');
            $content->setParent($this->getNode());
        }
    }

    public function setNode(?NodeInterface $node = null): void
    {
        parent::setNode($node);
        $this->content?->setParent($node);
    }
}
```

The block node is set after the content in some cases, so `setNode` updates
the parent of the content as well.

In the form type of the block, use the `BlockNodeType` again.

```php
use Enhavo\Bundle\BlockBundle\Form\Type\BlockNodeType;

$builder->add('content', BlockNodeType::class, [
    'item_groups' => ['content'],
]);
```

::: tip
Use `item_groups` to prevent that a block can be put into itself, e.g. don't
add the box block to the `content` group.
:::
