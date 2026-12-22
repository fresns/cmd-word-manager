<p align="center"><a href="https://pm.fresns.org/command-word/" target="_blank"><img src="https://assets.fresns.org/images/logos/fresns.png" width="300"></a></p>

<p align="center">
<img src="https://img.shields.io/badge/PHP-%5E8.0-blueviolet" alt="PHP">
<img src="https://img.shields.io/badge/Laravel-9.x%7C10.x%7C11.x%7C12.x%7C13.x-orange" alt="Laravel">
<img src="https://img.shields.io/badge/License-Apache--2.0-green" alt="License">
</p>

## About

Command word manager(in laravel) helps plugins(individual functional modules) to communicate with each other easily.

- Guide: [https://pm.fresns.org/command-word/](https://pm.fresns.org/command-word/)

## Sponsors

Fresns is an Apache-2.0-licensed open source project with its ongoing development made possible entirely by the support of these awesome backers. If you'd like to join them, please consider [sponsoring Fresns development](https://github.com/sponsors/fresns).

## Install

To install through Composer, run the following command:

```bash
composer require fresns/cmd-word-manager
```

## Using

### Create cmd word service providers

```bash
# Generate cmd word provider: /app/Providers/CmdWordServiceProvider.php
php artisan make:cmdword-provider FooBar
```

```bash
# Generate a cmd word provider for the specified name or directory
php artisan make:cmdword-provider {fskey} {name?} {--path=}

# path directory: /demo/FooBar/Providers/CmdWordServiceProvider.php
php artisan make:cmdword-provider FooBar --path=Demo
```

### Registered service providers

Add the generated command word service provider.

- `App\Providers\CmdWordServiceProvider::class`
- or
- `Demo\FooBar\Providers\CmdWordServiceProvider::class`

Laravel 11 and later: `/bootstrap/providers.php`

```php
<?php

return [
    App\Providers\AppServiceProvider::class,
    App\Providers\CmdWordServiceProvider::class,
];
```

Laravel 9 and 10: the `providers` key value of the `/config/app.php` file

```php
<?php

return [
    <...>
    'providers' => [
        <...>
        App\Providers\CmdWordServiceProvider::class,
    ],
    <...>
];
```

### Mapping command word

In the properties of the command word provider file `/app/Providers/CmdWordServiceProvider.php`, in `$cmdWordsMap`, add the command word mapping config.

```php
<?php

namespace App\Providers;

use Fresns\CmdWordManager\Contracts\CmdWordProviderContract;
use Fresns\CmdWordManager\Traits\CmdWordProviderTrait;
use Illuminate\Support\ServiceProvider;
use Plugins\BarBaz\Models\TestModel;
use Plugins\BarBaz\Services\AWordService;
use Plugins\BarBaz\Services\BWordService;

class CmdWordServiceProvider extends ServiceProvider implements CmdWordProviderContract
{
    use CmdWordProviderTrait;

    protected $fsKeyName = 'FooBar';

    protected $cmdWordsMap = [
        ['word' => 'test', 'provider' => [AWordService::class, 'handleTest']],
        ['word' => 'staticTest', 'provider' => [BWordService::class, 'handleStaticTest']],
        ['word' => 'modelTest', 'provider' => [TestModel::class, 'handleModelTest']],
    ];

    public function register(): void
    {
        $this->registerCmdWordProvider();
    }
}
```

### Using cmd words

#### Request input

| Name | Description |
| --- | --- |
| `\FresnsCmdWord` | Cmd Word Facades |
| `FresnsEmail` | Requesting Object `fskey`, Not passing it (`plugin()`) or filling in `Fresns` means that the main program handles the request |
| `sendEmail` | Command word |
| `$wordBody` | Parameter list of command word parameters |

```php
// $parameter list = (parameter array);
$wordBody = [
    "email" => "Mail address",
    "title" => "Mail title",
    "content" => "Mail content"
];

// \facades::plugin('plugin name')->cmd word($parameter list): Define the contract for the return object
\FresnsCmdWord::plugin('FresnsEmail')->sendEmail($wordBody);
```

**Another way to write**

```php
\FresnsCmdWord::plugin('FresnsEmail')->sendEmail([
    "email" => "Mail address",
    "title" => "Mail title",
    "content" => "Mail content"
]);
```

#### Result output

| Name | Description |
| --- | --- |
| code | Status code |
| message | Status information |
| data | Output data |

```json
// Success
{
    "code": 0,
    "message": "ok",
    "data": {
        //Command word output data
    }
}

// Failure
{
    "code": 21001,
    "message": "Plugin does not exist",
    "data": {
        //Command word output data
    }
}
```

| Code | Message |
| --- | --- |
| 21000 | Unconfigured plugin |
| 21001 | Plugin does not exist |
| 21002 | Command word does not exist |
| 21003 | Command word unknown error |
| 21004 | Command word not responding |
| 21005 | Command word request parameter error |
| 21006 | Command word execution request error |
| 21007 | Command word response result is incorrect |
| 21008 | Data anomalies, queries not available or data duplication |
| 21009 | Execution anomalies, missing files or logging errors |
| 21010 | Command word function is disabled |
| 21011 | Incorrect command word configuration |

#### Result processing($fresnsResp)

If you are standardized to use command word return results, you can use Fresns Response to help you quickly handle the return of the request.

**Example:**

```php
$fresnsResp = \FresnsCmdWord::plugin('FresnsEmail')->sendEmail($wordBody);
```

**Handling abnormal situations**

```php
if ($fresnsResp->isErrorResponse()) {
    return $fresnsResp->getErrorResponse();
}
```

**Handling normal situations**

```php
$fresnsResp->getOrigin(); // Obtaining raw data(code+message+data)

$fresnsResp->getCode(); // Get code only
$fresnsResp->getMessage(); // Get only the message
$fresnsResp->getData(); // Get only the full amount of data
$fresnsResp->getData('user.nickname'); // Get only the parameters specified in data, for example: data.user.nickname

$fresnsResp->isSuccessResponse(); // Whether the request is successful, code is 0
$fresnsResp->isErrorResponse(); // Whether the request failed, code is not 0

$fresnsResp->getErrorResponse(); // Internal use returns raw data, API calls return JSON.
```

## Contributing

You can contribute in one of three ways:

1. File bug reports using the [issue tracker](https://github.com/fresns/cmd-word-manager/issues).
2. Answer questions or fix bugs on the [issue tracker](https://github.com/fresns/cmd-word-manager/issues).
3. Contribute new features or update the wiki.

*The code contribution process is not very formal. You just need to make sure that you follow the PSR-0, PSR-1, and PSR-2 coding guidelines. Any new code contributions must be accompanied by unit tests where applicable.*

## License

Fresns Command Word Manager is open-sourced software licensed under the [Apache-2.0 license](https://github.com/fresns/cmd-word-manager/blob/main/LICENSE).
