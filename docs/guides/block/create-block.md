## Create block

Blocks are the building parts of the content, e.g. a text, a picture or a
gallery. The user can combine them freely in the admin. A block consists of:

- an **entity** with the data of the block
- a **form type** to edit the block in the admin
- a **template** to render the block on the website
- a **block type**, that connects these parts

### Use make command

The fastest way to create a block is the maker command. It asks you for the
name and creates all files.

```bash
$ bin/console make:enhavo:block

 What is the name of the bundle or namespace? (Press return for 'App')
 >

 What is the name the block should have (Including 'Block' postfix; Directories allowed, e.g. 'MyDir/AcmeBlock')?
 > QuoteBlock

 Create block type? [no/yes] (Press return for 'no'
 > yes
```

With a yaml file you can also define the properties of the block, see
[block configuration](/book/bundles/block-bundle/index) and the
[make reference](/reference/make/block).

```bash
$ bin/console make:enhavo:block -p config/blocks/QuoteBlock.yaml
```

### Create entity

A block entity extends `AbstractBlock`. The properties need the serialization
group `endpoint.block`, otherwise they are not passed to the template.

```php
<?php
// src/Entity/Block/QuoteBlock.php

namespace App\Entity\Block;

use Doctrine\ORM\Mapping as ORM;
use Enhavo\Bundle\BlockBundle\Entity\AbstractBlock;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity]
#[ORM\Table(name: 'app_block_quote')]
class QuoteBlock extends AbstractBlock
{
    #[ORM\Column(type: 'text', nullable: true)]
    #[Groups(['endpoint.block'])]
    private ?string $text = null;

    #[ORM\Column(type: 'string', nullable: true)]
    #[Groups(['endpoint.block'])]
    private ?string $author = null;

    // ... getter and setter
}
```

### Create form

```php
<?php
// src/Form/Type/Block/QuoteBlockType.php

namespace App\Form\Type\Block;

use App\Entity\Block\QuoteBlock;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class QuoteBlockType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('text', TextareaType::class, [
            'label' => 'Quote',
        ]);

        $builder->add('author', TextType::class, [
            'label' => 'Author',
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => QuoteBlock::class,
        ]);
    }
}
```

### Create template

The block data is available in the variable `block`.

```twig
{# templates/theme/block/quote.html.twig #}
<blockquote class="block block-quote">
    <p>{{ block.text }}</p>
    {% if block.author %}
        <cite>{{ block.author }}</cite>
    {% endif %}
</blockquote>
```

### Create block type

The block type connects all parts. The name returned by `getName` is used in
the configuration.

```php
<?php
// src/Block/QuoteBlockType.php

namespace App\Block;

use App\Entity\Block\QuoteBlock;
use App\Form\Type\Block\QuoteBlockType as QuoteBlockFormType;
use Enhavo\Bundle\BlockBundle\Block\AbstractBlockType;
use Symfony\Component\OptionsResolver\OptionsResolver;

class QuoteBlockType extends AbstractBlockType
{
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'model' => QuoteBlock::class,
            'form' => QuoteBlockFormType::class,
            'template' => 'theme/block/quote.html.twig',
            'label' => 'Quote',
            'groups' => ['default', 'content'],
        ]);
    }

    public static function getName(): ?string
    {
        return 'quote';
    }
}
```

The block type is registered automatically, because `autoconfigure` is
enabled for all classes in `src`.

### Add configuration

Finally, add the block to the configuration, so it can be selected in the
admin, and create a migration for the new table.

```yaml
# config/packages/enhavo_block.yaml
enhavo_block:
    blocks:
        quote:
            type: quote
```

```bash
$ bin/console doctrine:migrations:diff
$ bin/console doctrine:migrations:migrate
```
