![alt text](enhavo.svg "enhavo")
<br/>
<br/>


# Mailchimp Marketing API v3 client

A small client for the Mailchimp Marketing API v3, built on the Symfony HTTP client.

## Installation

```bash
composer require enhavo/mailchimp
```

## Usage

**Create an API manager**

```php
use Enhavo\Component\Mailchimp\ApiManager;

// The server prefix (e.g. "us6") is read from the API key
$apiManager = new ApiManager('<API_KEY>');

// or pass the server and your own HTTP client and logger
$apiManager = new ApiManager('<API_KEY>', 'us6', $httpClient, $logger);

$apiManager->ping();
```

**Add or update a list member**

```php
$apiManager->setListMember('<LIST_ID>', '<EMAIL>', [
    'email_address' => '<EMAIL>',
    'status_if_new' => 'subscribed',
]);
```

**Get a list member**

```php
$member = $apiManager->getListMember('<LIST_ID>', '<EMAIL>');

if (null === $member) {
    // member does not exist
}
```

**Any other endpoint**

```php
$apiManager->request('GET', 'lists/<LIST_ID>/merge-fields');
```

Failed requests throw `Enhavo\Component\Mailchimp\Exception\RequestException`, with the HTTP status as code and the decoded error in `$exception->response`.
