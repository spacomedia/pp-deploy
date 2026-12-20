import sys
sys.path.insert(0, '/home/u335020501/hl140-20261220/pylib')
import esprima
path = '/home/u335020501/domains/profilopolitics.com/public_html/backend/public/assets/pp-headlines-admin.js'
src = open(path).read()
try:
    esprima.parseScript(src)
    print('JS OK')
except Exception as e:
    print('ERR', e)
    lines = src.splitlines()
    n = getattr(e, 'lineNumber', None)
    print('line', n, 'col', getattr(e, 'column', None))
    if n:
        for i in range(max(0, n - 4), min(len(lines), n + 3)):
            print(i + 1, repr(lines[i]))
