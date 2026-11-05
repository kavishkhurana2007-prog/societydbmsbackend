<?php

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/helpers/response.php';

setCORS();

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

/*
|--------------------------------------------------------------------------
| TABLE DEFINITIONS
|--------------------------------------------------------------------------
*/

$tables = [

    'students' => [
        'table' => 'STUDENT',
        'columns' => ['Roll_No','Name','Email','Department','Graduation_Year'],
        'pk' => ['Roll_No']
    ],

    'faculty' => [
        'table' => 'FACULTY',
        'columns' => ['Faculty_ID','Name','Email','Department','Designation'],
        'pk' => ['Faculty_ID']
    ],

    'student-phones' => [
        'table' => 'STUDENT_PHONE',
        'columns' => ['Roll_No','Phone_No'],
        'pk' => ['Roll_No','Phone_No']
    ],

    'faculty-phones' => [
        'table' => 'FACULTY_PHONE',
        'columns' => ['Faculty_ID','Phone_No'],
        'pk' => ['Faculty_ID','Phone_No']
    ],

    'societies' => [
        'table' => 'SOCIETY',
        'columns' => ['SID','Name','Category','Status','Venue','Faculty_In_Charge_ID'],
        'pk' => ['SID']
    ],

    'memberships' => [
        'table' => 'MEMBERSHIP',
        'columns' => ['Roll_No','SID','Joining_Date','Role','Status'],
        'pk' => ['Roll_No','SID','Joining_Date']
    ],

    'leadership' => [
        'table' => 'LEADERSHIP',
        'columns' => ['Leadership_ID','Roll_No','SID','Joining_Date','Position','Start_Date','End_Date','Academic_Session'],
        'pk' => ['Leadership_ID']
    ],

    'applications' => [
        'table' => 'APPLICATION',
        'columns' => ['Roll_No','SID','Date_Submitted','Status'],
        'pk' => ['Roll_No','SID','Date_Submitted']
    ],

    'events' => [
        'table' => 'EVENT',
        'columns' => ['Event_ID','Name','Category','Date','Start_Time','Duration','Status','SID'],
        'pk' => ['Event_ID']
    ],

    'event-venues' => [
        'table' => 'EVENT_VENUE',
        'columns' => ['Event_ID','Venue'],
        'pk' => ['Event_ID','Venue']
    ],

    'event-faculty' => [
        'table' => 'EVENT_FACULTY',
        'columns' => ['Event_ID','Faculty_Person_ID'],
        'pk' => ['Event_ID','Faculty_Person_ID']
    ],

    'event-managers' => [
        'table' => 'EVENT_MANAGER',
        'columns' => ['Event_ID','Manager_Roll_No'],
        'pk' => ['Event_ID','Manager_Roll_No']
    ],

    'registrations' => [
        'table' => 'EVENT_REGISTRATION',
        'columns' => ['Roll_No','Event_ID','Registration_Date','Registration_Status','Attendance_Status'],
        'pk' => ['Roll_No','Event_ID']
    ],

    'budgets' => [
        'table' => 'EVENT_BUDGET',
        'columns' => ['Budget_ID','Event_ID','Budget_Required','Budget_Approved','Status','Submission_Date','Approval_Date','Remarks','Approver_Person_ID'],
        'pk' => ['Budget_ID']
    ],

    'event-team' => [
        'table' => 'EVENT_TEAM',
        'columns' => ['Event_ID','Roll_No','Joining_Date','Role'],
        'pk' => ['Event_ID','Roll_No','Role']
    ]

];


/*
|--------------------------------------------------------------------------
| GET REQUEST: FETCH RECORDS
|--------------------------------------------------------------------------
*/

function fetchRecords($pdo, $config, $filters) {

    $table = $config['table'];
    $columns = $config['columns'];

    $limit = isset($filters['limit'])
        ? max(1, min(500, (int)$filters['limit']))
        : 100;

    $offset = isset($filters['offset'])
        ? max(0, (int)$filters['offset'])
        : 0;

    unset($filters['limit'], $filters['offset']);

    $where = [];
    $values = [];

    foreach ($filters as $column => $value) {

        if (!in_array($column, $columns, true)) {
            sendResponse([
                'success' => false,
                'message' => "Invalid filter column: $column"
            ], 400);
        }

        $where[] = "`$column` = ?";
        $values[] = $value;
    }

    $sql = "SELECT * FROM `$table`";

    if (count($where) > 0) {
        $sql .= " WHERE " . implode(' AND ', $where);
    }

    $order = array_map(
        fn($column) => "`$column`",
        $config['pk']
    );

    $sql .= " ORDER BY " . implode(', ', $order);
    $sql .= " LIMIT $limit OFFSET $offset";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($values);

    return $stmt->fetchAll();
}


/*
|--------------------------------------------------------------------------
| POST REQUEST: INSERT RECORD
|--------------------------------------------------------------------------
*/

function insertRecord($pdo, $config, $data) {

    $table = $config['table'];
    $columns = $config['columns'];

    if (count($data) === 0) {
        sendResponse([
            'success' => false,
            'message' => 'No data provided'
        ], 400);
    }

    foreach ($data as $column => $value) {

        if (!in_array($column, $columns, true)) {
            sendResponse([
                'success' => false,
                'message' => "Invalid column: $column"
            ], 400);
        }
    }

    $fields = array_keys($data);

    $quotedFields = array_map(
        fn($field) => "`$field`",
        $fields
    );

    $placeholders = array_fill(0, count($fields), '?');

    $sql = "INSERT INTO `$table` (" .
        implode(',', $quotedFields) .
        ") VALUES (" .
        implode(',', $placeholders) .
        ")";

    $stmt = $pdo->prepare($sql);
    $stmt->execute(array_values($data));

    return [
        'inserted_id' => $pdo->lastInsertId()
    ];
}


/*
|--------------------------------------------------------------------------
| PUT REQUEST: UPDATE RECORD
|--------------------------------------------------------------------------
*/

function updateRecord($pdo, $config, $key, $data) {

    $table = $config['table'];
    $columns = $config['columns'];
    $primaryKey = $config['pk'];

    if (count($key) === 0 || count($data) === 0) {
        sendResponse([
            'success' => false,
            'message' => 'Primary key and update data are required'
        ], 400);
    }

    if (count($key) !== count($primaryKey)) {
        sendResponse([
            'success' => false,
            'message' => 'Incomplete primary key'
        ], 400);
    }

    foreach ($primaryKey as $pk) {
        if (!array_key_exists($pk, $key)) {
            sendResponse([
                'success' => false,
                'message' => "Missing primary key: $pk"
            ], 400);
        }
    }

    foreach ($key as $column => $value) {
        if (!in_array($column, $primaryKey, true)) {
            sendResponse([
                'success' => false,
                'message' => "Invalid key column: $column"
            ], 400);
        }
    }

    foreach ($data as $column => $value) {

        if (!in_array($column, $columns, true) ||
            in_array($column, $primaryKey, true)) {

            sendResponse([
                'success' => false,
                'message' => "Invalid update column: $column"
            ], 400);
        }
    }

    $set = [];
    $where = [];
    $values = [];

    foreach ($data as $column => $value) {
        $set[] = "`$column` = ?";
        $values[] = $value;
    }

    foreach ($primaryKey as $pk) {
        $where[] = "`$pk` = ?";
        $values[] = $key[$pk];
    }

    $sql = "UPDATE `$table` SET " .
        implode(', ', $set) .
        " WHERE " . implode(' AND ', $where);

    $stmt = $pdo->prepare($sql);
    $stmt->execute($values);

    return [
        'affected_rows' => $stmt->rowCount()
    ];
}


/*
|--------------------------------------------------------------------------
| DELETE REQUEST: DELETE RECORD
|--------------------------------------------------------------------------
*/

function deleteRecord($pdo, $config, $key) {

    $table = $config['table'];
    $primaryKey = $config['pk'];

    if (count($key) !== count($primaryKey)) {
        sendResponse([
            'success' => false,
            'message' => 'Complete primary key is required'
        ], 400);
    }

    $where = [];
    $values = [];

    foreach ($primaryKey as $pk) {

        if (!array_key_exists($pk, $key)) {
            sendResponse([
                'success' => false,
                'message' => "Missing primary key: $pk"
            ], 400);
        }

        $where[] = "`$pk` = ?";
        $values[] = $key[$pk];
    }

    foreach ($key as $column => $value) {
        if (!in_array($column, $primaryKey, true)) {
            sendResponse([
                'success' => false,
                'message' => "Invalid key column: $column"
            ], 400);
        }
    }

    $sql = "DELETE FROM `$table` WHERE " .
        implode(' AND ', $where);

    $stmt = $pdo->prepare($sql);
    $stmt->execute($values);

    return [
        'affected_rows' => $stmt->rowCount()
    ];
}


/*
|--------------------------------------------------------------------------
| API ROUTER
|--------------------------------------------------------------------------
*/

try {

    $requestUri = parse_url(
        $_SERVER['REQUEST_URI'],
        PHP_URL_PATH
    );

    if (!preg_match('#/api(?:/(.*))?$#', $requestUri, $matches)) {
        sendResponse([
            'success' => false,
            'message' => 'Invalid API route'
        ], 404);
    }

    $path = trim($matches[1] ?? '', '/');
    $parts = $path === '' ? [] : explode('/', $path);
    $method = $_SERVER['REQUEST_METHOD'];
    if ($method === 'HEAD') {
    $method = 'GET';
}

    /*
    |--------------------------------------------------------------------------
    | HEALTH CHECK
    |--------------------------------------------------------------------------
    | This route deliberately does not connect to the database.
    */

    if ($path === 'health' && $method === 'GET') {
        sendResponse([
            'success' => true,
            'message' => 'NSUT Society Management API is running'
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | LIST TABLES
    |--------------------------------------------------------------------------
    | Fetch all table counts in one database round trip.
    */

    if ($path === 'tables') {

        if ($method !== 'GET') {
            sendResponse([
                'success' => false,
                'message' => 'Method not allowed'
            ], 405);
        }

        $pdo = getDBConnection();
        $countQueries = [];

        foreach ($tables as $resource => $config) {
            $countQueries[] =
                "SELECT " . $pdo->quote($resource) .
                " AS resource, COUNT(*) AS record_count " .
                "FROM `{$config['table']}`";
        }

        $countRows = $pdo->query(
            implode(' UNION ALL ', $countQueries)
        )->fetchAll();

        $counts = [];

        foreach ($countRows as $row) {
            $counts[$row['resource']] = (int)$row['record_count'];
        }

        $result = [];

        foreach ($tables as $resource => $config) {
            $result[] = [
                'resource' => $resource,
                'table' => $config['table'],
                'columns' => $config['columns'],
                'primary_key' => $config['pk'],
                'record_count' => $counts[$resource] ?? 0
            ];
        }

        sendResponse([
            'success' => true,
            'data' => $result
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | DASHBOARD STATISTICS
    |--------------------------------------------------------------------------
    | Fetch all dashboard counts in one SQL statement / round trip.
    */

    if ($path === 'dashboard') {

        if ($method !== 'GET') {
            sendResponse([
                'success' => false,
                'message' => 'Method not allowed'
            ], 405);
        }

        $pdo = getDBConnection();

        $query = "
            SELECT
                (SELECT COUNT(*) FROM STUDENT) AS students,
                (SELECT COUNT(*) FROM FACULTY) AS faculty,
                (SELECT COUNT(*) FROM SOCIETY) AS societies,
                (SELECT COUNT(*) FROM MEMBERSHIP) AS memberships,
                (SELECT COUNT(*) FROM EVENT) AS events,
                (SELECT COUNT(*) FROM APPLICATION) AS applications,
                (SELECT COUNT(*) FROM EVENT_REGISTRATION) AS registrations,
                (SELECT COUNT(*) FROM EVENT_BUDGET) AS budgets,
                (
                    SELECT COUNT(*)
                    FROM EVENT
                    WHERE `Date` >= CURDATE()
                    AND Status = 'Upcoming'
                ) AS upcoming_events
        ";

        $stats = $pdo->query($query)->fetch(PDO::FETCH_ASSOC);

        foreach ($stats as $key => $value) {
            $stats[$key] = (int)$value;
        }

        sendResponse([
            'success' => true,
            'data' => $stats
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | RESOURCE ROUTES
    |--------------------------------------------------------------------------
    */

    $resource = $parts[0] ?? '';
    $id = isset($parts[1]) ? rawurldecode($parts[1]) : null;

    if (!isset($tables[$resource])) {
        sendResponse([
            'success' => false,
            'message' => 'Resource not found'
        ], 404);
    }

    if (!in_array($method, ['GET', 'POST', 'PUT', 'DELETE'], true)) {
        sendResponse([
            'success' => false,
            'message' => 'Method not allowed'
        ], 405);
    }

    // Connect only after the route and HTTP method are validated.
    $pdo = getDBConnection();
    $config = $tables[$resource];

    if ($method === 'GET') {

        $filters = $_GET;

        if ($id !== null) {

            if (count($config['pk']) !== 1) {
                sendResponse([
                    'success' => false,
                    'message' => 'Use column filters for composite primary keys'
                ], 400);
            }

            $filters[$config['pk'][0]] = $id;
        }

        $records = fetchRecords($pdo, $config, $filters);

        sendResponse([
            'success' => true,
            'data' => $records,
            'count' => count($records)
        ]);
    }

    if ($method === 'POST') {

        $data = getRequestData();
        $result = insertRecord($pdo, $config, $data);

        sendResponse([
            'success' => true,
            'message' => 'Record inserted successfully',
            'data' => $result
        ], 201);
    }

    if ($method === 'PUT') {

        $body = getRequestData();

        $result = updateRecord(
            $pdo,
            $config,
            $body['key'] ?? [],
            $body['data'] ?? []
        );

        sendResponse([
            'success' => true,
            'message' => 'Update operation completed',
            'data' => $result
        ]);
    }

    if ($method === 'DELETE') {

        $body = getRequestData();

        $result = deleteRecord(
            $pdo,
            $config,
            $body['key'] ?? []
        );

        sendResponse([
            'success' => true,
            'message' => 'Delete operation completed',
            'data' => $result
        ]);
    }

} catch (PDOException $e) {

    error_log($e->getMessage());

    $code = (string)$e->getCode() === '23000' ? 409 : 500;

    sendResponse([
        'success' => false,
        'message' => $code === 409
            ? 'Database constraint violation. Check primary keys, foreign keys and unique values.'
            : 'Database operation failed'
    ], $code);

} catch (Throwable $e) {

    error_log($e->getMessage());

    sendResponse([
        'success' => false,
        'message' => 'Internal server error'
    ], 500);
}
