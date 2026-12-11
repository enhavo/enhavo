## Add contact form

The `EnhavoContactBundle` sends the data of a form as email to a recipient,
and optionally a confirmation to the sender. It comes with a default form,
that has the fields `email`, `firstName`, `lastName` and `message`.

In this guide we create our own contact form with a phone number.

### Create a model

Create a model with all fields of your form. Extend the base contact model,
or implement the `ContactInterface`.

```php
<?php
// src/Model/Contact.php

namespace App\Model;

use Enhavo\Bundle\ContactBundle\Model\Contact as BaseContact;
use Symfony\Component\Validator\Constraints as Assert;

class Contact extends BaseContact
{
    #[Assert\NotBlank]
    private ?string $phone = null;

    public function getPhone(): ?string
    {
        return $this->phone;
    }

    public function setPhone(?string $phone): void
    {
        $this->phone = $phone;
    }
}
```

The model is not stored in the database, so you don't need any doctrine
mapping.

### Create a form type

Extend the default form type and add your fields.

```php
<?php
// src/Form/Type/ContactType.php

namespace App\Form\Type;

use App\Model\Contact;
use Enhavo\Bundle\ContactBundle\Form\Type\ContactFormType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ContactType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('phone', TelType::class, [
            'label' => 'Phone',
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Contact::class,
        ]);
    }

    public function getParent(): string
    {
        return ContactFormType::class;
    }
}
```

### Add to configuration

Define your form under `enhavo_contact.forms`. The key, here `callback`, is
used in the url of the form.

```yaml
# config/packages/enhavo_contact.yaml
enhavo_contact:
    forms:
        callback:
            model: App\Model\Contact
            form: App\Form\Type\ContactType
            label: Callback
            template:
                submit: theme/contact/callback/submit.html.twig
                finish: theme/contact/callback/finish.html.twig
            recipient:
                template: mail/contact/callback/recipient.html.twig
                subject: New callback request
                to: info@example.com
            confirm:
                enable: true
                template: mail/contact/callback/confirm.html.twig
                subject: We will call you back
```

If you leave out `from` and `to`, the defaults of the mailer configuration
`enhavo_app.mailer.defaults` are used.

### Create templates

The form is submitted to the route `enhavo_contact_submit` with your key. If
the form is valid, the mails are sent and the user is redirected to the
`finish` template. Otherwise the `submit` template is shown again with the
errors.

```twig
{# templates/theme/contact/callback/submit.html.twig #}
{% extends 'theme/base.html.twig' %}

{% block main %}
    <form action="{{ path('enhavo_contact_submit', {key: 'callback'}) }}" method="post">
        {{ form_row(form.firstName) }}
        {{ form_row(form.lastName) }}
        {{ form_row(form.email) }}
        {{ form_row(form.phone) }}
        {{ form_row(form.message) }}
        {{ form_rest(form) }}
        <button type="submit">Send</button>
    </form>
{% endblock %}
```

In the mail templates, the submitted data is available as `resource`.

```twig
{# templates/mail/contact/callback/recipient.html.twig #}
New callback request!

Name: {{ resource.firstName }} {{ resource.lastName }}
E-Mail: {{ resource.email }}
Phone: {{ resource.phone }}
Message: {{ resource.message }}
```

The form is also available at `/contact/callback/submit`. To show it inside
your content, add the `contact` block to the block configuration, so the
editor can select the form in a block.
