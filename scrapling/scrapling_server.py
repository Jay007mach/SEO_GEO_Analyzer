"""
Scrapling HTTP Bridge Server for OptimAI.

Lightweight HTTP server that wraps the Scrapling library to provide
page fetching via a simple REST API. The PHP CrawlEngine calls this
server to fetch pages when Scrapling mode is enabled.

Usage:
    pip install -r requirements.txt
    python scrapling_server.py

The server listens on http://127.0.0.1:8199 by default.
"""

import json
import time
from http.server import HTTPServer, BaseHTTPRequestHandler

try:
    from scrapling.fetchers import Fetcher
    SCRAPLING_AVAILABLE = True
except ImportError as e:
    SCRAPLING_AVAILABLE = False
    print(f"[WARNING] Scrapling import error: {e}")


class FetchHandler(BaseHTTPRequestHandler):
    """Handle POST /fetch requests from the PHP CrawlEngine."""

    def do_POST(self):
        if self.path != '/fetch':
            self._respond(404, {'error': 'Not found'})
            return

        try:
            content_length = int(self.headers.get('Content-Length', 0))
            body = self.rfile.read(content_length)
            data = json.loads(body)

            url = data.get('url', '')
            timeout = data.get('timeout', 10)
            user_agent = data.get('user_agent', 'OptimAIBot/2.0')

            if not url:
                self._respond(400, {'error': 'Missing url parameter'})
                return

            if not SCRAPLING_AVAILABLE:
                self._respond(500, {'error': 'Scrapling not installed'})
                return

            start = time.time()
            page = Fetcher.get(url, timeout=timeout, stealthy_headers=True)
            elapsed_ms = int((time.time() - start) * 1000)

            try:
                html_str = page.body.decode('utf-8', errors='replace') if hasattr(page, 'body') else ''
            except Exception:
                html_str = ''

            self._respond(200, {
                'status': getattr(page, 'status', 200),
                'html': html_str,
                'headers': dict(page.headers) if hasattr(page, 'headers') else {},
                'final_url': str(page.url) if hasattr(page, 'url') else url,
                'time_ms': elapsed_ms,
                'error': '',
            })

        except Exception as e:
            self._respond(500, {
                'status': 0,
                'html': '',
                'headers': {},
                'final_url': url if 'url' in dir() else '',
                'time_ms': 0,
                'error': str(e),
            })

    def do_GET(self):
        if self.path == '/health':
            self._respond(200, {
                'status': 'ok',
                'scrapling_available': SCRAPLING_AVAILABLE,
            })
        else:
            self._respond(404, {'error': 'Not found'})

    def _respond(self, status_code, data):
        self.send_response(status_code)
        self.send_header('Content-Type', 'application/json')
        self.end_headers()
        self.wfile.write(json.dumps(data).encode('utf-8'))

    def log_message(self, format, *args):
        """Suppress default logging for cleaner output."""
        pass


def main():
    host = '127.0.0.1'
    port = 8199
    server = HTTPServer((host, port), FetchHandler)
    print(f"[OptimAI] Scrapling bridge server running on http://{host}:{port}")
    print(f"[OptimAI] Scrapling available: {SCRAPLING_AVAILABLE}")
    print(f"[OptimAI] Endpoints: POST /fetch, GET /health")
    try:
        server.serve_forever()
    except KeyboardInterrupt:
        print("\n[OptimAI] Server stopped.")
        server.server_close()


if __name__ == '__main__':
    main()
