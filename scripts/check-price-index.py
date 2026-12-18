"""Read-only production smoke test. Run with Python 3 after deployment."""
import csv
from concurrent.futures import ThreadPoolExecutor
from html.parser import HTMLParser
import re
import sys
import time
from urllib.request import urlopen
from xml.etree import ElementTree

ORIGIN = "https://tabdex.ir"


class Page(HTMLParser):
    def __init__(self):
        super().__init__()
        self.canonicals = []
        self.robots = []
        self.links = set()
        self.headings = 0

    def handle_starttag(self, tag, attrs):
        a = dict(attrs)
        if tag == 'link' and a.get('rel') == 'canonical':
            self.canonicals.append(a.get('href'))
        if tag == 'meta' and a.get('name') in ('robots', 'googlebot'):
            self.robots.append(a.get('content', ''))
        if tag == 'a':
            self.links.add(a.get('href'))
        if tag == 'h1':
            self.headings += 1


def check(url):
    time.sleep(.25)
    try:
        with urlopen(url, timeout=20) as response:
            page = Page()
            page.feed(response.read().decode('utf-8'))
            flags = []
            if response.status != 200 or response.url != url:
                flags.append('redirect/status')
            if page.canonicals != [url]:
                flags.append('canonical')
            if page.headings != 1:
                flags.append('heading')
            directives = response.headers.get_all('X-Robots-Tag', []) + page.robots
            if re.search(r'\b(noindex|nofollow|none)\b', ' '.join(directives), re.I):
                flags.append('robots')
            if url.endswith(('/gold/', '/parsian-coin/')):
                missing = [v for v in urls if v != url and v.startswith(url)
                           and v[len(ORIGIN):] not in page.links]
                if missing:
                    flags.append('missing links: ' + str(len(missing)))
            return url, response.status, ','.join(flags) or 'OK'
    except (OSError, ValueError) as error:
        return url, 0, type(error).__name__


if __name__ == '__main__':
    with urlopen(ORIGIN+'/sitemap.xml', timeout=20) as response:
        urls = [n.text for n in ElementTree.parse(response).findall('.//{*}loc')
                if n.text.startswith(ORIGIN+'/price/')]
    if len(set(urls)) != len(urls) or not all(ORIGIN+'/price/'+path+'/' in urls for path in
         ['gold/gold21','parsian-coin','parsian-coin/50-sot','parsian-coin/100-sot','parsian-coin/1-1-gram']):
        raise SystemExit('Missing or duplicate price URLs')
    with ThreadPoolExecutor(3) as pool:
        rows = list(pool.map(check, urls))
    writer = csv.writer(sys.stdout)
    writer.writerow(['URL','Status','Checks'])
    writer.writerows(rows)
    sys.exit(int(any(row[2] != 'OK' for row in rows)))
