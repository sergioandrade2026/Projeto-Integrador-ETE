# Ponto de Escuta - plataforma de acolhimento escolar

Aplicacao PHP 8.3 + MySQL 8.4 na EC2 Debian 13, com Nginx Proxy Manager, HTTPS publico e deploy pelo GitHub Actions.

**Site:** https://34.231.137.184

## Experiencia de uso
- Login unico por usuario ou e-mail. Cadastro publico cria somente perfil da comunidade, nunca perfil profissional.
- Espaco da comunidade: painel pessoal, horarios publicados, reservas, cancelamento, recados e conversas privadas com historico.
- Espaco profissional: visao geral, publicacao de horarios por periodo/dia, confirmacao e cancelamento de pedidos, prioridade definida pela equipe, presenca, notas operacionais privadas, caixa de acolhimento, busca de pessoas, exportacao CSV e atividade.
- Horarios nao sao inventados nem publicados automaticamente: a profissional confirma sua disponibilidade pelo painel.
- Prioridade nao e classificacao clinica automatica. O pedido de acolhimento breve e sinalizado para avaliacao humana.

## Primeiro acesso profissional
A instalacao inicial cria o usuario **psicologa**, a partir da credencial operacional existente no host (/opt/projeto-integrador/admin-credentials.txt). Nao existe senha padrao no repositorio. O primeiro acesso exige uma senha pessoal e permite atualizar nome, e-mail e usuario. O bootstrap nao recria contas se ja houver um perfil profissional, mesmo que o usuario inicial tenha sido renomeado.

O antigo dialogo HTTP Basic foi substituido pelo controle de perfil da aplicacao. Rotas antigas de mutacao nao alteram dados.

## Seguranca e privacidade
Argon2id para novas senhas; hashes antigos sao atualizados no login. Sessao regenerada no acesso, expiracao por inatividade (30 min), cookies Secure/HttpOnly/SameSite=Lax em producao, CSRF nas mutacoes e limite de tentativas no login. Consultas preparadas e escape de conteudo na exibicao. Toda conversa e privada; usuarios so acessam seus proprios registros. Notas internas nunca sao exibidas no espaco da comunidade ou no CSV.

O historico de atividade registra operacoes e responsaveis sem duplicar o conteudo de conversas. A plataforma nao e prontuario clinico, diagnostico automatizado ou canal acompanhado em tempo real. Nao ha envio de e-mail configurado. Cadastro usa declaracao do usuario; verificacao institucional de identidade ainda depende de um processo da escola.

## Banco e migracao
Banco de producao e volumes persistentes ficam na mesma EC2. Porta MySQL publicada somente em 127.0.0.1:3306, administracao externa por SSH.
deploy/migrate.php aplica migracoes aditivas e idempotentes, preservando registros existentes. O modelo fisico inicial esta em database/schema.sql; o modelo atual completo em database/schema-v3.sql; os relacionamentos estao documentados em database/modelos.md. O schema demonstrativo legado continua separado do banco real.

## CI/CD
Pull requests e push na main validam PHP, Compose, MySQL, migracao, bootstrap de acesso e os fluxos HTTP em um ambiente descartavel. Somente a main publica. Identidade temporaria OIDC GitHub, HTTPS verificado e autorizacao pelo repositorio/IDs/branch/workflow/SHA. Nenhuma chave SSH da AWS fica nos secrets ou no repositorio.

deploy/deploy.sh: backup, build, migracao, atualizacao somente do container web, healthcheck da mesma SHA e tentativa de restauracao da imagem anterior em falhas de ativacao. O executor administrativo /usr/local/sbin/pi-deploy e instalado no host e deve ser atualizado de forma controlada quando o contrato de deploy mudar. Configuracoes e timers do host estao em deploy/host/.

## Operacao
Backup diario local as 03:00 de Fortaleza, com ate 10 minutos de atraso aleatorio, alem de backup antes de cada deploy. Restauracao testada em banco temporario. Copia externa recorrente depende de destino autorizado.
Certificado IP Let's Encrypt renova automaticamente duas vezes ao dia.
Nginx Proxy Manager: porta 81.
Zabbix Agent 2: TCP 10050, TLS PSK, hostname pi-web-aws-01, Server=127.0.0.1 ate a segunda VM existir. Chave apenas em /etc/zabbix/pi-agent.psk.

A EC2 ainda tem cerca de 1 GiB RAM e 1 GiB swap. Aumento de RAM e integracao com a futura VM Zabbix permanecem pendentes.
