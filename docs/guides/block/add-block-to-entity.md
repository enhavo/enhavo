## Add block to entity

To use blocks in your own entity, add a relation to a node. The node is the
root of the block tree.

```php
<?php
// src/Entity/Product.php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Enhavo\Bundle\BlockBundle\Model\NodeInterface;

#[ORM\Entity(repositoryClass: ProductRepository::class)]
class Product
{
    #[ORM\OneToOne(targetEntity: NodeInterface::class, cascade: ['persist', 'refresh', 'remove'])]
    private ?NodeInterface $content = null;

    public function getContent(): ?NodeInterface
    {
        return $this->content;
    }

    public function setContent(?NodeInterface $content): void
    {
        $this->content = $content;
        if ($content) {
            $content->setType(NodeInterface::TYPE_ROOT);
            $content->setProperty('content');
            $content->setResource($this);
        }
    }

    // ...
}
```

The setter is important. It marks the node as root and stores where the node
belongs to, so enhavo can browse the tree later.

Now add the `BlockNodeType` to your form.

```php
use Enhavo\Bundle\BlockBundle\Form\Type\BlockNodeType;

$builder->add('content', BlockNodeType::class, [
    'label' => 'Content',
]);
```

By default, all configured blocks can be selected. Use `item_groups` to
allow only blocks of some groups, or `items` to allow only some blocks.

```php
$builder->add('content', BlockNodeType::class, [
    'item_groups' => ['content'],
]);
```

Create a migration for the new column. To render the blocks on the website,
see [rendering](/book/bundles/block-bundle/index).
