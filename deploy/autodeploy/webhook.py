#!/usr/bin/env python3
import hashlib
import hmac
import json
import os
import tempfile
from http.server import BaseHTTPRequestHandler, HTTPServer
from pathlib import Path

PATH = "/_deploy/github"
SECRET = Path("/etc/openboard/webhook-secret").read_bytes().strip()
INBOX = Path("/srv/openboard/inbox")
REPOSITORY = "AmirMehrabi/openboard.ir"


class Webhook(BaseHTTPRequestHandler):
    def do_POST(self):
        self.connection.settimeout(5)
        if self.path != PATH:
            return self.reply(404)
        try:
            length = int(self.headers.get("Content-Length", "0"))
        except ValueError:
            return self.reply(400)
        if not 0 < length <= 1_048_576:
            return self.reply(413)
        raw = self.rfile.read(length)
        expected = "sha256=" + hmac.new(SECRET, raw, hashlib.sha256).hexdigest()
        supplied = self.headers.get("X-Hub-Signature-256", "")
        if not supplied.isascii() or not hmac.compare_digest(expected, supplied):
            return self.reply(403)
        try:
            payload = json.loads(raw)
            repository = payload["repository"]["full_name"]
        except (ValueError, KeyError, TypeError):
            return self.reply(400)
        if repository != REPOSITORY:
            return self.reply(403)
        event = self.headers.get("X-GitHub-Event")
        if event != "push" or payload.get("ref") != "refs/heads/master" or payload.get("deleted"):
            return self.reply(204)

        with tempfile.NamedTemporaryFile(dir=INBOX, delete=False) as trigger:
            name = trigger.name
            os.fchmod(trigger.fileno(), 0o644)
        os.replace(name, INBOX / "pending")
        return self.reply(202)

    def reply(self, status):
        self.send_response(status)
        self.send_header("Content-Length", "0")
        self.end_headers()


HTTPServer(("127.0.0.1", 9018), Webhook).serve_forever()
