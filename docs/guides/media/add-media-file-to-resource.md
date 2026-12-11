## Add media file to a resource

The `File` entity of the `EnhavoMediaBundle` handles uploaded files like
images or documents. In this guide we add a picture and a gallery to a
product.

### Single file

Add a `ManyToOne` relation to the `FileInterface`.

```php
use Enhavo\Bundle\MediaBundle\Model\FileInterface;

#[ORM\ManyToOne(targetEntity: FileInterface::class, cascade: ['persist', 'refresh'])]
#[ORM\JoinColumn(onDelete: 'SET NULL')]
private ?FileInterface $picture = null;

public function getPicture(): ?FileInterface
{
    return $this->picture;
}

public function setPicture(?FileInterface $picture): void
{
    $this->picture = $picture;
}
```

In the form use the `MediaType` with `multiple` set to `false`.

```php
use Enhavo\Bundle\MediaBundle\Form\Type\MediaType;

$builder->add('picture', MediaType::class, [
    'label' => 'Picture',
    'multiple' => false,
]);
```

### Multiple files

For multiple files, use a `ManyToMany` relation with its own join table. Add
`onDelete: 'CASCADE'` to the join columns, so the entries are removed if the
product or the file is deleted.

::: warning Note
Don't use a `OneToMany` relation! It would add a foreign key column to the
file table and every entity using files would add another one.
:::

```php
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Enhavo\Bundle\MediaBundle\Model\FileInterface;

#[ORM\ManyToMany(targetEntity: FileInterface::class, cascade: ['persist', 'refresh', 'remove'])]
#[ORM\JoinTable(name: 'app_product_gallery')]
#[ORM\JoinColumn(name: 'product_id', referencedColumnName: 'id', onDelete: 'CASCADE')]
#[ORM\InverseJoinColumn(name: 'file_id', referencedColumnName: 'id', onDelete: 'CASCADE')]
#[ORM\OrderBy(['order' => 'ASC'])]
private Collection $gallery;

public function __construct()
{
    $this->gallery = new ArrayCollection();
}

public function getGallery(): Collection
{
    return $this->gallery;
}

public function addGallery(FileInterface $file): void
{
    $this->gallery->add($file);
}

public function removeGallery(FileInterface $file): void
{
    $this->gallery->removeElement($file);
}
```

`multiple` is `true` by default, so you don't need to set it.

```php
$builder->add('gallery', MediaType::class, [
    'label' => 'Gallery',
]);
```

### Configure the form

The `MediaType` uses the `default` configuration, which defines e.g. the
actions for each file and the fields for additional information like the
alt text. You can change the configuration or add your own and use it with
the `config` option. See [form type](/book/bundles/media-bundle/index) for
all options.
