# Ponto de Escuta - PI II

PHP 8.3 + MySQL 8.4 em uma EC2 Debian 13, publicada pelo Nginx Proxy Manager.

- Site: https://34.231.137.184
- Proxy Manager: http://34.231.137.184:81
- MySQL: 127.0.0.1:3306, acesso remoto por tunel SSH.
- Zabbix Agent 2: TCP 10050, TLS PSK; futuro servidor deve ter seu IP privado autorizado.

## CI/CD
Pull requests validam PHP, Compose e SQL em MySQL isolado. Push em main valida e publica automaticamente a mesma SHA. O job usa OIDC GitHub com token temporario verificado no servidor: assinatura RS256, emissor, audiencia, validade, repositorio, ID imutavel, dono, branch, workflow e commit. A conexao HTTPS valida o certificado publico Let's Encrypt emitido para o IP. A renovacao automatica roda duas vezes ao dia; o teste de renovacao passou. Nenhuma chave SSH da AWS fica no repositorio ou em secrets.

O receptor fica ligado apenas ao endereco da ponte Docker, atras do Nginx, e executa somente /usr/local/sbin/pi-deploy SHA. O deploy confere se a SHA ainda e a ponta da main. A instalacao inicial do receptor exige administracao no host; nao e realizada por pull requests. O certificado publico de curta duracao renova automaticamente via Certbot. As configuracoes do host estao em deploy/host/.

deploy/deploy.sh faz backup, build, atualizacao, healthcheck e tenta restaurar a imagem anterior em falhas de ativacao. Banco e sessoes persistem entre releases. Mudancas destrutivas de schema exigem migracao revisada; o deploy nao reimporta o banco. Backups e releases anteriores ficam locais e nao sao eliminados automaticamente.

## Dados e acesso
Ver database/modelos.md, database/schema.sql, database/demo.sql e database/exercicios.sql. Producao nao recebe os dados ficticios. Credenciais ficam apenas em /opt/projeto-integrador/.env; credenciais administrativas em /opt/projeto-integrador/admin-credentials.txt, acessivel a root. O painel da psicologa usa autenticacao HTTP Basic sobre HTTPS. Cookies PHP exigem HTTPS. O Nginx Proxy Manager continua na porta 81 conforme a instalacao inicial.

## Monitoramento
Instalado como servico do host: zabbix-agent2. Hostname pi-web-aws-01, ListenPort 10050, Server=127.0.0.1, TLSAccept=psk, TLSPSKIdentity=pi-web-aws-01. A PSK fica em /etc/zabbix/pi-agent.psk e nao e versionada. Ao criar a VM Zabbix, incluir seu IP privado em Server e liberar TCP 10050 somente daquela origem no Security Group. O agente nao e um painel HTTP e nao passa pelo proxy reverso web.

## Escopo posterior
Segunda VM Zabbix, coleta remota, topologia completa (40 computadores, tres servidores, cinco switches, dois links e Routerboard), adequacao de capacidade. A instancia atual tem cerca de 1 GiB RAM, abaixo dos 2 GiB previstos no modulo I; foi adicionado 1 GiB de swap para margem operacional, sem redimensionar a EC2.

## Backup
Backup diario local as 03:00 de Fortaleza (com ate 10 minutos de atraso aleatorio), alem do backup antes de cada deploy. Um teste de restauracao em schema temporario confirmou os 20 registros em cada tabela. Uma copia logica dos schemas de producao e demonstracao foi salva fora da EC2. Para copia externa recorrente ainda e necessario definir um destino (por exemplo, um bucket S3). Nenhum banco restaurado de teste permanece em producao.
