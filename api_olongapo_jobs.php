<?php
header('Content-Type: application/json');

include 'config.php';

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database connection failed.'
    ]);
    exit;
}

$sql = "SELECT title, company, positions, location FROM jobs WHERE location = 'Olongapo City' ORDER BY positions DESC, title ASC";
$result = $conn->query($sql);

$jobs = [];
$totalOpenPositions = 0;
$companyTracker = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $companyName = trim((string) ($row['company'] ?? ''));
        if ($companyName === '') {
            $companyName = 'Local Olongapo Employer';
        }

        $positions = (int) $row['positions'];
        $totalOpenPositions += $positions;
        $companyTracker[$companyName] = true;

        $jobs[] = [
            'title' => $row['title'],
            'company' => $companyName,
            'positions' => $positions,
            'location' => $row['location']
        ];
    }
}

$conn->close();

echo json_encode([
    'success' => true,
    'jobs' => $jobs,
    'total_open_positions' => $totalOpenPositions,
    'company_count' => count($companyTracker)
]);
