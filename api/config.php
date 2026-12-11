<?php
/**
 *Configuração do WEGIA
*/
define( 'DB_NAME', 'wegia' );
define( 'DB_USER', 'wegiauser' );
define( 'DB_PASSWORD', 'senha' );
define( 'DB_HOST', '127.0.0.1');
define( 'DB_CHARSET', 'utf8');
define( 'ROOT',dirname(__FILE__));
define( 'BKP_DIR', '/var/www/bkpWeGIA/');
define( 'BACKUP_SIGNING_KEY_FILE', BKP_DIR . '/.backup_signing_private.pem');
define( 'WWW', 'http://localhost/~laje/WeGIA/web/');
/**
 *Configuração da API
*/
define('API_BASE_URL', 'http://localhost/~laje/WeGIA/api/public/');
define('JWT_SECRET', '0108c548c5b5ce1b298695d53a097e6155cad6634c00b8f53c8dbdc170016b44');
define('ENV_APP', 'development');
define('CORS_ORIGIN', 'http://localhost');