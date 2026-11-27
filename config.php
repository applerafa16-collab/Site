<?php
// ============ CONFIGURAÇÃO DO BANCO (MySQL / MariaDB) ============
// No XAMPP o padrão é usuário "root" e senha vazia.
const DB_HOST  = 'localhost';
const DB_NOME  = 'helpdesk';
const DB_USER  = 'root';
const DB_SENHA = '';

date_default_timezone_set('America/Sao_Paulo');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

const PAPEIS = ['usuario', 'n1', 'n2', 'n3', 'admin'];
const ROTULO = ['usuario' => 'Usuário', 'n1' => 'N1', 'n2' => 'N2', 'n3' => 'N3', 'admin' => 'Admin supremo'];

function resp($dados, $cod = 200)
{
    http_response_code($cod);
    echo json_encode($dados, JSON_UNESCAPED_UNICODE);
    exit;
}

function erro($msg, $cod = 400)
{
    resp(['erro' => $msg], $cod);
}

set_exception_handler(function ($e) {
    error_log($e->getMessage());
    erro('Erro interno do servidor.', 500);
});

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

// Só aceita chamadas feitas pelo próprio site (POST com JSON e cabeçalho próprio).
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'helpdesk') {
    erro('Requisição inválida.', 405);
}
$IN = json_decode(file_get_contents('php://input'), true);
if (!is_array($IN)) {
    $IN = [];
}
$acao = (string)($IN['acao'] ?? '');

function db()
{
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                'mysql:host=' . DB_HOST . ';dbname=' . DB_NOME . ';charset=utf8mb4',
                DB_USER,
                DB_SENHA,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
            $pdo->exec("SET time_zone = '-03:00'");
        } catch (PDOException $e) {
            error_log($e->getMessage());
            erro('Não foi possível conectar ao banco. Confira o config.php, se o MySQL está ligado e se o banco.sql foi importado.', 500);
        }
    }
    return $pdo;
}

function usuarioAtual()
{
    if (empty($_SESSION['uid'])) {
        return null;
    }
    $s = db()->prepare('SELECT id, nome, email, setor, tel, papel FROM usuarios WHERE id = ?');
    $s->execute([(int)$_SESSION['uid']]);
    $u = $s->fetch();
    if (!$u) {
        return null;
    }
    $u['id'] = (int)$u['id'];
    return $u;
}

function exige()
{
    $u = usuarioAtual();
    if (!$u) {
        erro('Sessão expirada. Entre novamente.', 401);
    }
    return $u;
}

function autorTxt($u)
{
    return $u['papel'] === 'usuario' ? $u['nome'] : $u['nome'] . ' (' . ROTULO[$u['papel']] . ')';
}

function texto($chave, $max)
{
    global $IN;
    return mb_substr(trim((string)($IN[$chave] ?? '')), 0, $max);
}
