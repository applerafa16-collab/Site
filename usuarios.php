<?php
require __DIR__ . '/config.php';

$u = exige();
if ($u['papel'] !== 'admin') {
    erro('Apenas o admin supremo acessa esta área.', 403);
}

switch ($acao) {
    case 'listar':
        $linhas = db()->query('SELECT id, nome, email, setor, tel, papel FROM usuarios ORDER BY id')->fetchAll();
        foreach ($linhas as &$x) {
            $x['id'] = (int)$x['id'];
        }
        unset($x);
        resp(['usuarios' => $linhas]);

    case 'papel':
        $id    = (int)($IN['id'] ?? 0);
        $papel = (string)($IN['papel'] ?? '');
        if (!in_array($papel, PAPEIS, true)) {
            erro('Nível inválido.');
        }
        if ($id === $u['id']) {
            erro('Você não pode alterar o seu próprio nível.', 403);
        }
        $s = db()->prepare('SELECT 1 FROM usuarios WHERE id = ?');
        $s->execute([$id]);
        if (!$s->fetch()) {
            erro('Usuário não encontrado.', 404);
        }
        db()->prepare('UPDATE usuarios SET papel = ? WHERE id = ?')->execute([$papel, $id]);
        resp(['ok' => true]);

    default:
        erro('Ação desconhecida.');
}
