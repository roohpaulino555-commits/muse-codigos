# Muse Códigos

Site de divulgação de códigos de convite do Muse (PHP + SQLite/MySQL, sem dependências).

## Estrutura
- `index.php` — rotas: home (`/`), `?p=divulgue`, guias (`?p=guia-como-usar`, `?p=guia-48-horas`, `?p=guia-como-conseguir`, `?p=guia-quantos-tokens`), admin (`?p=admin`, setup em `?p=admin-setup`, recuperação em `?p=admin-recover`), voto (`?p=votar`) e 404 real.
- `lib.php` — banco, planos, códigos, votos, banners do carrossel, checkout Pix proprio (pedido 110: QR + copia e cola na propria pagina, sem sair do site e sem mostrar o servico de pagamentos pro comprador; pedido 112: motor = Checkout Transparente via Orders API do Mercado Pago — POST /v1/orders com payment_method pix/bank_transfer devolve QR + copia e cola, pago = status processed/accredited via GET /v1/orders/{id}, webhook topico "order" + consulta de status ativam sozinhos), trava de login. Requer Access Token de PRODUÇÃO e chave Pix cadastrada na conta do Mercado Pago.
- Personagens dos códigos (pedido 83): cada código usa o bonequinho peludinho do Muse de verdade, uma variação por código (cor/acessório/pose diferentes), em `assets/personagens/personagem-01.webp` a `personagem-21.webp` (512×512), com o mapa código→arquivo em `assets/personagens/mapa-codigos-personagens.md` e em `char_map()` no `lib.php`. O destaque usa `assets/personagens/personagem-destaque.jpg` (foto oficial de referência). Código novo fora do mapa recebe deterministicamente uma das 21 variações reais do bonequinho — nunca ilustração genérica/SVG.
- Carrossel da inicial (pedido 82): o topo da home é um carrossel de banners (passa sozinho, desliza, bolinhas), gerenciado no admin (enviar, ativar/desativar, ordenar, excluir, link opcional por banner). Imagens em `assets/banners/`; o banner aprovado `banner-ganhe-1-bilhao.webp` nasce ativo. Logo abaixo fica o cartão do código em destaque do dono.
- `webhook.php` — confirmação do pagamento Pix com conferência de valor/plano/pedido antes de ativar; aceita o tópico "order" da Orders API (pedido 112; configurar na aplicação do Mercado Pago apontando pra esta URL, pois a Orders API não aceita notification_url no corpo) e o tópico legado "payment"; expiração automática pelo prazo comprado (dias ou horas).
- `sitemap.php` (servido como `/sitemap.xml`), `robots.txt`, `.htaccess` (HTTPS forçado, config/dados bloqueados).

## Configuração (um lugar só)
Copie `config.example.php` para `config.php` no servidor e ajuste:
- `site_url` — endereço público (subdomínio gratuito da Hostinger). Tudo deriva dele.
- `featured_code` — código de destaque inicial do dono: `6OE4GR` (depois editável no admin).
- `mp_access_token` — Access Token de PRODUÇÃO do Mercado Pago (Checkout Transparente/Orders API, pedido 112), colado direto no servidor pelo dono ou salvo pela tela do admin (configurações > Pagamento Pix). Exige CHAVE PIX cadastrada na mesma conta do Mercado Pago e o webhook da aplicação do MP (tópico "order"/Pedidos) apontando pra `webhook.php` deste site — a Orders API não aceita `notification_url` no corpo; sem o webhook cadastrado, a confirmação cai só pela consulta automática da página de pagamento enquanto ela estiver aberta.
- `gsc_verification` — tag do Google Search Console.

## Conteúdo inicial
21 códigos reais garimpados (origem interna em codigos-garimpados.md, nunca exibida no site). Esgotados IABD26 e K64ZNI fora da lista.

## Admin
Só do dono (e-mail em `owner_email`). A senha é criada por ele na tela `?p=admin-setup`; a recuperação é por código único mostrado uma vez na criação, em `?p=admin-recover`, sem depender de e-mail. Conta comum/visitante nunca entra. Login trava por 15 min após 5 erros.
