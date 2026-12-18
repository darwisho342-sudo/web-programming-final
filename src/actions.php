<?php

declare(strict_types=1);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals(csrf(), field($_POST, 'csrf'))) {
        failPage(403, 'This form expired. Open the page again and retry.');
        return;
    }

    $action = field($_POST, 'action');
    $id = (int) field($_POST, 'id');

    if ($action === 'register' || $action === 'login') {
        $email = strtolower(field($_POST, 'email'));
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $name = field($_POST, 'name');

        if ($action === 'register') {
            $passwordClasses = [
                preg_match('/[a-z]/', $password) === 1,
                preg_match('/[A-Z]/', $password) === 1,
                preg_match('/[0-9]/', $password) === 1,
                preg_match('/[^a-zA-Z0-9]/', $password) === 1,
            ];
            if ($name === '' || mb_strlen($name) > 100 || strlen($email) > 254
                || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($password) < 12
                || strlen($password) > 72 || str_contains($password, "\0")) {
                notice('Enter a name, a valid email, and a password of 12 to 72 bytes.', 'error');
                redirect('register');
            }
            if (array_sum($passwordClasses) < 3) {
                notice('Choose a password with at least three character types: lowercase, uppercase, number, or symbol.', 'error');
                redirect('register');
            }
            try {
                query('INSERT INTO users (display_name, email, password_hash) VALUES (?, ?, ?)', [
                    $name, $email, password_hash($password, PASSWORD_DEFAULT),
                ]);
            } catch (PDOException $error) {
                if ((int) ($error->errorInfo[1] ?? 0) !== 1062) {
                    throw $error;
                }
                notice('An account already uses this email.', 'error');
                redirect('register');
            }
        }

        $identifier = $action === 'login' ? strtolower(field($_POST, 'identifier') ?: $email) : $email;
        $attemptKey = hash('sha256', $identifier . "\0" . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));

        if ($action === 'login' && one(
            'SELECT attempt_key FROM login_attempts WHERE attempt_key = ? AND locked_until > UTC_TIMESTAMP()',
            [$attemptKey]
        )) {
            notice('Too many sign-in attempts. Please wait 15 minutes and try again.', 'error');
            redirect('login');
        }

        $account = str_contains($identifier, '@')
            ? one('SELECT id, password_hash, is_admin FROM users WHERE email = ?', [$identifier])
            : one('SELECT id, password_hash, is_admin FROM users WHERE username = ?', [$identifier]);
        if (!$account || !password_verify($password, $account['password_hash'])) {
            if ($action === 'login') {
                query(<<<'SQL'
                    INSERT INTO login_attempts (attempt_key, failures, window_started_at)
                    VALUES (?, 1, UTC_TIMESTAMP())
                    ON DUPLICATE KEY UPDATE
                        failures = IF(window_started_at < UTC_TIMESTAMP() - INTERVAL 15 MINUTE, 1, LEAST(failures + 1, 255)),
                        locked_until = IF(window_started_at < UTC_TIMESTAMP() - INTERVAL 15 MINUTE, NULL,
                            IF(locked_until IS NOT NULL, locked_until,
                                IF(failures >= 5, UTC_TIMESTAMP() + INTERVAL 15 MINUTE, NULL))),
                        window_started_at = IF(window_started_at < UTC_TIMESTAMP() - INTERVAL 15 MINUTE, UTC_TIMESTAMP(), window_started_at)
                    SQL,
                    [$attemptKey]
                );
            }
            notice('Username, email, or password is incorrect.', 'error');
            redirect('login');
        }
        if ($action === 'login') {
            query('DELETE FROM login_attempts WHERE attempt_key = ?', [$attemptKey]);
        }
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $account['id'];
        unset($_SESSION['csrf']);
        notice($action === 'register' ? 'Your account is ready.' : 'You’re signed in.');
        redirect($account['is_admin'] ? 'admin' : 'catalog');
    }

    if (!$user) {
        notice('Sign in to continue.', 'error');
        redirect('login');
    }
    $userId = (int) $user['id'];

    switch ($action) {
        case 'logout':
            $_SESSION = [];
            session_regenerate_id(true);
            redirect('catalog');

        case 'save-course':
            $listing = $id ? ownedCourse($id, $userId) : false;
            if ($id && !$listing) {
                failPage(403, 'You can edit only your own active listings.');
                return;
            }
            $title = field($_POST, 'title');
            $description = field($_POST, 'description');
            $category = (int) field($_POST, 'category');
            $price = field($_POST, 'price');
            if ($title === '' || mb_strlen($title) > 180 || $description === '' || mb_strlen($description) > 8000
                || !preg_match('/^\d{1,8}(?:\.\d{1,2})?$/D', $price)
                || !one('SELECT id FROM categories WHERE id = ?', [$category])) {
                notice('Check the title, subject, description, and price.', 'error');
                $_SESSION['course_form'] = [$id, $title, $description, $category, $price];
                redirect('edit', ['id' => $id]);
            }
            if ($id) {
                query('UPDATE courses SET title = ?, description = ?, category_id = ?, price = ?
                       WHERE id = ? AND seller_id = ? AND archived_at IS NULL', [
                    $title, $description, $category, $price, $id, $userId,
                ]);
            } else {
                query('INSERT INTO courses (title, description, category_id, price, seller_id, is_published)
                       VALUES (?, ?, ?, ?, ?, FALSE)', [
                    $title, $description, $category, $price, $userId,
                ]);
                $id = (int) $db->lastInsertId();
            }
            notice($listing && $listing['is_published'] ? 'Listing updated.' : 'Draft saved. Add a preview when you’re ready to publish.');
            redirect('edit', ['id' => $id]);

        case 'publish-course':
            $listing = ownedCourse($id, $userId);
            if (!$listing) {
                failPage(403, 'You can publish only your own drafts.');
                return;
            }
            if (!$listing['is_published']) {
                $published = query(
                    'UPDATE courses SET is_published = TRUE
                     WHERE id = ? AND seller_id = ? AND archived_at IS NULL AND is_published = FALSE
                     AND EXISTS (SELECT 1 FROM materials WHERE course_id = ? AND is_preview = TRUE)',
                    [$id, $userId, $id]
                );
                if ($published->rowCount() === 0) {
                    notice('Add a public preview before publishing.', 'error');
                    redirect('edit', ['id' => $id]);
                }
            }
            notice('Course published. Students can now find it in the catalog.');
            redirect('course', ['id' => $id]);

        case 'archive':
            $listing = ownedCourse($id, $userId);
            if (!$listing) {
                failPage(403, 'You can remove only your own active listings.');
                return;
            }
            query('UPDATE courses SET archived_at = CURRENT_TIMESTAMP WHERE id = ? AND seller_id = ? AND archived_at IS NULL', [$id, $userId]);
            notice($listing['is_published'] ? 'Listing removed from the catalog. Existing buyers still have access.' : 'Draft removed.');
            redirect('seller');

        case 'upload':
            if (!ownedCourse($id, $userId)) {
                failPage(403, 'You can add materials only to your own active listings.');
                return;
            }
            $upload = $_FILES['material'] ?? [];
            $title = field($_POST, 'title');
            $types = ['application/pdf' => 'pdf', 'text/plain' => 'txt', 'video/mp4' => 'mp4'];
            $type = '';
            if (($upload['error'] ?? null) === UPLOAD_ERR_OK && is_uploaded_file($upload['tmp_name'])) {
                $type = (new finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name']);
            }
            if ($title === '' || mb_strlen($title) > 180 || !isset($types[$type]) || $upload['size'] > 10 * 1024 * 1024) {
                notice('Enter a title and choose a PDF, TXT, or MP4 file up to 10 MB.', 'error');
                redirect('edit', ['id' => $id]);
            }
            $folder = dirname(__DIR__) . '/storage';
            if (!is_dir($folder) && !mkdir($folder) && !is_dir($folder)) {
                throw new RuntimeException('Could not create the material storage folder.');
            }
            $filename = bin2hex(random_bytes(18)) . '.' . $types[$type];
            if (!move_uploaded_file($upload['tmp_name'], $folder . '/' . $filename)) {
                throw new RuntimeException('Could not save the uploaded file.');
            }
            try {
                query('INSERT INTO materials (course_id, title, storage_path, is_preview)
                       SELECT id, ?, ?, ? FROM courses WHERE id = ? AND seller_id = ? AND archived_at IS NULL',
                    [$title, $filename, (int) isset($_POST['preview']), $id, $userId]);
                if ((int) $db->lastInsertId() === 0) {
                    throw new RuntimeException('This listing is no longer available.');
                }
            } catch (Throwable $error) {
                unlink($folder . '/' . $filename);
                throw $error;
            }
            notice('Material uploaded.');
            redirect('edit', ['id' => $id]);

        case 'material-preview':
        case 'material-remove':
            $materialId = (int) field($_POST, 'material_id');
            $material = one('SELECT m.id FROM materials m JOIN courses c ON c.id = m.course_id
                             WHERE m.id = ? AND c.id = ? AND c.seller_id = ? AND c.archived_at IS NULL',
                [$materialId, $id, $userId]);
            if (!$material) {
                failPage(403, 'You can manage materials only on your own active listings.');
                return;
            }
            if ($action === 'material-preview') {
                query('UPDATE materials SET is_preview = NOT is_preview WHERE id = ?', [$materialId]);
                notice('Preview visibility updated.');
            } else {
                query('DELETE FROM materials WHERE id = ?', [$materialId]);
                notice('Material removed from the listing.');
            }
            redirect('edit', ['id' => $id]);

        case 'add-cart':
            $course = one('SELECT id FROM courses WHERE id = ? AND archived_at IS NULL AND is_published = TRUE AND seller_id <> ?
                           AND NOT EXISTS (SELECT 1 FROM purchases WHERE buyer_id = ? AND course_id = ?)',
                [$id, $userId, $userId, $id]);
            if ($course) {
                $_SESSION['cart'][$id] = $id;
                notice('Course added to your cart.');
                redirect('cart');
            }
            notice('This course is unavailable for purchase.', 'error');
            redirect('course', ['id' => $id]);

        case 'remove-cart':
            unset($_SESSION['cart'][$id]);
            redirect('cart');

        case 'checkout':
            $db->beginTransaction();
            try {
                $courses = cartCourses($userId, true);
                if (!$courses || count($courses) !== count(cartIds())) {
                    $db->rollBack();
                    $_SESSION['cart'] = array_column($courses, 'id', 'id');
                    notice('Your cart changed. Review the available courses and try again.', 'error');
                    redirect('cart');
                }
                foreach ($courses as $course) {
                    query('INSERT INTO purchases (buyer_id, course_id, price_paid) VALUES (?, ?, ?)
                           ON DUPLICATE KEY UPDATE price_paid = purchases.price_paid',
                        [$userId, $course['id'], $course['price']]);
                }
                $db->commit();
            } catch (Throwable $error) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                throw $error;
            }
            unset($_SESSION['cart']);
            notice('Simulated checkout complete. Your courses are in your library.');
            redirect('library');

        default:
            failPage(400, 'Unknown form action.');
            return;
    }
}
