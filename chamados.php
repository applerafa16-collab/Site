<?php
require __DIR__ . '/config.php';

$u = exige();

// admin atua em tudo; N1, N2 e N3 atuam só nos chamados do próprio nível
function pode($u, $c)
{
    return $u['papel'] === 'admin'
        || (in_array($u['papel'], ['n1', 'n2', 'n3'], true) && $c['nivel'] === $u['papel']);
}

// usuário vê os próprios; N1 e admin veem todos; N2 e N3 veem o seu nível e os próprios
function enxerga($u, $c)
{
    return in_array($u['papel'], ['admin', 'n1'], true)
        || $c['nivel'] === $u['papel']
        || (int)$c['solicitante_id'] === $u['id'];
}

function buscar($n)
{
    $s = db()->prepare('SELECT * FROM chamados WHERE n = ?');
    $s->execute([$n]);
    $c = $s->fetch();
    if (!$c) {
        erro('Chamado não encontrado.', 404);
    }
    return $c;
}

function registrar($n, $u, $texto)
{
    db()->prepare('INSERT INTO historico (chamado_n, autor, texto) VALUES (?, ?, ?)')
        ->execute([$n, autorTxt($u), $texto]);
}

function limpar($c)
{
    $c['n'] = (int)$c['n'];
    $c['solicitante_id'] = (int)$c['solicitante_id'];
    $c['atendente_id'] = $c['atendente_id'] === null ? null : (int)$c['atendente_id'];
    return $c;
}

switch ($acao) {
    case 'listar':
        if (in_array($u['papel'], ['admin', 'n1'], true)) {
            $linhas = db()->query('SELECT * FROM chamados ORDER BY n DESC')->fetchAll();
        } else {
            $s = db()->prepare('SELECT * FROM chamados WHERE nivel = ? OR solicitante_id = ? ORDER BY n DESC');
            $s->execute([$u['papel'], $u['id']]);
            $linhas = $s->fetchAll();
        }
        $por = [];
        if ($linhas) {
            $ids = implode(',', array_map('intval', array_column($linhas, 'n')));
            $hist = db()->query(
                "SELECT chamado_n, autor, texto, DATE_FORMAT(quando, '%Y-%m-%dT%H:%i:%s') AS quando
                 FROM historico WHERE chamado_n IN ($ids) ORDER BY historico.quando, historico.id"
            )->fetchAll();
            foreach ($hist as $h) {
                $por[(int)$h['chamado_n']][] = ['autor' => $h['autor'], 'quando' => $h['quando'], 'texto' => $h['texto']];
            }
        }
        foreach ($linhas as &$c) {
            $c = limpar($c);
            $c['historico'] = $por[$c['n']] ?? [];
        }
        unset($c);
        resp(['chamados' => $linhas]);

    case 'criar':
        $max = ['setor' => 60, 'tel' => 30, 'titulo' => 160, 'cat' => 60, 'equip' => 120, 'num' => 60, 'descricao' => 5000];
        $d = [];
        foreach ($max as $k => $limite) {
            $d[$k] = texto($k, $limite);
            if ($d[$k] === '') {
                erro('Preencha todos os campos obrigatórios.');
            }
        }
        $prio = (string)($IN['prio'] ?? 'media');
        if (!in_array($prio, ['baixa', 'media', 'alta', 'critica'], true)) {
            $prio = 'media';
        }
        // todo chamado novo nasce aberto e entra na fila do N1; nome e e-mail vêm da conta logada
        $s = db()->prepare(
            'INSERT INTO chamados (titulo, nome, setor, email, tel, equip, num, cat, prio, descricao, solicitante_id)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $s->execute([$d['titulo'], $u['nome'], $d['setor'], $u['email'], $d['tel'], $d['equip'], $d['num'], $d['cat'], $prio, $d['descricao'], $u['id']]);
        $n = (int)db()->lastInsertId();
        registrar($n, $u, 'Abriu o chamado. Ele entrou na fila do N1.');
        resp(['n' => $n]);

    case 'assumir':
        $c = buscar((int)($IN['n'] ?? 0));
        if (!pode($u, $c) || $c['status'] !== 'aberto') {
            erro('Você não pode assumir este chamado.', 403);
        }
        db()->prepare("UPDATE chamados SET status = 'andamento', atendente = ?, atendente_id = ? WHERE n = ?")
            ->execute([$u['nome'], $u['id'], $c['n']]);
        registrar($c['n'], $u, 'Assumiu o chamado.');
        resp(['ok' => true]);

    case 'resolver':
        $c = buscar((int)($IN['n'] ?? 0));
        $meu = $u['papel'] === 'admin' || (int)$c['atendente_id'] === $u['id'];
        if (!pode($u, $c) || $c['status'] !== 'andamento' || !$meu) {
            erro('Você não pode resolver este chamado.', 403);
        }
        db()->prepare("UPDATE chamados SET status = 'resolvido' WHERE n = ?")->execute([$c['n']]);
        registrar($c['n'], $u, 'Marcou o chamado como resolvido.');
        resp(['ok' => true]);

    case 'distribuir':
        $c = buscar((int)($IN['n'] ?? 0));
        $destino = (string)($IN['destino'] ?? '');
        if (!in_array($destino, ['n1', 'n2', 'n3'], true) || $destino === $c['nivel']) {
            erro('Destino inválido.');
        }
        if (!in_array($u['papel'], ['n1', 'admin'], true) || !pode($u, $c) || $c['status'] === 'resolvido') {
            erro('Você não pode distribuir este chamado.', 403);
        }
        db()->prepare("UPDATE chamados SET nivel = ?, status = 'aberto', atendente = NULL, atendente_id = NULL WHERE n = ?")
            ->execute([$destino, $c['n']]);
        registrar($c['n'], $u, 'Encaminhou o chamado para o ' . ROTULO[$destino] . '.');
        resp(['ok' => true]);

    case 'comentar':
        $c = buscar((int)($IN['n'] ?? 0));
        if (!enxerga($u, $c)) {
            erro('Você não tem acesso a este chamado.', 403);
        }
        $t = texto('texto', 1000);
        if ($t === '') {
            erro('Escreva o comentário.');
        }
        registrar($c['n'], $u, $t);
        resp(['ok' => true]);

    default:
        erro('Ação desconhecida.');
}
