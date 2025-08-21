<?php
/**
 * API para gerar token de login
 * 
 * Endpoint: /api/generate_token.php
 * Method: POST
 * Parameters:
 *   - username: Nome de usuário
 *   - api_key: Chave de API para autenticação
 * 
 * Response: JSON com token e URL de login
 */

// Permitir CORS
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once('../../config.php');
require_once($CFG->libdir . '/authlib.php');

// Verificar método
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed. Use POST']);
    exit;
}

// Obter dados do POST
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    // Fallback para form-data
    $input = $_POST;
}

$username = $input['username'] ?? '';
$api_key = $input['api_key'] ?? '';

// Validar API key - IMPORTANTE: Gerar uma chave segura para produção
// Sugestão: Use um gerador de UUID ou hash SHA256
$valid_api_key = getenv('MOODLE_API_KEY') ?: 'cybilla-' . bin2hex(random_bytes(16));

// Verificar se a API key é válida
if ($api_key !== $valid_api_key) {
    http_response_code(401);
    echo json_encode(['error' => 'Invalid API key']);
    exit;
}

// Validar username
if (empty($username)) {
    http_response_code(400);
    echo json_encode(['error' => 'Username is required']);
    exit;
}

// Buscar usuário
$user = $DB->get_record('user', ['username' => $username, 'deleted' => 0]);

if (!$user) {
    http_response_code(404);
    echo json_encode(['error' => 'User not found']);
    exit;
}

// Verificar se usuário está suspenso
if ($user->suspended) {
    http_response_code(403);
    echo json_encode(['error' => 'User is suspended']);
    exit;
}

// Gerar token seguro
$token = bin2hex(random_bytes(32)); // 64 caracteres hex
$expires = time() + (24 * 60 * 60); // 24 horas

// Armazenar token nas preferências do usuário
set_user_preference('login_token', $token, $user->id);
set_user_preference('login_token_expires', $expires, $user->id);

// Gerar URL de login
$login_url = $CFG->wwwroot . '/tokenlogin.php?token=' . $token;

// Retornar resposta JSON
http_response_code(200);
echo json_encode([
    'success' => true,
    'username' => $username,
    'token' => $token,
    'expires' => date('Y-m-d H:i:s', $expires),
    'expires_timestamp' => $expires,
    'login_url' => $login_url,
    'message' => 'Token generated successfully'
]);