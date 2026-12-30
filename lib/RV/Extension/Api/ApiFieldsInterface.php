<?php

/*
+---------------------------------------------------------------------------+
| Revive Adserver                                                           |
| http://www.revive-adserver.com                                            |
|                                                                           |
| Copyright: See the COPYRIGHT.txt file.                                    |
| License: GPLv2 or later, see the LICENSE.txt file.                        |
+---------------------------------------------------------------------------+
*/

namespace RV\Extension\Api;

/**
 * The zone and banner types that can be set through the API: their components tell which fields
 * they need besides those of the core, and how to read, check and save them.
 *
 * The fields are the public properties of a class without constructor arguments:
 *  - their type is ?string, ?int, ?bool or ?ApiFile, null when they are not set;
 *  - their default value is the one of the new entities;
 *  - their rules are the constraints of symfony/validator. The clients are told about NotBlank
 *    (or NotNull, for booleans), Choice and the maximum Length, which should be in bytes, i.e.
 *    with Length::COUNT_BYTES, when it's the one of a column;
 *  - ApiDescription describes them to the clients.
 *
 * The objects passed to the methods have all the fields: those that were not sent have the
 * current value, or the default one when the entity is new or had another type.
 *
 * Types without fields can use ApiFieldsTrait.
 *
 * @template T of object
 */
interface ApiFieldsInterface
{
    /**
     * @return class-string<T>
     */
    public function getApiFieldsClass(): string;

    /**
     * The current values, by field name. It's also called for lists, so it should avoid queries.
     * Files are arrays with their "filename"
     *
     * @param array<string, mixed> $aEntity The row of the zones or banners table
     *
     * @return array<string, mixed>
     */
    public function readApiFields(array $aEntity): array;

    /**
     * Checks what the constraints can't, e.g. what depends on the rest of the entity
     *
     * @param T                    $fields
     * @param array<string, mixed> $aEntity The row that is going to be saved
     *
     * @return array<string, string> The errors by field name
     */
    public function validateApiFields(object $fields, array $aEntity): array;

    /**
     * Called with valid values before the entity is saved, to change its row
     *
     * @param T                    $fields
     * @param array<string, mixed> $aEntity
     *
     * @throws \RuntimeException When it can't be saved: the message is sent to the client
     */
    public function prepareApiFields(object $fields, array &$aEntity): void;

    /**
     * Called after the entity is saved, e.g. to save the plugin's own tables
     *
     * @param int $id     The ID of the zone or banner
     * @param T   $fields
     *
     * @throws \RuntimeException When it can't be saved: the message is sent to the client
     */
    public function saveApiFields(int $id, object $fields): void;
}
