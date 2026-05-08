<?php

require __DIR__ . '/vendor/autoload.php';

use Smalot\PdfParser\Parser;

// ============================================================
// CONFIG
// ============================================================

ini_set('memory_limit', '1024M');
set_time_limit(0);

header('Content-Type: application/json');

// ============================================================
// VALIDATE FILE UPLOAD
// ============================================================

if (!isset($_FILES['file'])) {
    echo json_encode([
        'status' => 'error',
        'message' => 'No PDF file received'
    ]);
    exit;
}

$tmpPath  = $_FILES['file']['tmp_name'];
$fileName = $_FILES['file']['name'];

// ============================================================
// FIELD EXTRACTION FUNCTION
// ============================================================

function extractFields($text)
{

    $data = [
        'File Name' => '',
        'invoice_no' => '',
        'date' => '',
        'bus_gst' => '',
        'gstin' => '',
        'customer_name' => '',
        'location' => '',
        'business_name' => '',
        'operator_name' => '',
        'origin' => '',
        'destination' => '',
        'bus_fare' => '',
        'IGST_5' => '',
        'CGST_2_5' => '',
        'SGST_2_5' => '',
        'total' => '',
        'doc_type' => '',
        'hsn' => '',
        'pnr' => '',
        'cancellation_date' => '',
        'additional_services' => '',
        'other_charges' => '',
        'non_refundable_charges' => '',
        'tin' => '',
        'STATUS' => ''
    ];

    // ============================================================
    // CLEAN TEXT
    // ============================================================

    $lines = array_map('trim', explode("\n", $text));
    $fullText = preg_replace('/\s+/', ' ', $text);

    // ============================================================
    // FILE NAME
    // ============================================================

    global $fileName;
    $data['File Name'] = $fileName;

    // ============================================================
    // INVOICE + DATE
    // ============================================================

    if (preg_match('/([A-Z0-9\-]+)\s+(\d{2}\/\d{2}\/\d{4})/', $fullText, $m)) {
        $data['invoice_no'] = $m[1];
        $data['date'] = $m[2];
    }

    // ============================================================
    // GSTIN
    // ============================================================

    preg_match('/\b[0-9A-Z]{15}\b/', $fullText, $m);
    $data['gstin'] = $m[0] ?? '';

    // ============================================================
    // CUSTOMER NAME
    // ============================================================

    foreach ($lines as $i => $line) {

        if (stripos($line, 'Customer Name') !== false) {

            $nextLine = trim($lines[$i + 1] ?? '');

            $parts = preg_split('/[\t]+|\s{2,}/', $nextLine);

            $data['customer_name'] = trim($parts[0] ?? '');
        }
    }

    // ============================================================
    // LOCATION
    // ============================================================

    foreach ($lines as $i => $line) {

        if (stripos($line, 'Location') !== false) {

            $data['location'] =
                trim($lines[$i + 1] . ',' . ($lines[$i + 2] ?? ''));
        }
    }

    // ============================================================
    // BUSINESS NAME
    // ============================================================

    foreach ($lines as $i => $line) {

        if (stripos($line, 'Business Name') !== false) {

            $data['business_name'] = trim($lines[$i + 1] ?? '');
        }
    }

    // ============================================================
    // OPERATOR NAME
    // ============================================================

    foreach ($lines as $i => $line) {

        if (stripos($line, 'Bus Operator Name') !== false) {

            $data['operator_name'] = trim($lines[$i + 1] ?? '');
        }
    }

    // ============================================================
    // TIN
    // ============================================================

    foreach ($lines as $i => $line) {

        if (preg_match('/\bTIN\b/', $line)) {

            $nextLine = trim($lines[$i + 1] ?? '');

            if (preg_match('/([A-Z0-9]{6,12})$/', $nextLine, $match)) {

                $data['tin'] = $match[1];
                break;
            }
        }
    }

    // ============================================================
    // ORIGIN
    // ============================================================

    foreach ($lines as $i => $line) {

        if (stripos($line, 'Origin') !== false) {

            $nextLine = trim($lines[$i + 1] ?? '');

            $parts = preg_split('/[\t]+|\s{2,}/', $nextLine);

            $data['origin'] = trim($parts[0] ?? '');
        }
    }

    // ============================================================
    // DESTINATION
    // ============================================================

    foreach ($lines as $i => $line) {

        if (stripos($line, 'Destination') !== false) {

            $nextLine = trim($lines[$i + 1] ?? '');

            $parts = preg_split('/[\t]+|\s{2,}/', $nextLine);

            $data['destination'] = trim($parts[0] ?? '');
        }
    }

    // ============================================================
    // TOTAL
    // ============================================================

    if (preg_match('/Total Invoice Value\s+([\d,]+\.\d+)/i', $fullText, $m)) {

        $data['total'] = $m[1];
    }

    // ============================================================
    // DOCUMENT TYPE
    // ============================================================

    preg_match('/\bINVOICE\b/i', $fullText, $m);

    $data['doc_type'] = $m[0] ?? '';

    // ============================================================
    // PNR
    // ============================================================

    foreach ($lines as $i => $line) {

        if (stripos($line, 'PNR') !== false) {

            for ($j = 1; $j <= 5; $j++) {

                $checkLine = $lines[$i + $j] ?? '';

                if (preg_match('/([A-Z0-9\-]{6,})\s+(\d{4,8})/i', $checkLine, $m)) {

                    $data['pnr'] = $m[1];
                    break 2;
                }
            }
        }
    }

    // ============================================================
    // BUS GST
    // ============================================================

    foreach ($lines as $i => $line) {

        if (stripos($line, 'GST NUMBER') !== false) {

            $combined = $line . ' ' . ($lines[$i + 1] ?? '');

            if (preg_match('/\b[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z]{1}[A-Z0-9]{3}\b/', $combined, $match)) {

                $data['bus_gst'] = $match[0];
                break;
            }
        }
    }

    // ============================================================
    // BUS FARE
    // ============================================================

    foreach ($lines as $line) {

        if (stripos($line, 'Bus Fare') !== false) {

            if (preg_match('/Bus Fare\s*(.*)$/i', $line, $match)) {

                $data['bus_fare'] = trim($match[1]);
            }
        }
    }

    // ============================================================
    // ADDITIONAL SERVICES
    // ============================================================

    foreach ($lines as $line) {

        if (stripos($line, 'Additional Services') !== false) {

            if (preg_match('/Additional Services\s*(.*)$/i', $line, $match)) {

                $data['additional_services'] = trim($match[1]);
            }
        }
    }

    // ============================================================
    // OTHER CHARGES
    // ============================================================

    foreach ($lines as $line) {

        if (stripos($line, 'Other charges') !== false) {

            if (preg_match('/Other charges.*?\s+([A-Z\/]+|[\d,]+\.\d{2})$/i', $line, $match)) {

                $data['other_charges'] = trim($match[1]);
            }
        }
    }

    // ============================================================
    // NON REFUNDABLE CHARGES
    // ============================================================

    foreach ($lines as $i => $line) {

        if (stripos($line, 'Non-Refundable Charges') !== false) {

            $data['non_refundable_charges'] = trim($lines[$i]);
        }
    }

    // ============================================================
    // GST VALUES
    // ============================================================

    $text = preg_replace('/\s+/', ' ', $text);

    $data['IGST_5'] = 0;
    $data['CGST_2_5'] = 0;
    $data['SGST_2_5'] = 0;

    if (preg_match('/IGST\s*@\s*\d+\.?\d*%\s*([\d,]+\.\d{2})/i', $text, $match)) {

        $data['IGST_5'] = str_replace(',', '', $match[1]);
    }

    if (preg_match('/CGST\s*@\s*\d+\.?\d*%\s*([\d,]+\.\d{2})/i', $text, $match)) {

        $data['CGST_2_5'] = str_replace(',', '', $match[1]);
    }

    if (preg_match('/SGST\s*@\s*\d+\.?\d*%\s*([\d,]+\.\d{2})/i', $text, $match)) {

        $data['SGST_2_5'] = str_replace(',', '', $match[1]);
    }

    // ============================================================
    // CANCELLATION DATE
    // ============================================================

    foreach ($lines as $i => $line) {

        if (stripos($line, 'Cancellation Date') !== false) {

            $data['cancellation_date'] = trim($lines[$i + 1] ?? '');
        }
    }

    // ============================================================
    // STATUS
    // ============================================================

    $data['STATUS'] = 'SUCCESS';

    return $data;
}

// ============================================================
// PROCESS PDF
// ============================================================

try {

    $parser = new Parser();

    $pdf = $parser->parseFile($tmpPath);

    $text = $pdf->getText();

    if (empty(trim($text))) {

        echo json_encode([
            'status' => 'error',
            'message' => 'PDF unreadable'
        ]);

        exit;
    }

    // ============================================================
    // EXTRACT DATA
    // ============================================================

    $result = extractFields($text);

    // ============================================================
    // RETURN JSON
    // ============================================================

    echo json_encode([
        'status' => 'success',
        'data' => $result
    ], JSON_PRETTY_PRINT);
}
catch (\Throwable $e) {

    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
}