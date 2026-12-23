<?php
declare(strict_types=1);
require __DIR__ . '/lib.php';
session_start();
$p = $_GET['p'] ?? 'home';
$base = site_url();
$name = cfg()['site_name'];

function head_html(string $title, string $desc, string $path, string $extra = ''): void {
    global $base, $name;
    $url = $base . $path;
    $gsc = cfg()['gsc_verification'];
    echo '<!DOCTYPE html><html lang="pt-BR"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . h($title) . '</title><meta name="description" content="' . h($desc) . '">';
    echo '<link rel="canonical" href="' . h($url) . '"><meta property="og:title" content="' . h($title) . '"><meta property="og:description" content="' . h($desc) . '"><meta property="og:type" content="website"><meta property="og:url" content="' . h($url) . '"><meta property="og:image" content="' . $base . '/assets/logo.webp">';
    if ($gsc !== '') echo $gsc;
    echo '<link rel="icon" href="' . $base . '/assets/logo-empilhada.webp"><link rel="stylesheet" href="' . $base . '/assets/style.css">' . $extra . '</head><body>';
    echo '<header class="topo"><a href="' . $base . '/"><img src="' . $base . '/assets/logo.webp" alt="Muse Códigos" width="220" height="64" class="logo"></a><nav><a href="' . $base . '/?p=divulgue" class="btn-nav">Divulgue seu código</a></nav></header><main>';
}
function foot_html(): void {
    global $base;
    echo '</main><footer><p><strong>Muse Códigos</strong> — códigos de convite do Muse compartilhados pela comunidade.</p>'
        . '<p><a href="' . $base . '/?p=guia-como-usar">Como usar seu código</a> · <a href="' . $base . '/?p=guia-48-horas">Código não funciona? Regra das 48 horas</a> · <a href="' . $base . '/?p=guia-como-conseguir">Como conseguir um código</a> · <a href="' . $base . '/?p=divulgue">Divulgue seu código</a></p>'
        . '<p class="mini">O prêmio em tokens depende da oferta atual de cada conta no Muse. Este site não é afiliado à Meta.</p></footer>'
        . '<script>function copiar(el,txt){navigator.clipboard.writeText(txt).then(function(){var o=el.textContent;el.textContent="Copiado!";el.classList.add("ok");setTimeout(function(){el.textContent=o;el.classList.remove("ok")},1800);});}</script></body></html>';
}
function code_card(array $c): string {
    $s = '<article class="card-codigo"><div class="card-personagem">' . char_svg($c['code'] . $c['id']) . '</div>'
        . '<div class="codigo-txt">' . h($c['code']) . '</div>'
        . '<button class="btn-copiar" onclick="copiar(this,\'' . h($c['code']) . '\')">Copiar código</button>'
        . '<form method="post" action="?p=votar" class="votos"><input type="hidden" name="id" value="' . (int)$c['id'] . '">'
        . '<button name="v" value="ok" class="voto-ok">Funcionando · ' . (int)$c['votes_ok'] . '</button>'
        . '<button name="v" value="bad" class="voto-bad">Não está funcionando · ' . (int)$c['votes_bad'] . '</button></form></article>';
    return $s;
}

// ---------- VOTAR ----------
if ($p === 'votar' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0); $v = ($_POST['v'] ?? '') === 'bad' ? 'bad' : 'ok';
    $vh = hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . '|' . ($_SERVER['HTTP_USER_AGENT'] ?? ''));
    $st = db()->prepare("SELECT COUNT(*) FROM votes WHERE code_id = ? AND voter_hash = ?");
    $st->execute([$id, $vh]);
    if ((int)$st->fetchColumn() === 0 && $id > 0) {
        db()->prepare("INSERT INTO votes (code_id, vote, voter_hash) VALUES (?,?,?)")->execute([$id, $v, $vh]);
        $col = $v === 'ok' ? 'votes_ok' : 'votes_bad';
        db()->exec("UPDATE codes SET $col = $col + 1 WHERE id = " . $id);
    }
    header('Location: ' . $base . '/#lista'); exit;
}

// ---------- HOME ----------
if ($p === 'home') {
    $codes = active_codes();
    $faq = [
        ['O que é um código de convite do Muse?', 'É um código de 6 caracteres que quem já usa o Muse compartilha. Quem resgata dentro do prazo e quem convidou podem ganhar tokens, conforme a oferta atual de cada conta.'],
        ['Por que meu código do Muse não funciona?', 'Na maioria dos casos é a regra das 48 horas: o código só funciona pra quem baixou o Muse nas últimas 48 horas. Códigos também têm limite de resgates (cerca de 20 a 30) e podem esgotar.'],
        ['Como usar o código no Muse?', 'No app: Configurações > Resgatar código de convite. Em muse.ai: Configurações > Geral > Uso > Resgatar código.'],
        ['Quantos tokens eu ganho?', 'O prêmio depende da oferta atual de cada conta no Muse — por isso nenhum valor fixo é prometido aqui. Confira a oferta na sua conta ao resgatar.'],
    ];
    $ld = ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(fn($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]], $faq)];
    head_html('Código Muse: códigos de convite do Muse funcionando | Muse Códigos', 'Pegue um código de convite do Muse que está funcionando, copie com um clique e ganhe tokens. Veja a regra das 48 horas e como resgatar no app ou em muse.ai.', '/', '<script type="application/ld+json">' . json_encode($ld, JSON_UNESCAPED_UNICODE) . '</script>');
    echo '<section class="hero"><h1>Ganhe 1 bilhão de tokens agora!</h1><p class="sub">Pegue um <strong>código de convite do Muse</strong>, copie com um clique e resgate no app. Simples assim.</p></section>';
    echo '<section class="destaque"><div class="destaque-personagem">' . char_svg('DESTAQUE' . featured_code(), 120) . '</div><div class="destaque-info"><span class="selo-dourado">Código em destaque</span><div class="codigo-destaque">' . h(featured_code()) . '</div><button class="btn-copiar grande" onclick="copiar(this,\'' . h(featured_code()) . '\')">Copiar código</button></div></section>';
    echo '<div class="cta-divulgue"><a class="btn-divulgue" href="' . $base . '/?p=divulgue">Divulgue seu link aqui</a><p>Tem um código sobrando? Coloque ele na lista e ajude mais gente a ganhar tokens.</p></div>';
    echo '<section class="regras"><h2>Antes de resgatar: a regra das 48 horas</h2><p><strong>Os códigos só funcionam pra quem baixou o Muse nas últimas 48 horas.</strong></p><p>Como resgatar — no app do Muse: <strong>Configurações &gt; Resgatar código de convite</strong>. Em muse.ai: <strong>Configurações &gt; Geral &gt; Uso &gt; Resgatar código</strong>.</p><p>O prêmio em tokens depende da oferta atual de cada conta, sem valor fixo prometido. Cada código tem limite de resgates (cerca de 20 a 30), então se um não funcionar, tente o próximo da lista.</p></section>';
    echo '<section id="lista"><h2>Códigos de convite do Muse</h2><p class="mini">Lista atualizada pela comunidade: vote em “Funcionando” ou “Não está funcionando” pra manter tudo certo. Código muito votado como não funcionando sai da lista.</p><div class="grade">';
    foreach ($codes as $c) echo code_card($c);
    echo '</div></section>';
    echo '<section class="guias"><h2>Guias rápidos</h2><div class="grade">'
        . '<a class="card-guia" href="' . $base . '/?p=guia-como-usar"><h3>Como usar seu código no Muse</h3><p>Passo a passo no app e em muse.ai.</p></a>'
        . '<a class="card-guia" href="' . $base . '/?p=guia-48-horas"><h3>Código do Muse não funciona?</h3><p>Veja a regra das 48 horas e o que fazer.</p></a>'
        . '<a class="card-guia" href="' . $base . '/?p=guia-como-conseguir"><h3>Como conseguir um código do Muse</h3><p>Onde achar códigos e como divulgar o seu.</p></a></div></section>';
    echo '<section class="faq"><h2>Dúvidas frequentes</h2>';
    foreach ($faq as $f) echo '<details class="faq-item"><summary>' . h($f[0]) . '</summary><p>' . h($f[1]) . '</p></details>';
    echo '</section>';
    foot_html(); exit;
}

// ---------- DIVULGUE ----------
if ($p === 'divulgue') {
    $plans = active_plans();
    $msg = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $codeText = strtoupper(trim($_POST['codigo'] ?? ''));
        $planId = (int)($_POST['plano'] ?? 0);
        $plan = null;
        foreach ($plans as $pl) if ((int)$pl['id'] === $planId) $plan = $pl;
        if (!preg_match('/^[A-Z0-9]{6}$/', $codeText)) $msg = 'Digite um código válido de 6 caracteres (letras e números).';
        elseif (!$plan) $msg = 'Escolha um plano.';
        else {
            $st = db()->prepare("SELECT COUNT(*) FROM codes WHERE code = ? AND status = 'active'");
            $st->execute([$codeText]);
            if ((int)$st->fetchColumn() > 0) $msg = 'Esse código já está no ar.';
            else {
                $url = mp_create_checkout($plan, $codeText);
                if ($url) { header('Location: ' . $url); exit; }
                $msg = 'O pagamento está sendo configurado. Volte em instantes — seu código entra no ar assim que o pagamento for confirmado.';
            }
        }
    }
    head_html('Divulgue seu código do Muse | Muse Códigos', 'Divulgue seu código de convite do Muse: escolha o plano, pague no Mercado Pago e seu código entra no ar sozinho pelo tempo do plano.', '/?p=divulgue');
    echo '<section class="hero"><h1>Divulgue seu código do Muse</h1><p class="sub">Seu código aparece na lista com personagem próprio, botão de copiar e votos da comunidade.</p></section>';
    echo '<section class="beneficios"><h2>Por que divulgar aqui?</h2><ul><li>Seu código na frente de quem acabou de baixar o Muse e está dentro das 48 horas.</li><li>Personagem exclusivo gerado pro seu código, botão de copiar com um clique.</li><li>Entra no ar sozinho quando o pagamento confirma e sai sozinho quando o plano vence. Sem comprovante, sem espera.</li></ul></section>';
    if (isset($_GET['ok'])) echo '<p class="aviso-ok">Pagamento recebido! Assim que o Mercado Pago confirmar, seu código entra no ar sozinho.</p>';
    if ($msg !== '') echo '<p class="aviso-erro">' . h($msg) . '</p>';
    echo '<form method="post" class="form-divulgue"><label>Seu código de convite<input name="codigo" maxlength="6" required placeholder="Ex.: ABC123" style="text-transform:uppercase"></label><h2>Escolha o plano</h2><div class="grade">';
    foreach ($plans as $pl) {
        echo '<label class="card-plano"><input type="radio" name="plano" value="' . (int)$pl['id'] . '" required><strong>' . h($pl['name']) . '</strong><span>' . h(plan_label($pl)) . ' no ar</span><span class="preco">R$ ' . number_format((float)$pl['price'], 2, ',', '.') . '</span></label>';
    }
    echo '</div><button class="btn-divulgue" type="submit">Pagar no Mercado Pago e divulgar</button><p class="mini">Pagamento seguro pelo Mercado Pago. A confirmação é automática: pagou, confirmou, entrou no ar.</p></form>';
    foot_html(); exit;
}

// ---------- GUIAS ----------
$guias = [
    'guia-como-usar' => [
        'Como usar seu código no Muse — passo a passo', 'Aprenda como usar seu código de convite do Muse: no app, Configurações > Resgatar código de convite; em muse.ai, Configurações > Geral > Uso > Resgatar código.',
        '<p>Você pegou um código de convite do Muse? Resgatar leva menos de um minuto:</p><h2>No app do Muse</h2><ol><li>Abra o app e toque em <strong>Configurações</strong>.</li><li>Toque em <strong>Resgatar código de convite</strong>.</li><li>Digite o código de 6 caracteres e confirme.</li></ol><h2>Em muse.ai (no navegador)</h2><ol><li>Entre em muse.ai com a sua conta.</li><li>Abra <strong>Configurações &gt; Geral &gt; Uso</strong>.</li><li>Use a opção <strong>Resgatar código</strong>, digite o código e confirme.</li></ol><h2>Não funcionou?</h2><p>O motivo mais comum é a regra das 48 horas: o código só funciona pra quem baixou o Muse nas últimas 48 horas. Veja o <a href="?p=guia-48-horas">guia da regra das 48 horas</a>. O prêmio em tokens depende da oferta atual de cada conta.</p>',
    ],
    'guia-48-horas' => [
        'Código do Muse não funciona? Veja a regra das 48 horas', 'Seu código do Muse não funciona? Entenda a regra das 48 horas, o limite de resgates de cada código e o que fazer quando um código falha.',
        '<p>Se um código de convite do Muse não funcionou, quase sempre é um destes motivos:</p><h2>1. A regra das 48 horas</h2><p><strong>Os códigos só funcionam pra quem baixou o Muse nas últimas 48 horas.</strong> Passou desse prazo desde a instalação, o resgate é recusado — não é erro do código, é a regra do programa.</p><h2>2. O código esgotou</h2><p>Cada código tem limite de cerca de 20 a 30 resgates. Esgotou, ele para de funcionar. Na <a href="./#lista">lista da página inicial</a>, os visitantes votam “Funcionando / Não está funcionando” pra você escolher um código vivo.</p><h2>3. Caractere trocado</h2><p>Confira letra O e número 0: são parecidos e são a troca mais comum. Copie o código com o botão de copiar em vez de digitar.</p><h2>O que fazer</h2><p>Tente outro código da lista, vote no que falhou pra ajudar a próxima pessoa e, se você instalou o Muse agora, resgate o quanto antes — o relógio das 48 horas já está correndo.</p>',
    ],
    'guia-como-conseguir' => [
        'Como conseguir um código do Muse', 'Como conseguir um código de convite do Muse: pegue um código funcionando na lista, entenda as 48 horas e divulgue o seu código pra ganhar também.',
        '<p>Conseguir um código do Muse é fácil — o segredo é o tempo:</p><h2>1. Pegue um código que está funcionando</h2><p>Na <a href="./#lista">página inicial</a> tem uma lista de códigos compartilhados pela comunidade, com votos de “Funcionando” em cada um. Copie com um clique.</p><h2>2. Resgate dentro das 48 horas</h2><p>O código só funciona pra quem baixou o Muse nas últimas 48 horas. Instalou agora? Resgate já: no app, Configurações &gt; Resgatar código de convite; em muse.ai, Configurações &gt; Geral &gt; Uso &gt; Resgatar código. Veja o <a href="?p=guia-como-usar">passo a passo completo</a>.</p><h2>3. Divulgue o seu código também</h2><p>Depois de entrar, você também tem um código pra compartilhar. Na página <a href="?p=divulgue">Divulgue seu código</a>, ele ganha personagem próprio e fica no ar pelo tempo do plano escolhido, com pagamento automático pelo Mercado Pago.</p><p class="mini">O prêmio em tokens depende da oferta atual de cada conta, sem valor fixo prometido.</p>',
    ],
];
if (isset($guias[$p])) {
    [$t, $d, $bodyHtml] = $guias[$p];
    $faqLd = ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => [['@type' => 'Question', 'name' => 'Os códigos do Muse funcionam depois de 48 horas?', 'acceptedAnswer' => ['@type' => 'Answer', 'text' => 'Não. Os códigos só funcionam pra quem baixou o Muse nas últimas 48 horas.']], ['@type' => 'Question', 'name' => 'Onde resgato o código do Muse?', 'acceptedAnswer' => ['@type' => 'Answer', 'text' => 'No app: Configurações > Resgatar código de convite. Em muse.ai: Configurações > Geral > Uso > Resgatar código.']]]];
    head_html($t . ' | Muse Códigos', $d, '/?p=' . $p, '<script type="application/ld+json">' . json_encode($faqLd, JSON_UNESCAPED_UNICODE) . '</script>');
    echo '<article class="guia"><h1>' . h($t) . '</h1>' . $bodyHtml . '</article>';
    foot_html(); exit;
}

// ---------- ADMIN (so do dono) ----------
if ($p === 'admin' || $p === 'admin-setup' || $p === 'admin-recover') {
    $ownerEmail = cfg()['owner_email'];
    $hasPass = setting('owner_pass_hash') !== '';
    $logged = !empty($_SESSION['owner']) && $_SESSION['owner'] === $ownerEmail;

    if ($p === 'admin-setup') {
        if ($hasPass) { header('Location: ?p=admin'); exit; }
        $err = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $email = trim($_POST['email'] ?? ''); $pw = $_POST['senha'] ?? '';
            if ($email !== $ownerEmail) $err = 'Este e-mail não é o e-mail do dono do site.';
            elseif (strlen($pw) < 8) $err = 'Crie uma senha com pelo menos 8 caracteres.';
            else {
                set_setting('owner_pass_hash', password_hash($pw, PASSWORD_DEFAULT));
                $rec = strtoupper(bin2hex(random_bytes(4))) . '-' . strtoupper(bin2hex(random_bytes(4)));
                set_setting('recovery_hash', hash('sha256', $rec));
                head_html('Admin criado | Muse Códigos', 'Área administrativa do Muse Códigos.', '/?p=admin');
                echo '<section class="admin-box"><h1>Senha criada!</h1><p>Guarde seu código de recuperação (ele aparece só agora):</p><div class="codigo-destaque">' . h($rec) . '</div><p>Com ele você redefine a senha na própria tela, sem depender de e-mail.</p><a class="btn-divulgue" href="?p=admin">Entrar no admin</a></section>';
                foot_html(); exit;
            }
        }
        head_html('Criar senha do dono | Muse Códigos', 'Criação da senha do dono do Muse Códigos.', '/?p=admin-setup');
        echo '<section class="admin-box"><h1>Criar a senha do dono</h1>' . ($err ? '<p class="aviso-erro">' . h($err) . '</p>' : '') . '<form method="post"><label>E-mail do dono<input type="email" name="email" required></label><label>Nova senha<input type="password" name="senha" required minlength="8"></label><button class="btn-divulgue" type="submit">Criar senha e entrar</button></form></section>';
        foot_html(); exit;
    }
    if ($p === 'admin-recover') {
        $err = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $rec = strtoupper(trim($_POST['codigo'] ?? '')); $pw = $_POST['senha'] ?? '';
            if (hash('sha256', $rec) !== setting('recovery_hash') || setting('recovery_hash') === '') $err = 'Código de recuperação inválido.';
            elseif (strlen($pw) < 8) $err = 'A nova senha precisa de pelo menos 8 caracteres.';
            else {
                set_setting('owner_pass_hash', password_hash($pw, PASSWORD_DEFAULT));
                set_setting('recovery_hash', hash('sha256', strtoupper(bin2hex(random_bytes(8)))));
                header('Location: ?p=admin'); exit;
            }
        }
        head_html('Recuperar senha | Muse Códigos', 'Recuperação de senha do dono do Muse Códigos.', '/?p=admin-recover');
        echo '<section class="admin-box"><h1>Redefinir senha</h1>' . ($err ? '<p class="aviso-erro">' . h($err) . '</p>' : '') . '<form method="post"><label>Código de recuperação<input name="codigo" required></label><label>Nova senha<input type="password" name="senha" required minlength="8"></label><button class="btn-divulgue" type="submit">Redefinir senha</button></form></section>';
        foot_html(); exit;
    }
    // p=admin
    if (!$hasPass) { header('Location: ?p=admin-setup'); exit; }
    if (isset($_GET['sair'])) { unset($_SESSION['owner']); header('Location: ?p=admin'); exit; }
    if (!$logged) {
        $err = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (login_locked()) $err = 'Muitas tentativas erradas. Tente de novo em 15 minutos.';
            else {
                $email = trim($_POST['email'] ?? ''); $pw = $_POST['senha'] ?? '';
                if ($email === $ownerEmail && password_verify($pw, setting('owner_pass_hash'))) { $_SESSION['owner'] = $ownerEmail; login_ok_reset(); header('Location: ?p=admin'); exit; }
                login_fail(); $err = 'E-mail ou senha incorretos.';
            }
        }
        head_html('Entrar no admin | Muse Códigos', 'Área administrativa do Muse Códigos, só do dono.', '/?p=admin');
        echo '<section class="admin-box"><h1>Admin — só do dono</h1>' . ($err ? '<p class="aviso-erro">' . h($err) . '</p>' : '') . '<form method="post"><label>E-mail<input type="email" name="email" required></label><label>Senha<input type="password" name="senha" required></label><button class="btn-divulgue" type="submit">Entrar</button></form><p><a href="?p=admin-recover">Esqueci a senha — usar código de recuperação</a></p></section>';
        foot_html(); exit;
    }
    // logado: acoes
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $act = $_POST['act'] ?? '';
        if ($act === 'featured') set_setting('featured_code', strtoupper(trim($_POST['featured'] ?? featured_code())));
        if ($act === 'plan_save') {
            $id = (int)($_POST['id'] ?? 0);
            $nm = trim($_POST['name'] ?? 'Plano'); $pr = (float)str_replace(',', '.', $_POST['price'] ?? '0');
            $dv = max(1, (int)($_POST['duration_value'] ?? 1)); $du = ($_POST['duration_unit'] ?? 'days') === 'hours' ? 'hours' : 'days';
            $ac = isset($_POST['active']) ? 1 : 0;
            if ($id > 0) db()->prepare("UPDATE plans SET name=?, price=?, duration_value=?, duration_unit=?, active=? WHERE id=?")->execute([$nm, $pr, $dv, $du, $ac, $id]);
            else db()->prepare("INSERT INTO plans (name, price, duration_value, duration_unit, active) VALUES (?,?,?,?,?)")->execute([$nm, $pr, $dv, $du, $ac]);
        }
        if ($act === 'code_hide') db()->prepare("UPDATE codes SET status='hidden_admin' WHERE id=?")->execute([(int)$_POST['id']]);
        if ($act === 'code_show') db()->prepare("UPDATE codes SET status='active' WHERE id=?")->execute([(int)$_POST['id']]);
        header('Location: ?p=admin'); exit;
    }
    process_expiry();
    $allPlans = db()->query("SELECT * FROM plans ORDER BY price ASC")->fetchAll(PDO::FETCH_ASSOC);
    $ativos = db()->query("SELECT * FROM codes WHERE status='active' ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
    $outros = db()->query("SELECT * FROM codes WHERE status!='active' ORDER BY id DESC LIMIT 60")->fetchAll(PDO::FETCH_ASSOC);
    $recebido = (float)db()->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='approved'")->fetchColumn();
    head_html('Admin | Muse Códigos', 'Área administrativa do Muse Códigos.', '/?p=admin');
    echo '<section class="admin-box largo"><div class="admin-topo"><h1>Admin do Muse Códigos</h1><a href="?p=admin&sair=1">Sair</a></div>';
    echo '<p>Recebido (pagamentos confirmados): <strong>R$ ' . number_format($recebido, 2, ',', '.') . '</strong></p>';
    echo '<h2>Código de destaque do dono</h2><form method="post"><input type="hidden" name="act" value="featured"><input name="featured" value="' . h(featured_code()) . '" maxlength="6" style="text-transform:uppercase"> <button type="submit">Salvar destaque</button></form>';
    echo '<h2>Planos / pacotes</h2>';
    foreach ($allPlans as $pl) {
        echo '<form method="post" class="plan-edit"><input type="hidden" name="act" value="plan_save"><input type="hidden" name="id" value="' . (int)$pl['id'] . '"><input name="name" value="' . h($pl['name']) . '"><input name="price" value="' . number_format((float)$pl['price'], 2, '.', '') . '" size="6"><input name="duration_value" type="number" min="1" value="' . (int)$pl['duration_value'] . '" size="4"><select name="duration_unit"><option value="days"' . ($pl['duration_unit'] === 'days' ? ' selected' : '') . '>dias</option><option value="hours"' . ($pl['duration_unit'] === 'hours' ? ' selected' : '') . '>horas</option></select><label><input type="checkbox" name="active" ' . ($pl['active'] ? 'checked' : '') . '> ativo</label><button type="submit">Salvar</button></form>';
    }
    echo '<form method="post" class="plan-edit"><input type="hidden" name="act" value="plan_save"><input type="hidden" name="id" value="0"><input name="name" placeholder="Novo plano" required><input name="price" placeholder="0.00" size="6" required><input name="duration_value" type="number" min="1" value="1" size="4"><select name="duration_unit"><option value="days">dias</option><option value="hours">horas</option></select><label><input type="checkbox" name="active" checked> ativo</label><button type="submit">Criar plano</button></form>';
    echo '<h2>Códigos ativos (' . count($ativos) . ')</h2><div class="admin-lista">';
    foreach ($ativos as $c) echo '<div class="admin-item"><strong>' . h($c['code']) . '</strong> <span>' . h($c['source']) . ($c['expires_at'] ? ' · vence ' . h($c['expires_at']) : '') . ' · ok ' . (int)$c['votes_ok'] . ' / não ' . (int)$c['votes_bad'] . '</span><form method="post"><input type="hidden" name="act" value="code_hide"><input type="hidden" name="id" value="' . (int)$c['id'] . '"><button type="submit">Tirar do ar</button></form></div>';
    echo '</div><h2>Códigos vencidos / fora da lista</h2><div class="admin-lista">';
    foreach ($outros as $c) echo '<div class="admin-item"><strong>' . h($c['code']) . '</strong> <span>' . h($c['status']) . '</span><form method="post"><input type="hidden" name="act" value="code_show"><input type="hidden" name="id" value="' . (int)$c['id'] . '"><button type="submit">Voltar ao ar</button></form></div>';
    echo '</div></section>';
    foot_html(); exit;
}

// ---------- 404 ----------
http_response_code(404);
head_html('Página não encontrada | Muse Códigos', 'Página não encontrada no Muse Códigos.', '/404');
echo '<section class="hero"><h1>Página não encontrada</h1><p class="sub">Essa página não existe. Volte pra <a href="' . $base . '/">página inicial</a> e pegue um código funcionando.</p></section>';
foot_html();
