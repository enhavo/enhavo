<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\MediaBundle\Model;

class FilterSetting
{
    /**
     * @var string filter type
     */
    public $type;

    /**
     * @var array
     */
    public $settings = [];

    public function getSetting($name, $default = null)
    {
        if (isset($this->settings[$name])) {
            return $this->settings[$name];
        }

        return $default;
    }

    public function setSetting($name, $value)
    {
        $this->settings[$name] = $value;
    }

    public function hasSetting($name)
    {
        return isset($this->settings[$name]);
    }
}
