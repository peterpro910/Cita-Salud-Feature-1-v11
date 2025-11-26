<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Methods: POST');

/* =======================
   CORS CONFIG
   ======================= */
$allowedOrigin = 'https://citasalud.infinityfreeapp.com';
$requestOrigin = $_SERVER['HTTP_ORIGIN'] ?? '';

header('Access-Control-Allow-Origin: ' . ($requestOrigin === $allowedOrigin ? $allowedOrigin : 'null'));

/* =======================
   AUTOLOAD & USE
   ======================= */
use Config\Database;
use Models\Paciente;

/* =======================
   SESSION CONTROL
   ======================= */
session_start();

/**
 * Sends JSON response and stops execution.
 */
function respond(int $status, array $body): void
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Retrieves JSON payload safely.
 */
function getJsonInput(): array
{
    $raw = file_get_contents('php://input');
    return json_decode($raw, true) ?? [];
}

/* =======================
   INPUT VALIDATION
   ======================= */
$data = getJsonInput();

$documento = trim($data['documento'] ?? '');
$password  = trim($data['password'] ?? '');

if ($documento === '' || $password === '') {
    respond(400, [
        'success' => false,
        'message' => 'Datos incompletos.'
    ]);
}

/* =======================
   DATABASE & MODEL INIT
   ======================= */
$dbConn = (new Database())->getConnection();
$pacienteModel = new Paciente($dbConn);

/* =======================
   PATIENT LOOKUP
   ======================= */
$paciente = $pacienteModel->findByDocumento($documento);

if (!$paciente) {
    respond(401, [
        'success' => false,
        'message' => 'Credenciales inválidas.'
    ]);
}

/* =======================
   PASSWORD CHECK
   ======================= */
$hashInput = hash('sha256', $password);

if (!hash_equals($hashInput, (string) $paciente->contrasena_hash)) {
    respond(401, [
        'success' => false,
        'message' => 'Error de seguridad al validar credenciales.'
    ]);
}

/* =======================
   SESSION UPDATE
   ======================= */
session_regenerate_id(true);

$_SESSION = [
    'paciente_documento'       => $paciente->documento,
    'paciente_nombre_completo' => trim($paciente->nombre . ' ' . $paciente->apellido),
    'last_activity'            => time(),
    'login_time'               => time(),
    'user_id_rol'              => $paciente->id_rol
];

/* =======================
   DB SESSION SYNC
   ======================= */
$paciente->setActiveSession(session_id());
$paciente->resetIntentos();

/* =======================
   SUCCESS RESPONSE
   ======================= */
respond(200, [
    'success' => true,
    'message' => sprintf(
        'Bienvenido/a CITASalud %s %s, sesión iniciada correctamente.',
        $paciente->nombre,
        $paciente->apellido
    ),
    'user_id_rol'     => $paciente->id_rol,
    'id_paciente'     => $paciente->id_paciente,
    'nombre_paciente' => trim($paciente->nombre . ' ' . $paciente->apellido)
]);
