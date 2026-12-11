## Create Form

To edit products in the admin, we need a form. The form maps the
properties of our `Product` to input fields. When the user submits it,
the data is validated and written back to the entity.

### Creating a Form Type

Form types live in `src/Form/Type`.

```php
<?php
// src/Form/Type/ProductType.php

namespace App\Form\Type;

use App\Entity\Product;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ProductType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, [
                'label' => 'Title',
            ])
            ->add('price', MoneyType::class, [
                'label' => 'Price',
                'currency' => 'USD',
                'divisor' => 100,
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Product::class,
        ]);
    }
}
```

For each property of the `Product` we add a field to the builder. The
second argument is the form type, which decides how the field is
rendered. The third argument is an array of options for this type, e.g.
the `label`.

For the price we use the `MoneyType`. Because we store the price in
cents, we set `divisor` to `100`. The user enters `1.78` and the entity
gets `178`.

The `data_class` option tells the form which class holds the data.

Symfony comes with many [built-in form types](https://symfony.com/doc/current/reference/forms/types.html),
and enhavo adds more of its own, e.g. for media, wysiwyg editors or
blocks. Have a look at the [form reference](/reference/form/index).

### Service Registration

There is nothing more to do. The skeleton registers all classes in `src`
as services with `autoconfigure` enabled, so Symfony recognizes the
`ProductType` as form type automatically.

In the next chapter we connect the entity, repository and form to an
enhavo resource and add it to the admin.
