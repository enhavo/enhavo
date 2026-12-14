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

**Create an API manager**

```php
use Enhavo\Component\Mailjet\ApiManager;

$apiManager = new ApiManager('<API_KEY>', '<API_SECRET>');

// or pass your own HTTP client and logger
$apiManager = new ApiManager('<API_KEY>', '<API_SECRET>', $httpClient, $logger);
```

**Create a contact and add it to a list**

```php
$contact = $apiManager->createContact('<EMAIL>');

$apiManager->addContactToList($contact['ID'], '<LIST_ID>');
```

**Get a contact by ID or email**

```php
$contact = $apiManager->getContact('<EMAIL>');

if (null === $contact) {
    // contact does not exist
}
```

**Remove a contact from a list, or delete it (GDPR)**

```php
$apiManager->removeContactFromList('<CONTACT_ID>', '<LIST_ID>');

$apiManager->deleteContact('<CONTACT_ID>');
```

**Any other endpoint**

```php
$apiManager->request('GET', 'v3/REST/contactmetadata');
```

Failed requests throw `Enhavo\Component\Mailjet\Exception\RequestException`, with the HTTP status as code and the decoded error in `$exception->response`.
