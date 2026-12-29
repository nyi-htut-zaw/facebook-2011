-- ============================================================================
-- Classic 2010-2011 Facebook Recreation (Pure PHP + PostgreSQL Edition)
-- Complete 16-Table Relational Schema for PostgreSQL 14+ / 18+
-- ============================================================================

BEGIN;

-- 0. Schema Migration Metadata
CREATE TABLE IF NOT EXISTS schema_meta (
    meta_key VARCHAR(60) PRIMARY KEY,
    meta_value VARCHAR(255) NOT NULL,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- 1. Users
CREATE TABLE IF NOT EXISTS users (
    id SERIAL PRIMARY KEY,
    email VARCHAR(180) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    first_name VARCHAR(60) NOT NULL,
    last_name VARCHAR(60) NOT NULL,
    full_name VARCHAR(130) NOT NULL,
    sex VARCHAR(20) NOT NULL DEFAULT '',
    birthday DATE NULL,
    current_city VARCHAR(120) NOT NULL DEFAULT '',
    hometown VARCHAR(120) NOT NULL DEFAULT '',
    work_employer VARCHAR(140) NOT NULL DEFAULT '',
    work_position VARCHAR(120) NOT NULL DEFAULT '',
    education_college VARCHAR(160) NOT NULL DEFAULT '',
    education_highschool VARCHAR(160) NOT NULL DEFAULT '',
    class_year VARCHAR(10) NOT NULL DEFAULT '',
    relationship_status VARCHAR(60) NOT NULL DEFAULT 'Single',
    partner_user_id INTEGER NULL REFERENCES users(id) ON DELETE SET NULL,
    interested_in VARCHAR(60) NOT NULL DEFAULT '',
    languages VARCHAR(160) NOT NULL DEFAULT '',
    political_views VARCHAR(100) NOT NULL DEFAULT '',
    religious_views VARCHAR(100) NOT NULL DEFAULT '',
    bio TEXT NOT NULL DEFAULT '',
    favorite_quotes TEXT NOT NULL DEFAULT '',
    favorite_music TEXT NOT NULL DEFAULT '',
    favorite_books TEXT NOT NULL DEFAULT '',
    favorite_movies TEXT NOT NULL DEFAULT '',
    favorite_tv TEXT NOT NULL DEFAULT '',
    favorite_games TEXT NOT NULL DEFAULT '',
    activities TEXT NOT NULL DEFAULT '',
    interests TEXT NOT NULL DEFAULT '',
    website VARCHAR(255) NOT NULL DEFAULT '',
    phone VARCHAR(40) NOT NULL DEFAULT '',
    screenname VARCHAR(80) NOT NULL DEFAULT '',
    avatar_path VARCHAR(255) NOT NULL DEFAULT '',
    avatar_theme INTEGER NOT NULL DEFAULT 0,

    -- Privacy settings
    privacy_default_post VARCHAR(30) NOT NULL DEFAULT 'everyone',
    privacy_profile VARCHAR(30) NOT NULL DEFAULT 'everyone',
    privacy_wall VARCHAR(30) NOT NULL DEFAULT 'friends',
    privacy_searchable BOOLEAN NOT NULL DEFAULT TRUE,
    privacy_online_chat BOOLEAN NOT NULL DEFAULT TRUE,

    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    last_active TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_users_fullname ON users(LOWER(full_name));
CREATE INDEX IF NOT EXISTS idx_users_city ON users(LOWER(current_city));

-- 2. Friendships (single bidirectional pair row)
CREATE TABLE IF NOT EXISTS friendships (
    id SERIAL PRIMARY KEY,
    requester_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    addressee_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    status VARCHAR(20) NOT NULL DEFAULT 'pending' CHECK (status IN ('pending', 'accepted')),
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    CONSTRAINT chk_no_self_friend CHECK (requester_id <> addressee_id)
);

CREATE UNIQUE INDEX IF NOT EXISTS idx_friendships_pair
    ON friendships (LEAST(requester_id, addressee_id), GREATEST(requester_id, addressee_id));
CREATE INDEX IF NOT EXISTS idx_friendships_req ON friendships(requester_id, status);
CREATE INDEX IF NOT EXISTS idx_friendships_add ON friendships(addressee_id, status);

-- 3. Photo Albums & Photos
CREATE TABLE IF NOT EXISTS albums (
    id SERIAL PRIMARY KEY,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    title VARCHAR(160) NOT NULL,
    description TEXT NOT NULL DEFAULT '',
    location VARCHAR(120) NOT NULL DEFAULT '',
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS photos (
    id SERIAL PRIMARY KEY,
    album_id INTEGER NOT NULL REFERENCES albums(id) ON DELETE CASCADE,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    image_path VARCHAR(255) NOT NULL,
    caption TEXT NOT NULL DEFAULT '',
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_photos_user ON photos(user_id, created_at DESC);

-- 4. Groups & Memberships
CREATE TABLE IF NOT EXISTS groups (
    id SERIAL PRIMARY KEY,
    creator_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    name VARCHAR(160) NOT NULL,
    category VARCHAR(80) NOT NULL DEFAULT 'Common Interest',
    icon_key VARCHAR(30) NOT NULL DEFAULT 'star',
    description TEXT NOT NULL DEFAULT '',
    privacy VARCHAR(20) NOT NULL DEFAULT 'open',
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS group_members (
    group_id INTEGER NOT NULL REFERENCES groups(id) ON DELETE CASCADE,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    role VARCHAR(20) NOT NULL DEFAULT 'member' CHECK (role IN ('admin', 'member', 'invited')),
    unread_count INTEGER NOT NULL DEFAULT 0,
    joined_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    PRIMARY KEY (group_id, user_id)
);

-- 5. Community / Fan Pages & Page Likes/Suggestions
CREATE TABLE IF NOT EXISTS pages (
    id SERIAL PRIMARY KEY,
    creator_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    name VARCHAR(160) NOT NULL,
    category VARCHAR(80) NOT NULL DEFAULT 'Community',
    description TEXT NOT NULL DEFAULT '',
    avatar_color VARCHAR(20) NOT NULL DEFAULT '#3B5998',
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS page_likes (
    page_id INTEGER NOT NULL REFERENCES pages(id) ON DELETE CASCADE,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    status VARCHAR(20) NOT NULL DEFAULT 'liked' CHECK (status IN ('liked', 'suggested')),
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    PRIMARY KEY (page_id, user_id)
);

-- 6. News Feed & Wall Stream Posts (Status, Photo, Link, Video)
CREATE TABLE IF NOT EXISTS feed_posts (
    id SERIAL PRIMARY KEY,
    author_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    target_user_id INTEGER NULL REFERENCES users(id) ON DELETE CASCADE,
    group_id INTEGER NULL REFERENCES groups(id) ON DELETE CASCADE,
    page_id INTEGER NULL REFERENCES pages(id) ON DELETE CASCADE,
    post_type VARCHAR(20) NOT NULL DEFAULT 'status' CHECK (post_type IN ('status', 'photo', 'link', 'video')),
    content TEXT NOT NULL DEFAULT '',
    media_path VARCHAR(255) NOT NULL DEFAULT '',
    photo_id INTEGER NULL REFERENCES photos(id) ON DELETE SET NULL,
    link_url VARCHAR(500) NOT NULL DEFAULT '',
    link_title VARCHAR(200) NOT NULL DEFAULT '',
    link_domain VARCHAR(140) NOT NULL DEFAULT '',
    link_description TEXT NOT NULL DEFAULT '',
    link_thumb VARCHAR(255) NOT NULL DEFAULT '',
    privacy VARCHAR(30) NOT NULL DEFAULT 'everyone',
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_feed_posts_created ON feed_posts(created_at DESC);
CREATE INDEX IF NOT EXISTS idx_feed_posts_author ON feed_posts(author_id, created_at DESC);
CREATE INDEX IF NOT EXISTS idx_feed_posts_target ON feed_posts(target_user_id, created_at DESC);
CREATE INDEX IF NOT EXISTS idx_feed_posts_group ON feed_posts(group_id, created_at DESC);

-- 7. Post Likes & Threaded Post Comments + Comment Likes
CREATE TABLE IF NOT EXISTS post_likes (
    post_id INTEGER NOT NULL REFERENCES feed_posts(id) ON DELETE CASCADE,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    PRIMARY KEY (post_id, user_id)
);

CREATE TABLE IF NOT EXISTS post_comments (
    id SERIAL PRIMARY KEY,
    post_id INTEGER NOT NULL REFERENCES feed_posts(id) ON DELETE CASCADE,
    author_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    content TEXT NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_post_comments_post ON post_comments(post_id, created_at ASC);

CREATE TABLE IF NOT EXISTS comment_likes (
    comment_id INTEGER NOT NULL REFERENCES post_comments(id) ON DELETE CASCADE,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    PRIMARY KEY (comment_id, user_id)
);

-- 8. Events & Event RSVPs ("What are you planning?" right sidebar + Events page)
CREATE TABLE IF NOT EXISTS events (
    id SERIAL PRIMARY KEY,
    creator_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    title VARCHAR(180) NOT NULL,
    location VARCHAR(160) NOT NULL DEFAULT '',
    event_time TIMESTAMPTZ NOT NULL,
    description TEXT NOT NULL DEFAULT '',
    cover_color VARCHAR(20) NOT NULL DEFAULT '#3B5998',
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS event_attendees (
    event_id INTEGER NOT NULL REFERENCES events(id) ON DELETE CASCADE,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    rsvp VARCHAR(20) NOT NULL DEFAULT 'invited' CHECK (rsvp IN ('invited', 'attending', 'maybe', 'declined')),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    PRIMARY KEY (event_id, user_id)
);

-- 9. App & Game Requests (Left Sidebar & Right Sidebar Requests box)
CREATE TABLE IF NOT EXISTS app_requests (
    id SERIAL PRIMARY KEY,
    sender_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    recipient_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    req_type VARCHAR(20) NOT NULL DEFAULT 'app' CHECK (req_type IN ('app', 'game')),
    app_name VARCHAR(100) NOT NULL,
    message VARCHAR(255) NOT NULL DEFAULT '',
    status VARCHAR(20) NOT NULL DEFAULT 'pending' CHECK (status IN ('pending', 'accepted', 'ignored')),
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- 10. Sponsored Ads ("Sponsored / Create an Ad" right sidebar widget)
CREATE TABLE IF NOT EXISTS sponsored_ads (
    id SERIAL PRIMARY KEY,
    creator_id INTEGER NULL REFERENCES users(id) ON DELETE SET NULL,
    title VARCHAR(120) NOT NULL,
    target_url VARCHAR(500) NOT NULL DEFAULT '#',
    badge_text VARCHAR(40) NOT NULL DEFAULT '0.facebook',
    badge_bg VARCHAR(20) NOT NULL DEFAULT '#3B5998',
    body TEXT NOT NULL,
    clicks INTEGER NOT NULL DEFAULT 0,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- 11. Pokes ("Pokes: Name · Poke Back")
CREATE TABLE IF NOT EXISTS pokes (
    id SERIAL PRIMARY KEY,
    poker_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    poked_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    CONSTRAINT chk_no_self_poke CHECK (poker_id <> poked_id)
);

CREATE INDEX IF NOT EXISTS idx_pokes_active ON pokes(poked_id, is_active);

-- 12. Inbox Private Messages
CREATE TABLE IF NOT EXISTS messages (
    id SERIAL PRIMARY KEY,
    sender_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    recipient_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    subject VARCHAR(180) NOT NULL DEFAULT '(no subject)',
    body TEXT NOT NULL,
    parent_id INTEGER NULL REFERENCES messages(id) ON DELETE SET NULL,
    is_read BOOLEAN NOT NULL DEFAULT FALSE,
    deleted_by_sender BOOLEAN NOT NULL DEFAULT FALSE,
    deleted_by_recipient BOOLEAN NOT NULL DEFAULT FALSE,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_messages_inbox ON messages(recipient_id, deleted_by_recipient, created_at DESC);

-- 13. Live Docked Bottom-Right Chat Messages
CREATE TABLE IF NOT EXISTS chat_messages (
    id SERIAL PRIMARY KEY,
    sender_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    recipient_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    body TEXT NOT NULL,
    is_read BOOLEAN NOT NULL DEFAULT FALSE,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_chat_pair ON chat_messages(LEAST(sender_id, recipient_id), GREATEST(sender_id, recipient_id), id ASC);
CREATE INDEX IF NOT EXISTS idx_chat_unread ON chat_messages(recipient_id, is_read);

-- 14. Top-Bar Jewel Notifications
CREATE TABLE IF NOT EXISTS notifications (
    id SERIAL PRIMARY KEY,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    actor_id INTEGER NULL REFERENCES users(id) ON DELETE CASCADE,
    notif_type VARCHAR(40) NOT NULL DEFAULT 'general',
    message TEXT NOT NULL,
    link_url VARCHAR(255) NOT NULL DEFAULT 'home.php',
    is_read BOOLEAN NOT NULL DEFAULT FALSE,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_notifications_user ON notifications(user_id, is_read, created_at DESC);

-- 15. Password Reset Requests ("Forgot your password?" 3-Step Recovery)
CREATE TABLE IF NOT EXISTS password_resets (
    id SERIAL PRIMARY KEY,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    reset_code VARCHAR(12) NOT NULL,
    token_hash VARCHAR(255) NOT NULL,
    expires_at TIMESTAMPTZ NOT NULL,
    is_used BOOLEAN NOT NULL DEFAULT FALSE,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_password_resets_user ON password_resets(user_id, is_used, expires_at DESC);

COMMIT;
