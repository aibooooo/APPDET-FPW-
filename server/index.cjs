const express = require('express');
const cors = require('cors');
const bcrypt = require('bcryptjs');
const db = require('./db.cjs');

const app = express();
const PORT = 3001;

app.use(cors({ origin: ['http://localhost:5173', 'http://localhost:5174'] }));
app.use(express.json());

// ---------- AUTH ROUTES ----------

// Register
app.post('/api/register', (req, res) => {
  const { firstName, lastName, email, username, password, phone, address, age } = req.body;

  if (!firstName || !lastName || !email || !username || !password) {
    return res.status(400).json({ error: 'Required fields missing' });
  }

  const existing = db.prepare('SELECT id FROM users WHERE email = ? OR username = ?').get(email, username);
  if (existing) {
    return res.status(409).json({ error: 'Email or username already exists' });
  }

  const hash = bcrypt.hashSync(password, 10);

  const stmt = db.prepare(
    'INSERT INTO users (first_name, last_name, email, username, password_hash, phone, address, age) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
  );
  const result = stmt.run(firstName, lastName, email, username, hash, phone || null, address || null, age ? Number(age) : null);

  res.status(201).json({ id: result.lastInsertRowid, message: 'User registered successfully' });
});

// Login
app.post('/api/login', (req, res) => {
  const { username, password } = req.body;

  if (!username || !password) {
    return res.status(400).json({ error: 'Username and password required' });
  }

  const user = db.prepare('SELECT * FROM users WHERE username = ? OR email = ?').get(username, username);
  if (!user) {
    return res.status(401).json({ error: 'Invalid credentials' });
  }

  if (!bcrypt.compareSync(password, user.password_hash)) {
    return res.status(401).json({ error: 'Invalid credentials' });
  }

  const { password_hash, ...safeUser } = user;
  res.json({ message: 'Login successful', user: safeUser });
});

// ---------- TICKETS ----------

app.post('/api/tickets', (req, res) => {
  const { userId, eventName, eventDate, location, quantity } = req.body;
  const stmt = db.prepare(
    'INSERT INTO tickets (user_id, event_name, event_date, location, quantity) VALUES (?, ?, ?, ?, ?)'
  );
  const result = stmt.run(userId, eventName, eventDate, location, quantity || 1);
  res.status(201).json({ id: result.lastInsertRowid });
});

app.get('/api/tickets/:userId', (req, res) => {
  const tickets = db.prepare('SELECT * FROM tickets WHERE user_id = ?').all(Number(req.params.userId));
  res.json(tickets);
});

// ---------- ORDERS ----------

app.post('/api/orders', (req, res) => {
  const { userId, itemName, price, quantity } = req.body;
  const stmt = db.prepare(
    'INSERT INTO orders (user_id, item_name, price, quantity) VALUES (?, ?, ?, ?)'
  );
  const result = stmt.run(userId, itemName, price, quantity || 1);
  res.status(201).json({ id: result.lastInsertRowid });
});

app.get('/api/orders/:userId', (req, res) => {
  const orders = db.prepare('SELECT * FROM orders WHERE user_id = ?').all(Number(req.params.userId));
  res.json(orders);
});

// ---------- START ----------

app.listen(PORT, () => {
  console.log(`FPW API server running on http://localhost:${PORT}`);
});
