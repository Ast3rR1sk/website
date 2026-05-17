<?php

function db_validate_query(array $query): void
{
    if (empty($query['sql']) || !is_string($query['sql'])) {
        throw new InvalidArgumentException('Query SQL must be a non-empty string.');
    }

    if (!isset($query['types'])) {
        $query['types'] = '';
    }

    if (!isset($query['params'])) {
        $query['params'] = [];
    }

    if (!is_string($query['types']) || !is_array($query['params'])) {
        throw new InvalidArgumentException('Query types must be a string and params must be an array.');
    }

    if (strlen($query['types']) !== count($query['params'])) {
        throw new InvalidArgumentException('Number of types must match number of params.');
    }
}

function db_bind_params(mysqli_stmt $stmt, string $types, array $params): bool
{
    if ($types === '') {
        return true;
    }

    $bindParams = [];
    $bindParams[] = $types;

    foreach ($params as $key => $value) {
        $bindParams[] = &$params[$key];
    }

    return $stmt->bind_param(...$bindParams);
}

function db_transactional_queries(mysqli $conn, array $queries, array $auditData): array
{
    if (!$conn->begin_transaction()) {
        return [
            'success' => false,
            'error' => 'Failed to start transaction: ' . $conn->error
        ];
    }

    try {
        $lastAffectedRows = 0;

        foreach ($queries as $query) {
            db_validate_query($query);

            $stmt = $conn->prepare($query['sql']);
            if (!$stmt) {
                throw new RuntimeException('Prepare failed: ' . $conn->error);
            }

            if (!db_bind_params($stmt, $query['types'], $query['params'])) {
                throw new RuntimeException('Bind failed: ' . $stmt->error);
            }

            if (!$stmt->execute()) {
                throw new RuntimeException('Execute failed: ' . $stmt->error);
            }

            $lastAffectedRows = $stmt->affected_rows;
            $stmt->close();
        }

        $actorType = $auditData['actor_type'] ?? '';
        $actorId = isset($auditData['actor_id']) ? (int)$auditData['actor_id'] : null;
        $actionType = $auditData['action_type'] ?? '';
        $actionDescription = $auditData['action_description'] ?? null;
        $affectedTable = $auditData['affected_table'] ?? null;
        $affectedRecordId = isset($auditData['affected_record_id']) ? (int)$auditData['affected_record_id'] : null;

        $auditFields = [
            'OwnerID' => null,
            'AdminID' => null,
            'OfficerID' => null,
        ];

        switch ($actorType) {
            case 'owner':
                $auditFields['OwnerID'] = $actorId;
                break;
            case 'admin':
                $auditFields['AdminID'] = $actorId;
                break;
            case 'officer':
                $auditFields['OfficerID'] = $actorId;
                break;
            default:
                throw new RuntimeException('Invalid actor type for audit log.');
        }

        $auditSql = 'INSERT INTO tblauditlog (OwnerID, AdminID, OfficerID, ActionType, ActionDescription, AffectedTable, AffectedRecordID) VALUES (?, ?, ?, ?, ?, ?, ?)';
        $auditStmt = $conn->prepare($auditSql);
        if (!$auditStmt) {
            throw new RuntimeException('Audit prepare failed: ' . $conn->error);
        }

        if (!$auditStmt->bind_param(
            'iiisssi',
            $auditFields['OwnerID'],
            $auditFields['AdminID'],
            $auditFields['OfficerID'],
            $actionType,
            $actionDescription,
            $affectedTable,
            $affectedRecordId
        )) {
            throw new RuntimeException('Audit bind failed: ' . $auditStmt->error);
        }

        if (!$auditStmt->execute()) {
            throw new RuntimeException('Audit execute failed: ' . $auditStmt->error);
        }

        $auditStmt->close();
        $conn->commit();

        return [
            'success' => true,
            'affected_rows' => $lastAffectedRows
        ];
    } catch (Throwable $e) {
        $conn->rollback();
        return [
            'success' => false,
            'error' => $e->getMessage()
        ];
    }
}
