<?php
// =============================
// KONFIGURACE
// =============================
$kontrolniKopie = [
    'poptavky@poctivaagentura.cz'
];

$logovaniZapnuto = true;

// =============================
// FUNKCE: Logovani
// =============================
function logToFile($data, $formType = 'standard') {
    global $logovaniZapnuto;

    if (!$logovaniZapnuto) {
        return;
    }

    $logDir = __DIR__ . '/formLogs';
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }

    $date = date('Y-m-d');
    $logFile = $logDir . '/log_' . $date . '.txt';
    $timestamp = date('Y-m-d H:i:s');

    $formLabel = strtoupper($formType) === 'POPUP' ? 'POPUP FORMULÁŘ' : 'FORMULÁŘ NA WEBU';

    $logEntry = "========================================\n";
    $logEntry .= "[$timestamp] $formLabel\n";
    $logEntry .= "----------------------------------------\n";

    foreach ($data as $key => $value) {
        if (is_array($value)) {
            $value = json_encode($value);
        }
        $logEntry .= "$key: $value\n";
    }

    $logEntry .= "========================================\n\n";

    file_put_contents($logFile, $logEntry, FILE_APPEND);
}

// =============================
// ZPRACOVÁNÍ DAT
// =============================

$data = json_decode(file_get_contents('php://input'), true);
//echo "data - <pre>";print_r($data);echo "</pre>"; 

if (!empty($data['website'])) {
    http_response_code(403);
    exit;
}
//echo "data - <pre>";print_r("continue");echo "</pre>";
$formLoadTime = intval($data['form_load_time'] ?? 0);
$currentTime = round(microtime(true) * 1000);
if ($formLoadTime === 0 || ($currentTime - $formLoadTime) < 3000) {
    http_response_code(403);
    exit;
}
//echo " - continue0";
if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    exit;
}
//echo " - continue1";
if (!empty($data['phone']) && !preg_match('/^\+?[0-9\s]{6,20}$/', $data['phone'])) {
    http_response_code(400);
    exit;
}
//echo " - continue2";
if (empty($data['firstname']) || empty($data['lastname']) || empty($data['note'])) {
    http_response_code(400);
    exit;
}
//echo " - continue3";
$primaryTo = "antonin.krejci@eurocarbide.cz";
$primaryToSender = htmlspecialchars($data['email']);

$formType = (isset($data['note']) && strpos($data['note'], 'Přihlášení k odběru') !== false) ? 'popup' : 'web';
$formTypeSender = (isset($data['note']) && strpos($data['note'], 'Přihlášení k odběru') !== false) ? 'popup' : 'web';

$subject = 'Nová registrace z webu - KM Tour 2026';
$subjectSender = 'Registrace na KM Tour 2026';

$body = "<html><head><meta charset='UTF-8'><title>Formulář</title></head><body style='font-family: Arial, sans-serif;'>";
$bodySender = "<html><head><meta charset='UTF-8'><title>Formulář</title></head><body style='font-family: Arial, sans-serif;'>";
$body .= "<h2>" . htmlspecialchars($subject) . "</h2>";
$bodySender .= "<h2>Děkujeme za registraci na Kennametal Metalcutting Tour 2026</h2>";
$bodySender .= "<p>Havelka s Kennametalem přijíždí za vámi — s plně vybaveným výstavním truckem, technology a nástroji, které jinde neuvidíte.</p>";
$bodySender .= "<p>Datum a čas: 27. dubna 2026  9:00 — 16:00, Přijďte kdykoliv — odejděte kdy potřebujete.</p>";
$bodySender .= "<p>Adresa akce: Vlastimila Pecha 1302, 627 00 Brno-Černovice<br>(na dlážděném parkovišti před firmou Sanborn)</p>";
$bodySender .= "<p>Těšime se na setkání.<br>Tým Jan Havelka</p>";
foreach ($data as $key => $value) {
	if ($key === 'website') continue;
    $body .= "<p><strong>" . htmlspecialchars($key) . ":</strong> " . nl2br(htmlspecialchars($value)) . "</p>";
}
$body .= "</body></html>";
$bodySender .= "</body></html>";

$toAll = array_merge([$primaryTo], $kontrolniKopie);
$toAllSender = array_merge([$primaryToSender], $kontrolniKopie);
$allRecipients = implode(',', $toAll);
$allRecipientsSender = implode(',', $toAllSender);

$headers = "MIME-Version: 1.0\r\n";
$headersSender = "MIME-Version: 1.0\r\n";
$headers .= "Content-type:text/html;charset=UTF-8\r\n";
$headersSender .= "Content-type:text/html;charset=UTF-8\r\n";
$headers .= "From: noreply@jan-havelka.cz\r\n";
$headersSender .= "From: noreply@jan-havelka.cz\r\n";
$headers .= "Reply-To: " . htmlspecialchars($data['email']) . "\r\n";
$headersSender .= "Reply-To: " . $primaryToSender . "\r\n";

if (mail($allRecipients, $subject, $body, $headers)) {
    logToFile($data, $formType);
    if (mail($allRecipientsSender, $subjectSender, $bodySender, $headersSender)) {
        logToFile($data, $formType);
        echo json_encode(['status' => 'success']);
    } else {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Odeslání selhalo']);
    }
} else {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Odeslání selhalo']);
}
