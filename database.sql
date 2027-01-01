-- ============================================================================
-- TeachLuma — Database Schema
-- Import this file through phpMyAdmin (or `mysql -u user -p dbname < database.sql`)
-- into the empty database you created in Hostinger hPanel.
-- Engine: InnoDB, Charset: utf8mb4 (full Unicode + emoji support)
-- ============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ----------------------------------------------------------------------------
-- users
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    email VARCHAR(190) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    google_id VARCHAR(190) NULL,
    role ENUM('admin', 'teacher') NOT NULL DEFAULT 'teacher',
    school_name VARCHAR(150) NULL,
    country VARCHAR(100) NULL,
    phone VARCHAR(30) NULL,
    current_session_token VARCHAR(64) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    failed_login_attempts INT UNSIGNED NOT NULL DEFAULT 0,
    locked_until DATETIME NULL,
    -- Free-plan monthly download allowance (resources.is_free = 1 only).
    -- free_downloads_month is 'YYYY-MM'; a mismatch against the current
    -- calendar month means a lazy reset is due — see get_free_download_usage()
    -- and try_consume_free_download() in includes/download-functions.php.
    free_downloads_used INT UNSIGNED NOT NULL DEFAULT 0,
    free_downloads_month CHAR(7) NULL,
    -- Free Pro Preview credits: members-only resources a non-Pro account
    -- may still download (1 credit = 1 resource). See pro_trial_unlocks and
    -- try_unlock_with_pro_trial() in includes/download-functions.php.
    pro_trial_credits INT NOT NULL DEFAULT 3,
    -- Welcome drip (cron/send-drip-emails.php): last step sent (0-3) and when.
    drip_stage TINYINT UNSIGNED NOT NULL DEFAULT 0,
    drip_step1_sent_at DATETIME NULL,
    drip_step2_sent_at DATETIME NULL,
    drip_step3_sent_at DATETIME NULL,
    -- Promotional email opt-out (drip etc.). Transactional email is unaffected.
    -- email_unsubscribe_token is the secret in /unsubscribe.php?token=... links.
    marketing_opt_out TINYINT(1) NOT NULL DEFAULT 0,
    marketing_opt_out_at DATETIME NULL,
    email_unsubscribe_token CHAR(64) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email),
    UNIQUE KEY uq_users_google_id (google_id),
    UNIQUE KEY uq_users_unsubscribe_token (email_unsubscribe_token),
    KEY idx_users_role (role),
    KEY idx_users_drip (drip_stage, marketing_opt_out, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------------------------
-- memberships (one row per user)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS memberships (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    status ENUM('inactive', 'pending', 'active', 'expired', 'cancelled') NOT NULL DEFAULT 'inactive',
    plan ENUM('monthly', 'annual') NULL,
    start_date DATE NULL,
    expiry_date DATE NULL,
    last_payment_id INT UNSIGNED NULL,
    expiry_reminder_sent_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_memberships_user (user_id),
    KEY idx_memberships_status (status),
    KEY idx_memberships_expiry (expiry_date),
    CONSTRAINT fk_memberships_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------------------------
-- payments (manual submissions today; gateway-ready columns for later)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS payments (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    amount DECIMAL(10, 2) NOT NULL,
    currency VARCHAR(10) NOT NULL DEFAULT 'THB',
    method ENUM('bank_transfer', 'promptpay', 'manual_other', 'stripe', 'omise') NOT NULL DEFAULT 'bank_transfer',
    plan ENUM('monthly', 'annual') NOT NULL DEFAULT 'monthly',
    reference_number VARCHAR(150) NULL,
    payment_date DATE NULL,
    screenshot_path VARCHAR(255) NULL,
    status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    admin_note VARCHAR(255) NULL,
    reviewed_by INT UNSIGNED NULL,
    reviewed_at DATETIME NULL,
    gateway_reference VARCHAR(255) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_payments_user (user_id),
    KEY idx_payments_status (status),
    CONSTRAINT fk_payments_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_payments_reviewer FOREIGN KEY (reviewed_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE memberships
    ADD CONSTRAINT fk_memberships_last_payment FOREIGN KEY (last_payment_id) REFERENCES payments (id) ON DELETE SET NULL;

-- ----------------------------------------------------------------------------
-- subjects — ESL / Math / Science, each with its own valid grade range
-- (min_grade/max_grade are labels from config.php's GRADE_LEVELS, sliced at
-- runtime via get_subject_grade_levels() rather than duplicating the list here)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS subjects (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(120) NOT NULL,
    min_grade VARCHAR(30) NULL,
    max_grade VARCHAR(30) NULL,
    sort_order INT UNSIGNED NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_subjects_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------------------------
-- categories
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS categories (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    subject_id INT UNSIGNED NOT NULL,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(120) NOT NULL,
    group_name VARCHAR(50) NOT NULL DEFAULT 'Teaching Resources',
    sort_order INT NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_categories_slug (slug),
    KEY idx_categories_subject (subject_id),
    CONSTRAINT fk_categories_subject FOREIGN KEY (subject_id) REFERENCES subjects (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------------------------
-- resources
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS resources (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    title VARCHAR(200) NOT NULL,
    slug VARCHAR(220) NOT NULL,
    description TEXT NULL,
    -- Optional admin SEO overrides — leave blank to use the automatically
    -- generated title/description (see includes/seo-functions.php). Only
    -- filled in when an admin needs manual control over a specific page.
    seo_title VARCHAR(255) NULL,
    meta_description VARCHAR(300) NULL,
    -- Optional teaching-detail fields, filled in by whoever actually made
    -- the resource. Blank by default and only rendered on the resource
    -- page when present — TeachLuma never invents objectives/procedures
    -- for a resource nobody has actually described (see resource.php).
    learning_objectives TEXT NULL,
    recommended_level VARCHAR(100) NULL,
    suggested_duration VARCHAR(50) NULL,
    skills_practiced VARCHAR(255) NULL,
    how_to_use TEXT NULL,
    activity_ideas TEXT NULL,
    teacher_tips TEXT NULL,
    differentiation_notes TEXT NULL,
    assessment_notes TEXT NULL,
    -- Overview: a fuller explanation of the resource than `description`'s
    -- short blurb. What's Included: an accurate list of what the download
    -- actually contains — never claim a file/answer key/etc. is included
    -- unless it genuinely is. Both optional, same never-fabricate rule.
    overview TEXT NULL,
    whats_included TEXT NULL,
    -- Set only when an admin has explicitly confirmed the Phase 2 quality
    -- checklist for the resource's current published state (see
    -- includes/admin-resource-form.php) — is_published cannot be set to 1
    -- without it. NULL again after any edit that changes is_published.
    qc_confirmed_at DATETIME NULL,
    resource_type ENUM(
        'Lesson Plan', 'Worksheet', 'PowerPoint', 'Flashcards',
        'Classroom Activity', 'Game', 'Test', 'Assessment', 'Poster', 'Teacher Resource',
        'Complete Lesson Pack', 'Speaking Activity', 'Reading Activity', 'Writing Activity',
        'Quiz', 'Homework', 'Classroom Poster', 'Activity Pack', 'Grading Rubric'
    ) NOT NULL,
    subject_id INT UNSIGNED NOT NULL,
    category_id INT UNSIGNED NULL,
    grade_level VARCHAR(30) NULL,
    topic VARCHAR(150) NULL,
    thumbnail VARCHAR(255) NULL,
    preview_image VARCHAR(255) NULL,
    file_path VARCHAR(255) NULL,
    file_name VARCHAR(255) NULL,
    file_size INT UNSIGNED NULL,
    file_type VARCHAR(20) NULL,
    is_free TINYINT(1) NOT NULL DEFAULT 0,
    is_published TINYINT(1) NOT NULL DEFAULT 0,
    -- 'archived' resources are hidden from every public listing/search/featured
    -- section but their row, reviews, and download history are preserved —
    -- used by the TeachLuma 2.0 library rebuild instead of deleting resources.
    status ENUM('active', 'archived') NOT NULL DEFAULT 'active',
    redirect_resource_id INT UNSIGNED NULL,
    -- Points at a key in config.php's PRACTICE_ACTIVITIES (a static
    -- assets/games/<slug>/index.html bundle, embedded on resource.php) —
    -- NULL for the vast majority of resources; only hand-picked ones where
    -- a genuine in-browser practice activity reinforces the specific skill.
    activity_slug VARCHAR(100) NULL,
    archived_at DATETIME NULL,
    download_count INT UNSIGNED NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_resources_slug (slug),
    KEY idx_resources_subject (subject_id),
    KEY idx_resources_category (category_id),
    KEY idx_resources_grade (grade_level),
    KEY idx_resources_type (resource_type),
    KEY idx_resources_published (is_published),
    KEY idx_resources_status (status),
    CONSTRAINT fk_resources_subject FOREIGN KEY (subject_id) REFERENCES subjects (id),
    CONSTRAINT fk_resources_category FOREIGN KEY (category_id) REFERENCES categories (id) ON DELETE SET NULL,
    CONSTRAINT fk_resources_redirect FOREIGN KEY (redirect_resource_id) REFERENCES resources (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------------------------
-- resource_files (optional additional files on a resource, e.g. a separate
-- answer key alongside the main pack — distinct from the single required
-- `resources.file_path`, which remains the primary download.)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS resource_files (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    resource_id INT UNSIGNED NOT NULL,
    file_path VARCHAR(255) NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    file_size INT UNSIGNED NOT NULL,
    file_type VARCHAR(20) NOT NULL,
    label VARCHAR(150) NULL,
    sort_order INT UNSIGNED NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_resource_files_resource (resource_id),
    CONSTRAINT fk_resource_files_resource FOREIGN KEY (resource_id) REFERENCES resources (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------------------------
-- resource_related_resources (admin-picked related resources — manual
-- relevance is preferred over automatic keyword matching; resource.php
-- falls back to the automatic relevance query only when a resource has
-- no manual picks.)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS resource_related_resources (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    resource_id INT UNSIGNED NOT NULL,
    related_resource_id INT UNSIGNED NOT NULL,
    sort_order INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    UNIQUE KEY uq_resource_related (resource_id, related_resource_id),
    KEY idx_resource_related_target (related_resource_id),
    CONSTRAINT fk_resource_related_source FOREIGN KEY (resource_id) REFERENCES resources (id) ON DELETE CASCADE,
    CONSTRAINT fk_resource_related_target FOREIGN KEY (related_resource_id) REFERENCES resources (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------------------------
-- bundles — a fixed-price, one-time-purchase collection of resources, sold
-- via Stripe (see includes/stripe-functions.php) alongside the Teacher Pro
-- subscription, not instead of it. No delete action exists in the admin —
-- only publish/unpublish — the same archive-don't-delete philosophy already
-- used for resources, since deleting a bundle a teacher already paid for
-- would retroactively break their access.
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS bundles (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    title VARCHAR(200) NOT NULL,
    slug VARCHAR(220) NOT NULL,
    description TEXT NULL,
    cover_image VARCHAR(255) NULL,
    price DECIMAL(10, 2) NOT NULL,
    original_price DECIMAL(10, 2) NULL,
    is_published TINYINT(1) NOT NULL DEFAULT 0,
    is_featured TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_bundles_slug (slug),
    KEY idx_bundles_published (is_published),
    KEY idx_bundles_featured (is_featured)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------------------------
-- bundle_resources (which resources a bundle includes)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS bundle_resources (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    bundle_id INT UNSIGNED NOT NULL,
    resource_id INT UNSIGNED NOT NULL,
    sort_order INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    UNIQUE KEY uq_bundle_resource (bundle_id, resource_id),
    KEY idx_bundle_resources_resource (resource_id),
    CONSTRAINT fk_bundle_resources_bundle FOREIGN KEY (bundle_id) REFERENCES bundles (id) ON DELETE CASCADE,
    CONSTRAINT fk_bundle_resources_resource FOREIGN KEY (resource_id) REFERENCES resources (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------------------------
-- bundle_gallery_images — the "browse before you buy" preview gallery shown
-- on the bundle detail page (thumbnail rail + large preview + lightbox).
-- Deliberately separate from bundles.cover_image: the cover image is the
-- single small image used everywhere a bundle appears as a card (homepage,
-- bundles listing); the gallery is the multi-image, purchase-page-only
-- preview experience.
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS bundle_gallery_images (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    bundle_id INT UNSIGNED NOT NULL,
    image VARCHAR(255) NOT NULL,
    sort_order INT UNSIGNED NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_bundle_gallery_bundle (bundle_id),
    CONSTRAINT fk_bundle_gallery_bundle FOREIGN KEY (bundle_id) REFERENCES bundles (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------------------------
-- bundle_purchases (a permanent purchase record and access grant — no
-- expiry, unlike Pro membership. user_id is nullable with ON DELETE SET
-- NULL, mirroring downloads.user_id, so the purchase/revenue record
-- survives even if the account is later removed. bundle_id is deliberately
-- ON DELETE RESTRICT, not CASCADE: a bundle with real purchases against it
-- must never be deletable at the database level either.)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS bundle_purchases (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NULL,
    bundle_id INT UNSIGNED NOT NULL,
    amount DECIMAL(10, 2) NOT NULL,
    currency VARCHAR(10) NOT NULL DEFAULT 'THB',
    gateway_reference VARCHAR(255) NOT NULL,
    purchased_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_bundle_purchases_reference (gateway_reference),
    KEY idx_bundle_purchases_user (user_id),
    KEY idx_bundle_purchases_bundle (bundle_id),
    CONSTRAINT fk_bundle_purchases_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT fk_bundle_purchases_bundle FOREIGN KEY (bundle_id) REFERENCES bundles (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------------------------
-- videos — educational videos hosted on YouTube and embedded on TeachLuma.
-- Only the YouTube video ID is stored, never the iframe/embed HTML, so the
-- embed markup lives in one place (includes/video-card.php, video.php,
-- resource.php) and stays easy to change. subject_id/grade_level reuse the
-- same taxonomy as resources (subjects table / GRADE_LEVELS) rather than a
-- duplicate video-specific taxonomy. No delete action exists in the admin
-- — only publish/unpublish — the same archive-don't-delete philosophy
-- already used for resources and bundles, since a video may already be
-- embedded on a resource page or indexed by Google.
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS videos (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    title VARCHAR(200) NOT NULL,
    slug VARCHAR(220) NOT NULL,
    description TEXT NULL,
    youtube_video_id VARCHAR(20) NOT NULL,
    subject_id INT UNSIGNED NOT NULL,
    grade_level VARCHAR(30) NULL,
    topic VARCHAR(150) NULL,
    -- Free-text display duration (e.g. "4:32"), same convention as
    -- resources.suggested_duration — not seconds, never computed.
    duration VARCHAR(20) NULL,
    -- Optional custom TeachLuma-branded thumbnail, same storage convention
    -- as resources.thumbnail (uploads/thumbnails, served via
    -- UPLOAD_THUMBNAIL_URL). NULL falls back to YouTube's own thumbnail
    -- (https://i.ytimg.com/vi/{youtube_video_id}/hqdefault.jpg), computed
    -- at render time rather than stored.
    thumbnail VARCHAR(255) NULL,
    -- One per line, same convention as resources.learning_objectives.
    learning_objectives TEXT NULL,
    key_concepts TEXT NULL,
    transcript TEXT NULL,
    seo_title VARCHAR(255) NULL,
    meta_description VARCHAR(300) NULL,
    is_published TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_videos_slug (slug),
    KEY idx_videos_subject (subject_id),
    KEY idx_videos_grade (grade_level),
    KEY idx_videos_published (is_published),
    CONSTRAINT fk_videos_subject FOREIGN KEY (subject_id) REFERENCES subjects (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------------------------
-- video_resources (which resources a video is associated with — read both
-- directions: a video's "Practice This Skill" list, and a resource's
-- "Watch the Lesson" video, via the same junction table.)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS video_resources (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    video_id INT UNSIGNED NOT NULL,
    resource_id INT UNSIGNED NOT NULL,
    sort_order INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    UNIQUE KEY uq_video_resource (video_id, resource_id),
    KEY idx_video_resources_resource (resource_id),
    CONSTRAINT fk_video_resources_video FOREIGN KEY (video_id) REFERENCES videos (id) ON DELETE CASCADE,
    CONSTRAINT fk_video_resources_resource FOREIGN KEY (resource_id) REFERENCES resources (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------------------------
-- video_related_videos (admin-picked "More Videos" — same manual-first,
-- automatic-fallback pattern as resource_related_resources.)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS video_related_videos (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    video_id INT UNSIGNED NOT NULL,
    related_video_id INT UNSIGNED NOT NULL,
    sort_order INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    UNIQUE KEY uq_video_related (video_id, related_video_id),
    KEY idx_video_related_target (related_video_id),
    CONSTRAINT fk_video_related_source FOREIGN KEY (video_id) REFERENCES videos (id) ON DELETE CASCADE,
    CONSTRAINT fk_video_related_target FOREIGN KEY (related_video_id) REFERENCES videos (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------------------------
-- favorites
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS favorites (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    resource_id INT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_favorites_user_resource (user_id, resource_id),
    KEY idx_favorites_resource (resource_id),
    CONSTRAINT fk_favorites_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_favorites_resource FOREIGN KEY (resource_id) REFERENCES resources (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------------------------
-- downloads (audit trail; user_id nullable to allow free/guest downloads)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS downloads (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NULL,
    resource_id INT UNSIGNED NOT NULL,
    downloaded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ip_address VARCHAR(45) NULL,
    -- 1 on the download that spent a Free Pro Preview credit.
    via_pro_trial TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    KEY idx_downloads_resource (resource_id),
    KEY idx_downloads_user (user_id),
    KEY idx_downloads_user_resource_date (user_id, resource_id, downloaded_at),
    CONSTRAINT fk_downloads_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT fk_downloads_resource FOREIGN KEY (resource_id) REFERENCES resources (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------------------------
-- pro_trial_unlocks (members-only resources a non-Pro user unlocked with a
-- Free Pro Preview credit; one row per user per resource, so re-downloads
-- and additional files never cost a second credit)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS pro_trial_unlocks (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    resource_id INT UNSIGNED NOT NULL,
    unlocked_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_pro_trial_unlocks_user_resource (user_id, resource_id),
    KEY idx_pro_trial_unlocks_resource (resource_id),
    CONSTRAINT fk_pro_trial_unlocks_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_pro_trial_unlocks_resource FOREIGN KEY (resource_id) REFERENCES resources (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------------------------
-- reviews (one row per user per resource — enforced by the unique key so a
-- teacher can only ever have one review per resource; editing it updates
-- the same row and resets it to 'pending' for re-moderation)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS reviews (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    resource_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    rating TINYINT UNSIGNED NOT NULL,
    review_text TEXT NULL,
    status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    helpful_count INT UNSIGNED NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_reviews_resource_user (resource_id, user_id),
    KEY idx_reviews_resource (resource_id),
    KEY idx_reviews_status (status),
    KEY idx_reviews_rating (rating),
    CONSTRAINT fk_reviews_resource FOREIGN KEY (resource_id) REFERENCES resources (id) ON DELETE CASCADE,
    CONSTRAINT fk_reviews_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------------------------
-- resource_requests / resource_request_supporters — "Request a Resource".
-- One row per genuinely distinct request; every teacher who wants it
-- (including whoever first submitted it) gets a row in the supporters
-- table, so demand is always COUNT(*) on real data — never a maintained
-- counter that could drift, matching how bundle_resources counts work.
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS resource_requests (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NULL,
    name VARCHAR(150) NULL,
    email VARCHAR(190) NULL,
    subject_id INT UNSIGNED NULL,
    grade_level VARCHAR(30) NULL,
    topic VARCHAR(200) NOT NULL,
    resource_type VARCHAR(100) NULL,
    resource_type_other VARCHAR(150) NULL,
    description TEXT NOT NULL,
    difficulty ENUM('beginner', 'intermediate', 'challenging', 'any') NULL,
    preferred_formats VARCHAR(255) NULL,
    additional_notes TEXT NULL,
    status ENUM('new', 'reviewing', 'planned', 'in_progress', 'published', 'declined', 'duplicate') NOT NULL DEFAULT 'new',
    admin_notes TEXT NULL,
    assigned_admin_id INT UNSIGNED NULL,
    linked_resource_id INT UNSIGNED NULL,
    duplicate_of_id INT UNSIGNED NULL,
    completed_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_requests_status (status),
    KEY idx_requests_subject (subject_id),
    KEY idx_requests_topic (topic),
    KEY idx_requests_linked_resource (linked_resource_id),
    CONSTRAINT fk_requests_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT fk_requests_subject FOREIGN KEY (subject_id) REFERENCES subjects (id) ON DELETE SET NULL,
    CONSTRAINT fk_requests_admin FOREIGN KEY (assigned_admin_id) REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT fk_requests_resource FOREIGN KEY (linked_resource_id) REFERENCES resources (id) ON DELETE SET NULL,
    CONSTRAINT fk_requests_duplicate_of FOREIGN KEY (duplicate_of_id) REFERENCES resource_requests (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS resource_request_supporters (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    request_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NULL,
    email VARCHAR(190) NULL,
    notified_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_supporters_request (request_id),
    KEY idx_supporters_user (user_id),
    CONSTRAINT fk_supporters_request FOREIGN KEY (request_id) REFERENCES resource_requests (id) ON DELETE CASCADE,
    CONSTRAINT fk_supporters_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------------------------
-- review_helpful (one row per user per review they've marked helpful)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS review_helpful (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    review_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_review_helpful_review_user (review_id, user_id),
    CONSTRAINT fk_review_helpful_review FOREIGN KEY (review_id) REFERENCES reviews (id) ON DELETE CASCADE,
    CONSTRAINT fk_review_helpful_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------------------------
-- guides (Teacher Hub — genuine teaching guidance, separate from the
-- downloadable resource library). Structured into distinct sections
-- rather than one text blob, so each guide only shows the sections that
-- were actually written for it.
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS guides (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    title VARCHAR(200) NOT NULL,
    slug VARCHAR(220) NOT NULL,
    category ENUM('esl', 'math', 'science', 'classroom') NOT NULL,
    subject_id INT UNSIGNED NULL,
    summary VARCHAR(300) NULL,
    intro TEXT NULL,
    practical_advice TEXT NULL,
    classroom_examples TEXT NULL,
    activities TEXT NULL,
    common_difficulties TEXT NULL,
    differentiation TEXT NULL,
    assessment TEXT NULL,
    seo_title VARCHAR(255) NULL,
    meta_description VARCHAR(300) NULL,
    is_published TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_guides_slug (slug),
    KEY idx_guides_category (category),
    KEY idx_guides_published (is_published),
    CONSTRAINT fk_guides_subject FOREIGN KEY (subject_id) REFERENCES subjects (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------------------------
-- guide_related_resources (a guide's hand-picked "Recommended Resources"
-- — always real resource IDs, never auto-matched by keyword, so a guide
-- never links to something irrelevant)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS guide_related_resources (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    guide_id INT UNSIGNED NOT NULL,
    resource_id INT UNSIGNED NOT NULL,
    sort_order INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    UNIQUE KEY uq_guide_related_resource (guide_id, resource_id),
    KEY idx_guide_related_resource_resource (resource_id),
    CONSTRAINT fk_guide_related_guide FOREIGN KEY (guide_id) REFERENCES guides (id) ON DELETE CASCADE,
    CONSTRAINT fk_guide_related_resource FOREIGN KEY (resource_id) REFERENCES resources (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------------------------
-- password_resets (tokens are stored hashed, never in plain text)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS password_resets (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    token_hash VARCHAR(255) NOT NULL,
    expires_at DATETIME NOT NULL,
    used TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_password_resets_user (user_id),
    CONSTRAINT fk_password_resets_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------------------------
-- settings (key/value store for admin-configurable branding & payment info)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS settings (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    setting_key VARCHAR(100) NOT NULL,
    setting_value TEXT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_settings_key (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------------------------
-- contact_messages
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS contact_messages (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(190) NOT NULL,
    subject VARCHAR(200) NULL,
    message TEXT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------------------------
-- game_plays — one row per real play of a TeachLuma Game. game_slug is a
-- plain string, not a foreign key, since games are a small hand-maintained
-- config array (includes/games-functions.php), not a database table — the
-- same loose-reference pattern already used by resources.activity_slug
-- against config.php's PRACTICE_ACTIVITIES. user_id is nullable (games
-- require no login) with ON DELETE SET NULL so the play record survives
-- even if the account is later removed.
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS game_plays (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    game_slug VARCHAR(100) NOT NULL,
    event_type ENUM('started', 'completed') NOT NULL DEFAULT 'started',
    user_id INT UNSIGNED NULL,
    played_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_game_plays_slug (game_slug),
    KEY idx_game_plays_event (event_type),
    KEY idx_game_plays_played_at (played_at),
    CONSTRAINT fk_game_plays_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------------------------
-- uploaded_games — HTML games uploaded from Admin > Games, listed on the
-- Games hub alongside the hand-built games in includes/games-functions.php
-- (which still own any slug they use; an upload can't take one). The HTML
-- lives in uploads/games/<file_name> (no direct web access) and is served
-- only through play-game.php inside a browser sandbox. what_students_practice
-- and how_to_use hold one item per line.
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS uploaded_games (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    slug VARCHAR(100) NOT NULL,
    title VARCHAR(150) NOT NULL,
    subject VARCHAR(50) NOT NULL DEFAULT 'ESL',
    grade VARCHAR(50) NOT NULL DEFAULT '',
    topic VARCHAR(150) NOT NULL DEFAULT '',
    difficulty ENUM('Easy', 'Medium', 'Advanced') NOT NULL DEFAULT 'Easy',
    short_description VARCHAR(255) NOT NULL DEFAULT '',
    what_students_practice TEXT NULL,
    how_to_use TEXT NULL,
    file_name VARCHAR(100) NOT NULL,
    original_filename VARCHAR(255) NOT NULL DEFAULT '',
    file_size INT UNSIGNED NOT NULL DEFAULT 0,
    thumbnail VARCHAR(100) NULL,
    is_published TINYINT(1) NOT NULL DEFAULT 0,
    is_featured TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_uploaded_games_slug (slug),
    KEY idx_uploaded_games_published (is_published)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------------------------
-- Resource Automation — generator settings, tokens, runs, generated items,
-- social copy and the audit log (Admin > Resource Automation, /api/automation.php).
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS automation_settings (
    id TINYINT UNSIGNED NOT NULL,
    enabled TINYINT(1) NOT NULL DEFAULT 0,
    emergency_stop TINYINT(1) NOT NULL DEFAULT 0,
    frequency ENUM('manual', 'daily', 'weekly') NOT NULL DEFAULT 'manual',
    run_hour TINYINT UNSIGNED NOT NULL DEFAULT 2,
    subjects VARCHAR(100) NOT NULL DEFAULT 'esl,math,science',
    grades TEXT NULL,
    per_run TINYINT UNSIGNED NOT NULL DEFAULT 2,
    free_percent TINYINT UNSIGNED NOT NULL DEFAULT 33,
    max_uploads_per_day TINYINT UNSIGNED NOT NULL DEFAULT 10,
    auto_publish TINYINT(1) NOT NULL DEFAULT 0,
    auto_publish_min_score TINYINT UNSIGNED NOT NULL DEFAULT 90,
    updated_by INT UNSIGNED NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO automation_settings (id) VALUES (1);

-- Generator access tokens. Only a SHA-256 hash is stored; the token itself is
-- shown once when created. Scopes limit what a token may do.
CREATE TABLE IF NOT EXISTS api_tokens (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    token_hash CHAR(64) NOT NULL,
    token_prefix VARCHAR(16) NOT NULL,
    scopes VARCHAR(255) NOT NULL DEFAULT 'catalog:read,drafts:write',
    created_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    last_used_at DATETIME NULL,
    last_used_ip VARCHAR(45) NULL,
    revoked_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_api_tokens_hash (token_hash),
    CONSTRAINT fk_api_tokens_creator FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- One row per generation run (scheduled, manual or a retry of an interrupted run).
CREATE TABLE IF NOT EXISTS automation_runs (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    trigger_type ENUM('scheduled', 'manual', 'retry') NOT NULL DEFAULT 'manual',
    status ENUM('running', 'completed', 'partial', 'failed', 'interrupted', 'stopped') NOT NULL DEFAULT 'running',
    planned INT UNSIGNED NOT NULL DEFAULT 0,
    generated INT UNSIGNED NOT NULL DEFAULT 0,
    failed INT UNSIGNED NOT NULL DEFAULT 0,
    plan MEDIUMTEXT NULL,
    message TEXT NULL,
    retry_of INT UNSIGNED NULL,
    retry_requested TINYINT(1) NOT NULL DEFAULT 0,
    token_id INT UNSIGNED NULL,
    started_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    heartbeat_at DATETIME NULL,
    finished_at DATETIME NULL,
    PRIMARY KEY (id),
    KEY idx_automation_runs_status (status),
    KEY idx_automation_runs_started (started_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- One row per generated resource (uploaded draft, or failed after all
-- correction attempts). resource_id is NULL for failures (nothing uploaded).
CREATE TABLE IF NOT EXISTS automation_items (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    run_id INT UNSIGNED NULL,
    resource_id INT UNSIGNED NULL,
    idempotency_key VARCHAR(100) NOT NULL,
    title VARCHAR(200) NOT NULL,
    subject_slug VARCHAR(50) NOT NULL,
    grade_level VARCHAR(30) NOT NULL,
    category_slug VARCHAR(120) NULL,
    topic VARCHAR(150) NOT NULL,
    resource_type VARCHAR(50) NOT NULL,
    tier ENUM('free', 'pro') NOT NULL DEFAULT 'pro',
    status ENUM('pending_review', 'approved', 'rejected', 'failed', 'regenerate_requested', 'regenerated') NOT NULL DEFAULT 'pending_review',
    quality_score TINYINT UNSIGNED NULL,
    score_breakdown TEXT NULL,
    mandatory_passed TINYINT(1) NOT NULL DEFAULT 0,
    qc_report MEDIUMTEXT NULL,
    correction_attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
    error_report MEDIUMTEXT NULL,
    main_file_hash CHAR(64) NULL,
    spec MEDIUMTEXT NULL,
    review_note VARCHAR(500) NULL,
    reviewed_by INT UNSIGNED NULL,
    reviewed_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_automation_items_key (idempotency_key),
    KEY idx_automation_items_status (status),
    KEY idx_automation_items_hash (main_file_hash),
    KEY idx_automation_items_run (run_id),
    CONSTRAINT fk_automation_items_resource FOREIGN KEY (resource_id) REFERENCES resources (id) ON DELETE SET NULL,
    CONSTRAINT fk_automation_items_run FOREIGN KEY (run_id) REFERENCES automation_runs (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Social media copy prepared for a resource (never posted automatically).
CREATE TABLE IF NOT EXISTS resource_social (
    resource_id INT UNSIGNED NOT NULL,
    facebook_post TEXT NULL,
    pinterest_title VARCHAR(150) NULL,
    pinterest_description VARCHAR(600) NULL,
    hashtags VARCHAR(500) NULL,
    visual_suggestions TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (resource_id),
    CONSTRAINT fk_resource_social_resource FOREIGN KEY (resource_id) REFERENCES resources (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Audit log for every automation API call and every admin automation action.
-- Also backs the API rate limiter (recent rows per token).
CREATE TABLE IF NOT EXISTS automation_audit (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    token_id INT UNSIGNED NULL,
    admin_id INT UNSIGNED NULL,
    action VARCHAR(50) NOT NULL,
    http_status SMALLINT UNSIGNED NOT NULL DEFAULT 200,
    ip VARCHAR(45) NULL,
    detail VARCHAR(500) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_automation_audit_token_time (token_id, created_at),
    KEY idx_automation_audit_time (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------------------------
-- admin_logs
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS admin_logs (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    admin_id INT UNSIGNED NULL,
    action VARCHAR(150) NOT NULL,
    details TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_admin_logs_admin (admin_id),
    CONSTRAINT fk_admin_logs_admin FOREIGN KEY (admin_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------------------------
-- donations (support.php fundraising; see migrations/add_donations.sql)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS donations (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NULL,
    donor_name VARCHAR(100) NULL,
    donor_email VARCHAR(255) NULL,
    amount DECIMAL(10,2) NOT NULL,
    currency CHAR(3) NOT NULL DEFAULT 'THB',
    method ENUM('promptpay','stripe') NOT NULL,
    message VARCHAR(300) NULL,
    show_name TINYINT(1) NOT NULL DEFAULT 0,
    slip_path VARCHAR(255) NULL,
    stripe_session_id VARCHAR(255) NULL,
    status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    admin_note VARCHAR(255) NULL,
    reviewed_by INT UNSIGNED NULL,
    reviewed_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_donations_stripe_session (stripe_session_id),
    KEY idx_donations_status (status, created_at),
    KEY idx_donations_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================================
-- SEED DATA
-- ============================================================================

-- Subjects
INSERT INTO subjects (name, slug, min_grade, max_grade, sort_order) VALUES
    ('ESL', 'esl', 'Kindergarten', 'Grade 10', 1),
    ('Math', 'math', 'Grade 1', 'Grade 6', 2),
    ('Science', 'science', 'Grade 1', 'Grade 6', 3);

-- Categories: ESL — English Skills
INSERT INTO categories (subject_id, name, slug, group_name, sort_order) VALUES
    ((SELECT id FROM subjects WHERE slug = 'esl'), 'Phonics', 'phonics', 'English Skills', 1),
    ((SELECT id FROM subjects WHERE slug = 'esl'), 'Vocabulary', 'vocabulary', 'English Skills', 2),
    ((SELECT id FROM subjects WHERE slug = 'esl'), 'Grammar', 'grammar', 'English Skills', 3),
    ((SELECT id FROM subjects WHERE slug = 'esl'), 'Reading', 'reading', 'English Skills', 4),
    ((SELECT id FROM subjects WHERE slug = 'esl'), 'Writing', 'writing', 'English Skills', 5),
    ((SELECT id FROM subjects WHERE slug = 'esl'), 'Speaking', 'speaking', 'English Skills', 6),
    ((SELECT id FROM subjects WHERE slug = 'esl'), 'Listening', 'listening', 'English Skills', 7),
    ((SELECT id FROM subjects WHERE slug = 'esl'), 'Pronunciation', 'pronunciation', 'English Skills', 8),
    ((SELECT id FROM subjects WHERE slug = 'esl'), 'Classroom English', 'classroom-english', 'English Skills', 9);

-- Categories: ESL — Teaching Resources
INSERT INTO categories (subject_id, name, slug, group_name, sort_order) VALUES
    ((SELECT id FROM subjects WHERE slug = 'esl'), 'Lesson Plans', 'lesson-plans', 'Teaching Resources', 1),
    ((SELECT id FROM subjects WHERE slug = 'esl'), 'Worksheets', 'worksheets', 'Teaching Resources', 2),
    ((SELECT id FROM subjects WHERE slug = 'esl'), 'PowerPoints', 'powerpoints', 'Teaching Resources', 3),
    ((SELECT id FROM subjects WHERE slug = 'esl'), 'Flashcards', 'flashcards', 'Teaching Resources', 4),
    ((SELECT id FROM subjects WHERE slug = 'esl'), 'Games', 'games', 'Teaching Resources', 5),
    ((SELECT id FROM subjects WHERE slug = 'esl'), 'Classroom Activities', 'classroom-activities', 'Teaching Resources', 6),
    ((SELECT id FROM subjects WHERE slug = 'esl'), 'Tests', 'tests', 'Teaching Resources', 7),
    ((SELECT id FROM subjects WHERE slug = 'esl'), 'Assessments', 'assessments', 'Teaching Resources', 8);

-- Categories: Math
INSERT INTO categories (subject_id, name, slug, group_name, sort_order) VALUES
    ((SELECT id FROM subjects WHERE slug = 'math'), 'Numbers & Counting', 'numbers-and-counting', 'Math Skills', 1),
    ((SELECT id FROM subjects WHERE slug = 'math'), 'Addition & Subtraction', 'addition-and-subtraction', 'Math Skills', 2),
    ((SELECT id FROM subjects WHERE slug = 'math'), 'Multiplication & Division', 'multiplication-and-division', 'Math Skills', 3),
    ((SELECT id FROM subjects WHERE slug = 'math'), 'Fractions & Decimals', 'fractions-and-decimals', 'Math Skills', 4),
    ((SELECT id FROM subjects WHERE slug = 'math'), 'Geometry & Shapes', 'geometry-and-shapes', 'Math Skills', 5),
    ((SELECT id FROM subjects WHERE slug = 'math'), 'Measurement', 'measurement', 'Math Skills', 6),
    ((SELECT id FROM subjects WHERE slug = 'math'), 'Time & Money', 'time-and-money', 'Math Skills', 7),
    ((SELECT id FROM subjects WHERE slug = 'math'), 'Word Problems', 'word-problems', 'Math Skills', 8),
    ((SELECT id FROM subjects WHERE slug = 'math'), 'Data & Graphs', 'data-and-graphs', 'Math Skills', 9),
    ((SELECT id FROM subjects WHERE slug = 'math'), 'Patterns & Algebra Basics', 'patterns-and-algebra-basics', 'Math Skills', 10),
    ((SELECT id FROM subjects WHERE slug = 'math'), 'Number Sense', 'number-sense', 'Math Skills', 11),
    ((SELECT id FROM subjects WHERE slug = 'math'), 'Assessments', 'math-assessments', 'Math Skills', 12);

-- Categories: Science
INSERT INTO categories (subject_id, name, slug, group_name, sort_order) VALUES
    ((SELECT id FROM subjects WHERE slug = 'science'), 'Living Things', 'living-things', 'Science Skills', 1),
    ((SELECT id FROM subjects WHERE slug = 'science'), 'Human Body', 'human-body', 'Science Skills', 2),
    ((SELECT id FROM subjects WHERE slug = 'science'), 'Plants', 'plants', 'Science Skills', 3),
    ((SELECT id FROM subjects WHERE slug = 'science'), 'Animals & Habitats', 'animals-and-habitats', 'Science Skills', 4),
    ((SELECT id FROM subjects WHERE slug = 'science'), 'Materials & Properties', 'materials-and-properties', 'Science Skills', 5),
    ((SELECT id FROM subjects WHERE slug = 'science'), 'Forces & Energy', 'forces-and-energy', 'Science Skills', 6),
    ((SELECT id FROM subjects WHERE slug = 'science'), 'Earth & Space', 'earth-and-space', 'Science Skills', 7),
    ((SELECT id FROM subjects WHERE slug = 'science'), 'Weather & Seasons', 'weather-and-seasons', 'Science Skills', 8),
    ((SELECT id FROM subjects WHERE slug = 'science'), 'Simple Experiments', 'simple-experiments', 'Science Skills', 9),
    ((SELECT id FROM subjects WHERE slug = 'science'), 'Environment & Conservation', 'environment-and-conservation', 'Science Skills', 10),
    ((SELECT id FROM subjects WHERE slug = 'science'), 'Life Science', 'life-science', 'Science Skills', 11),
    ((SELECT id FROM subjects WHERE slug = 'science'), 'Physical Science', 'physical-science', 'Science Skills', 12),
    ((SELECT id FROM subjects WHERE slug = 'science'), 'Assessments', 'science-assessments', 'Science Skills', 13);

-- Default settings. Bank/PromptPay fields are intentionally left blank —
-- fill these in later via /admin/settings.php. Do NOT put real account
-- details directly into this SQL file if it will be shared or committed publicly.
INSERT INTO settings (setting_key, setting_value) VALUES
    ('site_name', 'TeachLuma'),
    ('site_tagline', 'Save Time. Teach Better.'),
    ('subscription_price', '200'),
    ('contact_email', 'contact@example.com'),
    ('bank_name', ''),
    ('bank_account_name', ''),
    ('bank_account_number', ''),
    ('promptpay_number', ''),
    ('qr_code_image', ''),
    ('payment_instructions', ''),
    ('logo_path', ''),
    ('favicon_path', ''),
    ('social_facebook', ''),
    ('social_line', ''),
    ('footer_text', 'Helping ESL teachers save time with ready-to-use classroom resources.');

-- ----------------------------------------------------------------------------
-- SAMPLE / DEMO RESOURCES
-- A few demo resources so the site isn't empty on first install. These
-- have no file attached yet (file_path is NULL) — visiting one shows a
-- "not currently available" message until you edit it in Admin > Resources
-- and upload a real file. Feel free to delete these once you add your own.
-- ----------------------------------------------------------------------------
INSERT INTO resources (title, slug, description, resource_type, subject_id, category_id, grade_level, topic, is_free, is_published) VALUES
    ('Numbers 1-10 Worksheet', 'numbers-1-10-worksheet', 'A simple worksheet practicing numbers one through ten.', 'Worksheet', (SELECT id FROM subjects WHERE slug = 'esl'), (SELECT id FROM categories WHERE slug = 'vocabulary'), 'Grade 1', 'Numbers', 1, 1),
    ('Classroom Objects Lesson Plan', 'classroom-objects-lesson-plan', 'A full lesson plan teaching classroom object vocabulary.', 'Lesson Plan', (SELECT id FROM subjects WHERE slug = 'esl'), (SELECT id FROM categories WHERE slug = 'lesson-plans'), 'Grade 1', 'Classroom Objects', 0, 1),
    ('Animals PowerPoint', 'animals-powerpoint', 'An engaging slideshow introducing animal vocabulary.', 'PowerPoint', (SELECT id FROM subjects WHERE slug = 'esl'), (SELECT id FROM categories WHERE slug = 'powerpoints'), 'Grade 2', 'Animals', 0, 1),
    ('Present Simple Worksheet', 'present-simple-worksheet', 'Practice exercises for the present simple tense.', 'Worksheet', (SELECT id FROM subjects WHERE slug = 'esl'), (SELECT id FROM categories WHERE slug = 'grammar'), 'Grade 3', 'Present Simple', 0, 1);

-- ----------------------------------------------------------------------------
-- FIRST ADMIN ACCOUNT
-- Do NOT insert a default admin with a known password into a live database.
-- Instead, after importing this file, visit /install/create-admin.php on
-- your site to create your admin account through a form (it refuses to
-- run again once an admin exists) — then delete the /install/ folder.
-- ----------------------------------------------------------------------------
