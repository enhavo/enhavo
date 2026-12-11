## Add new setting

Settings are values that an admin user can change, but that are not part of a
resource, e.g. the phone number in the footer of your website. You define
them in `config/packages/enhavo_setting.yaml`. Each setting has a unique key
and a type.

```yaml
# config/packages/enhavo_setting.yaml
enhavo_setting:
    settings:
        company.phone:
            type: string
            label: Phone
            group: company
        company.address:
            type: text
            label: Address
            group: company
        company.logo:
            type: media
            label: Logo
            group: company
        shop.open:
            type: boolean
            label: Shop is open
            default: true
```

After you added a setting, it must be created in the database once. Run the
init command, which creates all missing settings:

```bash
$ bin/console enhavo:init
```

### Options

All setting types have these options:

| Option               | Description                                              |
|----------------------|----------------------------------------------------------|
| `label`              | The label in the admin, the key is used if not set       |
| `translation_domain` | Translation domain for the label                         |
| `group`              | Settings with the same group are shown together           |
| `default`            | Initial value, when the setting is created               |

### Types

| Type       | Description                                                    |
|------------|----------------------------------------------------------------|
| `string`   | Single line text                                               |
| `text`     | Multi line text, use the option `wysiwyg: true` for an editor  |
| `boolean`  | Yes or no                                                      |
| `integer`  | Integer number                                                 |
| `float`    | Float number                                                   |
| `currency` | Amount of money                                                |
| `datetime` | Date with time                                                 |
| `media`    | A file, use the option `multiple: true` for multiple files     |
| `entity`   | A reference to an entity, set the entity with the option `class` |

### Use setting

In twig, use the function `setting` with the key.

```twig
<a href="tel:{{ setting('company.phone') }}">{{ setting('company.phone') }}</a>
```

In PHP, use the `SettingManager` service.

```php
use Enhavo\Bundle\SettingBundle\Setting\SettingManager;

class FooterService
{
    public function __construct(
        private readonly SettingManager $settingManager,
    ) {
    }

    public function getPhone(): ?string
    {
        return $this->settingManager->getValue('company.phone');
    }
}
```

### Add to menu

The settings are edited in the admin under the menu entry of type `setting`.
To show only the settings of one group, use the `group` option. So you can
add a menu entry for each group.

```yaml
# config/packages/enhavo_app.yaml
enhavo_app:
    menu:
        company:
            type: setting
            label: Company
            group: company
```
