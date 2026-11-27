<?php
require __DIR__ . '/config.php';

switch ($acao) {
    case 'me':
        resp(['usuario' => usuarioAtual()]);

    case 'login':
        $email = mb_strtolower(texto('email', 160));
        $senha = (string)($IN['senha'] ?? '');
        $s = db()->prepare('SELECT id, senha_hash FROM usuarios WHERE email = ?');
        $s->execute([$email]);
        $r = $s->fetch();
        if (!$r || !password_verify($senha, $r['senha_hash'])) {
            usleep(400000);
            erro('E-mail ou senha incorretos.', 401);
        }
        session_regenerate_id(true);
        $_SESSION['uid'] = (int)$r['id'];
        resp(['usuario' => usuarioAtual()]);

    case 'cadastrar':
        $nome  = texto('nome', 120);
        $email = mb_strtolower(texto('email', 160));
        $setor = texto('setor', 60);
        $tel   = texto('tel', 30);
        $senha = (string)($IN['senha'] ?? '');
        if ($nome === '' || $setor === '' || $tel === '') {
            erro('Preencha todos os campos.');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            erro('Informe um e-mail válido.');
        }
        if (strlen($senha) < 6) {
            erro('A senha precisa ter pelo menos 6 caracteres.');
        }
        if (strlen($senha) > 72) {
            erro('A senha pode ter no máximo 72 caracteres.');
        }
        $s = db()->prepare('SELECT 1 FROM usuarios WHERE email = ?');
        $s->execute([$email]);
        if ($s->fetch()) {
            erro('Este e-mail já está cadastrado. Use a aba Entrar.', 409);
        }
        // a primeira conta criada vira admin supremo; as demais começam como usuário
        $total = (int)db()->query('SELECT COUNT(*) FROM usuarios')->fetchColumn();
        $papel = $total === 0 ? 'admin' : 'usuario';
        $s = db()->prepare('INSERT INTO usuarios (nome, email, setor, tel, senha_hash, papel) VALUES (?, ?, ?, ?, ?, ?)');
        $s->execute([$nome, $email, $setor, $tel, password_hash($senha, PASSWORD_DEFAULT), $papel]);
        session_regenerate_id(true);
        $_SESSION['uid'] = (int)db()->lastInsertId();
        resp(['usuario' => usuarioAtual()]);

    case 'sair':
        $_SESSION = [];
        session_destroy();
        resp(['ok' => true]);

    default:
        erro('Ação desconhecida.');
}
