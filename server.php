<?php
// Habilita CORS (Cross-Origin Resource Sharing) para permitir que o front-end se conecte
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

// Responde a requisições de pré-voo (preflight)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// Define o arquivo de armazenamento dos votos
$dataFile = 'votos.json';

// --- Funções para gerenciar o estado da votação ---

// Função para carregar o estado atual da votação
function loadState() {
    global $dataFile;
    if (file_exists($dataFile) && filesize($dataFile) > 0) {
        $content = file_get_contents($dataFile);
        $data = json_decode($content, true);
        if ($data !== null) {
            return $data;
        }
    }
    // Estado inicial
    return [
        'votingActive' => false,
        'revelado' => false,
        'currentProject' => '',
        'votes' => array_fill(0, 11, null) // 11 vereadores, votos nulos inicialmente
    ];
}

// Função para salvar o estado da votação
function saveState($state) {
    global $dataFile;
    file_put_contents($dataFile, json_encode($state, JSON_PRETTY_PRINT));
}

// --- Lógica para lidar com as requisições (rotas) ---

// Analisa a URL para determinar a rota
$url = parse_url($_SERVER['REQUEST_URI']);
$path = trim($url['path'], '/');
$parts = explode('/', $path);
$route = end($parts);

// Rota para obter o status da votação
if ($route === 'status') {
    $state = loadState();
    header('Content-Type: application/json');
    echo json_encode($state);
    exit;
}

// Rota para registrar um voto
if ($route === 'vote' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $state = loadState();
    $data = json_decode(file_get_contents('php://input'), true);

    $index = $data['vereadorIndex'];
    $vote = $data['voto'];
    
    if ($state['votingActive'] && is_numeric($index) && isset($vote)) {
        $state['votes'][$index] = $vote;
        saveState($state);
        http_response_code(200);
        echo json_encode(['success' => true, 'message' => 'Voto registrado.']);
    } else {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Erro: Votação não ativa ou dados inválidos.']);
    }
    exit;
}

// Rota para iniciar a votação
if ($route === 'start_voting' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $state = loadState();
    $data = json_decode(file_get_contents('php://input'), true);
    $state['votingActive'] = true;
    $state['currentProject'] = $data['projectName'];
    $state['revelado'] = false;
    $state['votes'] = array_fill(0, 11, null);
    saveState($state);
    http_response_code(200);
    echo json_encode(['success' => true, 'message' => 'Votação iniciada.']);
    exit;
}

// Rota para encerrar a votação
if ($route === 'end_voting' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $state = loadState();
    $state['votingActive'] = false;
    saveState($state);
    http_response_code(200);
    echo json_encode(['success' => true, 'message' => 'Votação encerrada.']);
    exit;
}

// Rota para revelar os votos
if ($route === 'reveal_votes' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $state = loadState();
    $state['revelado'] = true;
    saveState($state);
    http_response_code(200);
    echo json_encode(['success' => true, 'message' => 'Votos revelados.']);
    exit;
}

// Rota para zerar a votação
if ($route === 'reset_voting' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $state = [
        'votingActive' => false,
        'revelado' => false,
        'currentProject' => '',
        'votes' => array_fill(0, 11, null)
    ];
    saveState($state);
    http_response_code(200);
    echo json_encode(['success' => true, 'message' => 'Votação zerada.']);
    exit;
}

// Rota padrão
http_response_code(404);
echo json_encode(['error' => 'Rota não encontrada.']);
?>
