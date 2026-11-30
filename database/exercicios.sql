USE ponto_de_escuta_demo;
START TRANSACTION;
INSERT INTO usuarios(nome,email,senha) VALUES('Exemplo transacional','transacao@example.invalid','!SEM_LOGIN');
UPDATE agendamentos SET status='confirmado' WHERE id=1;
SELECT u.nome,u.email,a.data_agendada,a.hora_agendada,a.status
FROM usuarios AS u INNER JOIN agendamentos AS a ON a.usuario_id=u.id
WHERE u.nome LIKE 'Aluno Ficticio%' ORDER BY a.data_agendada;
DELETE FROM usuarios WHERE email='transacao@example.invalid';
ROLLBACK;
SELECT 'usuarios' AS tabela,COUNT(*) AS registros FROM usuarios
UNION ALL SELECT 'agendamentos',COUNT(*) FROM agendamentos
UNION ALL SELECT 'chamados_ajuda',COUNT(*) FROM chamados_ajuda;
