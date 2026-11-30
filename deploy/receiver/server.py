#!/usr/bin/python3
import json,re,subprocess,threading,os
from http.server import BaseHTTPRequestHandler,ThreadingHTTPServer
import jwt
ISSUER='https://token.actions.githubusercontent.com'
REPO='sergioandrade2026/Projeto-Integrador-ETE'
JWKS=jwt.PyJWKClient(ISSUER+'/.well-known/jwks',timeout=10)
LOCK=threading.Lock()
class Handler(BaseHTTPRequestHandler):
 def log_message(self,fmt,*args):
  print(self.address_string(),fmt % args,flush=True)
 def respond(self,code,data):
  body=json.dumps(data).encode()
  self.send_response(code);self.send_header('Content-Type','application/json');self.send_header('Content-Length',str(len(body)));self.end_headers();self.wfile.write(body)
 def do_POST(self):
  if self.path!='/_deploy':return self.respond(404,{'error':'not found'})
  try:
   header=self.headers.get('Authorization','')
   if not header.startswith('Bearer '):raise ValueError('missing bearer')
   token=header[7:]
   if len(token)>16384:raise ValueError('invalid token size')
   key=JWKS.get_signing_key_from_jwt(token).key
   claims=jwt.decode(token,key,algorithms=['RS256'],audience='ponto-de-escuta-deploy',issuer=ISSUER,options={'require':['exp','iat','nbf','sub','sha','repository_id','repository_owner_id','workflow_ref']})
   expected={'sub':'repo:sergioandrade2026@270800764/Projeto-Integrador-ETE@1459773955:ref:refs/heads/main','repository':REPO,'repository_id':'1459773955','repository_owner_id':'270800764','ref':'refs/heads/main','workflow_ref':REPO+'/.github/workflows/deploy.yml@refs/heads/main'}
   if any(str(claims.get(k))!=v for k,v in expected.items()):raise ValueError('untrusted identity')
   if claims.get('event_name') not in ('push','workflow_dispatch'):raise ValueError('invalid event')
   length=int(self.headers.get('Content-Length','0'))
   if not 0<length<=256:raise ValueError('invalid body')
   data=json.loads(self.rfile.read(length));sha=data.get('sha','')
   if not re.fullmatch('[0-9a-f]{40}',sha) or sha!=claims['sha']:raise ValueError('invalid release')
  except Exception as e:
   print('Unauthorized deployment:',type(e).__name__,flush=True)
   return self.respond(401,{'error':'unauthorized'})
  if not LOCK.acquire(blocking=False):return self.respond(409,{'error':'deployment in progress'})
  try:
   result=subprocess.run(['sudo','/usr/local/sbin/pi-deploy',sha],capture_output=True,text=True,timeout=800)
   print(result.stdout[-6000:],result.stderr[-3000:],flush=True)
   self.respond(200 if result.returncode==0 else 500,{'sha':sha,'status':'ok' if result.returncode==0 else 'failed'})
  except Exception as e:self.respond(500,{'error':type(e).__name__})
  finally:LOCK.release()
ThreadingHTTPServer((os.getenv('PI_DEPLOY_BIND','127.0.0.1'),9081),Handler).serve_forever()
