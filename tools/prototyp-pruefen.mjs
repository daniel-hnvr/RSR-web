#!/usr/bin/env node
// Startet einen kleinen Webserver für prototype/ und prüft alle Seiten mit axe.
import { createServer } from 'node:http';
import { readFileSync, readdirSync, existsSync } from 'node:fs';
import { join, extname } from 'node:path';
import { spawn } from 'node:child_process';

const DIR = (process.env.RSR_OUT ? process.env.RSR_OUT.replace(/\/?$/, '/') : new URL('../prototype/', import.meta.url).pathname);
const TYPEN = { '.html': 'text/html; charset=utf-8', '.css': 'text/css', '.js': 'text/javascript', '.svg': 'image/svg+xml', '.woff2': 'font/woff2', '.png': 'image/png', '.pdf': 'application/pdf' };
const server = createServer((req, res) => {
  let p = join(DIR, decodeURIComponent(new URL(req.url, 'http://x').pathname));
  if (p.endsWith('/')) p += 'index.html';
  if (!p.startsWith(DIR) || !existsSync(p)) { res.writeHead(404); return res.end(); }
  res.writeHead(200, { 'Content-Type': TYPEN[extname(p)] || 'application/octet-stream' });
  res.end(readFileSync(p));
}).listen(0, () => {
  const seiten = readdirSync(DIR).filter((f) => f.endsWith('.html') && f !== 'rsr-portal.html').map((f) => '/' + f);
  spawn('node', ['tools/axe-pruefen.cjs', `http://localhost:${server.address().port}`, ...seiten], { stdio: 'inherit' })
    .on('exit', (code) => { server.close(); process.exit(code ?? 1); });
});
