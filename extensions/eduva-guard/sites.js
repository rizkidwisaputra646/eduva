const guardServer = new URL('http://127.0.0.1:8000');
const guardOrigins = new Set([guardServer.origin]);
if (['localhost', '127.0.0.1'].includes(guardServer.hostname)) {
  const alias = new URL(guardServer);
  alias.hostname = alias.hostname === 'localhost' ? '127.0.0.1' : 'localhost';
  guardOrigins.add(alias.origin);
}
