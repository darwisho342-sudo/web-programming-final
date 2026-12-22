CREATE DATABASE IF NOT EXISTS course_marketplace
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE course_marketplace;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    display_name VARCHAR(100) NOT NULL,
    email VARCHAR(254) NOT NULL UNIQUE,
    username VARCHAR(60) DEFAULT NULL UNIQUE,
    is_admin BOOLEAN NOT NULL DEFAULT FALSE,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Subjects used to organize courses.
CREATE TABLE IF NOT EXISTS categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- Course listings and their seller and category links.
CREATE TABLE IF NOT EXISTS courses (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    seller_id INT UNSIGNED NOT NULL,
    category_id INT UNSIGNED NOT NULL,
    title VARCHAR(180) NOT NULL,
    description TEXT NOT NULL,
    price DECIMAL(10, 2) UNSIGNED NOT NULL,
    is_published BOOLEAN NOT NULL DEFAULT TRUE,
    archived_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (seller_id) REFERENCES users (id),
    FOREIGN KEY (category_id) REFERENCES categories (id)
) ENGINE=InnoDB;

-- Optional video preview details for a course.
CREATE TABLE IF NOT EXISTS course_video_previews (
    course_id INT UNSIGNED PRIMARY KEY,
    video_id CHAR(11) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    title VARCHAR(180) NOT NULL,
    publisher VARCHAR(100) NOT NULL,
    FOREIGN KEY (course_id) REFERENCES courses (id)
) ENGINE=InnoDB;

-- Course lessons and their display order.
CREATE TABLE IF NOT EXISTS materials (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    course_id INT UNSIGNED NOT NULL,
    title VARCHAR(180) NOT NULL,
    storage_path VARCHAR(500) NOT NULL,
    is_preview BOOLEAN NOT NULL DEFAULT FALSE,
    section_title VARCHAR(100) NOT NULL DEFAULT '',
    lesson_order INT UNSIGNED NOT NULL DEFAULT 1000,
    FOREIGN KEY (course_id) REFERENCES courses (id)
) ENGINE=InnoDB;

-- Courses purchased by each learner.
CREATE TABLE IF NOT EXISTS purchases (
    buyer_id INT UNSIGNED NOT NULL,
    course_id INT UNSIGNED NOT NULL,
    price_paid DECIMAL(10, 2) UNSIGNED NOT NULL,
    purchased_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (buyer_id, course_id),
    FOREIGN KEY (buyer_id) REFERENCES users (id),
    FOREIGN KEY (course_id) REFERENCES courses (id)
) ENGINE=InnoDB;

-- Completed lessons for each learner.
CREATE TABLE IF NOT EXISTS material_progress (
    buyer_id INT UNSIGNED NOT NULL,
    material_id INT UNSIGNED NOT NULL,
    completed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (buyer_id, material_id),
    FOREIGN KEY (buyer_id) REFERENCES users (id) ON DELETE CASCADE,
    FOREIGN KEY (material_id) REFERENCES materials (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Courses bookmarked by each user.
CREATE TABLE IF NOT EXISTS saved_courses (
    user_id INT UNSIGNED NOT NULL,
    course_id INT UNSIGNED NOT NULL,
    saved_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, course_id),
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS course_reviews (
    buyer_id INT UNSIGNED NOT NULL,
    course_id INT UNSIGNED NOT NULL,
    rating TINYINT UNSIGNED NOT NULL CHECK (rating BETWEEN 1 AND 5),
    review_text VARCHAR(600) NOT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (buyer_id, course_id),
    FOREIGN KEY (buyer_id, course_id) REFERENCES purchases (buyer_id, course_id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT IGNORE INTO categories (name) VALUES
    ('Design'),
    ('Mathematics'),
    ('Programming'),
    ('Science'),
    ('Study Skills');
