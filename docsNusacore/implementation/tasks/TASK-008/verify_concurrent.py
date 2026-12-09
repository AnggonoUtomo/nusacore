from concurrent.futures import ThreadPoolExecutor
from urllib.request import urlopen
from urllib.error import HTTPError
from pathlib import Path
import json, sys

def inspect(index):
    try:
        with urlopen('http://nusacore.test/login', timeout=20) as response:
            body=response.read().decode('utf-8', errors='replace')
            return {'request':index,'status':response.status,'login_form':'id="email"' in body,'ssr':'data-server-rendered="true"' in body}
    except HTTPError as error:
        return {'request':index,'status':error.code,'login_form':False,'ssr':False}
    except Exception as error:
        return {'request':index,'exception':type(error).__name__}
with ThreadPoolExecutor(max_workers=6) as pool:
    results=list(pool.map(inspect, range(18)))
result={'requests':len(results),'concurrency':6,'failures':sum(row.get('status')!=200 or not row.get('login_form') or not row.get('ssr') for row in results),'results':results}
name='CONCURRENT_AFTER.json' if '--after' in sys.argv else 'CONCURRENT_BEFORE.json'
Path(__file__).with_name(name).write_bytes((json.dumps(result,indent=2)+'\n').encode('utf-8'))
print({key:value for key,value in result.items() if key!='results'})
