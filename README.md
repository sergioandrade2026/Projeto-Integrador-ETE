# Ponto de Escuta - PI II

PHP 8.3 + MySQL 8.4 em uma EC2 Debian 13, publicada pelo Nginx Proxy Manager.

- Site: http://34.231.137.184
- Proxy Manager: http://34.231.137.184:81
- MySQL: 127.0.0.1:3306, acesso remoto por tunel SSH.
- Zabbix Agent 2: TCP 10050, TLS PSK; futuro servidor deve ter seu IP privado autorizado.

## CI/CD
Pull requests validam PHP, Compose e SQL em MySQL isolado. Push em main valida e publica automaticamente a mesma SHA. O job usa OIDC GitHub com token temporario verificado no servidor: assinatura RS256, emissor, audiencia, validade, repositorio, ID imutavel, dono, branch, workflow e commit. A conexao HTTPS usa certificado fixado em deploy/deploy-ca.crt. Nenhuma chave SSH da AWS fica no repositorio ou em secrets.

O receptor fica ligado apenas ao endereco da ponte Docker, atras do Nginx, e executa somente /usr/local/sbin/pi-deploy SHA. O deploy confere se a SHA ainda e a ponta da main. A instalacao inicial do receptor exige administracao no host; nao e realizada por pull requests. O certificado do canal CI vence em um ano e exige rotacao do certificado publico no repositorio e da chave privada no host.

deploy/deploy.sh faz backup, build, atualizacao, healthcheck e tenta restaurar a imagem anterior em falhas de ativacao. Banco e sessoes persistem entre releases. Mudancas destrutivas de schema exigem migracao revisada; o deploy nao reimporta o banco. Backups e releases anteriores ficam locais e nao sao eliminados automaticamente.

## Dados e acesso
Ver database/modelos.md, database/schema.sql, database/demo.sql e database/exercicios.sql. Producao nao recebe os dados ficticios. Credenciais ficam apenas em /opt/projeto-integrador/.env; credenciais administrativas em /opt/projeto-integrador/admin-credentials.txt, acessivel a root. O painel usa autenticacao HTTP Basic; manter dados reais fora do ambiente ate configurar HTTPS publico confiavel.

## Monitoramento
Instalado como servico do host: zabbix-agent2. Hostname pi-web-aws-01, ListenPort 10050, Server=127.0.0.1, TLSAccept=psk, TLSPSKIdentity=pi-web-aws-01. A PSK fica em /etc/zabbix/pi-agent.psk e nao e versionada. Ao criar a VM Zabbix, incluir seu IP privado em Server e liberar TCP 10050 somente daquela origem no Security Group. O agente nao e um painel HTTP e nao passa pelo proxy reverso web.

## Escopo posterior
Segunda VM Zabbix, coleta remota, topologia completa (40 computadores, tres servidores, cinco switches, dois links e Routerboard), dominio/HTTPS publico, arquivo .mwb salvo no Workbench, backup externo e capacidade. A instancia atual tem cerca de 1 GiB RAM, abaixo dos 2 GiB previstos no modulo I; foi adicionado 1 GiB de swap para margem operacional, sem redimensionar a EC2.
