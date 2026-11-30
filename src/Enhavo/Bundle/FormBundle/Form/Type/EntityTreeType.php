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

use Enhavo\Bundle\FormBundle\Form\Helper\EntityTreeChoiceBuilder;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\OptionsResolver;

class EntityTreeType extends AbstractType
{
    public function buildView(FormView $view, FormInterface $form, array $options): void
    {
        $choices = $view->vars['choices'];
        $builder = new EntityTreeChoiceBuilder($options['parent_property']);
        $builder->build($choices);
        $view->vars['choice_tree_builder'] = $builder;
        $view->vars['children_container_class'] = $options['children_container_class'];
    }

    public function finishView(FormView $view, FormInterface $form, array $options): void
    {
        $builder = $view->vars['choice_tree_builder'];
        if ($builder instanceof EntityTreeChoiceBuilder) {
            $builder->map($view);
        }
        if (!$options['expanded']) {
            $view->vars['choices'] = $builder->getChoiceViews();
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'parent_property' => 'parent',
            'children_container_class' => 'entity-tree-children',
            'count' => false,
        ]);
    }

    public function getBlockPrefix(): string
    {
        return 'entity_tree';
    }

    public function getParent(): ?string
    {
        return EntityType::class;
    }
}
