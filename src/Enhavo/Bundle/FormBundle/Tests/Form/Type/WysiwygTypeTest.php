<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\FormBundle\Tests\Form\Type;

use Enhavo\Bundle\ApiBundle\Documentation\Model\Documentation;
use Enhavo\Bundle\FormBundle\Form\Type\WysiwygType;
use Symfony\Component\Form\PreloadedExtension;
use Symfony\Component\Form\Test\TypeTestCase;

class WysiwygTypeTest extends TypeTestCase
{
    protected function getExtensions(): array
    {
        $type = new WysiwygType('entrypoint', 'build');

        return [
            new PreloadedExtension([$type], []),
        ];
    }

    public function testSubmitValidData()
    {
        $form = $this->factory->create(WysiwygType::class);

        $form->setData('old text');
        $form->submit('new text');
        $this->assertEquals('new text', $form->getData());
    }

    public function testDescribe()
    {
        $type = new WysiwygType('entrypoint', 'build');
        $documentation = new Documentation();
        $type->describe([], $type, $documentation->components()->schema('Text'));

        $this->assertEquals(['type' => 'string', 'contentMediaType' => 'text/html'], $documentation->getOutput()['components']['schemas']['Text']);
    }

    //    public function testEditorCssData()
    //    {
    //        $form = $this->factory->create(WysiwygType::class);
    //        $formView = $form->createView();
    //        $this->assertEquals('file1', $formView->vars['editor_css'][0]);
    //        $this->assertEquals('file2', $formView->vars['editor_css'][1]);
    //    }
}
