<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Component\Mailjet;

use Enhavo\Component\Mailjet\Exception\RequestException;

interface ApiManagerInterface
{
    public const LIST_ACTION_ADD_FORCE = 'addforce';
    public const LIST_ACTION_ADD_NO_FORCE = 'addnoforce';
    public const LIST_ACTION_REMOVE = 'remove';
    public const LIST_ACTION_UNSUBSCRIBE = 'unsub';

    /**
     * Creates a contact and returns its data.
     *
     * @throws RequestException
     */
    public function createContact(string $email, array $data = []): array;

    /**
     * Returns a contact by ID or email, or null if the contact does not exist.
     *
     * @throws RequestException
     */
    public function getContact(int|string $idOrEmail): ?array;

    /**
     * Returns the contact lists a contact is subscribed to.
     *
     * @throws RequestException
     */
    public function getContactLists(int|string $idOrEmail): array;

    /**
     * Manages the list subscriptions of a contact.
     *
     * @param array $lists list of ['ListID' => ..., 'Action' => ...]
     *
     * @throws RequestException
     */
    public function manageContactLists(int|string $idOrEmail, array $lists): array;

    /**
     * Adds a contact to a list.
     *
     * @throws RequestException
     */
    public function addContactToList(int|string $idOrEmail, int|string $listId, string $action = self::LIST_ACTION_ADD_NO_FORCE): array;

    /**
     * Removes a contact from a list.
     *
     * @throws RequestException
     */
    public function removeContactFromList(int|string $idOrEmail, int|string $listId): array;

    /**
     * Returns all contact lists.
     *
     * @throws RequestException
     */
    public function getLists(array $query = []): array;

    /**
     * Deletes a contact permanently (GDPR delete).
     *
     * @throws RequestException
     */
    public function deleteContact(int|string $id): void;

    /**
     * Sends a request to the API and returns the decoded response.
     *
     * @param string $path path relative to the endpoint, e.g. "v3/REST/contact"
     *
     * @throws RequestException
     */
    public function request(string $method, string $path, array $data = [], array $query = []): ?array;
}
