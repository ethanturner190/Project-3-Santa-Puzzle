# LOCAL TEST ONLY. Runs against a local MariaDB test database with root access.
# Never point this at Codd or a shared database.
import json, re, sys, time, urllib.request, urllib.parse, http.cookiejar, subprocess
BASE = sys.argv[1] if len(sys.argv) > 1 else 'http://127.0.0.1:8000'
def client():
    cj = http.cookiejar.CookieJar()
    return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(cj))
def call(op, path, data=None, method=None, form=False):
    if data is not None and not form: body = json.dumps(data).encode(); hdr = {'Content-Type': 'application/json'}
    elif data is not None: body = urllib.parse.urlencode(data, doseq=True).encode(); hdr = {'Content-Type': 'application/x-www-form-urlencoded'}
    else: body = None; hdr = {}
    req = urllib.request.Request(BASE + path, data=body, headers=hdr, method=method)
    try:
        r = op.open(req); code = r.status; txt = r.read().decode()
    except urllib.error.HTTPError as e:
        code = e.code; txt = e.read().decode()
    return code, txt
def sql(q):
    return subprocess.run(['mysql', '-uroot', 'santa_test', '-N', '-e', q], capture_output=True, text=True).stdout.strip()
results = []
def check(name, cond, detail=''):
    results.append((name, bool(cond), detail)); print(('PASS ' if cond else 'FAIL ') + name + (' | ' + detail if detail else ''))

def register(op, name):
    code, html = call(op, '/account.php')
    tok = re.search(r'name="csrf" value="([0-9a-f]+)"', html).group(1)
    return call(op, '/account.php', {'csrf': tok, 'username': name, 'password': 'password123', 'register': '1'}, form=True)
def token(op):
    return json.loads(call(op, '/api/game.php')[1])['csrf']
def api(op, tok, action, **kw):
    code, txt = call(op, '/api/game.php', dict(action=action, csrf=tok, **kw))
    try: return code, json.loads(txt)
    except Exception: return code, txt
def solve(op, tok, size=4, diff='easy', mode='mode1', wait=0):
    code, g = api(op, tok, 'start', size=size, mode=mode, difficulty=diff)
    gid = g['id']; n = 0
    for idx in g['undo']:
        c, r = api(op, tok, 'move', id=gid, index=idx, count=n); n += 1
    time.sleep(wait)
    code, txt = call(op, '/api/scores_save.php', dict(action='save', csrf=tok, id=gid, moves=n, seconds_elapsed=wait))
    return gid, n, code, txt, g

u = 'tester%d' % (int(time.time()) % 100000)
op = client()
code, html = register(op, u)
check('Register new account', 'Logged in' in call(op, '/account.php')[1] or code == 200, 'HTTP %s' % code)
tok = token(op)
code, prof = call(op, '/api/game.php'); prof = json.loads(prof)
check('GET game.php returns profile after login', prof.get('profile', {}).get('username') == u, str(prof.get('profile'))[:120])

# Duplicate registration
op2 = client(); code, html = register(op2, u)
check('Duplicate username rejected', 'Account request failed' in html, 'HTTP %s' % code)

# malformed array username
op3 = client(); c, h = call(op3, '/account.php'); t3 = re.search(r'name="csrf" value="([0-9a-f]+)"', h).group(1)
code, html = call(op3, '/account.php', {'csrf': t3, 'username[]': ['a', 'b'], 'password': 'password123', 'login': '1'}, form=True)
check('Array username rejected without PHP error', 'Use 3' in html and 'Warning' not in html and 'Fatal' not in html, 'HTTP %s' % code)
code, html = call(op3, '/account.php', {'csrf[]': ['x'], 'username': 'abc', 'password': 'password123', 'login': '1'}, form=True)
check('Array CSRF token rejected', 'Invalid request' in html and 'Warning' not in html, 'HTTP %s' % code)
code, html = call(op3, '/account.php', {'csrf': t3, 'username': u, 'password': 'wrongpass99', 'login': '1'}, form=True)
check('Wrong password rejected', 'Incorrect username or password' in html)

# Auth checks
code, r = api(client(), 'x', 'start', size=4, mode='mode1', difficulty='easy')
check('Start without login -> 401', code == 401, str(r))
code, r = api(op, 'badtoken', 'start', size=4, mode='mode1', difficulty='easy')
check('Bad CSRF token -> 403', code == 403, str(r))
code, r = api(op, tok, 'start', size=5, mode='mode1', difficulty='easy')
check('Invalid size 5 -> 400', code == 400, str(r))
code, r = api(op, tok, 'start', size='4', mode='mode1', difficulty='easy')
check('Size as string rejected -> 400', code == 400, str(r))
code, txt = call(op, '/api/game.php', method='PUT')
check('PUT game.php -> 405', code == 405, txt)
code, txt = call(op, '/api/scores_list.php', data={'x': 1})
check('POST scores_list.php -> 405', code == 405, txt)

# Invalid / stale moves leave row unchanged
code, g = api(op, tok, 'start', size=4, mode='mode1', difficulty='normal')
gid = g['id']; before = sql('SELECT status,moves,move_log FROM santa_games WHERE id=%d' % gid)
blank = g['board'].index(0)
code, r = api(op, tok, 'move', id=gid, index=blank, count=0); check('Move blank index -> 409', code == 409, str(r))
code, r = api(op, tok, 'move', id=gid, index=g['undo'][0], count=5); check('Stale move count -> 409', code == 409, str(r))
code, r = api(op, tok, 'move', id=gid, index=99, count=0); check('Out of range index -> 409', code == 409, str(r))
code, r = api(op, tok, 'move', id=gid, index='3', count=0); check('String index -> 409', code == 409, str(r))
code, txt = call(op, '/api/scores_save.php', dict(action='save', csrf=tok, id=gid, moves=0, seconds_elapsed=10))
check('Unsolved save rejected', code == 400, txt)
after = sql('SELECT status,moves,move_log FROM santa_games WHERE id=%d' % gid)
check('Row unchanged after invalid requests', before == after, after)
# other user cannot touch game
opB = client(); register(opB, u + 'b'); tokB = token(opB)
code, r = api(opB, tokB, 'move', id=gid, index=g['undo'][0], count=0)
check("Other user cannot move someone else's game", code == 409, str(r))
# hint limits normal=2
c1, _ = api(op, tok, 'hint', id=gid); c2, _ = api(op, tok, 'hint', id=gid); c3, r3 = api(op, tok, 'hint', id=gid)
check('Normal: 2 hints then 409', (c1, c2, c3) == (200, 200, 409), str(r3))
code, r = api(op, tok, 'magic', id=gid)
check('Magic with 0 tokens -> 409', code == 409, str(r))
code, r = api(op, tok, 'reset', id=gid)
check('Reset clears hints/assisted', sql('SELECT hints,assisted,moves FROM santa_games WHERE id=%d' % gid) == '0\t0\t0')

# Solve games
gid1, n, code, txt, g1 = solve(op, tok, 4, 'easy', 'mode1', wait=2)
r = json.loads(txt)
check('Solved 4x4 easy saves', code == 200 and r['ok'], txt[:200])
row = sql('SELECT status,moves,seconds_elapsed FROM santa_games WHERE id=%d' % gid1)
check('Saved row status=solved', row.startswith('solved'), row)
secs = int(row.split('\t')[2])
check('Saved seconds close to real time (2s)', secs <= 10, 'seconds_elapsed=%d' % secs)
check('Abandoned previous active game', sql('SELECT status FROM santa_games WHERE id=%d' % gid) == 'abandoned')
p = r['profile']
check('Profile: story advanced to 1 after Workshop', int(p['story']) == 1, str(p['story']))
check('Profile: magic +1', int(p['magic']) == 1, str(p['magic']))
check('Profile: gifts', 'First Puzzle' in p['gifts'] and 'Solo Solver' in p['gifts'], str(p['gifts']))
code, txt = call(op, '/api/scores_save.php', dict(action='save', csrf=tok, id=gid1, moves=n, seconds_elapsed=2))
check('Duplicate save rejected -> 409', code == 409, txt)
# story order: sleigh early does not advance
_, _, _, txt, _ = solve(op, tok, 3, 'easy', 'mode3')
check('Sleigh solved early does not advance story', int(json.loads(txt)['profile']['story']) == 1)
_, _, _, txt, _ = solve(op, tok, 3, 'easy', 'mode2')
check('Village advances story to 2', int(json.loads(txt)['profile']['story']) == 2)
# adaptive: 3 fast solved games -> hard; abandoned game excluded
code, g = api(op, tok, 'start', size=4, mode='mode1', difficulty='easy')  # will be abandoned
code, g = api(op, tok, 'start', size=4, mode='mode1', difficulty='adaptive')
hist = sql("SELECT moves,seconds_elapsed,size,assisted FROM santa_games WHERE user_id=(SELECT id FROM santa_users WHERE username='%s') AND status='solved' ORDER BY id DESC LIMIT 3" % u)
check('Adaptive after 3 fast solved runs (abandoned excluded)', g.get('difficulty') == 'hard', 'got %s; last 3 solved: %s' % (g.get('difficulty'), hist.replace('\n', ' / ')))
# magic use
mg = int(sql("SELECT magic FROM santa_users WHERE username='%s'" % u))
code, r = api(op, tok, 'magic', id=g['id'])
check('Magic spends a token', code == 200 and int(r['profile']['magic']) == mg - 1, 'before %d after %s' % (mg, r['profile']['magic'] if code == 200 else r))
code, r = api(op, tok, 'theme', theme='night'); check('Theme saved', sql("SELECT theme FROM santa_users WHERE username='%s'" % u) == 'night')
code, r = api(op, tok, 'theme', theme='purple'); check('Invalid theme -> 400', code == 400)
# scores list
code, txt = call(client(), '/api/scores_list.php'); d = json.loads(txt)
check('scores_list returns saved scores and popularity', code == 200 and len(d['scores']) >= 3 and len(d['popularity']) >= 1, 'scores=%d popularity=%s server_ms=%s' % (len(d['scores']), d['popularity'], d['server_ms']))
# leaderboard page
code, html = call(op, '/leaderboard.php')
check('leaderboard.php personal stats render', 'Stats by board size' in html and 'Warning' not in html)
# DB failure server
code, txt = call(client(), '/api/scores_list.php'.replace('', '') if False else '/api/scores_list.php')
fop = client(); req = urllib.request.Request('http://127.0.0.1:8001/api/scores_list.php')
try: fop.open(req); fc = 200
except urllib.error.HTTPError as e: fc = e.code; ft = e.read().decode()
check('DB failure: scores_list -> 503 JSON', fc == 503, ft)
print('\nTOTAL %d/%d passed' % (sum(r[1] for r in results), len(results)))
json.dump(results, open('/home/claude/api_results.json', 'w'), indent=1)
