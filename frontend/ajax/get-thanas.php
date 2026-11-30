<?php
// =============================================
// AJAX - GET THANAS BY DISTRICT ID
// =============================================
error_reporting(E_ALL);
ini_set('display_errors', 1);

// ===== LOAD CONFIG =====
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';

// ===== DATABASE CONNECTION =====
$conn = getDB();

// ===== SITE_URL =====
if (!defined('SITE_URL')) {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'];
    define('SITE_URL', $protocol . $host . '/');
}

header('Content-Type: application/json');

$district_id = isset($_GET['district_id']) ? intval($_GET['district_id']) : 0;

if ($district_id == 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid district ID']);
    exit;
}

// ===== GET THANAS FROM DATABASE =====
$thanas = [];
$query = $conn->query("SELECT id, name FROM thanas WHERE district_id = $district_id AND status = 'active' ORDER BY name ASC");

if ($query && $query->num_rows > 0) {
    while ($row = $query->fetch_assoc()) {
        $thanas[] = [
            'id' => $row['id'],
            'name' => $row['name']
        ];
    }
    echo json_encode(['success' => true, 'thanas' => $thanas]);
} else {
    // ===== FALLBACK: ডিফল্ট থানা (যদি ডাটাবেসে না থাকে) =====
    $default_thanas = [
        '1' => [
            ['id' => 1, 'name' => 'Dhaka Sadar'],
            ['id' => 2, 'name' => 'Gulshan'],
            ['id' => 3, 'name' => 'Mirpur'],
            ['id' => 4, 'name' => 'Mohammadpur'],
            ['id' => 5, 'name' => 'Dhanmondi'],
            ['id' => 6, 'name' => 'Uttara'],
            ['id' => 7, 'name' => 'Savar'],
            ['id' => 8, 'name' => 'Keraniganj'],
            ['id' => 9, 'name' => 'Demra'],
            ['id' => 10, 'name' => 'Shyampur'],
            ['id' => 11, 'name' => 'Jatrabari'],
            ['id' => 12, 'name' => 'Kadamtali'],
            ['id' => 13, 'name' => 'Hazaribagh'],
            ['id' => 14, 'name' => 'Kalabagan'],
            ['id' => 15, 'name' => 'Lalbagh'],
            ['id' => 16, 'name' => 'Chawkbazar'],
            ['id' => 17, 'name' => 'Bangsal'],
            ['id' => 18, 'name' => 'Kotwali'],
            ['id' => 19, 'name' => 'Sutrapur'],
            ['id' => 20, 'name' => 'Gendaria'],
            ['id' => 21, 'name' => 'Wari'],
            ['id' => 22, 'name' => 'Ramna'],
            ['id' => 23, 'name' => 'Motijheel'],
            ['id' => 24, 'name' => 'Paltan'],
            ['id' => 25, 'name' => 'Tejgaon'],
            ['id' => 26, 'name' => 'Cantonment'],
            ['id' => 27, 'name' => 'Badda'],
            ['id' => 28, 'name' => 'Rampura'],
            ['id' => 29, 'name' => 'Khilkhet'],
            ['id' => 30, 'name' => 'Vashantek'],
            ['id' => 31, 'name' => 'Uttarkhan'],
            ['id' => 32, 'name' => 'Dakshinkhan']
        ],
        '2' => [
            ['id' => 33, 'name' => 'Chittagong Sadar'],
            ['id' => 34, 'name' => 'Mirsharai'],
            ['id' => 35, 'name' => 'Rangunia'],
            ['id' => 36, 'name' => 'Sandwip'],
            ['id' => 37, 'name' => 'Patiya'],
            ['id' => 38, 'name' => 'Raozan'],
            ['id' => 39, 'name' => 'Fatikchhari'],
            ['id' => 40, 'name' => 'Hathazari'],
            ['id' => 41, 'name' => 'Sitakunda'],
            ['id' => 42, 'name' => 'Banshkhali'],
            ['id' => 43, 'name' => 'Anwara'],
            ['id' => 44, 'name' => 'Karnaphuli'],
            ['id' => 45, 'name' => 'Chandanaish'],
            ['id' => 46, 'name' => 'Satkania'],
            ['id' => 47, 'name' => 'Lohagara'],
            ['id' => 48, 'name' => 'Kawkhali']
        ],
        '3' => [
            ['id' => 49, 'name' => 'Rajshahi Sadar'],
            ['id' => 50, 'name' => 'Paba'],
            ['id' => 51, 'name' => 'Godagari'],
            ['id' => 52, 'name' => 'Tanore'],
            ['id' => 53, 'name' => 'Bagmara'],
            ['id' => 54, 'name' => 'Charghat'],
            ['id' => 55, 'name' => 'Durgapur'],
            ['id' => 56, 'name' => 'Mohanpur']
        ],
        '4' => [
            ['id' => 57, 'name' => 'Khulna Sadar'],
            ['id' => 58, 'name' => 'Dumuria'],
            ['id' => 59, 'name' => 'Koyra'],
            ['id' => 60, 'name' => 'Dighalia'],
            ['id' => 61, 'name' => 'Paikgachha'],
            ['id' => 62, 'name' => 'Batiaghata'],
            ['id' => 63, 'name' => 'Rupsa'],
            ['id' => 64, 'name' => 'Terokhada']
        ],
        '5' => [
            ['id' => 65, 'name' => 'Barishal Sadar'],
            ['id' => 66, 'name' => 'Banaripara'],
            ['id' => 67, 'name' => 'Agailjhara'],
            ['id' => 68, 'name' => 'Babuganj'],
            ['id' => 69, 'name' => 'Bakerganj'],
            ['id' => 70, 'name' => 'Gournadi'],
            ['id' => 71, 'name' => 'Hizla'],
            ['id' => 72, 'name' => 'Mehendiganj']
        ],
        '6' => [
            ['id' => 73, 'name' => 'Sylhet Sadar'],
            ['id' => 74, 'name' => 'Moulvibazar'],
            ['id' => 75, 'name' => 'Sunamganj'],
            ['id' => 76, 'name' => 'Habiganj'],
            ['id' => 77, 'name' => 'Srimangal'],
            ['id' => 78, 'name' => 'Kulaura'],
            ['id' => 79, 'name' => 'Rajnagar'],
            ['id' => 80, 'name' => 'Biswanath']
        ],
        '7' => [
            ['id' => 81, 'name' => 'Rangpur Sadar'],
            ['id' => 82, 'name' => 'Dinajpur'],
            ['id' => 83, 'name' => 'Kurigram'],
            ['id' => 84, 'name' => 'Gaibandha'],
            ['id' => 85, 'name' => 'Nilphamari'],
            ['id' => 86, 'name' => 'Lalmonirhat'],
            ['id' => 87, 'name' => 'Thakurgaon'],
            ['id' => 88, 'name' => 'Panchagarh']
        ]
    ];
    
    if (isset($default_thanas[$district_id])) {
        echo json_encode(['success' => true, 'thanas' => $default_thanas[$district_id], 'fallback' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'No thanas found for this district']);
    }
}

$conn->close();
?>