<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\TranslationBundle\Tests\Entity;

use Enhavo\Bundle\TranslationBundle\Entity\TranslationFile;
use Enhavo\Bundle\TranslationBundle\Tests\Mocks\TranslatableMock;
use PHPUnit\Framework\TestCase;

class TranslationFileTest extends TestCase
{
    public function testGettersSetters()
    {
        $translatable = new TranslatableMock();
        $translation = new TranslationFile();
        $translation->refId = 1;
        $translation->class = TranslatableMock::class;
        $translation->locale = '_de';
        $translation->property = '_prop';
        $translation->object = $translatable;
        $this->assertEquals(1, $translation->refId);
        $this->assertEquals(TranslatableMock::class, $translation->class);
        $this->assertEquals('_de', $translation->locale);
        $this->assertEquals('_prop', $translation->property);
        $this->assertEquals($translatable, $translation->object);
    }
}
