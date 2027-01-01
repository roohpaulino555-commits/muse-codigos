<?php
declare(strict_types=1);
require __DIR__ . '/lib.php';
$p = $_GET['p'] ?? 'home';
// Sessao so onde precisa (admin e envios POST): pagina publica sem sessao
// nao manda cookie nem Cache-Control no-store, entao a CDN consegue
// guardar a pagina por 2 min e o celular carrega bem mais rapido.
$needsSession = str_starts_with($p, 'admin') || $_SERVER['REQUEST_METHOD'] === 'POST';
if ($needsSession) { if (str_starts_with($p, 'admin')) { session_set_cookie_params(['lifetime' => 30 * 86400, 'path' => '/', 'secure' => str_starts_with(site_url(), 'https://'), 'httponly' => true, 'samesite' => 'Lax']); } session_start(); }
else header('Cache-Control: public, max-age=120, stale-while-revalidate=600');
$base = site_url();
$name = cfg()['site_name'];

function head_html(string $title, string $desc, string $path, string $extra = '', bool $noindex = false): void {
    global $base, $name;
    $url = $base . $path;
    $gsc = cfg()['gsc_verification'];
    echo '<!DOCTYPE html><html lang="pt-BR"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . h($title) . '</title><meta name="description" content="' . h($desc) . '">';
    if ($noindex) echo '<meta name="robots" content="noindex, nofollow">';
    echo '<meta name="theme-color" content="#57b6f0">';
    if (!$noindex) {
        echo '<meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1">';
        echo '<link rel="canonical" href="' . h($url) . '">';
        echo '<link rel="alternate" hreflang="pt-BR" href="' . h($url) . '"><link rel="alternate" hreflang="x-default" href="' . h($url) . '">';
    }
    echo '<meta property="og:title" content="' . h($title) . '"><meta property="og:description" content="' . h($desc) . '"><meta property="og:type" content="website">';
    if (!$noindex) echo '<meta property="og:url" content="' . h($url) . '">';
    echo '<meta property="og:image" content="' . $base . '/assets/logo.webp"><meta property="og:image:secure_url" content="' . $base . '/assets/logo.webp"><meta property="og:image:type" content="image/webp"><meta property="og:image:width" content="1200"><meta property="og:image:height" content="630"><meta property="og:image:alt" content="Muse Códigos — códigos de convite do Muse"><meta property="og:locale" content="pt_BR"><meta property="og:site_name" content="Muse Códigos">';
    echo '<meta name="twitter:card" content="summary_large_image"><meta name="twitter:title" content="' . h($title) . '"><meta name="twitter:description" content="' . h($desc) . '"><meta name="twitter:image" content="' . $base . '/assets/logo.webp"><meta name="twitter:image:alt" content="Muse Códigos — códigos de convite do Muse">';
    if ($gsc !== '') echo $gsc;
    echo '<link rel="sitemap" type="application/xml" title="Sitemap" href="' . $base . '/sitemap.xml">';
    
    echo '<link rel="icon" type="image/webp" sizes="512x512" href="' . $base . '/assets/icon.webp"><link rel="apple-touch-icon" sizes="180x180" href="' . $base . '/assets/icon-180.png"><link rel="stylesheet" href="' . $base . '/assets/style.css?v=113">' . $extra . '</head><body>';
    echo '<header class="topo"><a href="' . $base . '/" aria-label="Muse Códigos — página inicial"><img src="' . $base . '/assets/logo-header.webp" alt="Muse Códigos — códigos de convite do Muse" width="107" height="56" class="logo" fetchpriority="high" decoding="async"></a><nav><a href="' . $base . '/?p=divulgue" class="btn-nav">Divulgue seu código</a></nav></header><main>';
}
function foot_html(): void {
    global $base;
    echo '</main><footer><p><strong>Muse Códigos</strong> — códigos de convite do Muse compartilhados pela comunidade.</p>'
        . '<p><a href="' . $base . '/?p=guia-como-usar">Como usar seu código</a> · <a href="' . $base . '/?p=guia-48-horas">Código não funciona? Regra das 48 horas</a> · <a href="' . $base . '/?p=guia-como-conseguir">Como conseguir um código</a> · <a href="' . $base . '/?p=guia-quantos-tokens">Quantos tokens o código rende?</a> · <a href="' . $base . '/?p=guia-divulgar-codigo">Ganhar tokens divulgando seu código</a> · <a href="' . $base . '/?p=guia-codigo-funcionando">Código funcionando? Como conferir</a> · <a href="' . $base . '/?p=guia-passou-48-horas">Passou das 48 horas? O que fazer</a> · <a href="' . $base . '/?p=guia-tokens-acabando">Tokens acabando? Economize e ganhe mais</a> · <a href="' . $base . '/?p=divulgue">Divulgue seu código</a></p>'
        . '<p class="mini">O prêmio em tokens depende da oferta atual de cada conta no Muse. Este site não é afiliado à Meta.</p></footer>'
        . '<script>function copiar(el,txt){try{var b=new Blob(["c="+encodeURIComponent(txt)],{type:"application/x-www-form-urlencoded"});if(navigator.sendBeacon)navigator.sendBeacon("?p=track-copy",b);}catch(e){}navigator.clipboard.writeText(txt).then(function(){var o=el.textContent;el.textContent="Copiado!";el.classList.add("ok");setTimeout(function(){el.textContent=o;el.classList.remove("ok")},1800);});}</script></body></html>';
}
function adm_icon(string $n): string {
    $p = [
        'home' => '<path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10"/>',
        'layers' => '<path d="M12 3l9 5-9 5-9-5 9-5z"/><path d="M3 13l9 5 9-5"/>',
        'chart' => '<path d="M4 20V10"/><path d="M10 20V4"/><path d="M16 20v-7"/><path d="M22 20H2"/>',
        'gear' => '<circle cx="12" cy="12" r="3"/><path d="M19 12a7 7 0 0 0-.1-1.2l2-1.6-2-3.4-2.4 1a7 7 0 0 0-2-1.2L14 3h-4l-.5 2.6a7 7 0 0 0-2 1.2l-2.4-1-2 3.4 2 1.6A7 7 0 0 0 5 12c0 .4 0 .8.1 1.2l-2 1.6 2 3.4 2.4-1a7 7 0 0 0 2 1.2L10 21h4l.5-2.6a7 7 0 0 0 2-1.2l2.4 1 2-3.4-2-1.6c.07-.4.1-.8.1-1.2z"/>',
        'ticket' => '<path d="M3 8a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v3a3 3 0 0 0 0 6v3a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-3a3 3 0 0 0 0-6V8z"/><path d="M13 6v2M13 11v2M13 16v2"/>',
        'eye' => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/>',
        'cursor' => '<path d="M5 3l14 7-6 2-2 6L5 3z"/><path d="M13 10l6-6"/>',
        'pin' => '<path d="M12 21s-7-6-7-11a7 7 0 0 1 14 0c0 5-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/>',
        'pin2' => '<path d="M9 4h6l-1 7 3 3v2H7v-2l3-3-1-7z"/><path d="M12 16v5"/>',
        'wallet' => '<rect x="3" y="6" width="18" height="13" rx="2"/><path d="M3 10h18M16 15h2"/>',
        'tag' => '<path d="M3 3h8l10 10-8 8L3 11V3z"/><circle cx="8" cy="8" r="1.6"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'image' => '<rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="10" r="1.6"/><path d="M21 16l-5-5-9 8"/>',
        'star' => '<path d="M12 3l2.7 5.6 6.1.8-4.5 4.2 1.1 6L12 16.7 6.6 19.6l1.1-6L3.2 9.4l6.1-.8L12 3z"/>',
        'bolt' => '<path d="M13 2L4 14h6l-1 8 9-12h-6l1-8z"/>',
        'bell' => '<path d="M18 9a6 6 0 1 0-12 0c0 6-2 7-2 7h16s-2-1-2-7"/><path d="M10 20a2 2 0 0 0 4 0"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-6 8-6s8 2 8 6"/>',
        'coins' => '<circle cx="9" cy="9" r="6"/><path d="M15 5.5a6 6 0 1 1-6.5 8.9"/>',
    ];
    return '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="flex:none">' . ($p[$n] ?? '') . '</svg>';
}
function adm_head(string $title): void {
    global $base;
    echo '<!DOCTYPE html><html lang="pt-BR"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>' . h($title) . '</title><meta name="robots" content="noindex, nofollow"><meta name="theme-color" content="#57b6f0"><link rel="icon" href="' . $base . '/assets/logo-empilhada.webp"><link rel="stylesheet" href="' . $base . '/assets/style.css?v=113"></head><body class="adm-body"><main class="adm-main">';
}
function adm_wave(): string {
    return '<svg class="adm-wave" width="120" height="36" viewBox="0 0 120 36" preserveAspectRatio="none" aria-hidden="true"><path d="M0 28 C20 18 35 30 55 22 C75 14 90 26 120 12 L120 36 L0 36 Z" fill="#d9efff"/><path d="M0 32 C25 24 45 34 70 26 C90 20 105 28 120 20 L120 36 L0 36 Z" fill="#bfe0ff"/></svg>';
}
function adm_card(string $icon, string $value, string $label): string {
    return '<div class="adm-card"><span class="adm-ico">' . adm_icon($icon) . '</span><span class="adm-card-txt"><strong>' . h($value) . '</strong><small>' . h($label) . '</small></span>' . adm_wave() . '</div>';
}
function code_card(array $c): string {
    $s = '<article class="card-codigo"><div class="card-personagem">' . char_img_row($c) . '</div>'
        . '<div class="codigo-txt">' . h($c['code']) . '</div>'
        . '<button class="btn-copiar" onclick="copiar(this,\'' . h($c['code']) . '\')">Copiar código</button>'
        . '<form method="post" action="?p=votar" class="votos"><input type="hidden" name="id" value="' . (int)$c['id'] . '">'
        . '<button name="v" value="ok" class="voto-ok">Funcionando · ' . (int)$c['votes_ok'] . '</button>'
        . '<button name="v" value="bad" class="voto-bad">Não está funcionando · ' . (int)$c['votes_bad'] . '</button></form></article>';
    return $s;
}

// ---------- TRACK COPY (indicador do admin, pedido 85) ----------
if ($p === 'track-copy') {
    track_event('copy', (string)($_POST['c'] ?? ''));
    http_response_code(204); exit;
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
    track_event('visit');
    $codes = active_codes();
    $faq = [
        ['O que é um código de convite do Muse?', 'É um código de 6 caracteres que quem já usa o Muse compartilha. Quem resgata dentro do prazo e quem convidou podem ganhar tokens, conforme a oferta atual de cada conta.'],
        ['Por que meu código do Muse não funciona?', 'Na maioria dos casos é a regra das 48 horas: o código só funciona pra quem baixou o Muse nas últimas 48 horas. Códigos também têm limite de resgates (cerca de 20 a 30) e podem esgotar.'],
        ['Como usar o código no Muse?', 'No app: Configurações > Resgatar código de convite. Em muse.ai: Configurações > Geral > Uso > Resgatar código.'],
        ['Quantos tokens eu ganho?', 'O prêmio depende da oferta atual de cada conta no Muse — por isso nenhum valor fixo é prometido aqui. Confira a oferta na sua conta ao resgatar.'],
    ];
    $ld = ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(fn($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]], $faq)];
    $org = ['@type' => 'Organization', '@id' => $base . '/#org', 'name' => 'Muse Códigos', 'url' => $base . '/', 'logo' => ['@type' => 'ImageObject', 'url' => $base . '/assets/logo.webp', 'width' => 1200, 'height' => 630], 'description' => 'Códigos de convite do Muse funcionando, compartilhados pela comunidade, com a regra das 48 horas explicada.'];
    $ws = ['@type' => 'WebSite', '@id' => $base . '/#site', 'name' => 'Muse Códigos', 'url' => $base . '/', 'inLanguage' => 'pt-BR', 'publisher' => ['@id' => $base . '/#org'], 'description' => 'Códigos de convite do Muse funcionando, compartilhados pela comunidade, com a regra das 48 horas explicada.'];
    $wp = ['@type' => 'WebPage', '@id' => $base . '/#webpage', 'url' => $base . '/', 'name' => 'Código Muse: códigos de convite do Muse funcionando', 'isPartOf' => ['@id' => $base . '/#site'], 'inLanguage' => 'pt-BR', 'dateModified' => date('Y-m-d'), 'primaryImageOfPage' => ['@type' => 'ImageObject', 'url' => $base . '/assets/banners/banner-ganhe-1-bilhao.webp', 'width' => 1200, 'height' => 630]];
    $il = ['@type' => 'ItemList', 'name' => 'Códigos de convite do Muse funcionando', 'numberOfItems' => count($codes), 'itemListElement' => array_map(fn($i, $c) => ['@type' => 'ListItem', 'position' => $i + 1, 'name' => 'Código de convite do Muse ' . $c['code']], array_keys($codes), $codes)];
    $graph = ['@context' => 'https://schema.org', '@graph' => [$org, $ws, $wp, $ld, $il]];
    head_html('Código Muse: códigos de convite do Muse funcionando | Muse Códigos', 'Pegue um código de convite do Muse que está funcionando, copie com um clique e ganhe tokens. Veja a regra das 48 horas e como resgatar no app ou em muse.ai.', '/', '<link rel="preload" as="image" href="' . $base . '/assets/banners/banner-ganhe-1-bilhao.webp" imagesrcset="' . $base . '/assets/banners/banner-ganhe-1-bilhao-800.webp 800w, ' . $base . '/assets/banners/banner-ganhe-1-bilhao.webp 1200w" imagesizes="(max-width: 900px) 100vw, 900px" fetchpriority="high"><script type="application/ld+json">' . json_encode($graph, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>');
    echo '<h1 class="hero-h1">Código Muse: códigos de convite do Muse funcionando</h1><p class="hero-sub">Copie um código, resgate dentro das 48 horas e ganhe tokens no Muse.</p>';
    // Carrossel de banners (pedido 82): substitui o titulo/subtitulo do topo.
    // Banners ativos vem do admin; passa sozinho, da pra deslizar e tem bolinhas.
    $banners = active_banners();
    if ($banners) {
        echo '<section class="carrossel" id="carrossel" aria-label="Banners em destaque"><div class="carrossel-trilha">';
        foreach ($banners as $i => $b) {
            $isDefaultBanner = $b['image'] === 'banner-ganhe-1-bilhao.webp';
            $srcset = $isDefaultBanner ? ' srcset="' . $base . '/assets/banners/banner-ganhe-1-bilhao-800.webp 800w, ' . $base . '/assets/banners/' . h($b['image']) . ' 1200w" sizes="(max-width: 900px) 100vw, 900px"' : '';
            $img = '<img src="' . $base . '/assets/banners/' . h($b['image']) . '"' . $srcset . ' alt="Ganhe tokens no Muse com um código de convite — Muse Códigos" width="1200" height="630" loading="' . ($i === 0 ? 'eager' : 'lazy') . '"' . ($i === 0 ? ' fetchpriority="high"' : '') . ' decoding="async">';
            echo '<div class="carrossel-slide">' . ($b['link'] !== '' ? '<a href="' . h($b['link']) . '">' . $img . '</a>' : $img) . '</div>';
        }
        echo '</div>';
        if (count($banners) > 1) {
            echo '<div class="carrossel-bolinhas">';
            foreach ($banners as $i => $b) echo '<button type="button" class="bolinha' . ($i === 0 ? ' ativa' : '') . '" data-slide="' . $i . '" aria-label="Banner ' . ($i + 1) . '"></button>';
            echo '</div>';
        }
        echo '</section>';
        if (count($banners) > 1) echo '<script>(function(){var c=document.getElementById("carrossel"),t=c.querySelector(".carrossel-trilha"),s=c.querySelectorAll(".carrossel-slide"),d=c.querySelectorAll(".bolinha"),i=0,tm;function go(n){i=(n+s.length)%s.length;t.style.transform="translateX(-"+(i*100)+"%)";d.forEach(function(b,k){b.classList.toggle("ativa",k===i)});}function auto(){clearInterval(tm);tm=setInterval(function(){go(i+1)},5000);}d.forEach(function(b){b.addEventListener("click",function(){go(+b.dataset.slide);auto();});});var x0=null;c.addEventListener("touchstart",function(e){x0=e.touches[0].clientX;},{passive:true});c.addEventListener("touchend",function(e){if(x0===null)return;var dx=e.changedTouches[0].clientX-x0;if(Math.abs(dx)>40)go(i+(dx<0?1:-1));x0=null;auto();},{passive:true});auto();})();</script>';
    }
    // Carrossel infinito de destaque (pedido 84): o PRIMEIRO slide e SEMPRE
    // o codigo do dono; depois passam, em loop, os codigos de quem pagou o
    // extra "Fixar no topo". Cada slide tem personagem, codigo e copiar.
    $pinSlides = pinned_codes();
    echo '<section class="destaque-carrossel" id="destaqueCarrossel" aria-label="Códigos em destaque"><div class="destaque-trilha">';
    echo '<div class="destaque-slide"><div class="destaque"><div class="destaque-personagem">' . char_destaque_img(120) . '</div><div class="destaque-info"><span class="selo-dourado">Código em destaque</span><div class="codigo-destaque">' . h(featured_code()) . '</div><button class="btn-copiar grande" onclick="copiar(this,\'' . h(featured_code()) . '\')">Copiar código</button></div></div></div>';
    foreach ($pinSlides as $pc) {
        echo '<div class="destaque-slide"><div class="destaque"><div class="destaque-personagem">' . char_img_row($pc, 120) . '</div><div class="destaque-info"><span class="selo-dourado">Fixado no topo</span><div class="codigo-destaque">' . h($pc['code']) . '</div><button class="btn-copiar grande" onclick="copiar(this,\'' . h($pc['code']) . '\')">Copiar código</button></div></div></div>';
    }
    echo '</div>';
    if ($pinSlides) {
        echo '<div class="carrossel-bolinhas destaque-bolinhas">';
        for ($i = 0, $n = count($pinSlides) + 1; $i < $n; $i++) echo '<button type="button" class="bolinha' . ($i === 0 ? ' ativa' : '') . '" data-dslide="' . $i . '" aria-label="Destaque ' . ($i + 1) . '"></button>';
        echo '</div>';
        echo '<script>(function(){var c=document.getElementById("destaqueCarrossel"),t=c.querySelector(".destaque-trilha"),s=c.querySelectorAll(".destaque-slide"),d=c.querySelectorAll(".bolinha"),i=0,tm;var clone=s[0].cloneNode(true);t.appendChild(clone);var total=s.length;function go(n,anim){i=n;if(i>total)i=0;if(i<0)i=total-1;t.style.transition=anim===false?"none":"transform .55s ease";t.style.transform="translateX(-"+(i*100)+"%)";var act=i%total;d.forEach(function(b,k){b.classList.toggle("ativa",k===act)});if(i===total){setTimeout(function(){go(0,false)},580);}}function auto(){clearInterval(tm);tm=setInterval(function(){go(i+1)},4000);}d.forEach(function(b){b.addEventListener("click",function(){go(+b.dataset.dslide);auto();});});var x0=null;c.addEventListener("touchstart",function(e){x0=e.touches[0].clientX;},{passive:true});c.addEventListener("touchend",function(e){if(x0===null)return;var dx=e.changedTouches[0].clientX-x0;if(Math.abs(dx)>40)go(i+(dx<0?1:-1));x0=null;auto();},{passive:true});auto();})();</script>';
    }
    echo '</section>';
    echo '<div class="cta-divulgue"><a class="btn-divulgue" href="' . $base . '/?p=divulgue">Divulgue seu link aqui</a><p>Tem um código sobrando? Coloque ele na lista e ajude mais gente a ganhar tokens.</p></div>';
    echo '<section class="regras"><h2>Antes de resgatar: a regra das 48 horas</h2><p><strong>Os códigos só funcionam pra quem baixou o Muse nas últimas 48 horas.</strong></p><p>Como resgatar — no app do Muse: <strong>Configurações &gt; Resgatar código de convite</strong>. Em muse.ai: <strong>Configurações &gt; Geral &gt; Uso &gt; Resgatar código</strong>.</p><p>O prêmio em tokens depende da oferta atual de cada conta, sem valor fixo prometido. Cada código tem limite de resgates (cerca de 20 a 30), então se um não funcionar, tente o próximo da lista.</p></section>';
    echo '<section id="lista"><h2>Códigos de convite do Muse</h2><p class="mini">Lista atualizada pela comunidade: vote em “Funcionando” ou “Não está funcionando” pra manter tudo certo. Código muito votado como não funcionando sai da lista.</p><div class="grade">';
    foreach ($codes as $c) echo code_card($c);
    echo '</div></section>';
    echo '<section class="guias"><h2>Guias rápidos</h2><div class="grade">'
        . '<a class="card-guia" href="' . $base . '/?p=guia-como-usar"><h3>Como usar seu código no Muse</h3><p>Passo a passo no app e em muse.ai.</p></a>'
        . '<a class="card-guia" href="' . $base . '/?p=guia-48-horas"><h3>Código do Muse não funciona?</h3><p>Veja a regra das 48 horas e o que fazer.</p></a>'
        . '<a class="card-guia" href="' . $base . '/?p=guia-como-conseguir"><h3>Como conseguir um código do Muse</h3><p>Onde achar códigos e como divulgar o seu.</p></a>'
        . '<a class="card-guia" href="' . $base . '/?p=guia-quantos-tokens"><h3>Quantos tokens o código rende?</h3><p>Por que não existe valor fixo e como conferir a oferta da sua conta.</p></a>'
        . '<a class="card-guia" href="' . $base . '/?p=guia-divulgar-codigo"><h3>Como ganhar tokens divulgando seu código</h3><p>Onde fica seu código e como divulgar pra ser resgatado.</p></a>'
        . '<a class="card-guia" href="' . $base . '/?p=guia-codigo-funcionando"><h3>Como saber se o código está funcionando</h3><p>Confira os votos e os sinais de código esgotado antes de resgatar.</p></a>'
        . '<a class="card-guia" href="' . $base . '/?p=guia-passou-48-horas"><h3>Passou das 48 horas?</h3><p>O resgate acabou na sua conta — veja como ainda ganhar tokens com seu código.</p></a>'
        . '<a class="card-guia" href="' . $base . '/?p=guia-tokens-acabando"><h3>Tokens do Muse acabando?</h3><p>Onde o consumo aparece, o que mais gasta e como conseguir mais tokens.</p></a></div></section>';
    echo '<section class="valor"><h2>Como ganhar tokens no Muse com um código de convite</h2><p>Quem acabou de baixar o Muse pode ganhar tokens resgatando um <strong>código de convite</strong> de quem já usa o app. O passo é simples: copie um código da lista acima, abra o Muse e resgate em <strong>Configurações &gt; Resgatar código de convite</strong> (no app) ou em <strong>muse.ai &gt; Configurações &gt; Geral &gt; Uso &gt; Resgatar código</strong>. O detalhe que decide tudo é o tempo: o resgate só é aceito nas <strong>primeiras 48 horas</strong> depois de baixar o Muse. Passou disso, nenhum código funciona naquela conta (se esse é o seu caso, veja <a href="?p=guia-passou-48-horas">o que ainda dá pra fazer depois das 48 horas</a>) — por isso a lista mostra os votos de “Funcionando” em cada código, pra você ir direto num código vivo e não perder a janela. O prêmio em tokens depende da oferta atual de cada conta, sem valor fixo: confira a oferta da sua conta no momento do resgate — entenda no guia <a href="?p=guia-quantos-tokens">quantos tokens o código de convite rende</a>. Quem já usa o Muse também ganha ao convidar: divulgue o seu código na página Divulgue e ele fica no ar com personagem próprio pelo tempo do plano.</p></section>';
    echo '<section class="faq"><h2>Dúvidas frequentes</h2>';
    foreach ($faq as $f) echo '<details class="faq-item"><summary>' . h($f[0]) . '</summary><p>' . h($f[1]) . '</p></details>';
    echo '</section>';
    foot_html(); exit;
}

// ---------- DIVULGUE ----------
// ---------- PAGAMENTO PIX PROPRIO (pedido 110) ----------
// Pagina de pagamento DO SITE: QR Code + copia e cola gerados na hora,
// sem sair do site e sem mostrar servico de terceiros pro comprador.
// A pagina consulta o status sozinha e, ao confirmar, o codigo ja esta
// no ar (ativacao em mp_activate_order, a mesma do webhook).
if ($p === 'pagamento-status') {
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store');
    $id = (int)($_GET['id'] ?? 0); $k = (string)($_GET['k'] ?? '');
    $st = db()->prepare("SELECT * FROM payments WHERE id = ?");
    $st->execute([$id]);
    $order = $st->fetch(PDO::FETCH_ASSOC);
    if (!$order || $k === '' || !hash_equals((string)($order['access_token'] ?? ''), $k)) { echo json_encode(['status' => 'not_found']); exit; }
    $status = (string)$order['status'];
    if ($status === 'pending') $status = mp_check_payment($order);
    echo json_encode(['status' => $status, 'active' => $status === 'approved']);
    exit;
}
if ($p === 'pagamento') {
    $id = (int)($_GET['id'] ?? 0); $k = (string)($_GET['k'] ?? '');
    $st = db()->prepare("SELECT * FROM payments WHERE id = ?");
    $st->execute([$id]);
    $order = $st->fetch(PDO::FETCH_ASSOC);
    if (!$order || $k === '' || !hash_equals((string)($order['access_token'] ?? ''), $k)) {
        http_response_code(404);
        head_html('Pagamento não encontrado | Muse Códigos', 'Pagamento não encontrado no Muse Códigos.', '/404', '', true);
        echo '<section class="hero"><h1>Pagamento não encontrado</h1><p class="sub">Esse pagamento não existe ou o link expirou. Volte pra <a href="' . $base . '/?p=divulgue">página Divulgue</a> e gere um novo Pix.</p></section>';
        foot_html(); exit;
    }
    if ((string)$order['status'] === 'pending') mp_check_payment($order);
    $st = db()->prepare("SELECT * FROM payments WHERE id = ?");
    $st->execute([$id]);
    $order = $st->fetch(PDO::FETCH_ASSOC);
    $planSt = db()->prepare("SELECT * FROM plans WHERE id = ?");
    $planSt->execute([(int)$order['plan_id']]);
    $planRow = $planSt->fetch(PDO::FETCH_ASSOC);
    $planNome = $planRow ? (string)$planRow['name'] : 'Plano';
    $status = (string)$order['status'];
    head_html('Pague com Pix | Muse Códigos', 'Pague com Pix sem sair do Muse Códigos: QR Code e copia e cola na hora, confirmação automática e seu código no ar sozinho.', '/?p=pagamento', '', true);
    echo '<nav class="migalha" aria-label="Trilha"><a href="' . $base . '/">Início</a> &rsaquo; <a href="' . $base . '/?p=divulgue">Divulgue seu código</a> &rsaquo; <span>Pagamento</span></nav>';
    if ($status === 'approved') {
        echo '<section class="pix-box"><h1>Pagamento confirmado!</h1><p class="sub">Seu código <strong class="codigo-txt">' . h((string)$order['code_text']) . '</strong> já está no ar na lista da página inicial.</p><p><a class="btn-divulgue" href="' . $base . '/">Ver meu código na lista</a></p></section>';
    } elseif ($status === 'pending') {
        echo '<section class="pix-box" id="pixBox"><h1>Pague com Pix pra divulgar seu código</h1>'
            . '<p class="sub">Código <strong class="codigo-txt">' . h((string)$order['code_text']) . '</strong> · ' . h($planNome) . (!empty($order['pin_top']) ? ' + Fixar no topo' : '') . ' · Total: <strong>R$ ' . number_format((float)$order['amount'], 2, ',', '.') . '</strong></p>'
            . '<p>Abra o app do seu banco, pague com o QR Code ou com o copia e cola abaixo e <strong>não feche esta página</strong>: assim que o pagamento confirmar, ela avisa sozinha e seu código entra no ar — sem sair do site.</p>';
        if (!empty($order['pix_qr'])) echo '<img class="pix-qr" src="data:image/png;base64,' . h((string)$order['pix_qr']) . '" width="264" height="264" alt="QR Code Pix para pagar a divulgação do seu código do Muse">';
        echo '<label class="pix-copia-label">Pix copia e cola<textarea id="pixCopia" readonly rows="4">' . h((string)$order['pix_copy']) . '</textarea></label>'
            . '<button class="btn-copiar grande" type="button" id="btnPixCopiar">Copiar código Pix</button>'
            . '<p class="pix-status" id="pixStatus">Aguardando o pagamento… esta página confere sozinha a cada poucos segundos.</p>'
            . '<p class="mini">O Pix vale por 30 minutos. Se vencer, volte à página Divulgue e gere um novo.</p></section>'
            . '<script>(function(){var b=document.getElementById("btnPixCopiar"),t=document.getElementById("pixCopia");b.addEventListener("click",function(){t.select();t.setSelectionRange(0,99999);var done=function(){b.textContent="Copiado!";b.classList.add("ok");setTimeout(function(){b.textContent="Copiar código Pix";b.classList.remove("ok");},2200);};if(navigator.clipboard&&navigator.clipboard.writeText){navigator.clipboard.writeText(t.value).then(done).catch(function(){document.execCommand("copy");done();});}else{document.execCommand("copy");done();}});var url="' . $base . '/?p=pagamento-status&id=' . (int)$order['id'] . '&k=' . h($k) . '";var tries=0;var iv=setInterval(function(){tries++;if(tries>120){clearInterval(iv);return;}fetch(url,{cache:"no-store"}).then(function(r){return r.json();}).then(function(j){if(j&&j.active){clearInterval(iv);location.reload();}else if(j&&j.status&&j.status!=="pending"&&j.status!=="not_found"){clearInterval(iv);location.reload();}}).catch(function(){});},5000);})();</script>';
    } else {
        echo '<section class="pix-box"><h1>Este Pix não foi pago</h1><p class="sub">O pagamento do código <strong class="codigo-txt">' . h((string)$order['code_text']) . '</strong> não foi concluído (vencido ou cancelado).</p><p><a class="btn-divulgue" href="' . $base . '/?p=divulgue">Gerar um novo Pix</a></p></section>';
    }
    foot_html(); exit;
}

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
                $email = trim((string)($_POST['email'] ?? ''));
                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $msg = 'Digite um e-mail válido — ele identifica o seu pagamento.';
                else {
                    $pix = mp_create_pix($plan, $codeText, !empty($_POST['fixar_topo']), $email);
                    if ($pix) { header('Location: ' . $base . '/?p=pagamento&id=' . $pix['id'] . '&k=' . $pix['token']); exit; }
                    $msg = 'O pagamento está sendo configurado. Volte em instantes — seu código entra no ar assim que o pagamento for confirmado.';
                }
            }
        }
    }
    $faqD = [
        ['Como divulgo meu código do Muse?', 'Escreva seu código de 6 caracteres nesta página, escolha um plano e pague com Pix aqui mesmo, sem sair do site. Quando o pagamento confirma, seu código entra no ar sozinho com personagem próprio.'],
        ['Quanto tempo meu código fica no ar?', 'Pelo tempo exato do plano escolhido (em dias ou horas, conforme o plano). Ao vencer, ele sai da lista sozinho.'],
        ['O pagamento é seguro?', 'Sim: o pagamento é por Pix, gerado na hora aqui no site com QR Code e copia e cola, e a ativação é automática pela confirmação do pagamento — sem comprovante por mensagem e sem ativação manual.'],
        ['O que é o extra Fixar no topo?', 'Com o extra, seu código gira no carrossel de destaque no topo da página inicial, logo depois do código em destaque, e é visto por muito mais gente.'],
    ];
    $ldD = ['@context' => 'https://schema.org', '@graph' => [
        ['@type' => 'FAQPage', 'mainEntity' => array_map(fn($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]], $faqD)],
        ['@type' => 'BreadcrumbList', 'itemListElement' => [['@type' => 'ListItem', 'position' => 1, 'name' => 'Muse Códigos', 'item' => $base . '/'], ['@type' => 'ListItem', 'position' => 2, 'name' => 'Divulgue seu código do Muse', 'item' => $base . '/?p=divulgue']]],
        ['@type' => 'WebPage', 'url' => $base . '/?p=divulgue', 'name' => 'Divulgue seu código do Muse', 'inLanguage' => 'pt-BR', 'isPartOf' => ['@type' => 'WebSite', 'name' => 'Muse Códigos', 'url' => $base . '/']],
    ]];
    head_html('Divulgue seu código do Muse | Muse Códigos', 'Divulgue seu código de convite do Muse: escolha o plano, pague com Pix aqui no site e seu código entra no ar sozinho pelo tempo do plano.', '/?p=divulgue', '<script type="application/ld+json">' . json_encode($ldD, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>');
    echo '<nav class="migalha" aria-label="Trilha"><a href="' . $base . '/">Início</a> &rsaquo; <span>Divulgue seu código</span></nav>';
    echo '<section class="hero"><h1>Divulgue seu código do Muse</h1><p class="sub">Seu código aparece na lista com personagem próprio, botão de copiar e votos da comunidade.</p></section>';
    echo '<section class="beneficios"><h2>Por que divulgar aqui?</h2><ul><li>Seu código na frente de quem acabou de baixar o Muse e está dentro das 48 horas.</li><li>Personagem exclusivo gerado pro seu código, botão de copiar com um clique.</li><li>Entra no ar sozinho quando o pagamento confirma e sai sozinho quando o plano vence. Sem comprovante, sem espera.</li><li>Quer aparecer ainda mais? Com o extra <strong>Fixar no topo</strong>, seu código gira no carrossel de destaque da página inicial.</li></ul></section>';
    if (isset($_GET['ok'])) echo '<p class="aviso-ok">Pagamento recebido! Assim que a confirmação cair, seu código entra no ar sozinho.</p>';
    if ($msg !== '') echo '<p class="aviso-erro">' . h($msg) . '</p>';
    echo '<form method="post" class="form-divulgue"><label>Seu código de convite<input name="codigo" maxlength="6" required placeholder="Ex.: ABC123" style="text-transform:uppercase"></label><label>Seu e-mail<input type="email" name="email" required placeholder="voce@exemplo.com" autocomplete="email"></label><h2>Escolha o plano</h2><div class="grade">';
    foreach ($plans as $pl) {
        $durTxt = plan_label($pl) . ' no ar';
        // duracao uma vez so: comparacao normalizada (trim/caixa/espacos) e tambem quando o nome apenas contem a duracao
        $nomeNorm = preg_replace('/\s+/', ' ', mb_strtolower(trim((string)$pl['name'])));
        $spanDur = (strpos($nomeNorm, mb_strtolower(plan_label($pl))) !== false) ? '' : '<span>' . h($durTxt) . '</span>';
        echo '<label class="card-plano"><input type="radio" name="plano" value="' . (int)$pl['id'] . '" data-price="' . number_format((float)$pl['price'], 2, '.', '') . '" required><strong>' . h($pl['name']) . '</strong>' . $spanDur . '<span class="preco">R$ ' . number_format((float)$pl['price'], 2, ',', '.') . '</span></label>';
    }
    $pinPrice = pin_top_price();
    echo '</div><h2>Extra (opcional)</h2><label class="card-extra"><input type="checkbox" name="fixar_topo" id="fixarTopo" value="1" data-pin="' . number_format($pinPrice, 2, '.', '') . '"><span class="extra-txt"><strong>FIXAR NO TOPO</strong><span>Seu código entra no carrossel de destaque no topo da página inicial, passando em loop logo depois do código em destaque — muito mais gente vê e copia.</span></span><span class="preco">+ R$ ' . number_format($pinPrice, 2, ',', '.') . '</span></label>'
        . '<p class="total-linha">Total: <strong id="totalValor">escolha um plano</strong></p>'
        . '<button class="btn-divulgue" type="submit">GERAR PIX E DIVULGAR</button><p class="mini">Pagamento por Pix aqui mesmo, sem sair do site: QR Code e copia e cola na hora. Pagou, confirmou, entrou no ar — tudo automático.</p>'
        . '<script>(function(){var radios=document.querySelectorAll("input[name=plano]"),pin=document.getElementById("fixarTopo"),tot=document.getElementById("totalValor");function fmt(v){return "R$ "+v.toFixed(2).replace(".",",");}function upd(){var p=0;radios.forEach(function(r){if(r.checked)p=parseFloat(r.dataset.price||"0");});if(!p){tot.textContent="escolha um plano";return;}var t=p+(pin&&pin.checked?parseFloat(pin.dataset.pin||"0"):0);tot.textContent=fmt(t)+(pin&&pin.checked?" (plano + fixar no topo)":"");}radios.forEach(function(r){r.addEventListener("change",upd);});if(pin)pin.addEventListener("change",upd);upd();})();</script></form>';
    echo '<section class="faq"><h2>Dúvidas frequentes</h2>';
    foreach ($faqD as $f) echo '<details class="faq-item"><summary>' . h($f[0]) . '</summary><p>' . h($f[1]) . '</p></details>';
    echo '</section>';
    foot_html(); exit;
}

// ---------- GUIAS ----------
$guias = [
    'guia-como-usar' => [
        'Como resgatar um código de convite do Muse? Passo a passo', 'Como resgatar um código de convite do Muse: passo a passo no app e em muse.ai, com os erros comuns (48 horas, código esgotado, caractere trocado) e a saída.',
        '<p>Você pegou um código de convite do Muse? Resgatar leva menos de um minuto:</p><h2>No app do Muse</h2><ol><li>Abra o app e toque em <strong>Configurações</strong>.</li><li>Toque em <strong>Resgatar código de convite</strong>.</li><li>Digite o código de 6 caracteres e confirme.</li></ol><h2>Em muse.ai (no navegador)</h2><ol><li>Entre em muse.ai com a sua conta.</li><li>Abra <strong>Configurações &gt; Geral &gt; Uso</strong>.</li><li>Use a opção <strong>Resgatar código</strong>, digite o código e confirme.</li></ol><h2>Não funcionou?</h2><p>O motivo mais comum é a regra das 48 horas: o código só funciona pra quem baixou o Muse nas últimas 48 horas. Veja o <a href="?p=guia-48-horas">guia da regra das 48 horas</a>. O prêmio em tokens depende da oferta atual de cada conta.</p><h2>Erros comuns ao digitar o código</h2><p>Use sempre o botão <strong>Copiar código</strong> da lista em vez de digitar: a troca mais comum é confundir a letra O com o número 0 e a letra I com o número 1. Confira também se não entrou espaço no começo ou no fim do código. Se o app recusar um código que você copiou certo e você instalou o Muse há menos de 48 horas, o código provavelmente esgotou o limite de resgates (cerca de 20 a 30 por código): volte à <a href="./#lista">lista</a>, escolha outro com votos recentes de “Funcionando” e tente de novo na hora — cada minuto conta dentro da janela das 48 horas.</p>',
    ],
    'guia-48-horas' => [
        'Código do Muse não funciona? Veja a regra das 48 horas', 'Seu código do Muse não funciona? Entenda a regra das 48 horas, o limite de resgates de cada código e o que fazer quando um código falha.',
        '<p>Se um código de convite do Muse não funcionou, quase sempre é um destes motivos:</p><h2>1. A regra das 48 horas</h2><p><strong>Os códigos só funcionam pra quem baixou o Muse nas últimas 48 horas.</strong> Passou desse prazo desde a instalação, o resgate é recusado — não é erro do código, é a regra do programa.</p><h2>2. O código esgotou</h2><p>Cada código tem limite de cerca de 20 a 30 resgates. Esgotou, ele para de funcionar. Na <a href="./#lista">lista da página inicial</a>, os visitantes votam “Funcionando / Não está funcionando” pra você escolher um código vivo.</p><h2>3. Caractere trocado</h2><p>Confira letra O e número 0: são parecidos e são a troca mais comum. Copie o código com o botão de copiar em vez de digitar.</p><h2>O que fazer</h2><p>Tente outro código da lista, vote no que falhou pra ajudar a próxima pessoa e, se você instalou o Muse agora, resgate o quanto antes — o relógio das 48 horas já está correndo.</p><h2>Perguntas rápidas sobre a regra das 48 horas</h2><p><strong>As 48 horas contam da instalação ou da criação da conta?</strong> Da instalação do Muse no aparelho: baixou há mais de 48 horas, o resgate de código de convite é recusado naquela conta. <strong>Desinstalar e instalar de novo reinicia o prazo?</strong> Não prometa esse atalho: a regra olha a conta e a primeira instalação, então trate o prazo como único. <strong>Um código pode voltar a funcionar?</strong> Código esgotado não volta; quem divulga precisa de um código novo. Por isso a lista da inicial é viva: votos de “Não está funcionando” tiram códigos mortos do caminho de quem ainda está dentro do prazo.</p>',
    ],
    'guia-como-conseguir' => [
        'Como conseguir um código de convite do Muse? Onde pegar um funcionando', 'Como conseguir um código de convite do Muse? Pegue um funcionando na lista, resgate dentro das 48 horas e divulgue o seu pra ganhar também.',
        '<p>Conseguir um código do Muse é fácil — o segredo é o tempo:</p><h2>1. Pegue um código que está funcionando</h2><p>Na <a href="./#lista">página inicial</a> tem uma lista de códigos compartilhados pela comunidade, com votos de “Funcionando” em cada um. Copie com um clique.</p><h2>2. Resgate dentro das 48 horas</h2><p>O código só funciona pra quem baixou o Muse nas últimas 48 horas. Instalou agora? Resgate já: no app, Configurações &gt; Resgatar código de convite; em muse.ai, Configurações &gt; Geral &gt; Uso &gt; Resgatar código. Veja o <a href="?p=guia-como-usar">passo a passo completo</a>.</p><h2>3. Divulgue o seu código também</h2><p>Depois de entrar, você também tem um código pra compartilhar. Na página <a href="?p=divulgue">Divulgue seu código</a>, ele ganha personagem próprio e fica no ar pelo tempo do plano escolhido, com pagamento por Pix e confirmação automática.</p><h2>Onde mais aparecem códigos do Muse?</h2><p>Códigos de convite circulam em vídeos, posts e comentários de quem já usa o Muse — mas código solto em rede social costuma esgotar em minutos e ninguém avisa quando morre. A vantagem de pegar na lista da inicial é o voto da comunidade em cada código: você vê na hora quais estão funcionando e quais já falharam pra outras pessoas, sem testar um por um enquanto sua janela de 48 horas passa. Achou um código aqui e ele funcionou? Vote “Funcionando” — é esse voto que mantém a lista útil pra próxima pessoa que acabou de baixar o Muse e quer ganhar tokens.</p><p class="mini">O prêmio em tokens depende da oferta atual de cada conta, sem valor fixo prometido.</p>',
    ],
    'guia-quantos-tokens' => [
        'Quantos tokens ganha com um código de convite do Muse?', 'Quantos tokens rende um código de convite do Muse? Entenda por que não há valor fixo, o que muda a oferta de cada conta e como conferir antes de resgatar.',
        '<p>É a pergunta que todo mundo faz antes de resgatar: <strong>quantos tokens eu ganho com um código de convite do Muse?</strong> A resposta honesta é: <strong>não existe um valor fixo igual pra todo mundo</strong>. O prêmio em tokens depende da <strong>oferta atual de cada conta</strong> no Muse — e é essa oferta, mostrada na sua conta, que vale na hora do resgate.</p><h2>Por que o valor muda de conta pra conta?</h2><p>Quem define o prêmio é o próprio Muse, na oferta vigente pra aquela conta naquele momento. Campanhas mudam, ofertas começam e terminam, e duas pessoas resgatando o mesmo código em dias diferentes podem receber quantidades diferentes. Por isso este site <strong>não promete um número fechado de tokens</strong>: qualquer página que garanta um valor exato pra todo mundo está prometendo o que não controla.</p><h2>Quem ganha tokens no resgate?</h2><p>Na oferta de convite, podem ganhar os dois lados: <strong>quem resgata</strong> o código dentro do prazo e <strong>quem convidou</strong> (o dono do código). A quantidade de cada lado também segue a oferta atual de cada conta. Depois de resgatar, confira o saldo e o histórico de uso na sua conta pra confirmar o que entrou.</p><h2>Como conferir quantos tokens você vai ganhar</h2><ol><li>Pegue um código funcionando na <a href="./#lista">lista da página inicial</a>, com votos recentes de “Funcionando”.</li><li>Abra o Muse e vá até a tela de resgate: no app, <strong>Configurações &gt; Resgatar código de convite</strong>; em muse.ai, <strong>Configurações &gt; Geral &gt; Uso &gt; Resgatar código</strong>. O <a href="?p=guia-como-usar">passo a passo completo está neste guia</a>.</li><li>Confira a oferta que a sua conta mostra e confirme o resgate. O valor que vale é o da oferta da sua conta naquele momento.</li></ol><h2>Não perca o prazo por causa do valor</h2><p>Enquanto você compara números, o relógio corre: o código só funciona pra quem baixou o Muse nas <strong>últimas 48 horas</strong>. Passou do prazo, o resgate é recusado e não há token nenhum — entenda a regra no <a href="?p=guia-48-horas">guia das 48 horas</a>. Achou uma oferta boa na sua conta? Resgate na hora com um código vivo da lista.</p><h2>E quem divulga o próprio código?</h2><p>Quem já usa o Muse também tem um código pra compartilhar e ganha quando outras pessoas resgatam dentro do prazo delas. Pra seu código ser achado por quem acabou de instalar, divulgue ele na página <a href="?p=divulgue">Divulgue seu código</a>: ele entra na lista com personagem próprio e fica no ar pelo tempo do plano.</p><p class="mini">Resumo: o prêmio em tokens depende da oferta atual de cada conta no Muse, sem valor fixo prometido. Confira sempre a oferta na sua conta no momento do resgate.</p>',
    ],
    'guia-divulgar-codigo' => [
        'Como ganhar tokens divulgando seu código do Muse', 'Como ganhar tokens divulgando seu código do Muse: onde fica seu código, como divulgar pra resgatarem dentro das 48 horas e como pôr seu código na lista.',
        '<p>Quem já usa o Muse também ganha tokens: quando outra pessoa resgata o <strong>seu código de convite</strong> dentro do prazo dela, os dois lados podem ganhar, conforme a oferta atual de cada conta. O segredo não é só ter o código — é ele ser achado por quem acabou de instalar o Muse.</p><h2>Onde fica o seu código de convite?</h2><p>O seu código fica na sua conta do Muse, na área de convite/resgate: no app, abra <strong>Configurações</strong> e procure a opção de código de convite; em muse.ai, abra <strong>Configurações &gt; Geral &gt; Uso</strong>. É um código curto de 6 caracteres — é ele que você divulga, nunca sua senha.</p><h2>Por que a maioria dos códigos divulgados não é resgatada?</h2><p>Porque o resgate só vale pra quem baixou o Muse nas <strong>últimas 48 horas</strong> (veja o <a href="?p=guia-48-horas">guia da regra das 48 horas</a>). Código jogado num comentário antigo é visto por quem já passou do prazo ou já esgotou. Quem divulga bem coloca o código onde quem acabou de instalar está procurando agora: numa lista viva de códigos, com votos de “Funcionando”.</p><h2>Como divulgar seu código pra ser resgatado</h2><ol><li>Copie seu código na sua conta do Muse, sem digitar à mão (letra O e número 0 se confundem).</li><li>Coloque ele na lista: na página <a href="?p=divulgue">Divulgue seu código</a>, escolha o plano, pague com Pix aqui no site e seu código entra no ar sozinho, com personagem próprio, pelo tempo do plano.</li><li>Peça pra quem resgatar votar “Funcionando”: os votos mantêm seu código confiável na lista e ajudam a próxima pessoa.</li><li>Confira o saldo na sua conta depois dos resgates: o prêmio depende da oferta atual de cada conta, sem valor fixo — entenda no guia <a href="?p=guia-quantos-tokens">quantos tokens o código rende</a>.</li></ol><h2>Vale a pena fixar no topo?</h2><p>Quem quer mais resgates em menos tempo pode somar o extra <strong>Fixar no topo</strong> no mesmo pagamento da página Divulgue: o código entra no carrossel de destaque da inicial, na frente da lista comum, justamente onde quem está dentro das 48 horas olha primeiro.</p><p class="mini">Resumo: você ganha quando resgatam o seu código dentro do prazo de quem resgata. Divulgue onde quem acabou de instalar procura, e não prometa valor fixo de tokens: o prêmio segue a oferta atual de cada conta.</p>',
    ],
    'guia-codigo-funcionando' => [
        'Como saber se um código do Muse está funcionando antes de resgatar?', 'Como saber se um código do Muse está funcionando: votos recentes da lista, limite de resgates e sinais de código esgotado, antes de gastar suas 48 horas.',
        '<p>Você só tem uma janela curta pra resgatar: os códigos só funcionam pra quem baixou o Muse nas <strong>últimas 48 horas</strong>. Por isso, antes de resgatar, vale gastar um minuto conferindo se o código está vivo — é isso que este guia ensina.</p><h2>1. Olhe os votos recentes do código</h2><p>Na <a href="./#lista">lista da página inicial</a>, cada código tem votos de “Funcionando” e “Não está funcionando” de quem tentou antes de você. Código com votos recentes de “Funcionando” é o sinal mais forte de que ele ainda aceita resgates. Código com muitos votos de “Não está funcionando” seguidos provavelmente esgotou: nem tente, vá direto pro próximo da lista.</p><h2>2. Lembre do limite de resgates</h2><p>Cada código aceita cerca de <strong>20 a 30 resgates</strong> e depois para de funcionar, mesmo que tenha funcionado minutos antes. É por isso que um código que um amigo usou ontem pode não servir hoje — e por isso a lista é atualizada pelos votos da comunidade, não por uma promessa fixa.</p><h2>3. Copie o código, não digite</h2><p>Use o botão <strong>Copiar código</strong> da lista. Digitar à mão troca fácil a letra O pelo número 0 e a letra I pelo número 1, e um código vivo parece morto quando um caractere vai errado. Sem espaço no começo ou no fim também: cole exatamente o que foi copiado.</p><h2>4. Confira a sua janela de 48 horas</h2><p>Nenhum código funciona numa conta que instalou o Muse há mais de 48 horas — entenda no <a href="?p=guia-48-horas">guia da regra das 48 horas</a>. Se você acabou de instalar, você está dentro do prazo: escolha um código bem votado e resgate na hora, seguindo o <a href="?p=guia-como-usar">passo a passo de resgate</a>.</p><h2>Se mesmo assim não funcionar</h2><p>Vote “Não está funcionando” naquele código pra tirar ele do caminho da próxima pessoa, escolha outro código da lista com votos recentes de “Funcionando” e tente de novo na hora. Cada tentativa certa dentro do prazo vale mais que ficar testando o mesmo código morto. E lembre: o prêmio em tokens depende da oferta atual de cada conta, sem valor fixo — veja <a href="?p=guia-quantos-tokens">quantos tokens o código rende</a>.</p>',
    ],
    'guia-passou-48-horas' => [
        'Passei das 48 horas no Muse: ainda dá pra ganhar tokens?', 'Passou das 48 horas desde que baixou o Muse e o código não funciona mais? Veja o que ainda dá pra fazer: ganhar tokens divulgando o seu próprio código.',
        '<p>Você achou um código de convite, foi resgatar e o Muse recusou porque você baixou o app há mais de 48 horas. A primeira verdade, sem rodeio: <strong>naquela conta, código de convite não volta a funcionar</strong>. A regra das 48 horas é do programa de convites, não é erro do código nem da lista — entenda os detalhes no <a href="?p=guia-48-horas">guia da regra das 48 horas</a>.</p><h2>O que NÃO adianta tentar</h2><p><strong>Desinstalar e instalar de novo não reinicia o prazo</strong>: a regra olha a conta e a primeira instalação, então trate o prazo como único. Trocar de código também não resolve: o problema não é o código, é a janela da sua conta, que já fechou. E nenhum site pode reabrir essa janela por você — quem prometesse isso estaria prometendo o que não controla.</p><h2>O que ainda dá pra fazer: ganhar pelo seu código</h2><p>Quem já usa o Muse tem o próprio código de convite — e é por ele que você ainda ganha tokens: quando alguém que acabou de baixar o Muse resgata o <strong>seu</strong> código dentro das 48 horas dela, os dois lados podem ganhar, conforme a oferta atual de cada conta. Ou seja: você perdeu o resgate como convidado, mas continua podendo ganhar como quem convida. O passo a passo está no guia <a href="?p=guia-divulgar-codigo">como ganhar tokens divulgando seu código</a>.</p><h2>Como colocar seu código pra ser resgatado</h2><ol><li>Copie seu código na sua conta do Muse (no app, em Configurações; em muse.ai, em Configurações &gt; Geral &gt; Uso), sem digitar à mão.</li><li>Coloque ele onde quem acabou de instalar procura agora: na página <a href="?p=divulgue">Divulgue seu código</a>, escolha o plano, pague com Pix aqui no site e seu código entra na <a href="./#lista">lista</a> com personagem próprio, pelo tempo do plano.</li><li>Peça pra quem resgatar votar “Funcionando”: os votos mantêm seu código confiável e ajudam a próxima pessoa.</li></ol><h2>Quantos tokens você ganha divulgando?</h2><p>Não há valor fixo: o prêmio depende da oferta atual de cada conta no momento do resgate, sem número prometido — veja o guia <a href="?p=guia-quantos-tokens">quantos tokens o código de convite rende</a>. Confira o saldo na sua conta depois dos resgates.</p><p class="mini">Resumo: passou das 48 horas, o resgate na sua conta acabou — mas ganhar tokens não. Divulgue o seu código pra quem ainda está dentro do prazo.</p>',
    ],
    'guia-tokens-acabando' => [
        'Tokens do Muse acabando? Como economizar e conseguir mais', 'Seus tokens do Muse estão acabando? Veja onde o consumo aparece na conta, o que mais gasta, como economizar e as formas reais de conseguir mais tokens.',
        '<p>Você usa o Muse todo dia e, quando mais precisa, os tokens acabam. Este guia mostra <strong>onde conferir o seu consumo</strong>, <strong>o que mais gasta tokens</strong> no uso diário, <strong>como economizar</strong> sem usar menos o app e <strong>como conseguir mais tokens</strong> de verdade — sem truque que não funciona.</p><h2>Onde ver quantos tokens você tem e quanto já usou</h2><p>O consumo aparece na sua própria conta do Muse: confira o <strong>saldo e o histórico de uso</strong> na área de uso da conta (em muse.ai, em <strong>Configurações &gt; Geral &gt; Uso</strong>). É lá que você vê quanto entrou — inclusive os tokens de código de convite resgatado ou de alguém que resgatou o seu código — e quanto as conversas já consumiram. Antes de sair procurando token novo, olhe esse histórico: na maioria dos casos, ele mostra exatamente onde o saldo foi embora.</p><h2>O que mais gasta tokens no dia a dia</h2><p>Três hábitos concentram quase todo o gasto de quem reclama que o token acaba rápido:</p><ol><li><strong>Conversa infinita sobre assuntos diferentes:</strong> quanto mais longa a conversa, mais o Muse relê tudo a cada resposta — e esse contexto inteiro consome tokens. Mudou de assunto, conversa nova.</li><li><strong>Pedir pra refazer tudo do zero várias vezes:</strong> cada nova versão de um texto, roteiro ou imagem gerada é um consumo inteiro de novo. Vale mais pedir ajustes pontuais sobre o que já foi gerado.</li><li><strong>Colar material enorme sem necessidade:</strong> textos, listas e documentos gigantes colados na conversa entram no consumo de cada resposta daquela conversa. Cole só o trecho que importa pra pergunta.</li></ol><h2>Como economizar tokens sem usar menos o Muse</h2><p><strong>Vá direto ao ponto no pedido</strong>: quanto mais claro o que você quer (formato, tamanho, objetivo), menos idas e vindas até a resposta certa. <strong>Feche o assunto e comece outra conversa</strong> quando trocar de tema, em vez de arrastar um histórico enorme. <strong>Revise antes de gerar de novo</strong>: leia a resposta inteira e peça a correção exata, em vez de pedir outra do zero. E <strong>aproveite o que já foi gerado</strong>: copie e guarde os resultados bons fora da conversa, pra não pagar de novo pela mesma resposta depois.</p><h2>Como conseguir mais tokens</h2><p>As formas reais são as do próprio programa do Muse:</p><ol><li><strong>Divulgue o seu código de convite:</strong> quando alguém que acabou de baixar o Muse resgata o seu código dentro das 48 horas dela, os dois lados podem ganhar tokens, conforme a oferta atual de cada conta. É a forma contínua de repor o saldo — o passo a passo está no guia <a href="?p=guia-divulgar-codigo">como ganhar tokens divulgando seu código</a>, e a página <a href="?p=divulgue">Divulgue seu código</a> coloca seu código na lista de quem está procurando agora.</li><li><strong>Resgate um código, se você ainda está nas suas 48 horas:</strong> instalou o Muse há menos de 48 horas e ainda não resgatou nenhum código? Pegue um código vivo na <a href="./#lista">lista da página inicial</a> e resgate já — entenda <a href="?p=guia-quantos-tokens">quantos tokens o código de convite rende</a>.</li><li><strong>Confira as ofertas da sua conta:</strong> campanhas e ofertas de convite mudam com o tempo e variam de conta pra conta. O que vale é a oferta mostrada na sua conta naquele momento — este site não promete valor fixo de tokens porque quem define é o Muse.</li></ol><p class="mini">Resumo: token acaba rápido quando a conversa é longa, repetida e cheia de material desnecessário. Economize encurtando o contexto e pedindo com clareza, e reponha o saldo divulgando o seu código pra quem acabou de instalar o Muse.</p>',
    ],
];
if (isset($guias[$p])) {
    [$t, $d, $bodyHtml] = $guias[$p];
    // FAQ proprio de cada guia (nada de FAQ generico repetido nas 3 paginas):
    // cada pergunta responde a busca real daquele guia.
    $faqsGuia = [
        'guia-como-usar' => [
            ['Onde fica "Resgatar código de convite" no app do Muse?', 'No app do Muse, abra Configurações e toque em "Resgatar código de convite". Digite o código de 6 caracteres e confirme.'],
            ['Como resgatar o código em muse.ai?', 'Entre em muse.ai, abra Configurações > Geral > Uso e use a opção "Resgatar código". Digite o código e confirme.'],
            ['Digitei o código certo e mesmo assim não funcionou. Por quê?', 'Os motivos mais comuns: passou das 48 horas desde a instalação do Muse, o código esgotou o limite de cerca de 20 a 30 resgates, ou houve troca de caractere (letra O por número 0). Copie o código com o botão de copiar e, se ele esgotou, tente outro da lista.'],
        ],
        'guia-48-horas' => [
            ['Por que meu código do Muse não funciona?', 'Na maioria dos casos é a regra das 48 horas: o código só funciona pra quem baixou o Muse nas últimas 48 horas. Também pode ser código esgotado (limite de cerca de 20 a 30 resgates) ou caractere trocado ao digitar.'],
            ['As 48 horas contam da instalação ou da criação da conta?', 'Da instalação do Muse no aparelho. Baixou há mais de 48 horas, o resgate de código de convite é recusado naquela conta.'],
            ['Desinstalar e instalar o Muse de novo reinicia o prazo das 48 horas?', 'Não conte com esse atalho: a regra olha a conta e a primeira instalação, então trate o prazo como único e resgate o quanto antes.'],
            ['Um código esgotado pode voltar a funcionar?', 'Não. Código esgotado não volta; quem divulga precisa de um código novo. Por isso a lista da página inicial mostra os votos de "Funcionando" em cada código.'],
        ],
        'guia-quantos-tokens' => [
            ['Quantos tokens ganha com um código de convite do Muse?', 'Não há um valor fixo: o prêmio em tokens depende da oferta atual de cada conta no Muse. Confira a oferta mostrada na sua conta na tela de resgate — é esse valor que vale pra você naquele momento.'],
            ['Quem ganha tokens quando um código é resgatado?', 'Podem ganhar os dois lados: quem resgata o código dentro do prazo e quem convidou (o dono do código), sempre conforme a oferta atual de cada conta.'],
            ['Por que meu amigo ganhou uma quantidade diferente da minha?', 'Porque a oferta de convite pode mudar com o tempo e variar de conta pra conta. Duas pessoas resgatando em momentos diferentes podem receber quantidades diferentes de tokens.'],
            ['Onde confiro quantos tokens entraram na minha conta?', 'Depois do resgate, confira o saldo e o histórico de uso na sua conta do Muse. Se o resgate foi recusado, o motivo mais comum é a regra das 48 horas desde a instalação.'],
        ],
        'guia-divulgar-codigo' => [
            ['Como ganhar tokens divulgando meu código do Muse?', 'Quando outra pessoa resgata o seu código de convite dentro das 48 horas da instalação dela, os dois lados podem ganhar tokens, conforme a oferta atual de cada conta. Coloque seu código na página Divulgue pra ele ser achado por quem acabou de instalar.'],
            ['Onde fica meu código de convite do Muse?', 'Na sua conta do Muse, na área de convite: no app, em Configurações; em muse.ai, em Configurações > Geral > Uso. É um código curto de 6 caracteres.'],
            ['Por que ninguém resgata o código que eu divulgo?', 'O motivo mais comum é o prazo: só resgata quem baixou o Muse nas últimas 48 horas. Código em post antigo chega em quem já passou do prazo. Numa lista viva, com votos de Funcionando, ele é visto por quem está dentro do prazo agora.'],
            ['Divulgar o código do Muse é de graça?', 'Compartilhar o código não custa nada. Neste site, manter o código na lista pelo tempo de um plano é pago com Pix na página Divulgue, com ativação automática na confirmação do pagamento.'],
        ],
        'guia-como-conseguir' => [
            ['Como conseguir um código de convite do Muse?', 'Pegue um código funcionando na lista da página inicial do Muse Códigos, copie com um clique e resgate no app (Configurações > Resgatar código de convite) ou em muse.ai (Configurações > Geral > Uso > Resgatar código), dentro das 48 horas da instalação.'],
            ['Código de convite do Muse é de graça?', 'Sim: os códigos da lista são compartilhados pela comunidade e resgatar não custa nada. O prêmio em tokens depende da oferta atual de cada conta.'],
            ['Como divulgar meu código do Muse?', 'Na página Divulgue seu código, escolha o plano e pague com Pix aqui no site: seu código entra no ar sozinho com personagem próprio e fica na lista pelo tempo do plano.'],
        ],
        'guia-codigo-funcionando' => [
            ['Como saber se um código do Muse está funcionando?', 'Olhe os votos recentes do código na lista da página inicial: votos recentes de “Funcionando” indicam que ele ainda aceita resgates. Muitos votos seguidos de “Não está funcionando” indicam código esgotado (limite de cerca de 20 a 30 resgates).'],
            ['Um código que funcionou ontem pode não funcionar hoje?', 'Sim. Cada código tem limite de cerca de 20 a 30 resgates; atingiu o limite, ele para de funcionar. Por isso a lista é mantida pelos votos de quem resgatou por último.'],
            ['Copiei o código certo e ele não funcionou. O que faço?', 'Confira se você instalou o Muse há menos de 48 horas, vote “Não está funcionando” naquele código e tente outro da lista com votos recentes de “Funcionando”, sem perder tempo: sua janela de 48 horas continua correndo.'],
        ],
        'guia-passou-48-horas' => [
            ['Passei das 48 horas no Muse. Ainda consigo resgatar um código de convite?', 'Não naquela conta: o resgate só funciona pra quem baixou o Muse nas últimas 48 horas, e a janela não reabre. O que continua valendo é ganhar tokens divulgando o seu próprio código pra quem ainda está dentro do prazo.'],
            ['Desinstalar e instalar o Muse de novo reinicia o prazo das 48 horas?', 'Não conte com esse atalho: a regra olha a conta e a primeira instalação, então trate o prazo como único.'],
            ['Como ganho tokens depois que passei das 48 horas?', 'Divulgando o seu código de convite: quando alguém que acabou de baixar o Muse resgata o seu código dentro das 48 horas dela, os dois lados podem ganhar tokens, conforme a oferta atual de cada conta. Coloque seu código na página Divulgue.'],
            ['Vale a pena tentar vários códigos depois das 48 horas?', 'Não: o problema é a janela da sua conta, não o código. Nenhum código da lista será aceito naquela conta depois do prazo.'],
        ],
        'guia-tokens-acabando' => [
            ['Por que meus tokens do Muse acabam tão rápido?', 'Os maiores vilões são conversas muito longas (o contexto inteiro é relido a cada resposta), pedir gerações novas do zero várias vezes e colar textos enormes na conversa. Confira o histórico de uso na sua conta pra ver onde o saldo foi.'],
            ['Onde vejo quantos tokens eu ainda tenho no Muse?', 'Na sua conta do Muse, na área de uso: em muse.ai, abra Configurações > Geral > Uso e confira o saldo e o histórico de uso. É lá que aparecem os tokens que entraram por código de convite e o consumo das conversas.'],
            ['Como economizar tokens no Muse?', 'Peça com clareza (formato, tamanho e objetivo), comece uma conversa nova ao trocar de assunto, peça ajustes pontuais em vez de gerar tudo do zero e cole só o trecho necessário de textos longos.'],
            ['Como conseguir mais tokens no Muse?', 'Divulgando o seu código de convite: quando alguém que acabou de baixar o Muse resgata o seu código dentro das 48 horas dela, os dois lados podem ganhar, conforme a oferta atual de cada conta. Se você instalou o Muse há menos de 48 horas e ainda não resgatou um código, pegue um código funcionando na lista da página inicial e resgate já.'],
        ],
    ];
    $faqPares = $faqsGuia[$p] ?? [['Os códigos do Muse funcionam depois de 48 horas?', 'Não. Os códigos só funcionam pra quem baixou o Muse nas últimas 48 horas.']];
    $faqLd = ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(fn($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]], $faqPares)];
    $crumb = ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [['@type' => 'ListItem', 'position' => 1, 'name' => 'Muse Códigos', 'item' => $base . '/'], ['@type' => 'ListItem', 'position' => 2, 'name' => $t, 'item' => $base . '/?p=' . $p]]];
    $art = ['@context' => 'https://schema.org', '@type' => 'Article', 'headline' => $t, 'description' => $d, 'inLanguage' => 'pt-BR', 'mainEntityOfPage' => $base . '/?p=' . $p, 'image' => ['@type' => 'ImageObject', 'url' => $base . '/assets/logo.webp', 'width' => 1200, 'height' => 630], 'datePublished' => '2026-12-23', 'dateModified' => date('Y-m-d'), 'author' => ['@type' => 'Organization', 'name' => 'Muse Códigos', 'url' => $base . '/'], 'publisher' => ['@type' => 'Organization', 'name' => 'Muse Códigos', 'url' => $base . '/', 'logo' => ['@type' => 'ImageObject', 'url' => $base . '/assets/logo.webp', 'width' => 1200, 'height' => 630]]];
    head_html($t . ' | Muse Códigos', $d, '/?p=' . $p, '<script type="application/ld+json">' . json_encode($faqLd, JSON_UNESCAPED_UNICODE) . '</script><script type="application/ld+json">' . json_encode($crumb, JSON_UNESCAPED_UNICODE) . '</script><script type="application/ld+json">' . json_encode($art, JSON_UNESCAPED_UNICODE) . '</script>');
    $faqHtml = '<h2>Perguntas frequentes</h2>';
    foreach ($faqPares as $f) $faqHtml .= '<details class="faq-item"><summary>' . h($f[0]) . '</summary><p>' . h($f[1]) . '</p></details>';
    echo '<nav class="migalha" aria-label="Trilha"><a href="' . $base . '/">Início</a> &rsaquo; <span>' . h($t) . '</span></nav><article class="guia"><h1>' . h($t) . '</h1>' . $bodyHtml . $faqHtml . '</article>';
    foot_html(); exit;
}

// ---------- ADMIN (so do dono) ----------
if ($p === 'admin' || $p === 'admin-setup' || $p === 'admin-recover') {
    $ownerEmail = cfg()['owner_email'];
    $hasPass = setting('owner_pass_hash') !== '';
    $logged = !empty($_SESSION['owner']) && $_SESSION['owner'] === $ownerEmail;
    if (!$logged && $p === 'admin' && !isset($_GET['sair']) && admin_remember_check()) { $_SESSION['owner'] = $ownerEmail; $logged = true; }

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
                head_html('Admin criado | Muse Códigos', 'Área administrativa do Muse Códigos.', '/?p=admin', '', true);
                echo '<section class="admin-box"><h1>Senha criada!</h1><p>Guarde seu código de recuperação (ele aparece só agora):</p><div class="codigo-destaque">' . h($rec) . '</div><p>Com ele você redefine a senha na própria tela, sem depender de e-mail.</p><a class="btn-divulgue" href="?p=admin">Entrar no admin</a></section>';
                foot_html(); exit;
            }
        }
        head_html('Criar senha do dono | Muse Códigos', 'Criação da senha do dono do Muse Códigos.', '/?p=admin-setup', '', true);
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
                admin_remember_revoke_all();
                header('Location: ?p=admin'); exit;
            }
        }
        head_html('Recuperar senha | Muse Códigos', 'Recuperação de senha do dono do Muse Códigos.', '/?p=admin-recover', '', true);
        echo '<section class="admin-box"><h1>Redefinir senha</h1>' . ($err ? '<p class="aviso-erro">' . h($err) . '</p>' : '') . '<form method="post"><label>Código de recuperação<input name="codigo" required></label><label>Nova senha<input type="password" name="senha" required minlength="8"></label><button class="btn-divulgue" type="submit">Redefinir senha</button></form></section>';
        foot_html(); exit;
    }
    // p=admin
    if (!$hasPass) { header('Location: ?p=admin-setup'); exit; }
    if (isset($_GET['sair'])) { unset($_SESSION['owner']); admin_remember_destroy(); header('Location: ?p=admin'); exit; }
    if (!$logged) {
        $err = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (login_locked()) $err = 'Muitas tentativas erradas. Tente de novo em 15 minutos.';
            else {
                $email = trim($_POST['email'] ?? ''); $pw = $_POST['senha'] ?? '';
                if ($email === $ownerEmail && password_verify($pw, setting('owner_pass_hash'))) { $_SESSION['owner'] = $ownerEmail; login_ok_reset(); admin_remember_create(); header('Location: ?p=admin'); exit; }
                login_fail(); $err = 'E-mail ou senha incorretos.';
            }
        }
        head_html('Entrar no admin | Muse Códigos', 'Área administrativa do Muse Códigos, só do dono.', '/?p=admin', '', true);
        echo '<section class="admin-box"><h1>Admin — só do dono</h1>' . ($err ? '<p class="aviso-erro">' . h($err) . '</p>' : '') . '<form method="post"><label>E-mail<input type="email" name="email" required></label><label>Senha<input type="password" name="senha" required></label><button class="btn-divulgue" type="submit">Entrar</button></form><p><a href="?p=admin-recover">Esqueci a senha — usar código de recuperação</a></p></section>';
        foot_html(); exit;
    }
    // logado: acoes
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $act = $_POST['act'] ?? '';
        if ($act === 'featured') set_setting('featured_code', strtoupper(trim($_POST['featured'] ?? featured_code())));
        if ($act === 'mp_token_save') {
            $tk = trim((string)($_POST['mp_token'] ?? ''));
            if ($tk !== '') { set_setting('mp_token', $tk); $_SESSION['admin_flash'] = 'Credencial de pagamento salva. O checkout Pix já pode gerar pagamentos.'; }
            else $_SESSION['admin_flash'] = 'ERRO: credencial vazia — nada foi alterado.';
        }
        if ($act === 'pin_price') {
            $pv = parse_price((string)($_POST['pin_price'] ?? ''));
            if ($pv > 0) {
                set_setting('pin_top_price', number_format($pv, 2, '.', ''));
                // Pedido 87: confere a gravacao relendo do banco; nunca some em silencio.
                $_SESSION['admin_flash'] = abs(pin_top_price() - $pv) < 0.005
                    ? 'Valor do extra “Fixar no topo” salvo: R$ ' . number_format($pv, 2, ',', '.') . '.'
                    : 'ERRO: o valor do extra NÃO foi gravado. Tente de novo.';
            } else $_SESSION['admin_flash'] = 'ERRO: valor do extra inválido — nada foi alterado.';
        }
        if ($act === 'plan_save') {
            $id = (int)($_POST['id'] ?? 0);
            $nm = trim($_POST['name'] ?? 'Plano'); if ($nm === '') $nm = 'Plano';
            $pr = parse_price((string)($_POST['price'] ?? ''));
            $dv = max(1, (int)($_POST['duration_value'] ?? 1)); $du = ($_POST['duration_unit'] ?? 'days') === 'hours' ? 'hours' : 'days';
            $ac = isset($_POST['active']) ? 1 : 0;
            if ($pr <= 0) {
                $_SESSION['admin_flash'] = 'ERRO: preço inválido — o plano NÃO foi alterado. Digite um valor maior que zero (ex.: 7,50).';
            } else {
                if ($id > 0) db()->prepare("UPDATE plans SET name=?, price=?, duration_value=?, duration_unit=?, active=? WHERE id=?")->execute([$nm, $pr, $dv, $du, $ac, $id]);
                else { db()->prepare("INSERT INTO plans (name, price, duration_value, duration_unit, active) VALUES (?,?,?,?,?)")->execute([$nm, $pr, $dv, $du, $ac]); $id = (int)db()->lastInsertId(); }
                // Pedido 87: rele o plano do banco na hora — o que vale e o que
                // foi gravado de verdade, e o dono ve a confirmacao na tela.
                $chk = db()->prepare("SELECT price FROM plans WHERE id=?"); $chk->execute([$id]);
                $saved = $chk->fetchColumn();
                $_SESSION['admin_flash'] = ($saved !== false && abs((float)$saved - $pr) < 0.005)
                    ? 'Plano salvo: ' . $nm . ' — R$ ' . number_format($pr, 2, ',', '.') . ' (' . $dv . ' ' . ($du === 'hours' ? 'hora(s)' : 'dia(s)') . ($ac ? ', ativo' : ', desativado') . '). Já está valendo na página Divulgue e no checkout.'
                    : 'ERRO: o plano NÃO foi gravado. Tente de novo.';
            }
        }
        if ($act === 'banner_upload' && isset($_FILES['banner']) && $_FILES['banner']['error'] === UPLOAD_ERR_OK) {
            $extOk = ['webp' => 'image/webp', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif'];
            $ext = strtolower(pathinfo($_FILES['banner']['name'], PATHINFO_EXTENSION));
            $mime = mime_content_type($_FILES['banner']['tmp_name']);
            if (isset($extOk[$ext]) && $extOk[$ext] === $mime && $_FILES['banner']['size'] <= 3 * 1024 * 1024) {
                $dirB = __DIR__ . '/assets/banners';
                if (!is_dir($dirB)) mkdir($dirB, 0775, true);
                $fname = 'banner-' . date('YmdHis') . '-' . bin2hex(random_bytes(3)) . '.' . $ext;
                if (move_uploaded_file($_FILES['banner']['tmp_name'], $dirB . '/' . $fname)) {
                    $ord = (int)db()->query("SELECT COALESCE(MAX(sort_order), -1) + 1 FROM banners")->fetchColumn();
                    db()->prepare("INSERT INTO banners (image, link, active, sort_order) VALUES (?,?,1,?)")->execute([$fname, trim($_POST['link'] ?? ''), $ord]);
                }
            }
        }
        if ($act === 'banner_link') db()->prepare("UPDATE banners SET link = ? WHERE id = ?")->execute([trim($_POST['link'] ?? ''), (int)$_POST['id']]);
        if ($act === 'banner_toggle') db()->prepare("UPDATE banners SET active = 1 - active WHERE id = ?")->execute([(int)$_POST['id']]);
        if ($act === 'banner_delete') {
            $st = db()->prepare("SELECT image FROM banners WHERE id = ?"); $st->execute([(int)$_POST['id']]);
            $imgDel = (string)($st->fetchColumn() ?: '');
            db()->prepare("DELETE FROM banners WHERE id = ?")->execute([(int)$_POST['id']]);
            if ($imgDel !== '' && $imgDel !== 'banner-ganhe-1-bilhao.webp') { $fDel = __DIR__ . '/assets/banners/' . basename($imgDel); if (is_file($fDel)) unlink($fDel); }
        }
        if ($act === 'banner_up' || $act === 'banner_down') {
            $rowsB = all_banners();
            foreach ($rowsB as $k => $rb) {
                if ((int)$rb['id'] === (int)$_POST['id']) {
                    $j = $act === 'banner_up' ? $k - 1 : $k + 1;
                    if (isset($rowsB[$j])) {
                        db()->prepare("UPDATE banners SET sort_order = ? WHERE id = ?")->execute([(int)$rowsB[$j]['sort_order'], (int)$rb['id']]);
                        db()->prepare("UPDATE banners SET sort_order = ? WHERE id = ?")->execute([(int)$rb['sort_order'], (int)$rowsB[$j]['id']]);
                    }
                    break;
                }
            }
        }
        if ($act === 'code_hide') db()->prepare("UPDATE codes SET status='hidden_admin' WHERE id=?")->execute([(int)$_POST['id']]);
        if ($act === 'code_show') db()->prepare("UPDATE codes SET status='active' WHERE id=?")->execute([(int)$_POST['id']]);
        $abaMap = ['featured' => 'configuracoes', 'mp_token_save' => 'configuracoes', 'pin_price' => 'comercial', 'plan_save' => 'comercial', 'banner_upload' => 'configuracoes', 'banner_link' => 'configuracoes', 'banner_toggle' => 'configuracoes', 'banner_delete' => 'configuracoes', 'banner_up' => 'configuracoes', 'banner_down' => 'configuracoes', 'code_hide' => 'codigos', 'code_show' => 'codigos'];
        header('Location: ?p=admin&aba=' . ($abaMap[$act] ?? 'visao')); exit;
    }
    process_expiry();
    $allPlans = db()->query("SELECT * FROM plans ORDER BY price ASC")->fetchAll(PDO::FETCH_ASSOC);
    $ativos = db()->query("SELECT * FROM codes WHERE status='active' ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
    $outros = db()->query("SELECT * FROM codes WHERE status!='active' ORDER BY id DESC LIMIT 60")->fetchAll(PDO::FETCH_ASSOC);
    $recebido = (float)db()->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='approved'")->fetchColumn();
    // Design em blocos aprovado (pedido 85, mockup pagina-admin-v3-blocos)
    $aba = $_GET['aba'] ?? 'visao';
    if (!in_array($aba, ['visao', 'codigos', 'comercial', 'configuracoes'], true)) $aba = 'visao';
    $periodo = (int)($_GET['periodo'] ?? 30);
    if (!in_array($periodo, [7, 30, 0], true)) $periodo = 30;
    $planosAtivos = count(array_filter($allPlans, fn($x) => !empty($x['active'])));
    $fixados = count(array_filter($ativos, fn($x) => !empty($x['pinned'])));
    $vencidos = count(array_filter($outros, fn($x) => $x['status'] === 'expired'));
    $visitas = count_events('visit', $periodo);
    $copias = count_events('copy', $periodo);
    adm_head('Painel Administrativo | Muse Códigos');
    echo '<header class="adm-topo"><a href="' . $base . '/" class="adm-logo"><img src="' . $base . '/assets/logo-header.webp" alt="Muse Códigos" width="220" height="64"></a><span class="adm-topo-acoes"><a class="adm-icone-btn" href="?p=admin&aba=codigos" aria-label="Avisos">' . adm_icon('bell') . ($vencidos > 0 ? '<i class="adm-dot"></i>' : '') . '</a><a class="adm-icone-btn" href="?p=admin&aba=configuracoes" aria-label="Perfil do dono">' . adm_icon('user') . '</a><a class="adm-sair" href="?p=admin&sair=1">Sair</a></span></header>';
    echo '<h1 class="adm-titulo">Painel Administrativo</h1><p class="adm-sub">Gerencie e acompanhe tudo do Muse Códigos</p>';
    $abas = ['visao' => ['home', 'Visão Geral'], 'codigos' => ['layers', 'Códigos'], 'comercial' => ['chart', 'Comercial'], 'configuracoes' => ['gear', 'Configurações']];
    echo '<nav class="adm-abas">';
    foreach ($abas as $k => $v) echo '<a class="adm-aba' . ($aba === $k ? ' ativa' : '') . '" href="?p=admin&aba=' . $k . '">' . adm_icon($v[0]) . '<span>' . $v[1] . '</span></a>';
    echo '</nav>';
    // Confirmacao visivel de gravacao (pedido 87): salvar nunca e silencioso.
    if (!empty($_SESSION['admin_flash'])) {
        $flash = (string)$_SESSION['admin_flash']; unset($_SESSION['admin_flash']);
        $isErr = str_starts_with($flash, 'ERRO');
        echo '<p style="margin:14px auto;max-width:860px;padding:12px 16px;border-radius:12px;font-weight:600;' . ($isErr ? 'background:#ffe3e3;color:#8f1d1d;border:1px solid #f3b1b1' : 'background:#e2f7e3;color:#14571c;border:1px solid #a9dcab') . '">' . h($flash) . '</p>';
    }
    if ($aba === 'visao') {
        echo '<section class="adm-bloco" id="indicadores"><div class="adm-bloco-topo"><h2><span class="adm-h-ico">' . adm_icon('chart') . '</span>Principais indicadores</h2><form method="get" class="adm-periodo"><input type="hidden" name="p" value="admin"><input type="hidden" name="aba" value="visao"><select name="periodo" onchange="this.form.submit()" aria-label="Período"><option value="7"' . ($periodo === 7 ? ' selected' : '') . '>Últimos 7 dias</option><option value="30"' . ($periodo === 30 ? ' selected' : '') . '>Últimos 30 dias</option><option value="0"' . ($periodo === 0 ? ' selected' : '') . '>Todo o período</option></select></form></div><div class="adm-grade">'
            . adm_card('ticket', (string)count($ativos), 'Códigos no ar')
            . adm_card('eye', (string)$visitas, 'Visitas')
            . adm_card('cursor', (string)$copias, 'Cliques em copiar')
            . adm_card('pin2', (string)$fixados, 'Fixados no topo')
            . '</div></section>';
        echo '<section class="adm-bloco"><h2><span class="adm-h-ico">' . adm_icon('coins') . '</span>Resumo financeiro</h2><div class="adm-grade">'
            . adm_card('wallet', 'R$ ' . number_format($recebido, 2, ',', '.'), 'Recebido (Pix)')
            . adm_card('layers', (string)$planosAtivos, 'Planos ativos')
            . adm_card('tag', 'R$ ' . number_format(pin_top_price(), 2, ',', '.'), 'Fixar no topo')
            . adm_card('clock', (string)$vencidos, 'Códigos vencidos')
            . '</div></section>';
        echo '<section class="adm-bloco"><h2><span class="adm-h-ico">' . adm_icon('bolt') . '</span>Acessos rápidos</h2><div class="adm-rapidos">'
            . '<a href="?p=admin&aba=codigos">' . adm_icon('ticket') . '<span>Códigos</span></a>'
            . '<a href="?p=admin&aba=comercial">' . adm_icon('layers') . '<span>Planos</span></a>'
            . '<a href="?p=admin&aba=configuracoes#banners">' . adm_icon('image') . '<span>Banners</span></a>'
            . '<a href="?p=admin&aba=configuracoes#destaque">' . adm_icon('star') . '<span>Destaque</span></a>'
            . '<a href="?p=admin&aba=comercial#fixar">' . adm_icon('pin2') . '<span>Fixar no topo</span></a>'
            . '<a href="?p=admin&aba=visao#indicadores">' . adm_icon('chart') . '<span>Análises</span></a>'
            . '</div></section>';
        echo '</main></body></html>'; exit;
    }
    if ($aba === 'configuracoes') {
    echo '<section class="admin-box adm-secao" id="destaque"><h2>Código de destaque do dono</h2><form method="post"><input type="hidden" name="act" value="featured"><input name="featured" value="' . h(featured_code()) . '" maxlength="6" style="text-transform:uppercase"> <button type="submit">Salvar destaque</button></form></section>';
    $mpOk = mp_token() !== '';
    $mpErr = setting('mp_last_error', '');
    echo '<section class="admin-box adm-secao" id="pagamento"><h2>Pagamento Pix — Checkout Transparente (Mercado Pago)</h2><p>Status da credencial: <strong>' . ($mpOk ? 'configurada' : 'NÃO configurada — o Pix não gera enquanto estiver vazia') . '</strong></p>' . ($mpErr !== '' ? '<p class="mini">Último erro ao gerar Pix: ' . h($mpErr) . '</p>' : '')
    . '<p class="mini">Como o Checkout Transparente funciona aqui (pedido 112): o Pix é gerado pela Orders API do Mercado Pago e o QR Code + copia e cola aparecem na página de pagamento do próprio site; a confirmação ativa o código sozinha pelo webhook e pela consulta automática da página. Requisitos de produção: (1) Access Token de <strong>PRODUÇÃO</strong> nesta tela (o de teste não processa Pix real); (2) <strong>CHAVE PIX cadastrada</strong> na mesma conta do Mercado Pago — sem ela a API recusa o Pix: app do Mercado Pago &gt; Pix &gt; Minhas chaves &gt; Cadastrar chave; (3) webhook configurado no painel da aplicação do Mercado Pago (Suas integrações &gt; Webhooks), tópico <strong>Pedidos (order)</strong>, apontando pra: <strong>' . h(site_url() . '/webhook.php') . '</strong> — a Orders API não recebe a URL no corpo do pedido, por isso esse cadastro no painel é o que garante a confirmação mesmo com a página de pagamento fechada.</p>'
    . '<form method="post"><input type="hidden" name="act" value="mp_token_save"><label>Access Token de PRODUÇÃO do Mercado Pago (colado aqui, direto nesta tela — nunca aparece de volta)<input type="password" name="mp_token" autocomplete="off" placeholder="Cole a credencial de produção e salve"></label> <button type="submit">Salvar credencial</button></form></section>';
    }
    if ($aba === 'comercial') {
    echo '<section class="admin-box adm-secao" id="fixar"><h2>Resumo financeiro</h2><p>Recebido (pagamentos confirmados): <strong>R$ ' . number_format($recebido, 2, ',', '.') . '</strong> · Planos ativos: <strong>' . $planosAtivos . '</strong> · Códigos vencidos: <strong>' . $vencidos . '</strong></p>';
    echo '<h2>Extra: Fixar no topo</h2><p class="mini">Valor do extra cobrado junto com o plano quando a pessoa marca “Fixar no topo” na página Divulgue. O código dela entra no carrossel de destaque da inicial, depois do seu.</p><form method="post" class="plan-edit"><input type="hidden" name="act" value="pin_price"><label>R$ <input name="pin_price" value="' . number_format(pin_top_price(), 2, '.', '') . '" size="6"></label><button type="submit">Salvar valor do extra</button></form></section>';
    }
    if ($aba === 'configuracoes') {
    echo '<section class="admin-box adm-secao" id="banners"><h2>Banners do carrossel da inicial</h2><p class="mini">O carrossel fica no topo da página inicial, no lugar do título antigo. Banner ativo aparece no ar; use as setas pra ordenar.</p>';
    echo '<form method="post" enctype="multipart/form-data" class="plan-edit"><input type="hidden" name="act" value="banner_upload"><input type="file" name="banner" accept="image/webp,image/jpeg,image/png,image/gif" required><input name="link" placeholder="Link opcional (https://...)"><button type="submit">Enviar banner novo</button></form>';
    foreach (all_banners() as $b) {
        echo '<div class="admin-item banner-item"><img src="' . $base . '/assets/banners/' . h($b['image']) . '" alt="Banner" width="180" height="95" loading="lazy" style="border-radius:10px;object-fit:cover">'
            . '<span>' . h($b['image']) . ' · ' . ($b['active'] ? '<strong>ativo</strong>' : 'inativo') . '</span>'
            . '<form method="post"><input type="hidden" name="act" value="banner_link"><input type="hidden" name="id" value="' . (int)$b['id'] . '"><input name="link" value="' . h($b['link']) . '" placeholder="Link opcional"><button type="submit">Salvar link</button></form>'
            . '<form method="post"><input type="hidden" name="act" value="banner_toggle"><input type="hidden" name="id" value="' . (int)$b['id'] . '"><button type="submit">' . ($b['active'] ? 'Desativar' : 'Ativar') . '</button></form>'
            . '<form method="post"><input type="hidden" name="act" value="banner_up"><input type="hidden" name="id" value="' . (int)$b['id'] . '"><button type="submit" aria-label="Subir">↑</button></form>'
            . '<form method="post"><input type="hidden" name="act" value="banner_down"><input type="hidden" name="id" value="' . (int)$b['id'] . '"><button type="submit" aria-label="Descer">↓</button></form>'
            . '<form method="post" onsubmit="return confirm(\'Excluir este banner?\')"><input type="hidden" name="act" value="banner_delete"><input type="hidden" name="id" value="' . (int)$b['id'] . '"><button type="submit">Excluir</button></form></div>';
    }
    echo '</section>';
    }
    if ($aba === 'comercial') {
    echo '<section class="admin-box adm-secao"><h2>Planos / pacotes</h2>';
    foreach ($allPlans as $pl) {
        echo '<form method="post" class="plan-edit"><input type="hidden" name="act" value="plan_save"><input type="hidden" name="id" value="' . (int)$pl['id'] . '"><input name="name" value="' . h($pl['name']) . '"><input name="price" value="' . number_format((float)$pl['price'], 2, '.', '') . '" size="6"><input name="duration_value" type="number" min="1" value="' . (int)$pl['duration_value'] . '" size="4"><select name="duration_unit"><option value="days"' . ($pl['duration_unit'] === 'days' ? ' selected' : '') . '>dias</option><option value="hours"' . ($pl['duration_unit'] === 'hours' ? ' selected' : '') . '>horas</option></select><label><input type="checkbox" name="active" ' . ($pl['active'] ? 'checked' : '') . '> ativo</label><button type="submit">Salvar</button></form>';
    }
    echo '<form method="post" class="plan-edit"><input type="hidden" name="act" value="plan_save"><input type="hidden" name="id" value="0"><input name="name" placeholder="Novo plano" required><input name="price" placeholder="0.00" size="6" required><input name="duration_value" type="number" min="1" value="1" size="4"><select name="duration_unit"><option value="days">dias</option><option value="hours">horas</option></select><label><input type="checkbox" name="active" checked> ativo</label><button type="submit">Criar plano</button></form>';
    echo '</section>';
    }
    if ($aba === 'codigos') {
    echo '<section class="admin-box adm-secao"><h2>Códigos ativos (' . count($ativos) . ')</h2><div class="admin-lista">';
    foreach ($ativos as $c) echo '<div class="admin-item"><strong>' . h($c['code']) . '</strong> <span>' . h($c['source']) . (!empty($c['pinned']) ? ' · <strong>fixado no topo</strong>' : '') . ($c['expires_at'] ? ' · vence ' . h($c['expires_at']) : '') . ' · ok ' . (int)$c['votes_ok'] . ' / não ' . (int)$c['votes_bad'] . '</span><form method="post"><input type="hidden" name="act" value="code_hide"><input type="hidden" name="id" value="' . (int)$c['id'] . '"><button type="submit">Tirar do ar</button></form></div>';
    echo '</div><h2>Códigos vencidos / fora da lista</h2><div class="admin-lista">';
    foreach ($outros as $c) echo '<div class="admin-item"><strong>' . h($c['code']) . '</strong> <span>' . h($c['status']) . '</span><form method="post"><input type="hidden" name="act" value="code_show"><input type="hidden" name="id" value="' . (int)$c['id'] . '"><button type="submit">Voltar ao ar</button></form></div>';
    echo '</div></section>';
    }
    echo '</main></body></html>'; exit;
}

// ---------- 404 ----------
http_response_code(404);
head_html('Página não encontrada | Muse Códigos', 'Página não encontrada no Muse Códigos.', '/404', '', true);
echo '<section class="hero"><h1>Página não encontrada</h1><p class="sub">Essa página não existe. Volte pra <a href="' . $base . '/">página inicial</a> e pegue um código funcionando.</p></section>';
foot_html();
