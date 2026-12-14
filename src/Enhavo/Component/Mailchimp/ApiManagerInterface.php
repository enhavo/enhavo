<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Component\Mailchimp;

use Enhavo\Component\Mailchimp\Exception\RequestException;

interface ApiManagerInterface
{
    /**
     * Checks that the API is reachable and the credentials are valid.
     *
     * @throws RequestException
     */
    public function ping(): array;

    /**
     * Returns all audiences (lists).
     *
     * @throws RequestException
     */
    public function getLists(array $query = []): array;

    /**
     * Returns a single audience (list).
     *
     * @throws RequestException
     */
    public function getList(string $listId): array;

    /**
     * Returns a list member or null if the member does not exist.
     *
     * @throws RequestException
     */
    public function getListMember(string $listId, string $email): ?array;

    /**
     * Adds a new member to a list.
     *
     * @throws RequestException
     */
    public function addListMember(string $listId, array $data): array;

    /**
     * Adds or updates a list member.
     *
     * @throws RequestException
     */
    public function setListMember(string $listId, string $email, array $data): array;

    /**
     * Updates an existing list member.
     *
     * @throws RequestException
     */
    public function updateListMember(string $listId, string $email, array $data): array;

    /**
     * Archives a list member.
     *
     * @throws RequestException
     */
    public function archiveListMember(string $listId, string $email): void;

    /**
     * Permanently deletes a list member.
     *
     * @throws RequestException
     */
    public function deleteListMemberPermanent(string $listId, string $email): void;

    /**
     * Sends a request to the API and returns the decoded response.
     *
     * @throws RequestException
     */
    public function request(string $method, string $path, array $data = [], array $query = []): ?array;
}
