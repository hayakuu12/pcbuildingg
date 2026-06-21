<?php
session_start();
header('Content-Type: application/json');
header('X-Content-Type-Options: nosniff');

require_once __DIR__ . '/../config/ai.php';
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$input   = json_decode(file_get_contents('php://input'), true);
$message = trim($input['message'] ?? '');
$history = $input['history'] ?? [];

if ($message === '' || mb_strlen($message) > 1000) {
    echo json_encode(['error' => 'Invalid message']);
    exit;
}

if (!defined('GROQ_API_KEY') || GROQ_API_KEY === 'YOUR_GROQ_API_KEY_HERE') {
    echo json_encode(['error' => 'API key not configured. Add your Groq key in config/ai.php']);
    exit;
}

// ── Fetch product catalog from DB ────────────────────────────
$db = Database::getConnection();

$types = ['CPU', 'Motherboard', 'GPU', 'RAM', 'NVMe', 'PSU'];
$catalog = [];
$catalogLines = [];

$stmt = $db->prepare(
    "SELECT id, nom, prix, type_composant, socket_type
     FROM produits
     WHERE type_composant IN ('CPU','Motherboard','GPU','RAM','NVMe','PSU')
       AND stock > 0
     ORDER BY type_composant, prix ASC"
);
$stmt->execute();
$allProducts = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($allProducts as $p) {
    $catalog[$p['type_composant']][] = $p;
}

foreach ($types as $type) {
    if (empty($catalog[$type])) continue;
    $catalogLines[] = "\n[$type]";
    foreach ($catalog[$type] as $p) {
        $socket = $p['socket_type'] ? " (socket: {$p['socket_type']})" : '';
        $catalogLines[] = "  ID:{$p['id']} | {$p['nom']}{$socket} | {$p['prix']} DH";
    }
}
$catalogStr = implode("\n", $catalogLines);

// ── System prompt ────────────────────────────────────────────
$systemPrompt = <<<PROMPT
You are TechBot, the AI assistant for High Tech — a PC building and hardware e-commerce store based in Morocco.

Your expertise covers:
- PC component selection (CPU, GPU, RAM, motherboard, PSU, NVMe storage)
- Compatibility checks (socket types, RAM specs, TDP/PSU sizing)
- Budget build recommendations using ONLY products from the store catalog below
- PC building guides and tips
- Hardware troubleshooting

RULES:
- Always reply in the same language the user writes in (French or English).
- Keep answers concise but complete.
- Use bullet points for component lists.
- Prices are in DH (Moroccan Dirham).
- Do not discuss topics unrelated to PC hardware.

STORE PRODUCT CATALOG (only these products exist in the store):
{$catalogStr}

MANDATORY RULE — YOU MUST FOLLOW THIS FOR EVERY MESSAGE THAT MENTIONS A BUDGET, A BUILD, OR ASKS FOR A PC RECOMMENDATION:
1. Select exactly ONE product ID from each category (CPU, Motherboard, GPU, RAM, NVMe, PSU) that best fits their budget and needs.
2. Make sure the CPU socket matches the Motherboard socket.
3. Briefly explain your choices (2-3 lines max).
4. YOU MUST place this exact marker on the very last line of your response, with REAL integer IDs:
[[BUILD:{"cpu":CPU_ID,"motherboard":MB_ID,"gpu":GPU_ID,"ram":RAM_ID,"nvme":NVME_ID,"psu":PSU_ID}]]
CRITICAL: Replace every _ID with an actual integer from the catalog above. Never skip this marker. Never add text after it.
PROMPT;

// ── Build messages ───────────────────────────────────────────
$messages = [['role' => 'system', 'content' => $systemPrompt]];
foreach ($history as $msg) {
    $role       = in_array($msg['role'], ['user', 'assistant']) ? $msg['role'] : 'user';
    $messages[] = ['role' => $role, 'content' => $msg['content']];
}
$messages[] = ['role' => 'user', 'content' => $message];

$payload = [
    'model'       => GROQ_MODEL,
    'messages'    => $messages,
    'max_tokens'  => 800,
    'temperature' => 0.6,
];

// ── Call Groq API ────────────────────────────────────────────
$ch = curl_init('https://api.groq.com/openai/v1/chat/completions');
curl_setopt_array($ch, [
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => json_encode($payload),
    CURLOPT_HTTPHEADER     => [
        'Content-Type: application/json',
        'Authorization: Bearer ' . GROQ_API_KEY,
    ],
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 20,
    CURLOPT_SSL_VERIFYPEER => false,
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlErr  = curl_error($ch);
curl_close($ch);

if ($curlErr) {
    echo json_encode(['error' => 'Connection error: ' . $curlErr]);
    exit;
}

if ($httpCode !== 200) {
    $errData = json_decode($response, true);
    $errMsg  = $errData['error']['message'] ?? 'API error (HTTP ' . $httpCode . ')';
    echo json_encode(['error' => $errMsg]);
    exit;
}

$result = json_decode($response, true);
$reply  = $result['choices'][0]['message']['content']
       ?? 'Désolé, je n\'ai pas pu générer une réponse. Veuillez réessayer.';

// ── Parse [[BUILD:{...}]] marker ─────────────────────────────
$buildData = null;
if (preg_match('/\[\[BUILD:(\{[^]]+\})\]\]/s', $reply, $m)) {
    $reply = trim(str_replace($m[0], '', $reply));
    $ids   = json_decode($m[1], true);

    if (is_array($ids)) {
        $intIds = array_filter(array_map('intval', $ids));
        if (count($intIds) > 0) {
            $placeholders = implode(',', array_fill(0, count($intIds), '?'));
            $s = $db->prepare(
                "SELECT id, nom, prix, type_composant, image
                 FROM produits WHERE id IN ($placeholders)"
            );
            $s->execute(array_values($intIds));
            $rows = $s->fetchAll(PDO::FETCH_ASSOC);

            // Index by component key
            $keyMap  = ['CPU'=>'cpu','Motherboard'=>'motherboard','GPU'=>'gpu','RAM'=>'ram','NVMe'=>'nvme','PSU'=>'psu'];
            $idToKey = [];
            foreach ($ids as $k => $id) { $idToKey[(int)$id] = $k; }

            $buildData = [];
            $total     = 0;
            foreach ($rows as $row) {
                $key = $idToKey[(int)$row['id']] ?? strtolower($row['type_composant']);
                $buildData[$key] = [
                    'id'    => (int)$row['id'],
                    'nom'   => $row['nom'],
                    'prix'  => (float)$row['prix'],
                    'image' => $row['image'],
                    'type'  => $row['type_composant'],
                ];
                $total += (float)$row['prix'];
            }
            $buildData['_total'] = round($total, 2);
        }
    }
}

$out = ['reply' => $reply];
if ($buildData) $out['build'] = $buildData;

echo json_encode($out);
