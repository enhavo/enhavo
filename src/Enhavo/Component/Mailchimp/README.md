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

**Create a client**

```php
use Enhavo\Component\Mailchimp\Client\MailchimpClient;
use Symfony\Component\HttpClient\HttpClient;

// Pass any Symfony HTTP client, e.g. the "http_client" service.
// The server prefix (e.g. "us6") is read from the API key
$client = new MailchimpClient(HttpClient::create(), '<API_KEY>');

// or pass the server and a logger
$client = new MailchimpClient($httpClient, '<API_KEY>', 'us6', $logger);

$client->ping();
```

**Add or update a list member**

```php
$client->setListMember('<LIST_ID>', '<EMAIL>', [
    'email_address' => '<EMAIL>',
    'status_if_new' => 'subscribed',
]);
```

**Get a list member**

```php
$member = $client->getListMember('<LIST_ID>', '<EMAIL>');

if (null === $member) {
    // member does not exist
}
```

**Any other endpoint**

```php
$client->request('GET', 'lists/<LIST_ID>/merge-fields');
```

Failed requests throw `Enhavo\Component\Mailchimp\Exception\RequestException`, with the HTTP status as code and the decoded error in `$exception->response`.
