<?php
/**
 * Record helpers — shared scope + list queries for the pages built 2026-12-07.
 *
 * Every query here uses prepared statements on the canonical schema
 * (db/updated_rebuild_database.sql): persons.first_name, account, real PKs
 * (birth_id / death_id / marriage_id / divorce_id). Scope rules, applied
 * identically everywhere:
 *   admin        — everything
 *   town_admin   — only their town_id
 *   kebele_admin — only their kebele_id
 *   resident     — only records they registered (registered_by) or are the
 *                  subject of (via persons.created_by = their account id,
 *                  the same link resident_dashboard.php uses)
 */

function cvrs_record_types() {
    return [
        'birth' => ['label' => 'Birth', 'table' => 'birth_records', 'pk' => 'birth_id',
                    'view' => 'view_birth_record.php', 'event_date' => 'date_of_birth',
                    'place' => 'place_of_birth'],
        'death' => ['label' => 'Death', 'table' => 'death_records', 'pk' => 'death_id',
                    'view' => 'view_death_record.php', 'event_date' => 'date_of_death',
                    'place' => 'place_of_death'],
        'marriage' => ['label' => 'Marriage', 'table' => 'marriage_records', 'pk' => 'marriage_id',
                       'view' => 'view_marriage_record.php', 'event_date' => 'date_of_marriage',
                       'place' => 'place_of_marriage'],
        'divorce' => ['label' => 'Divorce', 'table' => 'divorce_records', 'pk' => 'divorce_id',
                      'view' => 'view_divorce_record.php', 'event_date' => 'date_of_divorce',
                      'place' => 'place_of_divorce'],
    ];
}

/** Staff scope condition for a record-table alias; appends params. Admin: none. */
function cvrs_scope_condition($session, $alias, &$params) {
    if ($session->isKebeleAdmin()) {
        $params[] = $session->getKebeleId();
        return "$alias.kebele_id = ?";
    }
    if ($session->isTownAdmin()) {
        $params[] = $session->getTownId();
        return "$alias.town_id = ?";
    }
    return '';
}

/** The persons row linked to a resident account (persons.created_by), or null. */
function cvrs_person_id_for_user($db, $user_id) {
    $row = $db->getRecord(
        "SELECT person_id FROM persons WHERE created_by = ? ORDER BY person_id ASC LIMIT 1",
        [$user_id]);
    return $row ? (int)$row['person_id'] : null;
}

/**
 * List records of one type, scoped to the caller.
 * $status: null (all) or 'Pending'/'Verified'/'Approved'/'Rejected'.
 * $resident_only: restrict to the resident's own records (registered_by or subject).
 * Returns rows: pk, registration_number, name_display, event_date, place,
 * registration_date, status, kebele_name, town_name.
 */
function cvrs_list_records($db, $session, $type, $status = null, $search = '', $resident_only = false) {
    $types = cvrs_record_types();
    if (!isset($types[$type])) return [];
    $cfg = $types[$type];
    $table = $cfg['table'];
    $pk = $cfg['pk'];
    $ed = $cfg['event_date'];
    $place = $cfg['place'];

    if ($type === 'birth') {
        $name = "CONCAT_WS(' ', c.first_name, c.middle_name, c.last_name)";
        $joins = "LEFT JOIN persons c ON r.child_id = c.person_id";
    } elseif ($type === 'death') {
        $name = "CONCAT_WS(' ', c.first_name, c.middle_name, c.last_name)";
        $joins = "LEFT JOIN persons c ON r.person_id = c.person_id";
    } else {
        $name = "CONCAT_WS(' ', h.first_name, h.last_name, ' & ', w.first_name, w.last_name)";
        $joins = "LEFT JOIN persons h ON r.husband_id = h.person_id LEFT JOIN persons w ON r.wife_id = w.person_id";
    }

    $conditions = [];
    $params = [];
    if ($status !== null && $status !== '') {
        $conditions[] = "r.status = ?";
        $params[] = $status;
    }
    if ($search !== '') {
        $conditions[] = "(c.first_name LIKE ? OR c.last_name LIKE ? OR r.registration_number LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
        // Marriage/divorce search by spouse names too.
        if ($type === 'marriage' || $type === 'divorce') {
            $conditions[count($conditions) - 1] =
                "(h.first_name LIKE ? OR h.last_name LIKE ? OR w.first_name LIKE ? OR w.last_name LIKE ? OR r.registration_number LIKE ?)";
            array_pop($params); array_pop($params); array_pop($params);
            $params[] = "%$search%"; $params[] = "%$search%";
            $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%";
        }
    }

    if ($resident_only) {
        $pid = cvrs_person_id_for_user($db, $session->getUserId());
        $subject = '';
        if ($pid !== null) {
            if ($type === 'birth') {
                $subject = "(r.child_id = ? OR r.father_id = ? OR r.mother_id = ?)";
                $params[] = $pid; $params[] = $pid; $params[] = $pid;
            } elseif ($type === 'death') {
                $subject = "r.person_id = ?";
                $params[] = $pid;
            } else {
                $subject = "(r.husband_id = ? OR r.wife_id = ?)";
                $params[] = $pid; $params[] = $pid;
            }
        }
        // Registered-by always counts as "mine" (certificate_request.php uses it too).
        if ($subject !== '') {
            $conditions[] = "(r.registered_by = ? OR $subject)";
            array_unshift($params, $session->getUserId());
            // Params order: the registered_by placeholder comes first in the
            // condition, but $params already holds subject params at the end;
            // rebuild in condition order instead.
            // (Rebuilt below by re-collecting — see note in cvrs_list_records.)
        } else {
            $conditions[] = "r.registered_by = ?";
            $params[] = $session->getUserId();
        }
        // Fix param order: conditions were appended in order status, search,
        // resident — but subject params were pushed before registered_by.
        // Rebuild the param list in condition order.
        $params = cvrs_resident_params($db, $session, $type, $status, $search);
    } else {
        $scope = cvrs_scope_condition($session, 'r', $params);
        if ($scope !== '') $conditions[] = $scope;
    }

    $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
    $sql = "SELECT r.$pk AS pk, r.registration_number, $name AS name_display,
            r.$ed AS event_date, r.$place AS place, r.registration_date, r.status,
            k.kebele_name, t.town_name
            FROM $table r $joins
            LEFT JOIN kebeles k ON r.kebele_id = k.kebele_id
            LEFT JOIN towns t ON r.town_id = t.town_id
            $where ORDER BY r.registration_date DESC, r.$pk DESC";
    try {
        return $db->getRecords($sql, $params);
    } catch (Exception $e) {
        return [];
    }
}

/** Rebuild params for the resident branch in condition order (status, search, registered_by, subject). */
function cvrs_resident_params($db, $session, $type, $status, $search) {
    $params = [];
    if ($status !== null && $status !== '') $params[] = $status;
    if ($search !== '') {
        if ($type === 'marriage' || $type === 'divorce') {
            $params[] = "%$search%"; $params[] = "%$search%";
            $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%";
        } else {
            $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%";
        }
    }
    $params[] = $session->getUserId();
    $pid = cvrs_person_id_for_user($db, $session->getUserId());
    if ($pid !== null) {
        if ($type === 'birth') { $params[] = $pid; $params[] = $pid; $params[] = $pid; }
        elseif ($type === 'death') { $params[] = $pid; }
        else { $params[] = $pid; $params[] = $pid; }
    }
    return $params;
}

/** Issued certificates in the caller's scope, with record + name info. */
function cvrs_list_certificates($db, $session) {
    $out = [];
    $types = cvrs_record_types();
    foreach ($types as $type => $cfg) {
        $table = $cfg['table'];
        $pk = $cfg['pk'];
        $conditions = ["c.certificate_type = ?", "c.status = 'Issued'"];
        $params = [ucfirst($type)];
        if ($type === 'birth') {
            $name = "CONCAT_WS(' ', p.first_name, p.middle_name, p.last_name)";
            $join = "LEFT JOIN persons p ON r.child_id = p.person_id";
        } elseif ($type === 'death') {
            $name = "CONCAT_WS(' ', p.first_name, p.middle_name, p.last_name)";
            $join = "LEFT JOIN persons p ON r.person_id = p.person_id";
        } else {
            $name = "CONCAT_WS(' ', h.first_name, h.last_name, ' & ', w.first_name, w.last_name)";
            $join = "LEFT JOIN persons h ON r.husband_id = h.person_id LEFT JOIN persons w ON r.wife_id = w.person_id";
        }
        $scope = cvrs_scope_condition($session, 'r', $params);
        if ($scope !== '') $conditions[] = $scope;
        $where = 'WHERE ' . implode(' AND ', $conditions);
        try {
            $rows = $db->getRecords(
                "SELECT c.*, r.registration_number, $name AS name_display, r.registration_date, r.status AS record_status
                 FROM certificates c JOIN $table r ON c.record_id = r.$pk $join $where
                 ORDER BY c.issue_date DESC", $params);
            foreach ($rows as $row) { $row['event_type'] = ucfirst($type); $out[] = $row; }
        } catch (Exception $e) { /* one bad type must not hide the others */ }
    }
    usort($out, function ($a, $b) { return strcmp($b['issue_date'] ?? '', $a['issue_date'] ?? ''); });
    return $out;
}

/** Persons in the caller's scope (admin all, town own town, kebele own kebele). */
function cvrs_list_persons($db, $session, $search = '') {
    $conditions = [];
    $params = [];
    if ($search !== '') {
        $conditions[] = "(p.first_name LIKE ? OR p.last_name LIKE ? OR p.id_number LIKE ?)";
        $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%";
    }
    $scope = cvrs_scope_condition($session, 'p', $params);
    if ($scope !== '') $conditions[] = $scope;
    $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
    try {
        return $db->getRecords(
            "SELECT p.*, k.kebele_name, t.town_name FROM persons p
             LEFT JOIN kebeles k ON p.kebele_id = k.kebele_id
             LEFT JOIN towns t ON p.town_id = t.town_id
             $where ORDER BY p.last_name, p.first_name", $params);
    } catch (Exception $e) {
        return [];
    }
}

/**
 * Find a certificate by number or id and check the caller may see it.
 * Returns ['cert'=>row, 'record'=>row, 'type'=>..., 'name'=>...] or ['error'=>msg].
 * Resident: issued_to is their person row, or they issued/requested it.
 * Kebele/town staff: the underlying record is in their kebele/town.
 */
function cvrs_find_certificate($db, $session, $cert_number = '', $cert_id = 0) {
    if ($cert_number !== '') {
        $cert = $db->getRecord("SELECT * FROM certificates WHERE certificate_number = ?", [$cert_number]);
    } elseif ($cert_id > 0) {
        $cert = $db->getRecord("SELECT * FROM certificates WHERE certificate_id = ?", [$cert_id]);
    } else {
        return ['error' => 'No certificate specified.'];
    }
    if (!$cert) return ['error' => 'Certificate not found.'];
    $types = cvrs_record_types();
    $type = strtolower($cert['certificate_type']);
    if (!isset($types[$type])) return ['error' => 'Certificate not found.'];
    $cfg = $types[$type];
    $record = $db->getRecord(
        "SELECT * FROM {$cfg['table']} WHERE {$cfg['pk']} = ?", [$cert['record_id']]);
    if (!$record) return ['error' => 'Certificate not found.'];
    // Scope check.
    if ($session->isResident()) {
        $pid = cvrs_person_id_for_user($db, $session->getUserId());
        $allowed = ((int)$cert['issued_to'] === (int)$pid && $pid !== null)
            || (int)$cert['issued_by'] === (int)$session->getUserId();
        if (!$allowed) return ['error' => 'Certificate not found or you do not have permission to view it.'];
    } elseif ($session->isKebeleAdmin()) {
        if ((int)($record['kebele_id'] ?? 0) !== (int)$session->getKebeleId())
            return ['error' => 'Certificate not found or you do not have permission to view it.'];
    } elseif ($session->isTownAdmin()) {
        if ((int)($record['town_id'] ?? 0) !== (int)$session->getTownId())
            return ['error' => 'Certificate not found or you do not have permission to view it.'];
    }
    // Display name for the record.
    $name = '';
    try {
        if ($type === 'birth') {
            $p = $db->getRecord("SELECT first_name, middle_name, last_name FROM persons WHERE person_id = ?", [$record['child_id']]);
            $name = $p ? trim($p['first_name'] . ' ' . $p['middle_name'] . ' ' . $p['last_name']) : '';
        } elseif ($type === 'death') {
            $p = $db->getRecord("SELECT first_name, middle_name, last_name FROM persons WHERE person_id = ?", [$record['person_id']]);
            $name = $p ? trim($p['first_name'] . ' ' . $p['middle_name'] . ' ' . $p['last_name']) : '';
        } else {
            $h = $db->getRecord("SELECT first_name, last_name FROM persons WHERE person_id = ?", [$record['husband_id']]);
            $w = $db->getRecord("SELECT first_name, last_name FROM persons WHERE person_id = ?", [$record['wife_id']]);
            $name = trim(($h['first_name'] ?? '') . ' ' . ($h['last_name'] ?? '') . ' & ' . ($w['first_name'] ?? '') . ' ' . ($w['last_name'] ?? ''));
        }
    } catch (Exception $e) { $name = ''; }
    return ['cert' => $cert, 'record' => $record, 'type' => $type, 'name' => $name];
}
