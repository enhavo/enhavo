## Extend block

Sometimes a block from enhavo doesn't have all the properties you need. You
can extend it with single table inheritance, like any other entity.

### Create custom block

```php
<?php
// src/Entity/Block/TextBlock.php

namespace App\Entity\Block;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity]
class TextBlock extends \Enhavo\Bundle\BlockBundle\Model\Block\TextBlock
{
    #[ORM\Column(type: 'string', nullable: true)]
    #[Groups(['endpoint.block'])]
    private ?string $anchor = null;

    // ... getter and setter
}
```

### Extend doctrine

Tell the `EnhavoDoctrineExtensionBundle` which class you extend.

```yaml
# config/packages/enhavo_doctrine_extension.yaml
enhavo_doctrine_extension:
    metadata:
        App\Entity\Block\TextBlock:
            extends: Enhavo\Bundle\BlockBundle\Model\Block\TextBlock
            discrName: 'app'
```

### Extend the form

Create a form type with the original form as parent, so you only need to add
your new fields.

```php
<?php
// src/Form/Type/Block/TextBlockType.php

namespace App\Form\Type\Block;

use App\Entity\Block\TextBlock;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class TextBlockType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('anchor', TextType::class, [
            'label' => 'Anchor',
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => TextBlock::class,
        ]);
    }

    public function getParent(): string
    {
        return \Enhavo\Bundle\BlockBundle\Form\Type\TextBlockType::class;
    }
}
```

### Change block configuration

Use your classes in the block configuration. All options of the block type
can be overwritten here.

```yaml
# config/packages/enhavo_block.yaml
enhavo_block:
    blocks:
        text:
            type: text
            model: App\Entity\Block\TextBlock
            form: App\Form\Type\Block\TextBlockType
```
