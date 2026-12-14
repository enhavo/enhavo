![alt text](enhavo.svg "enhavo")
<br/>
<br/>


# CleverReach REST API v3 client

This library makes it easy to interact with the CleverReach REST API v3.

## Installation

```bash
composer require enhavo/cleverreach
```

## Usage

**Create a client**

```php
use Enhavo\Component\CleverReach\Client\CleverReachClient;
use Symfony\Component\HttpClient\HttpClient;

// Pass any Symfony HTTP client, e.g. the "http_client" service
$client = new CleverReachClient(HttpClient::create());

// Authorize your app by credentials
$client->authorize('<CLIENT_ID>', '<CLIENT_SECRET>');
```

**Create an inactive subscriber**

```php
$response = $client->createSubscriber(
    '<EMAIL>',
    '<GROUP_ID>',
    false, // not activated
    [
        'salutation' => 'Mr.',
        'firstname' => 'John',
        'lastname' => 'Doe',
    ]
);

if (isset($response['id'])) {
    // ...
}
```

**Trigger Double-Opt-In email for an inactive subscriber**

```php
$response = $client->triggerDoubleOptInEmail('<EMAIL>', '<FORM_ID>');

if (isset($response['success'])) {
    // ...
}
```

**Trigger Double-Opt-Out email for an active subscriber**

```php
$response = $client->triggerDoubleOptOutEmail('<EMAIL>', '<FORM_ID>');

if (isset($response['success'])) {
    // ...
}
```

**Get subscriber**

```php
$response = $client->getSubscriber('<EMAIL>', '<GROUP_ID>');

if (isset($response['id'])) {
    // ...
}
```

**Set active status of a subscriber**

```php
$response = $client->setSubscriberStatus('<EMAIL>', '<GROUP_ID>', '<TRUE_OR_FALSE>');

if (true === $response) {
    // ...
}
```

**Delete subscriber**

```php
$response = $client->deleteSubscriber('<EMAIL>', '<GROUP_ID>');

if (true === $response) {
    // ...
}
```
