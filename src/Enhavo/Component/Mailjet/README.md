![alt text](enhavo.svg "enhavo")
<br/>
<br/>


# Mailjet API client

A small client for the Mailjet contact API, built on the Symfony HTTP client.

## Installation

```bash
composer require enhavo/mailjet
```

## Usage

**Create a client**

```php
use Enhavo\Component\Mailjet\Client\MailjetClient;
use Symfony\Component\HttpClient\HttpClient;

// Pass any Symfony HTTP client, e.g. the "http_client" service
$client = new MailjetClient(HttpClient::create(), '<API_KEY>', '<API_SECRET>');

// optionally with a logger
$client = new MailjetClient($httpClient, '<API_KEY>', '<API_SECRET>', $logger);
```

**Create a contact and add it to a list**

```php
$contact = $client->createContact('<EMAIL>');

$client->addContactToList($contact['ID'], '<LIST_ID>');
```

**Get a contact by ID or email**

```php
$contact = $client->getContact('<EMAIL>');

if (null === $contact) {
    // contact does not exist
}
```

**Remove a contact from a list, or delete it (GDPR)**

```php
$client->removeContactFromList('<CONTACT_ID>', '<LIST_ID>');

$client->deleteContact('<CONTACT_ID>');
```

**Any other endpoint**

```php
$client->request('GET', 'v3/REST/contactmetadata');
```

Failed requests throw `Enhavo\Component\Mailjet\Exception\RequestException`, with the HTTP status as code and the decoded error in `$exception->response`.
