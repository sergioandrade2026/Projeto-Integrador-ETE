#!/usr/bin/env python3
"""HTTP integration checks against an isolated test database. Never use on production."""
import os,re,secrets,urllib.request,urllib.parse,urllib.error,http.cookiejar,concurrent.futures,datetime,html
BASE=os.getenv('TEST_BASE_URL','http://127.0.0.1:8082/')
PASSWORD=os.environ['TEST_STAFF_PASSWORD']
class Client:
 def __init__(self):
  self.jar=http.cookiejar.CookieJar();self.opener=urllib.request.build_opener(urllib.request.HTTPCookieProcessor(self.jar))
 def get(self,path):
  try:
   with self.opener.open(BASE+path,timeout=30) as r:return r.status,r.read().decode('utf8'),r.url
  except urllib.error.HTTPError as e:return e.code,e.read().decode('utf8'),e.url
 def post(self,path,data):
  try:
   req=urllib.request.Request(BASE+path,urllib.parse.urlencode(data,doseq=True).encode())
   with self.opener.open(req,timeout=30) as r:return r.status,r.read().decode('utf8'),r.url
  except urllib.error.HTTPError as e:return e.code,e.read().decode('utf8'),e.url
 def token(self,path):
  code,body,url=self.get(path);assert code==200,(path,code,body[:200]);m=re.search(r'name="csrf" value="([^"]+)"',body);assert m,(path,body[:300]);return m.group(1)
 def action(self,action,data=None,back='inicio.php',page='inicio.php'):
  return self.post('acao.php',dict(csrf=self.token(page),acao=action,voltar=back,**(data or {})))
 def login(self,identity,password):
  return self.post('login.php',dict(csrf=self.token('login.php'),identidade=identity,senha=password))
def check(ok,name):
 assert ok,name
 print('PASS:',name,flush=True)
staff=Client();status,body,url=staff.login('psicologa.teste',PASSWORD);check(status==200 and url.endswith('painel.php'),'professional login by username without email or HTTP Basic')
initial=Client();status,body,url=initial.login('psicologa.inicial',PASSWORD);check(url.endswith('perfil.php') and 'Defina uma senha pessoal' in body,'professional first access requires a personal password')
status,body,url=initial.action('horarios',{},page='perfil.php');check(url.endswith('perfil.php'),'first-access password gate enforced on writes')
newpass='Nova senha profissional segura 2026'
status,body,url=initial.action('perfil',dict(nome='Profissional Inicial',email='inicial@example.invalid',login='psicologa.inicial',senha_atual=PASSWORD,nova_senha=newpass,confirma_senha=newpass),back='perfil.php',page='perfil.php')
check('Seu perfil foi atualizado' in body,'professional can complete first-access setup')
check(initial.get('painel.php')[0]==200,'professional dashboard unlocked after personal password setup')
unique=secrets.token_hex(5);pw='Senha de teste segura '+unique
users=[]
for n in range(2):
 c=Client();email=f'integracao-{unique}-{n}@example.invalid'
 status,body,url=c.post('cadastro.php',dict(csrf=c.token('cadastro.php'),nome=f'Pessoa Teste {unique} {n}',email=email,senha=pw,confirma_senha=pw,consentimento='1',vinculo='aluno',perfil='psicologa'))
 check(status==200 and url.endswith('login.php'),'registration ignores client-supplied privileged role')
 status,body,url=c.login(email,pw);check(status==200 and url.endswith('inicio.php'),'student login and personal dashboard')
 check(c.get('painel.php')[0]==403,'students cannot access professional dashboard')
 users.append(c)
a,b=users
token=a.token('inicio.php');status,_,_=a.post('acao.php',dict(acao='nova_mensagem',csrf='invalid',titulo='Tentativa',pergunta='Bloquear'));check(status==403,'CSRF tokens required for mutations')
tomorrow=(datetime.date.today()+datetime.timedelta(days=2)).isoformat()
status,body,url=staff.action('horarios',dict(data_inicio=tomorrow,data_fim=tomorrow,hora_inicio='14:00',hora_fim='16:00',intervalo='60',duracao='50',local='Sala de teste de integracao',**{'dias[]':[1,2,3,4,5,6,7]}),back='painel.php?tab=agenda',page='painel.php?tab=agenda')
check('Horários publicados: 2' in body,'professional publishes valid non-overlapping appointment slots')
status,body,_=a.get('agendamento.php');ids=re.findall(r'name="horario_id" value="(\d+)"',body);check(len(ids)>=2,'students see published free slots')
slot=ids[-1]
ta=a.token('agendamento.php');tb=b.token('agendamento.php')
def reserve(item):
 c,t=item
 return c.post('acao.php',dict(csrf=t,acao='reservar',voltar='agendamento.php',horario_id=slot,motivo='Mensagem <script>naoexecutar()</script>',solicita_prioridade='1'))
with concurrent.futures.ThreadPoolExecutor(max_workers=2) as ex:results=list(ex.map(reserve,[(a,ta),(b,tb)]))
wins=['Solicitação enviada.' in r[1] for r in results];check(sum(wins)==1,'concurrent reservations produce exactly one booking')
winner=a if wins[0] else b;other=b if wins[0] else a
_,body,_=staff.get('painel.php?tab=agenda&de='+tomorrow+'&ate='+tomorrow)
aid=re.findall(r'atendimento.php\?id=(\d+)',body)[0]
_,detail,_=staff.get('atendimento.php?id='+aid)
check('&lt;script&gt;' in detail and '<script>naoexecutar' not in detail,'stored user content is escaped in professional views')
status,body,_=other.action('cancelar',dict(id=aid),back='agendamento.php',page='agendamento.php');check('Agendamento não encontrado' in body,'users cannot cancel another person booking')
status,body,_=staff.action('atualizar_agendamento',dict(id=aid,status='confirmado',prioridade='alta',atendimento_status='aguardando',aviso='Recado visivel de integracao',nota_interna='NOTA-INTERNA-PRIVADA-'+unique),back='painel.php?tab=agenda',page='atendimento.php?id='+aid)
check(status==200 and 'Acompanhamento atualizado' in body,'professional confirms and prioritizes appointments')
_,body,_=winner.get('agendamento.php');check('Recado visivel de integracao' in body and 'NOTA-INTERNA-PRIVADA' not in body,'student sees shared notices but never internal staff notes')
status,body,url=winner.action('nova_mensagem',dict(titulo='Conversa privada '+unique,pergunta='Conteudo de teste '+unique),back='perguntas.php',page='perguntas.php')
tid=re.search(r'id=(\d+)',url).group(1);check('Conteudo de teste '+unique in body,'student creates a private conversation')
check(other.get('conversa.php?id='+tid)[0]==404,'private conversations reject other users')
status,_,_=other.post('acao.php',dict(csrf=other.token('perguntas.php'),acao='responder',id=tid,conteudo='Acesso indevido',voltar='perguntas.php'));check(status==404,'message ownership enforced on writes')
status,body,_=staff.action('responder',dict(id=tid,conteudo='Resposta privada da equipe '+unique),back='painel.php?tab=mensagens',page='conversa.php?id='+tid)
check('Resposta privada da equipe '+unique in body,'professional replies inside the unified application')
_,body,_=winner.get('conversa.php?id='+tid);check('Resposta privada da equipe '+unique in body,'conversation history delivered to its owner')
status,body,_=winner.action('responder',dict(id=tid,conteudo='Nova mensagem do aluno '+unique),back='perguntas.php',page='conversa.php?id='+tid);check('Nova mensagem do aluno '+unique in body,'student continues an existing conversation')
check(staff.get('painel.php?tab=mensagens&status=pendente')[0]==200,'staff message filters work')
for path in ['painel.php?tab=pessoas&busca=Teste','painel.php?tab=atividade','perfil.php','privacidade.php','apoio.php']:
 check((staff if path.startswith('painel') else a).get(path)[0]==200,'page available: '+path)
check(a.get('exportar.php')[0]==403,'agenda export restricted to staff')
status,csv,_=staff.get('exportar.php?de='+tomorrow+'&ate='+tomorrow);check(status==200 and 'Recado visivel' not in csv and 'NOTA-INTERNA' not in csv,'CSV excludes message contents and internal notes')
status,body,_=winner.action('cancelar',dict(id=aid),back='agendamento.php',page='agendamento.php');check('Agendamento cancelado' in body,'owner can cancel a future appointment')
status,body,_=other.action('reservar',dict(horario_id=slot,motivo='Novo pedido'),back='agendamento.php',page='agendamento.php');check('Solicitação enviada' in body,'cancelled slot becomes available again')
status,body,url=a.action('logout');check(url.endswith('login.php'),'POST logout ends the session')
throttle=Client()
for _ in range(6):throttle.login('rate-limit-'+unique,'senha-incorreta')
status,body,_=throttle.login('rate-limit-'+unique,'senha-incorreta');check('Muitas tentativas' in body,'login attempts are rate limited')
print('ALL PLATFORM INTEGRATION CHECKS PASSED',flush=True)
