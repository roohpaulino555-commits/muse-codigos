<?php
// CONFIGURACAO UNICA DO SITE — copie para config.php no servidor.
// O endereco do site vive SO aqui (site_url): links, canonical, sitemap,
// retorno e webhook do Mercado Pago derivam dele.
return [
    'site_url'        => 'https://seasoned-cornflowerblue-opossum-11.hostingersite.com', // TROCAR pelo subdominio gratuito real da Hostinger na publicacao
    'site_name'       => 'Muse Códigos',
    'owner_email'     => 'roohpaulino555@gmail.com',
    'featured_code'   => '6OE4GR', // codigo de destaque do dono (editavel no admin)
    'mp_access_token' => '', // Access Token de PRODUCAO do Mercado Pago (Checkout Transparente/Orders API, pedido 112): o dono cola direto no config.php do servidor, nunca por chat. Exige tambem CHAVE PIX cadastrada na conta do Mercado Pago.
    'from_email'      => 'no-reply@seasoned-cornflowerblue-opossum-11.hostingersite.com',
    'gsc_verification'=> '', // tag de verificacao do Google Search Console
    'db_name' => '', 'db_host' => 'localhost', 'db_user' => '', 'db_pass' => '', // vazio = SQLite em data/
];
