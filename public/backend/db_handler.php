<?php

/**
 * db_handler.php
 *
 * Helper functions for database operations and transactional workflows.
 *
 * Exported functions:
 * - `db_validate_query(array $query): void` — ensure query shape is valid.
 * - `db_transactional_queries(PDO $pdo, array $queries, array $auditData): array`
 *    — run multiple queries inside a transaction and write an audit log.
 */

/**
 * Validate query structure
 */
function db_validate_query(array $query): void
{
    if (empty($query['sql']) || !is_string($query['sql'])) {
        throw new InvalidArgumentException('Query SQL must be a non-empty string.');
    }

    if (!isset($query['params'])) {
        $query['params'] = [];
    }

    if (!is_array($query['params'])) {
        throw new InvalidArgumentException('Params must be an array.');
    }
}

/**
 * Execute multiple queries inside a PDO transaction + write audit log
 */
function db_transactional_queries(PDO $pdo, array $queries, array $auditData): array
{
    try {
        $pdo->beginTransaction();

        $lastAffectedRows = 0;

        foreach ($queries as $query) {
            db_validate_query($query);

            $stmt = $pdo->prepare($query['sql']);
            $stmt->execute($query['params']);

            $lastAffectedRows = $stmt->rowCount();
        }

        // Prepare audit fields
        $actorType = $auditData['actor_type'] ?? '';
        $actorId = $auditData['actor_id'] ?? null;

        $ownerID = null;
        $adminID = null;
        $officerID = null;

        if ($actorType === 'owner') {
            $ownerID = $actorId;
        } elseif ($actorType === 'admin') {
            $adminID = $actorId;
        } elseif ($actorType === 'officer') {
            $officerID = $actorId;
        } else {
            throw new RuntimeException('Invalid actor type for audit log.');
        }

        // Insert audit log
        $stmt = $pdo->prepare("
            INSERT INTO tblauditlog 
            (OwnerID, AdminID, OfficerID, ActionType, ActionDescription, AffectedTable, AffectedRecordID)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");

        $stmt->execute([
            $ownerID,
            $adminID,
            $officerID,
            $auditData['action_type'] ?? '',
            $auditData['action_description'] ?? '',
            $auditData['affected_table'] ?? null,
            $auditData['affected_record_id'] ?? null
        ]);

        $pdo->commit();

        return [
            'success' => true,
            'affected_rows' => $lastAffectedRows
        ];

    } catch (Throwable $e) {
        $pdo->rollBack();
        return [
            'success' => false,
            'error' => $e->getMessage()
        ];
    }
}
