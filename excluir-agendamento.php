<?php
require __DIR__.'/app.php';
require_user(false);
http_response_code(410);
page_start('Fluxo atualizado');
empty_state('Esta ação mudou de lugar','Use a nova agenda ou abra suas conversas para continuar com segurança.','<a class="button" href="'.(staff()?'painel.php':'inicio.php').'">Voltar ao meu espaço</a>');
page_end();
