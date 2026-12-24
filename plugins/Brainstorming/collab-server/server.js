// DIGI5 Brainstorming collaboration server.
// Rooms per board; live cursor presence + element sync broadcast.
// Auth: signed token issued by RISE PHP, verified back against RISE
// (GET $VERIFY_URL?token=...) so only logged-in project members can join.
const http = require('http');
const { Server } = require('socket.io');

const PORT = process.env.PORT || 3001;
const VERIFY_URL = process.env.VERIFY_URL || 'https://intern.digi5.net/brainstorming/verify_token';

const server = http.createServer((req, res) => {
  if (req.url === '/health' || req.url === '/') {
    res.writeHead(200, { 'Content-Type': 'application/json' });
    res.end(JSON.stringify({ app: 'digi5-brainstorming-collab', ok: true, version: '1.0.0' }));
    return;
  }
  res.writeHead(404, { 'Content-Type': 'application/json' });
  res.end(JSON.stringify({ ok: false }));
});

const io = new Server(server, { cors: { origin: true, credentials: true } });

io.use(async (socket, next) => {
  try {
    const token = socket.handshake.auth && socket.handshake.auth.token;
    if (!token) return next(new Error('missing token'));
    const r = await fetch(VERIFY_URL + '?token=' + encodeURIComponent(token));
    const data = await r.json().catch(() => null);
    if (!r.ok || !data || !data.ok) return next(new Error('invalid token'));
    socket.data.board = data.board;
    socket.data.userId = data.user;
    socket.data.name = data.name;
    next();
  } catch (e) {
    next(new Error('auth check failed'));
  }
});

function presence(room) {
  const list = [];
  const sockets = io.sockets.adapter.rooms.get(room);
  if (sockets) {
    for (const id of sockets) {
      const s = io.sockets.sockets.get(id);
      if (s) list.push({ socketId: id, userId: s.data.userId, name: s.data.name });
    }
  }
  io.to(room).emit('presence', list);
}

io.on('connection', (socket) => {
  const room = 'board:' + socket.data.board;
  socket.join(room);
  presence(room);
  socket.on('cursor', (d) => {
    socket.to(room).emit('cursor', {
      socketId: socket.id, userId: socket.data.userId, name: socket.data.name,
      x: d.x, y: d.y, button: d.button, selected: d.selected,
    });
  });
  socket.on('elements', (d) => {
    socket.to(room).emit('elements', { socketId: socket.id, elements: d.elements || [] });
  });
  socket.on('disconnect', () => presence(room));
});

server.listen(PORT, () => console.log('brainstorming collab listening on ' + PORT));
