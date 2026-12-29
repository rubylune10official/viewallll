const fs = require('fs');
const path = require('path');
const sqlite3 = require('sqlite3').verbose();
const bcrypt = require('bcryptjs');

const DB_DIR = path.join(__dirname, 'database');
const DB_PATH = path.join(DB_DIR, 'website.db');

// Ensure required directories exist
const requiredDirs = [
  DB_DIR,
  path.join(__dirname, 'uploads', 'creators'),
  path.join(__dirname, 'uploads', 'thumbnails'),
  path.join(__dirname, 'uploads', 'categories')
];

for (const dir of requiredDirs) {
  if (!fs.existsSync(dir)) {
    fs.mkdirSync(dir, { recursive: true });
  }
}

const db = new sqlite3.Database(DB_PATH, (err) => {
  if (err) {
    console.error('Failed to connect to SQLite database:', err.message);
    process.exit(1);
  }
});

// Promise wrappers for parameterized queries
function run(sql, params = []) {
  return new Promise((resolve, reject) => {
    db.run(sql, params, function (err) {
      if (err) return reject(err);
      resolve({ lastID: this.lastID, changes: this.changes });
    });
  });
}

function get(sql, params = []) {
  return new Promise((resolve, reject) => {
    db.get(sql, params, (err, row) => {
      if (err) return reject(err);
      resolve(row || null);
    });
  });
}

function all(sql, params = []) {
  return new Promise((resolve, reject) => {
    db.all(sql, params, (err, rows) => {
      if (err) return reject(err);
      resolve(rows || []);
    });
  });
}

async function initDatabase() {
  // Enforce foreign keys and enable WAL for better concurrent read performance
  await run('PRAGMA foreign_keys = ON;');
  await run('PRAGMA journal_mode = WAL;');

  // 1. Creators table
  await run(`
    CREATE TABLE IF NOT EXISTS creators (
      id INTEGER PRIMARY KEY AUTOINCREMENT,
      name TEXT NOT NULL,
      slug TEXT UNIQUE NOT NULL,
      profile_picture TEXT NOT NULL,
      bio TEXT DEFAULT '',
      status TEXT NOT NULL DEFAULT 'active' CHECK(status IN ('active', 'inactive')),
      created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    );
  `);

  // 2. Categories table
  await run(`
    CREATE TABLE IF NOT EXISTS categories (
      id INTEGER PRIMARY KEY AUTOINCREMENT,
      name TEXT NOT NULL,
      slug TEXT UNIQUE NOT NULL,
      thumbnail TEXT DEFAULT '',
      description TEXT DEFAULT '',
      status TEXT NOT NULL DEFAULT 'active' CHECK(status IN ('active', 'inactive')),
      created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    );
  `);

  // 3. Videos table (Safe foreign key rules: RESTRICT prevents accidental video deletion)
  await run(`
    CREATE TABLE IF NOT EXISTS videos (
      id INTEGER PRIMARY KEY AUTOINCREMENT,
      title TEXT NOT NULL,
      slug TEXT UNIQUE NOT NULL,
      thumbnail TEXT NOT NULL,
      bunny_video_url TEXT NOT NULL,
      description TEXT DEFAULT '',
      creator_id INTEGER NOT NULL,
      category_id INTEGER NOT NULL,
      status TEXT NOT NULL DEFAULT 'draft' CHECK(status IN ('published', 'draft')),
      is_featured INTEGER NOT NULL DEFAULT 0 CHECK(is_featured IN (0, 1)),
      created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
      updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
      FOREIGN KEY (creator_id) REFERENCES creators(id) ON UPDATE CASCADE ON DELETE RESTRICT,
      FOREIGN KEY (category_id) REFERENCES categories(id) ON UPDATE CASCADE ON DELETE RESTRICT
    );
  `);

  // 4. Admins table
  await run(`
    CREATE TABLE IF NOT EXISTS admins (
      id INTEGER PRIMARY KEY AUTOINCREMENT,
      username TEXT UNIQUE NOT NULL,
      password_hash TEXT NOT NULL,
      created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    );
  `);

  // 5. Site settings table (powers Admin Settings page)
  await run(`
    CREATE TABLE IF NOT EXISTS site_settings (
      setting_key TEXT PRIMARY KEY,
      setting_value TEXT NOT NULL DEFAULT ''
    );
  `);

  // Indexes for performance
  await run('CREATE INDEX IF NOT EXISTS idx_creators_slug ON creators(slug);');
  await run('CREATE INDEX IF NOT EXISTS idx_creators_status ON creators(status);');

  await run('CREATE INDEX IF NOT EXISTS idx_categories_slug ON categories(slug);');
  await run('CREATE INDEX IF NOT EXISTS idx_categories_status ON categories(status);');

  await run('CREATE INDEX IF NOT EXISTS idx_videos_slug ON videos(slug);');
  await run('CREATE INDEX IF NOT EXISTS idx_videos_status ON videos(status);');
  await run('CREATE INDEX IF NOT EXISTS idx_videos_creator_id ON videos(creator_id);');
  await run('CREATE INDEX IF NOT EXISTS idx_videos_category_id ON videos(category_id);');
  await run('CREATE INDEX IF NOT EXISTS idx_videos_created_at ON videos(created_at DESC);');

  // Seed default settings
  const defaultSettings = [
    ['site_name', 'View Hub'],
    ['site_tagline', 'Curated Creator Videos & Channels'],
    ['videos_per_page', '12']
  ];

  for (const [key, value] of defaultSettings) {
    await run(
      'INSERT OR IGNORE INTO site_settings (setting_key, setting_value) VALUES (?, ?)',
      [key, value]
    );
  }

  // Seed initial admin if none exists
  const adminCount = await get('SELECT COUNT(*) AS count FROM admins');
  if (!adminCount || adminCount.count === 0) {
    const username = (process.env.ADMIN_USERNAME || 'admin').trim();
    const password = process.env.ADMIN_PASSWORD || 'ChangeMe123!';
    const hash = await bcrypt.hash(password, 12);

    await run(
      'INSERT INTO admins (username, password_hash) VALUES (?, ?)',
      [username, hash]
    );
    console.log(`Initial admin account created -> username: "${username}"`);
  }

  console.log('SQLite database initialized successfully.');
}

module.exports = {
  db,
  run,
  get,
  all,
  initDatabase
};