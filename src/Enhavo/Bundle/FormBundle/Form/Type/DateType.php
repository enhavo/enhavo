<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\FormBundle\Form\Type;

use Enhavo\Bundle\ApiBundle\Documentation\Model\Schema;
use Enhavo\Bundle\ResourceBundle\Form\FormTypeDescribeAwareInterface;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormTypeInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\OptionsResolver;

class DateType extends AbstractType implements FormTypeDescribeAwareInterface
{
    /**
     * @var array|null
     */
    private $defaultDateTimePickerConfig;

    /**
     * @param string $defaultDateTimePickerConfig
     */
    public function __construct($defaultDateTimePickerConfig)
    {
        $this->defaultDateTimePickerConfig = $defaultDateTimePickerConfig;
    }

    public function buildView(FormView $view, FormInterface $form, array $options): void
    {
        if (array_key_exists('data-date-picker', $options['attr'])) {
            $view->vars['attr']['data-date-picker'] = $options['config'];
        }
        if (!$options['allow_typing']) {
            $view->vars['attr']['readonly'] = 'readonly';
        }
        $view->vars['allowClear'] = $options['allow_clear'];
    }

    public function getBlockPrefix(): string
    {
        return 'enhavo_date';
    }

    public function getParent(): ?string
    {
        return \Symfony\Component\Form\Extension\Core\Type\DateType::class;
    }

    /**
     * Configures the options for this type.
     *
     * @param OptionsResolver $resolver the resolver for the options
     */
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'widget' => 'single_text',
            'format' => 'dd.MM.yyyy',
            'html5' => false,
            'config' => $this->defaultDateTimePickerConfig,
            'allow_typing' => false,
            'allow_clear' => false,
            'locale' => 'de',
            'attr' => [
                'data-date-picker' => null,
                'autocomplete' => 'off',
            ],
        ]);
    }

    public function describe($options, FormTypeInterface $form, Schema $schema)
    {
        // the ICU pattern of the form is no JSON schema format
        $schema->string()->description(sprintf('Format: %s', $options['format']));
    }
}
