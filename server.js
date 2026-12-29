require('dotenv').config();

const fs = require('fs');
const path = require('path');
const crypto = require('crypto');
const express = require('express');
const helmet = require('helmet');
const cors = require('cors');
const rateLimit = require('express-rate-limit');
const bcrypt = require('bcryptjs');
const jwt = require('jsonwebtoken');
const multer = require('multer');

const { run, get, all, initDatabase } = require('./database');

const app = express();
const PORT = parseInt(process.env.PORT || '3001', 10);
const HOST = process.env.HOST || '127.0.0.1';
const JWT_SECRET = process.env.JWT_SECRET || 'dev_fallback_secret_change_in_env';
const JWT_EXPIRES_IN = process.env.JWT_EXPIRES_IN || '8h';

if (!process.env.JWT_SECRET) {
    console.warn('WARNING: JWT_SECRET is not set in .env. Using fallback secret.');
}

// --------------------------------------------------
// Security & Core Middleware
// --------------------------------------------------
app.use(helmet({
    crossOriginResourcePolicy: { policy: 'cross-origin' }
}));

app.use(cors({
    origin: process.env.FRONTEND_URL || true,
    credentials: true
}));

app.use(express.json({ limit: '2mb' }));
app.use(express.urlencoded({ extended: true, limit: '2mb' }));

// General API rate limiter
const apiLimiter = rateLimit({
    windowMs: 15 * 60 * 1000,
    max: 600,
    standardHeaders: true,
    legacyHeaders: false,
    message: { success: false, message: 'Too many requests, please try again later.' }
});
app.use('/api', apiLimiter);

// Strict rate limiter for admin login
const loginLimiter = rateLimit({
    windowMs: 15 * 60 * 1000,
    max: 15,
    standardHeaders: true,
    legacyHeaders: false,
    message: { success: false, message: 'Too many login attempts. Please wait 15 minutes.' }
});

// Serve uploaded images safely
app.use('/uploads', (req, res, next) => {
    res.setHeader('X-Content-Type-Options', 'nosniff');
    next();
}, express.static(path.join(__dirname, 'uploads'), {
    maxAge: '7d',
    index: false
}));

// --------------------------------------------------
// Helper Utilities
// --------------------------------------------------
function ok(res, data = null, message = 'Success', status = 200) {
    return res.status(status).json({ success: true, message, data });
}

function fail(res, message = 'Error', status = 400, errors = null) {
    const payload = { success: false, message };
    if (errors) payload.errors = errors;
    return res.status(status).json(payload);
}

function slugify(text) {
    return String(text || '')
        .toLowerCase()
        .trim()
        .replace(/[^a-z0-9\s-]/g, '')
        .replace(/[\s_-]+/g, '-')
        .replace(/^-+|-+$/g, '') || 'item';
}

async function generateUniqueSlug(table, baseText, excludeId = null) {
    const allowedTables = ['creators', 'categories', 'videos'];
    if (!allowedTables.includes(table)) throw new Error('Invalid table for slug');

    const base = slugify(baseText);
    let candidate = base;
    let counter = 2;

    while (true) {
        const query = excludeId
            ? `SELECT id FROM ${table} WHERE slug = ? AND id != ?`
            : `SELECT id FROM ${table} WHERE slug = ?`;
        const params = excludeId ? [candidate, excludeId] : [candidate];
        const existing = await get(query, params);
        if (!existing) return candidate;
        candidate = `${base}-${counter++}`;
    }
}

function parsePagination(query, defaultLimit = 12, maxLimit = 50) {
    const page = Math.max(1, parseInt(query.page, 10) || 1);
    const limit = Math.min(maxLimit, Math.max(1, parseInt(query.limit, 10) || defaultLimit));
    const offset = (page - 1) * limit;
    return { page, limit, offset };
}

// --------------------------------------------------
// Video URL Validation (Bunny.net + Any Embed / Direct URL)
// --------------------------------------------------
function parseBunnyVideoUrl(rawUrl) {
    if (!rawUrl || typeof rawUrl !== 'string') return null;

    let input = rawUrl.trim();

    // If admin pastes a full <iframe src="..."> snippet, extract the src URL automatically
    const iframeMatch = input.match(/<iframe[^>]+src=["']([^"']+)["']/i);
    if (iframeMatch) {
        input = iframeMatch[1].trim();
    }

    let parsed;
    try {
        parsed = new URL(input);
    } catch {
        return null;
    }

    // Strictly allow only http/https
    if (parsed.protocol !== 'https:' && parsed.protocol !== 'http:') {
        return null;
    }

    const host = parsed.hostname.toLowerCase();
    const allowedBunnyHosts = [
        'iframe.mediadelivery.net',
        'player.mediadelivery.net',
        'video.bunnycdn.com'
    ];

    // 1. Bunny.net Stream URL (/embed/{libId}/{videoId} or /play/{libId}/{videoId})
    const pathMatch = parsed.pathname.match(/^\/(?:embed|play)\/([^/]+)\/([^/]+)\/?$/i);
    if (allowedBunnyHosts.includes(host) && pathMatch) {
        return {
            isBunnyStream: true,
            isDirectVideo: false,
            libraryId: pathMatch[1],
            videoId: pathMatch[2],
            cleanUrl: `https://iframe.mediadelivery.net/embed/${pathMatch[1]}/${pathMatch[2]}`
        };
    }

    // 2. Direct video file (.mp4, .webm, .ogg, .mov) or Bunny Pull Zone direct file
    if (/\.(mp4|webm|ogg|mov)$/i.test(parsed.pathname) || host.endsWith('.b-cdn.net')) {
        return {
            isBunnyStream: false,
            isDirectVideo: true,
            libraryId: null,
            videoId: null,
            cleanUrl: parsed.toString()
        };
    }

    // 3. Any other valid third-party embed URL (e.g. eporner, YouTube, Vimeo, etc.)
    return {
        isBunnyStream: false,
        isDirectVideo: false,
        libraryId: null,
        videoId: null,
        cleanUrl: parsed.toString()
    };
}

function buildBunnyPlaybackUrl(storedUrl) {
    const info = parseBunnyVideoUrl(storedUrl);
    if (!info) return { embedUrl: storedUrl, isDirectVideo: false };

    if (!info.isBunnyStream) {
        return { embedUrl: info.cleanUrl, isDirectVideo: info.isDirectVideo };
    }

    const signingKey = (process.env.BUNNY_TOKEN_SECURITY_KEY || '').trim();
    if (!signingKey) {
        return {
            embedUrl: `${info.cleanUrl}?autoplay=false&preload=true`,
            isDirectVideo: false
        };
    }

    // Bunny Stream Embed View Token Authentication:
    // SHA256_HEX(token_security_key + video_id + expiration)
    const ttl = Math.max(60, parseInt(process.env.BUNNY_TOKEN_TTL_SECONDS || '3600', 10));
    const expires = Math.floor(Date.now() / 1000) + ttl;
    const rawToken = `${signingKey}${info.videoId}${expires}`;
    const token = crypto.createHash('sha256').update(rawToken).digest('hex');

    return {
        embedUrl: `${info.cleanUrl}?token=${token}&expires=${expires}&autoplay=false&preload=true`,
        isDirectVideo: false
    };
}

// --------------------------------------------------
// Secure Image Upload System (Multer + Magic Bytes)
// --------------------------------------------------
const ALLOWED_MIME_EXT = {
    'image/jpeg': '.jpg',
    'image/jpg': '.jpg',
    'image/png': '.png',
    'image/webp': '.webp'
};

function createUploader(subFolder) {
    const targetDir = path.join(__dirname, 'uploads', subFolder);
    if (!fs.existsSync(targetDir)) {
        fs.mkdirSync(targetDir, { recursive: true });
    }

    const storage = multer.diskStorage({
        destination: (_req, _file, cb) => cb(null, targetDir),
        filename: (_req, file, cb) => {
            const ext = ALLOWED_MIME_EXT[file.mimetype.toLowerCase()] || '.jpg';
            const uniqueName = `${Date.now()}-${crypto.randomUUID()}${ext}`;
            cb(null, uniqueName);
        }
    });

    return multer({
        storage,
        limits: { fileSize: 5 * 1024 * 1024 },
        fileFilter: (_req, file, cb) => {
            const mime = (file.mimetype || '').toLowerCase();
            if (!ALLOWED_MIME_EXT[mime]) {
                return cb(new Error('Invalid image format. Only JPG, JPEG, PNG, and WEBP are allowed.'));
            }
            cb(null, true);
        }
    });
}

const uploadCreatorImage = createUploader('creators');
const uploadThumbnailImage = createUploader('thumbnails');
const uploadCategoryImage = createUploader('categories');

function verifyMagicBytes(filePath) {
    try {
        const fd = fs.openSync(filePath, 'r');
        const buffer = Buffer.alloc(12);
        fs.readSync(fd, buffer, 0, 12, 0);
        fs.closeSync(fd);

        if (buffer[0] === 0xff && buffer[1] === 0xd8 && buffer[2] === 0xff) {
            return true;
        }
        if (
            buffer[0] === 0x89 &&
            buffer[1] === 0x50 &&
            buffer[2] === 0x4e &&
            buffer[3] === 0x47
        ) {
            return true;
        }
        if (
            buffer.toString('ascii', 0, 4) === 'RIFF' &&
            buffer.toString('ascii', 8, 12) === 'WEBP'
        ) {
            return true;
        }

        return false;
    } catch {
        return false;
    }
}

function safeDeleteUpload(relativePath) {
    if (!relativePath || typeof relativePath !== 'string') return;
    const cleanRel = relativePath.replace(/^\/+/, '');
    if (!cleanRel.startsWith('uploads/')) return;

    const uploadsRoot = path.resolve(__dirname, 'uploads');
    const fullPath = path.resolve(__dirname, cleanRel);

    if (!fullPath.startsWith(uploadsRoot + path.sep)) return;
    if (fs.existsSync(fullPath)) {
        try {
            fs.unlinkSync(fullPath);
        } catch (err) {
            console.error('Failed to delete old image:', err.message);
        }
    }
}

function handleUpload(uploaderMiddleware, fieldName) {
    return (req, res, next) => {
        uploaderMiddleware.single(fieldName)(req, res, (err) => {
            if (err) {
                return fail(res, err.message || 'Image upload failed.', 400);
            }
            if (req.file) {
                if (!verifyMagicBytes(req.file.path)) {
                    try { fs.unlinkSync(req.file.path); } catch { }
                    return fail(res, 'Uploaded file failed image signature validation.', 400);
                }
            }
            next();
        });
    };
}

// --------------------------------------------------
// Admin Authentication Middleware
// --------------------------------------------------
function authenticateAdmin(req, res, next) {
    const authHeader = req.headers.authorization || '';
    const token = authHeader.startsWith('Bearer ') ? authHeader.slice(7).trim() : null;

    if (!token) {
        return fail(res, 'Authentication required.', 401);
    }

    try {
        const decoded = jwt.verify(token, JWT_SECRET);
        if (!decoded || decoded.role !== 'admin') {
            return fail(res, 'Forbidden.', 403);
        }
        req.admin = decoded;
        next();
    } catch {
        return fail(res, 'Invalid or expired session token.', 401);
    }
}

// --------------------------------------------------
// PUBLIC API ENDPOINTS
// --------------------------------------------------

app.get('/api/settings', async (_req, res) => {
    try {
        const rows = await all('SELECT setting_key, setting_value FROM site_settings');
        const settings = {};
        for (const r of rows) {
            settings[r.setting_key] = r.setting_value;
        }
        return ok(res, settings);
    } catch (err) {
        return fail(res, 'Failed to fetch settings.', 500);
    }
});

app.get('/api/creators', async (_req, res) => {
    try {
        const creators = await all(`
      SELECT
        c.id,
        c.name,
        c.slug,
        c.profile_picture,
        c.bio,
        c.status,
        c.created_at,
        COUNT(CASE WHEN v.status = 'published' AND cat.status = 'active' THEN v.id END) AS video_count
      FROM creators c
      LEFT JOIN videos v ON v.creator_id = c.id
      LEFT JOIN categories cat ON cat.id = v.category_id
      WHERE c.status = 'active'
      GROUP BY c.id
      ORDER BY c.created_at DESC
    `);
        return ok(res, creators);
    } catch (err) {
        return fail(res, 'Failed to load creators.', 500);
    }
});

app.get('/api/creators/:slug', async (req, res) => {
    try {
        const creator = await get(
            `SELECT id, name, slug, profile_picture, bio, status, created_at
       FROM creators
       WHERE slug = ? AND status = 'active'`,
            [req.params.slug]
        );

        if (!creator) {
            return fail(res, 'Creator not found.', 404);
        }

        const { page, limit, offset } = parsePagination(req.query, 12, 48);

        const countRow = await get(
            `SELECT COUNT(*) AS total
       FROM videos v
       INNER JOIN categories cat ON cat.id = v.category_id
       WHERE v.creator_id = ? AND v.status = 'published' AND cat.status = 'active'`,
            [creator.id]
        );

        const videos = await all(
            `SELECT
         v.id, v.title, v.slug, v.thumbnail, v.description, v.is_featured, v.created_at,
         c.id AS creator_id, c.name AS creator_name, c.slug AS creator_slug, c.profile_picture AS creator_avatar,
         cat.id AS category_id, cat.name AS category_name, cat.slug AS category_slug
       FROM videos v
       INNER JOIN creators c ON c.id = v.creator_id
       INNER JOIN categories cat ON cat.id = v.category_id
       WHERE v.creator_id = ? AND v.status = 'published' AND cat.status = 'active'
       ORDER BY v.created_at DESC
       LIMIT ? OFFSET ?`,
            [creator.id, limit, offset]
        );

        const total = countRow ? countRow.total : 0;

        return ok(res, {
            creator: { ...creator, video_count: total },
            videos,
            pagination: {
                page,
                limit,
                total,
                total_pages: Math.max(1, Math.ceil(total / limit))
            }
        });
    } catch (err) {
        return fail(res, 'Failed to load creator profile.', 500);
    }
});

app.get('/api/categories', async (_req, res) => {
    try {
        const categories = await all(`
      SELECT
        cat.id,
        cat.name,
        cat.slug,
        cat.thumbnail,
        cat.description,
        cat.status,
        cat.created_at,
        COUNT(CASE WHEN v.status = 'published' AND c.status = 'active' THEN v.id END) AS video_count
      FROM categories cat
      LEFT JOIN videos v ON v.category_id = cat.id
      LEFT JOIN creators c ON c.id = v.creator_id
      WHERE cat.status = 'active'
      GROUP BY cat.id
      ORDER BY cat.name ASC
    `);
        return ok(res, categories);
    } catch (err) {
        return fail(res, 'Failed to load categories.', 500);
    }
});

app.get('/api/categories/:slug', async (req, res) => {
    try {
        const category = await get(
            `SELECT id, name, slug, thumbnail, description, status, created_at
       FROM categories
       WHERE slug = ? AND status = 'active'`,
            [req.params.slug]
        );

        if (!category) {
            return fail(res, 'Category not found.', 404);
        }

        const { page, limit, offset } = parsePagination(req.query, 12, 48);

        const countRow = await get(
            `SELECT COUNT(*) AS total
       FROM videos v
       INNER JOIN creators c ON c.id = v.creator_id
       WHERE v.category_id = ? AND v.status = 'published' AND c.status = 'active'`,
            [category.id]
        );

        const videos = await all(
            `SELECT
         v.id, v.title, v.slug, v.thumbnail, v.description, v.is_featured, v.created_at,
         c.id AS creator_id, c.name AS creator_name, c.slug AS creator_slug, c.profile_picture AS creator_avatar,
         cat.id AS category_id, cat.name AS category_name, cat.slug AS category_slug
       FROM videos v
       INNER JOIN creators c ON c.id = v.creator_id
       INNER JOIN categories cat ON cat.id = v.category_id
       WHERE v.category_id = ? AND v.status = 'published' AND c.status = 'active'
       ORDER BY v.created_at DESC
       LIMIT ? OFFSET ?`,
            [category.id, limit, offset]
        );

        const total = countRow ? countRow.total : 0;

        return ok(res, {
            category: { ...category, video_count: total },
            videos,
            pagination: {
                page,
                limit,
                total,
                total_pages: Math.max(1, Math.ceil(total / limit))
            }
        });
    } catch (err) {
        return fail(res, 'Failed to load category.', 500);
    }
});

app.get('/api/videos', async (req, res) => {
    try {
        const { page, limit, offset } = parsePagination(req.query, 12, 48);
        const featuredOnly = req.query.featured === '1' || req.query.featured === 'true';

        let whereClause = `WHERE v.status = 'published' AND c.status = 'active' AND cat.status = 'active'`;
        if (featuredOnly) {
            whereClause += ` AND v.is_featured = 1`;
        }

        const countRow = await get(
            `SELECT COUNT(*) AS total
       FROM videos v
       INNER JOIN creators c ON c.id = v.creator_id
       INNER JOIN categories cat ON cat.id = v.category_id
       ${whereClause}`
        );

        let videos = await all(
            `SELECT
         v.id, v.title, v.slug, v.thumbnail, v.description, v.is_featured, v.created_at,
         c.id AS creator_id, c.name AS creator_name, c.slug AS creator_slug, c.profile_picture AS creator_avatar,
         cat.id AS category_id, cat.name AS category_name, cat.slug AS category_slug
       FROM videos v
       INNER JOIN creators c ON c.id = v.creator_id
       INNER JOIN categories cat ON cat.id = v.category_id
       ${whereClause}
       ORDER BY v.created_at DESC
       LIMIT ? OFFSET ?`,
            [limit, offset]
        );

        if (featuredOnly && videos.length === 0) {
            videos = await all(
                `SELECT
           v.id, v.title, v.slug, v.thumbnail, v.description, v.is_featured, v.created_at,
           c.id AS creator_id, c.name AS creator_name, c.slug AS creator_slug, c.profile_picture AS creator_avatar,
           cat.id AS category_id, cat.name AS category_name, cat.slug AS category_slug
         FROM videos v
         INNER JOIN creators c ON c.id = v.creator_id
         INNER JOIN categories cat ON cat.id = v.category_id
         WHERE v.status = 'published' AND c.status = 'active' AND cat.status = 'active'
         ORDER BY v.created_at DESC
         LIMIT ?`,
                [limit]
            );
        }

        const total = countRow ? countRow.total : 0;

        return ok(res, {
            videos,
            pagination: {
                page,
                limit,
                total,
                total_pages: Math.max(1, Math.ceil(total / limit))
            }
        });
    } catch (err) {
        return fail(res, 'Failed to load videos.', 500);
    }
});

app.get('/api/videos/creator/:creatorId', async (req, res) => {
    try {
        const creatorId = parseInt(req.params.creatorId, 10);
        if (!creatorId) return fail(res, 'Invalid creator ID.', 400);

        const { page, limit, offset } = parsePagination(req.query, 12, 48);

        const videos = await all(
            `SELECT
         v.id, v.title, v.slug, v.thumbnail, v.description, v.is_featured, v.created_at,
         c.id AS creator_id, c.name AS creator_name, c.slug AS creator_slug, c.profile_picture AS creator_avatar,
         cat.id AS category_id, cat.name AS category_name, cat.slug AS category_slug
       FROM videos v
       INNER JOIN creators c ON c.id = v.creator_id
       INNER JOIN categories cat ON cat.id = v.category_id
       WHERE v.creator_id = ? AND v.status = 'published' AND c.status = 'active' AND cat.status = 'active'
       ORDER BY v.created_at DESC
       LIMIT ? OFFSET ?`,
            [creatorId, limit, offset]
        );

        return ok(res, videos);
    } catch (err) {
        return fail(res, 'Failed to load creator videos.', 500);
    }
});

app.get('/api/videos/category/:categoryId', async (req, res) => {
    try {
        const categoryId = parseInt(req.params.categoryId, 10);
        if (!categoryId) return fail(res, 'Invalid category ID.', 400);

        const { page, limit, offset } = parsePagination(req.query, 12, 48);

        const videos = await all(
            `SELECT
         v.id, v.title, v.slug, v.thumbnail, v.description, v.is_featured, v.created_at,
         c.id AS creator_id, c.name AS creator_name, c.slug AS creator_slug, c.profile_picture AS creator_avatar,
         cat.id AS category_id, cat.name AS category_name, cat.slug AS category_slug
       FROM videos v
       INNER JOIN creators c ON c.id = v.creator_id
       INNER JOIN categories cat ON cat.id = v.category_id
       WHERE v.category_id = ? AND v.status = 'published' AND c.status = 'active' AND cat.status = 'active'
       ORDER BY v.created_at DESC
       LIMIT ? OFFSET ?`,
            [categoryId, limit, offset]
        );

        return ok(res, videos);
    } catch (err) {
        return fail(res, 'Failed to load category videos.', 500);
    }
});

app.get('/api/videos/:slug', async (req, res) => {
    try {
        const video = await get(
            `SELECT
         v.id, v.title, v.slug, v.thumbnail, v.bunny_video_url, v.description,
         v.creator_id, v.category_id, v.is_featured, v.created_at, v.updated_at,
         c.name AS creator_name, c.slug AS creator_slug, c.profile_picture AS creator_avatar, c.bio AS creator_bio,
         cat.name AS category_name, cat.slug AS category_slug
       FROM videos v
       INNER JOIN creators c ON c.id = v.creator_id
       INNER JOIN categories cat ON cat.id = v.category_id
       WHERE v.slug = ? AND v.status = 'published' AND c.status = 'active' AND cat.status = 'active'`,
            [req.params.slug]
        );

        if (!video) {
            return fail(res, 'Video not found.', 404);
        }

        const playback = buildBunnyPlaybackUrl(video.bunny_video_url);

        const safeVideo = {
            id: video.id,
            title: video.title,
            slug: video.slug,
            thumbnail: video.thumbnail,
            description: video.description,
            embed_url: playback.embedUrl,
            is_direct_video: playback.isDirectVideo,
            creator_id: video.creator_id,
            creator_name: video.creator_name,
            creator_slug: video.creator_slug,
            creator_avatar: video.creator_avatar,
            creator_bio: video.creator_bio,
            category_id: video.category_id,
            category_name: video.category_name,
            category_slug: video.category_slug,
            created_at: video.created_at
        };

        const moreFromCreator = await all(
            `SELECT
         v.id, v.title, v.slug, v.thumbnail, v.created_at,
         c.name AS creator_name, c.slug AS creator_slug, c.profile_picture AS creator_avatar,
         cat.name AS category_name, cat.slug AS category_slug
       FROM videos v
       INNER JOIN creators c ON c.id = v.creator_id
       INNER JOIN categories cat ON cat.id = v.category_id
       WHERE v.creator_id = ? AND v.id != ? AND v.status = 'published' AND cat.status = 'active'
       ORDER BY v.created_at DESC
       LIMIT 6`,
            [video.creator_id, video.id]
        );

        const relatedByCategory = await all(
            `SELECT
         v.id, v.title, v.slug, v.thumbnail, v.created_at,
         c.name AS creator_name, c.slug AS creator_slug, c.profile_picture AS creator_avatar,
         cat.name AS category_name, cat.slug AS category_slug
       FROM videos v
       INNER JOIN creators c ON c.id = v.creator_id
       INNER JOIN categories cat ON cat.id = v.category_id
       WHERE v.category_id = ? AND v.id != ? AND v.status = 'published' AND c.status = 'active'
       ORDER BY v.created_at DESC
       LIMIT 6`,
            [video.category_id, video.id]
        );

        return ok(res, {
            video: safeVideo,
            more_from_creator: moreFromCreator,
            related_videos: relatedByCategory
        });
    } catch (err) {
        return fail(res, 'Failed to load video.', 500);
    }
});

app.get('/api/search', async (req, res) => {
    try {
        const q = (req.query.q || '').trim();
        if (!q) {
            return ok(res, { query: '', videos: [], creators: [], categories: [] });
        }

        const likePattern = `%${q}%`;

        const videos = await all(
            `SELECT
         v.id, v.title, v.slug, v.thumbnail, v.description, v.created_at,
         c.name AS creator_name, c.slug AS creator_slug, c.profile_picture AS creator_avatar,
         cat.name AS category_name, cat.slug AS category_slug
       FROM videos v
       INNER JOIN creators c ON c.id = v.creator_id
       INNER JOIN categories cat ON cat.id = v.category_id
       WHERE v.status = 'published'
         AND c.status = 'active'
         AND cat.status = 'active'
         AND (v.title LIKE ? OR c.name LIKE ? OR cat.name LIKE ?)
       ORDER BY v.created_at DESC
       LIMIT 36`,
            [likePattern, likePattern, likePattern]
        );

        const creators = await all(
            `SELECT
         c.id, c.name, c.slug, c.profile_picture, c.bio,
         COUNT(CASE WHEN v.status = 'published' AND cat.status = 'active' THEN v.id END) AS video_count
       FROM creators c
       LEFT JOIN videos v ON v.creator_id = c.id
       LEFT JOIN categories cat ON cat.id = v.category_id
       WHERE c.status = 'active' AND c.name LIKE ?
       GROUP BY c.id
       ORDER BY c.name ASC
       LIMIT 12`,
            [likePattern]
        );

        const categories = await all(
            `SELECT
         cat.id, cat.name, cat.slug, cat.thumbnail, cat.description,
         COUNT(CASE WHEN v.status = 'published' AND c.status = 'active' THEN v.id END) AS video_count
       FROM categories cat
       LEFT JOIN videos v ON v.category_id = cat.id
       LEFT JOIN creators c ON c.id = v.creator_id
       WHERE cat.status = 'active' AND cat.name LIKE ?
       GROUP BY cat.id
       ORDER BY cat.name ASC
       LIMIT 12`,
            [likePattern]
        );

        return ok(res, { query: q, videos, creators, categories });
    } catch (err) {
        return fail(res, 'Search failed.', 500);
    }
});

// --------------------------------------------------
// ADMIN AUTHENTICATION
// --------------------------------------------------

app.post('/api/admin/login', loginLimiter, async (req, res) => {
    try {
        const username = (req.body.username || '').trim();
        const password = req.body.password || '';

        if (!username || !password) {
            return fail(res, 'Username and password are required.', 400);
        }

        const admin = await get('SELECT * FROM admins WHERE username = ?', [username]);
        if (!admin) {
            return fail(res, 'Invalid username or password.', 401);
        }

        const valid = await bcrypt.compare(password, admin.password_hash);
        if (!valid) {
            return fail(res, 'Invalid username or password.', 401);
        }

        const token = jwt.sign(
            { id: admin.id, username: admin.username, role: 'admin' },
            JWT_SECRET,
            { expiresIn: JWT_EXPIRES_IN }
        );

        return ok(res, {
            token,
            admin: { id: admin.id, username: admin.username }
        }, 'Login successful');
    } catch (err) {
        return fail(res, 'Authentication failed.', 500);
    }
});

// --------------------------------------------------
// PROTECTED ADMIN ENDPOINTS
// --------------------------------------------------

app.get('/api/admin/dashboard', authenticateAdmin, async (_req, res) => {
    try {
        const stats = await get(`
      SELECT
        (SELECT COUNT(*) FROM creators) AS total_creators,
        (SELECT COUNT(*) FROM videos) AS total_videos,
        (SELECT COUNT(*) FROM categories) AS total_categories,
        (SELECT COUNT(*) FROM videos WHERE status = 'published') AS published_videos,
        (SELECT COUNT(*) FROM videos WHERE status = 'draft') AS draft_videos
    `);

        const recentCreators = await all(`
      SELECT c.*, COUNT(v.id) AS video_count
      FROM creators c
      LEFT JOIN videos v ON v.creator_id = c.id
      GROUP BY c.id
      ORDER BY c.created_at DESC
      LIMIT 5
    `);

        const recentVideos = await all(`
      SELECT
        v.*,
        c.name AS creator_name,
        cat.name AS category_name
      FROM videos v
      INNER JOIN creators c ON c.id = v.creator_id
      INNER JOIN categories cat ON cat.id = v.category_id
      ORDER BY v.created_at DESC
      LIMIT 6
    `);

        return ok(res, {
            stats,
            recent_creators: recentCreators,
            recent_videos: recentVideos
        });
    } catch (err) {
        return fail(res, 'Failed to load dashboard data.', 500);
    }
});

// ---------- ADMIN CREATORS ----------

app.get('/api/admin/creators', authenticateAdmin, async (_req, res) => {
    try {
        const creators = await all(`
      SELECT
        c.*,
        COUNT(v.id) AS total_videos,
        COUNT(CASE WHEN v.status = 'published' THEN v.id END) AS published_videos
      FROM creators c
      LEFT JOIN videos v ON v.creator_id = c.id
      GROUP BY c.id
      ORDER BY c.created_at DESC
    `);
        return ok(res, creators);
    } catch (err) {
        return fail(res, 'Failed to list creators.', 500);
    }
});

app.get('/api/admin/creators/:id', authenticateAdmin, async (req, res) => {
    try {
        const creator = await get('SELECT * FROM creators WHERE id = ?', [req.params.id]);
        if (!creator) return fail(res, 'Creator not found.', 404);

        const videos = await all(
            `SELECT v.*, cat.name AS category_name
       FROM videos v
       INNER JOIN categories cat ON cat.id = v.category_id
       WHERE v.creator_id = ?
       ORDER BY v.created_at DESC`,
            [creator.id]
        );

        return ok(res, { creator, videos });
    } catch (err) {
        return fail(res, 'Failed to fetch creator.', 500);
    }
});

app.post(
    '/api/admin/creators',
    authenticateAdmin,
    handleUpload(uploadCreatorImage, 'profile_picture'),
    async (req, res) => {
        try {
            const name = (req.body.name || '').trim();
            const bio = (req.body.bio || '').trim();
            const status = req.body.status === 'inactive' ? 'inactive' : 'active';

            if (!name) {
                if (req.file) safeDeleteUpload(`uploads/creators/${req.file.filename}`);
                return fail(res, 'Creator name is required.', 400);
            }

            if (!req.file) {
                return fail(res, 'Creator profile picture is required.', 400);
            }

            const slug = await generateUniqueSlug('creators', name);
            const imagePath = `uploads/creators/${req.file.filename}`;

            const result = await run(
                `INSERT INTO creators (name, slug, profile_picture, bio, status)
         VALUES (?, ?, ?, ?, ?)`,
                [name, slug, imagePath, bio, status]
            );

            const created = await get('SELECT * FROM creators WHERE id = ?', [result.lastID]);
            return ok(res, created, 'Creator created successfully.', 201);
        } catch (err) {
            if (req.file) safeDeleteUpload(`uploads/creators/${req.file.filename}`);
            return fail(res, 'Failed to create creator.', 500);
        }
    }
);

app.put(
    '/api/admin/creators/:id',
    authenticateAdmin,
    handleUpload(uploadCreatorImage, 'profile_picture'),
    async (req, res) => {
        try {
            const existing = await get('SELECT * FROM creators WHERE id = ?', [req.params.id]);
            if (!existing) {
                if (req.file) safeDeleteUpload(`uploads/creators/${req.file.filename}`);
                return fail(res, 'Creator not found.', 404);
            }

            const name = req.body.name !== undefined ? req.body.name.trim() : existing.name;
            const bio = req.body.bio !== undefined ? req.body.bio.trim() : existing.bio;
            const status = req.body.status !== undefined
                ? (req.body.status === 'inactive' ? 'inactive' : 'active')
                : existing.status;

            if (!name) {
                if (req.file) safeDeleteUpload(`uploads/creators/${req.file.filename}`);
                return fail(res, 'Creator name cannot be empty.', 400);
            }

            const slug = name !== existing.name
                ? await generateUniqueSlug('creators', name, existing.id)
                : existing.slug;

            let imagePath = existing.profile_picture;
            if (req.file) {
                imagePath = `uploads/creators/${req.file.filename}`;
                safeDeleteUpload(existing.profile_picture);
            }

            await run(
                `UPDATE creators
         SET name = ?, slug = ?, profile_picture = ?, bio = ?, status = ?
         WHERE id = ?`,
                [name, slug, imagePath, bio, status, existing.id]
            );

            const updated = await get('SELECT * FROM creators WHERE id = ?', [existing.id]);
            return ok(res, updated, 'Creator updated successfully.');
        } catch (err) {
            if (req.file) safeDeleteUpload(`uploads/creators/${req.file.filename}`);
            return fail(res, 'Failed to update creator.', 500);
        }
    }
);

app.delete('/api/admin/creators/:id', authenticateAdmin, async (req, res) => {
    try {
        const existing = await get('SELECT * FROM creators WHERE id = ?', [req.params.id]);
        if (!existing) return fail(res, 'Creator not found.', 404);

        const videoCheck = await get('SELECT COUNT(*) AS total FROM videos WHERE creator_id = ?', [existing.id]);
        if (videoCheck && videoCheck.total > 0) {
            return fail(
                res,
                `Cannot delete creator "${existing.name}" because ${videoCheck.total} video(s) are assigned to them. Reassign or delete those videos first.`,
                409
            );
        }

        await run('DELETE FROM creators WHERE id = ?', [existing.id]);
        safeDeleteUpload(existing.profile_picture);

        return ok(res, null, 'Creator deleted successfully.');
    } catch (err) {
        return fail(res, 'Failed to delete creator.', 500);
    }
});

// ---------- ADMIN CATEGORIES ----------

app.get('/api/admin/categories', authenticateAdmin, async (_req, res) => {
    try {
        const categories = await all(`
      SELECT
        cat.*,
        COUNT(v.id) AS total_videos,
        COUNT(CASE WHEN v.status = 'published' THEN v.id END) AS published_videos
      FROM categories cat
      LEFT JOIN videos v ON v.category_id = cat.id
      GROUP BY cat.id
      ORDER BY cat.created_at DESC
    `);
        return ok(res, categories);
    } catch (err) {
        return fail(res, 'Failed to list categories.', 500);
    }
});

app.get('/api/admin/categories/:id', authenticateAdmin, async (req, res) => {
    try {
        const category = await get('SELECT * FROM categories WHERE id = ?', [req.params.id]);
        if (!category) return fail(res, 'Category not found.', 404);

        const videos = await all(
            `SELECT v.*, c.name AS creator_name
       FROM videos v
       INNER JOIN creators c ON c.id = v.creator_id
       WHERE v.category_id = ?
       ORDER BY v.created_at DESC`,
            [category.id]
        );

        return ok(res, { category, videos });
    } catch (err) {
        return fail(res, 'Failed to fetch category.', 500);
    }
});

app.post(
    '/api/admin/categories',
    authenticateAdmin,
    handleUpload(uploadCategoryImage, 'thumbnail'),
    async (req, res) => {
        try {
            const name = (req.body.name || '').trim();
            const description = (req.body.description || '').trim();
            const status = req.body.status === 'inactive' ? 'inactive' : 'active';

            if (!name) {
                if (req.file) safeDeleteUpload(`uploads/categories/${req.file.filename}`);
                return fail(res, 'Category name is required.', 400);
            }

            const slug = await generateUniqueSlug('categories', name);
            const imagePath = req.file ? `uploads/categories/${req.file.filename}` : '';

            const result = await run(
                `INSERT INTO categories (name, slug, thumbnail, description, status)
         VALUES (?, ?, ?, ?, ?)`,
                [name, slug, imagePath, description, status]
            );

            const created = await get('SELECT * FROM categories WHERE id = ?', [result.lastID]);
            return ok(res, created, 'Category created successfully.', 201);
        } catch (err) {
            if (req.file) safeDeleteUpload(`uploads/categories/${req.file.filename}`);
            return fail(res, 'Failed to create category.', 500);
        }
    }
);

app.put(
    '/api/admin/categories/:id',
    authenticateAdmin,
    handleUpload(uploadCategoryImage, 'thumbnail'),
    async (req, res) => {
        try {
            const existing = await get('SELECT * FROM categories WHERE id = ?', [req.params.id]);
            if (!existing) {
                if (req.file) safeDeleteUpload(`uploads/categories/${req.file.filename}`);
                return fail(res, 'Category not found.', 404);
            }

            const name = req.body.name !== undefined ? req.body.name.trim() : existing.name;
            const description = req.body.description !== undefined ? req.body.description.trim() : existing.description;
            const status = req.body.status !== undefined
                ? (req.body.status === 'inactive' ? 'inactive' : 'active')
                : existing.status;

            if (!name) {
                if (req.file) safeDeleteUpload(`uploads/categories/${req.file.filename}`);
                return fail(res, 'Category name cannot be empty.', 400);
            }

            const slug = name !== existing.name
                ? await generateUniqueSlug('categories', name, existing.id)
                : existing.slug;

            let imagePath = existing.thumbnail;
            if (req.file) {
                imagePath = `uploads/categories/${req.file.filename}`;
                safeDeleteUpload(existing.thumbnail);
            } else if (req.body.remove_thumbnail === '1') {
                safeDeleteUpload(existing.thumbnail);
                imagePath = '';
            }

            await run(
                `UPDATE categories
         SET name = ?, slug = ?, thumbnail = ?, description = ?, status = ?
         WHERE id = ?`,
                [name, slug, imagePath, description, status, existing.id]
            );

            const updated = await get('SELECT * FROM categories WHERE id = ?', [existing.id]);
            return ok(res, updated, 'Category updated successfully.');
        } catch (err) {
            if (req.file) safeDeleteUpload(`uploads/categories/${req.file.filename}`);
            return fail(res, 'Failed to update category.', 500);
        }
    }
);

app.delete('/api/admin/categories/:id', authenticateAdmin, async (req, res) => {
    try {
        const existing = await get('SELECT * FROM categories WHERE id = ?', [req.params.id]);
        if (!existing) return fail(res, 'Category not found.', 404);

        const videoCheck = await get('SELECT COUNT(*) AS total FROM videos WHERE category_id = ?', [existing.id]);
        if (videoCheck && videoCheck.total > 0) {
            return fail(
                res,
                `Cannot delete category "${existing.name}" because ${videoCheck.total} video(s) belong to it. Reassign or delete those videos first.`,
                409
            );
        }

        await run('DELETE FROM categories WHERE id = ?', [existing.id]);
        safeDeleteUpload(existing.thumbnail);

        return ok(res, null, 'Category deleted successfully.');
    } catch (err) {
        return fail(res, 'Failed to delete category.', 500);
    }
});

// ---------- ADMIN VIDEOS ----------

app.get('/api/admin/videos', authenticateAdmin, async (req, res) => {
    try {
        const q = (req.query.q || '').trim();
        const status = req.query.status || '';
        const creatorId = parseInt(req.query.creator_id, 10) || null;
        const categoryId = parseInt(req.query.category_id, 10) || null;

        const conditions = [];
        const params = [];

        if (q) {
            conditions.push('(v.title LIKE ? OR c.name LIKE ? OR cat.name LIKE ?)');
            params.push(`%${q}%`, `%${q}%`, `%${q}%`);
        }
        if (status === 'published' || status === 'draft') {
            conditions.push('v.status = ?');
            params.push(status);
        }
        if (creatorId) {
            conditions.push('v.creator_id = ?');
            params.push(creatorId);
        }
        if (categoryId) {
            conditions.push('v.category_id = ?');
            params.push(categoryId);
        }

        const where = conditions.length > 0 ? `WHERE ${conditions.join(' AND ')}` : '';

        const videos = await all(
            `SELECT
         v.*,
         c.name AS creator_name, c.slug AS creator_slug,
         cat.name AS category_name, cat.slug AS category_slug
       FROM videos v
       INNER JOIN creators c ON c.id = v.creator_id
       INNER JOIN categories cat ON cat.id = v.category_id
       ${where}
       ORDER BY v.created_at DESC`,
            params
        );

        return ok(res, videos);
    } catch (err) {
        return fail(res, 'Failed to list videos.', 500);
    }
});

app.get('/api/admin/videos/:id', authenticateAdmin, async (req, res) => {
    try {
        const video = await get(
            `SELECT
         v.*,
         c.name AS creator_name,
         cat.name AS category_name
       FROM videos v
       INNER JOIN creators c ON c.id = v.creator_id
       INNER JOIN categories cat ON cat.id = v.category_id
       WHERE v.id = ?`,
            [req.params.id]
        );
        if (!video) return fail(res, 'Video not found.', 404);
        return ok(res, video);
    } catch (err) {
        return fail(res, 'Failed to fetch video.', 500);
    }
});

app.post(
    '/api/admin/videos',
    authenticateAdmin,
    handleUpload(uploadThumbnailImage, 'thumbnail'),
    async (req, res) => {
        const cleanup = () => {
            if (req.file) safeDeleteUpload(`uploads/thumbnails/${req.file.filename}`);
        };

        try {
            const title = (req.body.title || '').trim();
            const bunnyUrl = (req.body.bunny_video_url || '').trim();
            const description = (req.body.description || '').trim();
            const creatorId = parseInt(req.body.creator_id, 10);
            const categoryId = parseInt(req.body.category_id, 10);
            const status = req.body.status === 'published' ? 'published' : 'draft';
            const isFeatured = req.body.is_featured === '1' || req.body.is_featured === 'true' ? 1 : 0;

            if (!title) {
                cleanup();
                return fail(res, 'Video title is required.', 400);
            }
            if (!req.file) {
                return fail(res, 'Video thumbnail is required.', 400);
            }
            const parsedBunny = parseBunnyVideoUrl(bunnyUrl);
            if (!parsedBunny) {
                cleanup();
                return fail(
                    res,
                    'Please enter a valid video embed or direct video URL (http/https).',
                    400
                );
            }
            if (!creatorId) {
                cleanup();
                return fail(res, 'Please select a creator.', 400);
            }
            if (!categoryId) {
                cleanup();
                return fail(res, 'Please select a category.', 400);
            }

            const creator = await get('SELECT id FROM creators WHERE id = ?', [creatorId]);
            if (!creator) {
                cleanup();
                return fail(res, 'Selected creator does not exist.', 400);
            }

            const category = await get('SELECT id FROM categories WHERE id = ?', [categoryId]);
            if (!category) {
                cleanup();
                return fail(res, 'Selected category does not exist.', 400);
            }

            const slug = await generateUniqueSlug('videos', title);
            const thumbPath = `uploads/thumbnails/${req.file.filename}`;

            const result = await run(
                `INSERT INTO videos
         (title, slug, thumbnail, bunny_video_url, description, creator_id, category_id, status, is_featured)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)`,
                [title, slug, thumbPath, parsedBunny.cleanUrl, description, creatorId, categoryId, status, isFeatured]
            );

            const created = await get('SELECT * FROM videos WHERE id = ?', [result.lastID]);
            return ok(res, created, 'Video added successfully.', 201);
        } catch (err) {
            cleanup();
            return fail(res, 'Failed to add video.', 500);
        }
    }
);

app.put(
    '/api/admin/videos/:id',
    authenticateAdmin,
    handleUpload(uploadThumbnailImage, 'thumbnail'),
    async (req, res) => {
        const cleanup = () => {
            if (req.file) safeDeleteUpload(`uploads/thumbnails/${req.file.filename}`);
        };

        try {
            const existing = await get('SELECT * FROM videos WHERE id = ?', [req.params.id]);
            if (!existing) {
                cleanup();
                return fail(res, 'Video not found.', 404);
            }

            const title = req.body.title !== undefined ? req.body.title.trim() : existing.title;
            const description = req.body.description !== undefined ? req.body.description.trim() : existing.description;
            const creatorId = req.body.creator_id !== undefined ? parseInt(req.body.creator_id, 10) : existing.creator_id;
            const categoryId = req.body.category_id !== undefined ? parseInt(req.body.category_id, 10) : existing.category_id;
            const status = req.body.status !== undefined
                ? (req.body.status === 'published' ? 'published' : 'draft')
                : existing.status;
            const isFeatured = req.body.is_featured !== undefined
                ? (req.body.is_featured === '1' || req.body.is_featured === 'true' ? 1 : 0)
                : existing.is_featured;

            if (!title) {
                cleanup();
                return fail(res, 'Video title cannot be empty.', 400);
            }

            let bunnyUrl = existing.bunny_video_url;
            if (req.body.bunny_video_url !== undefined) {
                const parsedBunny = parseBunnyVideoUrl(req.body.bunny_video_url);
                if (!parsedBunny) {
                    cleanup();
                    return fail(res, 'Please enter a valid video embed or direct video URL (http/https).', 400);
                }
                bunnyUrl = parsedBunny.cleanUrl;
            }

            const creator = await get('SELECT id FROM creators WHERE id = ?', [creatorId]);
            if (!creator) {
                cleanup();
                return fail(res, 'Selected creator does not exist.', 400);
            }

            const category = await get('SELECT id FROM categories WHERE id = ?', [categoryId]);
            if (!category) {
                cleanup();
                return fail(res, 'Selected category does not exist.', 400);
            }

            const slug = title !== existing.title
                ? await generateUniqueSlug('videos', title, existing.id)
                : existing.slug;

            let thumbPath = existing.thumbnail;
            if (req.file) {
                thumbPath = `uploads/thumbnails/${req.file.filename}`;
                safeDeleteUpload(existing.thumbnail);
            }

            await run(
                `UPDATE videos
         SET title = ?, slug = ?, thumbnail = ?, bunny_video_url = ?, description = ?,
             creator_id = ?, category_id = ?, status = ?, is_featured = ?, updated_at = CURRENT_TIMESTAMP
         WHERE id = ?`,
                [title, slug, thumbPath, bunnyUrl, description, creatorId, categoryId, status, isFeatured, existing.id]
            );

            const updated = await get('SELECT * FROM videos WHERE id = ?', [existing.id]);
            return ok(res, updated, 'Video updated successfully.');
        } catch (err) {
            cleanup();
            return fail(res, 'Failed to update video.', 500);
        }
    }
);

app.delete('/api/admin/videos/:id', authenticateAdmin, async (req, res) => {
    try {
        const existing = await get('SELECT * FROM videos WHERE id = ?', [req.params.id]);
        if (!existing) return fail(res, 'Video not found.', 404);

        await run('DELETE FROM videos WHERE id = ?', [existing.id]);
        safeDeleteUpload(existing.thumbnail);

        return ok(res, null, 'Video deleted successfully.');
    } catch (err) {
        return fail(res, 'Failed to delete video.', 500);
    }
});

// ---------- ADMIN SETTINGS & PASSWORD ----------

app.get('/api/admin/settings', authenticateAdmin, async (_req, res) => {
    try {
        const rows = await all('SELECT setting_key, setting_value FROM site_settings');
        const settings = {};
        for (const r of rows) settings[r.setting_key] = r.setting_value;
        return ok(res, settings);
    } catch (err) {
        return fail(res, 'Failed to fetch settings.', 500);
    }
});

app.put('/api/admin/settings', authenticateAdmin, async (req, res) => {
    try {
        const allowedKeys = ['site_name', 'site_tagline', 'videos_per_page'];
        for (const key of allowedKeys) {
            if (req.body[key] !== undefined) {
                let val = String(req.body[key]).trim();
                if (key === 'videos_per_page') {
                    const num = Math.min(48, Math.max(4, parseInt(val, 10) || 12));
                    val = String(num);
                }
                await run(
                    `INSERT INTO site_settings (setting_key, setting_value)
           VALUES (?, ?)
           ON CONFLICT(setting_key) DO UPDATE SET setting_value = excluded.setting_value`,
                    [key, val]
                );
            }
        }
        return ok(res, null, 'Settings saved successfully.');
    } catch (err) {
        return fail(res, 'Failed to update settings.', 500);
    }
});

app.put('/api/admin/password', authenticateAdmin, async (req, res) => {
    try {
        const currentPassword = req.body.current_password || '';
        const newPassword = req.body.new_password || '';

        if (!currentPassword || newPassword.length < 8) {
            return fail(res, 'Current password and a new password (min 8 chars) are required.', 400);
        }

        const admin = await get('SELECT * FROM admins WHERE id = ?', [req.admin.id]);
        if (!admin) return fail(res, 'Admin not found.', 404);

        const valid = await bcrypt.compare(currentPassword, admin.password_hash);
        if (!valid) return fail(res, 'Current password is incorrect.', 401);

        const newHash = await bcrypt.hash(newPassword, 12);
        await run('UPDATE admins SET password_hash = ? WHERE id = ?', [newHash, admin.id]);

        return ok(res, null, 'Password updated successfully.');
    } catch (err) {
        return fail(res, 'Failed to update password.', 500);
    }
});

// --------------------------------------------------
// Fallback 404 & Error Handler
// --------------------------------------------------
app.use('/api', (_req, res) => {
    return fail(res, 'API endpoint not found.', 404);
});

app.use((err, _req, res, _next) => {
    console.error('Unhandled error:', err);
    return fail(res, 'Internal server error.', 500);
});

// --------------------------------------------------
// Start Server
// --------------------------------------------------
initDatabase()
    .then(() => {
        app.listen(PORT, HOST, () => {
            console.log(`View Hub API server running at http://${HOST}:${PORT}`);
        });
    })
    .catch((err) => {
        console.error('Database startup failed:', err);
        process.exit(1);
    });