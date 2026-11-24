<?php

require_once __DIR__ . '/../../includes/functions.php';

$user = requireLogin('../auth/login.php', ['resident']);

$firstName = explode(' ', trim($user['name']))[0];
$room = $user['room'] ?? 'Not assigned';

$approval = getResidentApproval((int) $user['id']);
$unread = countUnreadNotifications((int) $user['id']);

$error = null;
$old = [];

if ($approval === 'approved' && $_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrf()) {

        $error = 'csrf';
    } else {

        $result = submitIssue(
            $user,
            $_POST,
            $_FILES['photo'] ?? []
        );

        if ($result['success']) {
            header('Location: issues.php?sent=1');
            exit;
        }

        $error = $result['error'];
        $old = $_POST;
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>Report a problem</title>
    <link rel="stylesheet" href="../../css/resident.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <style>

        .photo-field {
            margin-bottom: var(--space-4);
        }

        .photo-label {
            display: block;
            margin-bottom: var(--space-2);
            font-size: var(--font-size-sm);
            font-weight: var(--font-weight-semibold);
            color: var(--color-ink);
        }

        .photo-optional {
            font-weight: var(--font-weight-normal);
            color: var(--color-muted);
        }

        .photo-description {
            margin: 0 0 var(--space-3);
            color: var(--color-muted);
            font-size: var(--font-size-sm);
            line-height: 1.5;
        }

        .photo-upload-card {
            padding: var(--space-3);
            background: var(--color-white);
            border: var(--border);
            border-radius: var(--radius-lg);
        }

        .photo-upload-content {
            display: flex;
            align-items: center;
            gap: var(--space-3);
        }

        .photo-upload-icon {
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 3.75rem;
            height: 3.75rem;
            border-radius: var(--radius-md);
            background: var(--color-brand-bg);
            color: var(--color-brand);
            font-size: 1.6rem;
        }

        .photo-upload-info {
            flex: 1;
            min-width: 0;
        }

        .photo-upload-info strong {
            display: block;
            margin-bottom: 4px;
            color: var(--color-ink);
            font-size: var(--font-size-sm);
        }

        .photo-upload-info p {
            margin: 0;
            color: var(--color-muted);
            font-size: var(--font-size-sm);
            line-height: 1.5;
        }

        .photo-upload-info .photo-meta {
            margin-top: 5px;
            font-size: 0.75rem;
        }

        .photo-upload-actions {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: var(--space-2);
            margin-top: var(--space-3);
            padding-top: var(--space-3);
            border-top: var(--border);
            position: relative;
            z-index: 2;
        }

        .photo-action-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: var(--space-2);
            min-height: 2.8rem;
            padding: var(--space-2);
            border: 1px solid var(--color-brand-light);
            border-radius: var(--radius-md);
            background: var(--color-brand-bg);
            color: var(--color-brand-text);
            font: inherit;
            font-size: var(--font-size-sm);
            font-weight: var(--font-weight-semibold);
            cursor: pointer;
            touch-action: manipulation;
            transition: background var(--transition),
                border-color var(--transition);
        }

        .photo-action-btn:hover {
            background: var(--color-brand-soft);
            border-color: var(--color-brand);
        }

        .photo-action-btn.camera-btn {
            background: var(--color-white);
            border-color: var(--border);
            color: var(--color-ink);
        }

        .photo-action-btn.camera-btn:hover {
            background: var(--color-brand-bg);
        }

        .photo-action-btn:focus-visible,
        .photo-remove:focus-visible {
            outline: 2px solid var(--color-focus);
            outline-offset: 3px;
        }

        /* ---------- Preview ---------- */

        .photo-preview {
            display: flex;
            align-items: center;
            gap: var(--space-3);
            margin-top: var(--space-3);
            padding: var(--space-3);
            border: var(--border);
            border-radius: var(--radius-md);
            background: var(--color-white);
        }

        .photo-preview[hidden],
        .photo-error[hidden] {
            display: none;
        }

        .photo-preview img {
            flex-shrink: 0;
            width: 4.5rem;
            height: 4.5rem;
            object-fit: cover;
            border-radius: var(--radius-md);
        }

        .photo-info {
            display: flex;
            flex-direction: column;
            gap: var(--space-1);
            min-width: 0;
            font-size: var(--font-size-sm);
        }

        .photo-name {
            overflow-wrap: anywhere;
            color: var(--color-ink);
        }

        .photo-remove {
            align-self: flex-start;
            padding: 0;
            border: 0;
            background: none;
            color: var(--color-danger);
            font: inherit;
            font-size: var(--font-size-sm);
            font-weight: var(--font-weight-semibold);
            cursor: pointer;
        }

        .photo-remove:hover {
            text-decoration: underline;
        }

        .photo-error {
            margin: var(--space-2) 0 0;
            color: var(--color-urgent);
            font-size: var(--font-size-sm);
        }

        @media (max-width: 30rem) {

            .photo-upload-content {
                align-items: flex-start;
            }

            .photo-upload-actions {
                grid-template-columns: 1fr;
            }

            .photo-action-btn {
                width: 100%;
            }
        }
    </style>

</head>

<body>

    <header class="app-header">

        <a href="issues.php" class="logo">
            <img src="../../images/logo.jpg" alt="ResiReport">
        </a>

        <a href="../../backend/logout.php" class="logout">
            Logout
        </a>

    </header>

    <main class="app-main">

        <h1>Report a problem</h1>

        <p class="app-sub">
            Room <?= e((string) $room) ?> · Your landlord will see this straight away
        </p>

        <?php if ($approval !== 'approved'): ?>

            <p class="notice notice-warn" role="status">

                <?php if ($approval === 'rejected'): ?>

                    Your request to join this residence was not approved.
                    Please speak to your landlord.

                <?php else: ?>

                    Your landlord needs to approve your account before
                    you can report problems. Check back soon.

                <?php endif; ?>

            </p>

        <?php else: ?>

            <?php if ($error): ?>

                <p class="form-error" role="alert">
                    <?= e(issueErrorMessage($error)) ?>
                </p>

            <?php endif; ?>

            <form method="post"
                enctype="multipart/form-data"
                class="report-form"
                novalidate>

                <?= csrfField() ?>

                <!-- Category -->
                <div class="field">
                    <label for="category">Category</label>

                    <select id="category" name="category" required>

                        <option value="">Select Issue Type</option>

                        <?php foreach (issueCategories() as $category): ?>

                            <option value="<?= e($category) ?>"
                                <?= ($old['category'] ?? '') === $category ? 'selected' : '' ?>>

                                <?= e($category) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <!-- Issue title -->
                <div class="field">
                    <label for="title">What is wrong?</label>

                    <input type="text" id="title" name="title" maxlength="100"
                        placeholder="e.g. Leaking tap"
                        value="<?= e($old['title'] ?? '') ?>"
                        required>
                </div>

                <!-- Description -->
                <div class="field">

                    <label for="description">Describe the problem</label>

                    <textarea
                        id="description"
                        name="description"
                        rows="4"
                        maxlength="2000"
                        placeholder="Where is it and what is happening?"
                        required><?= e($old['description'] ?? '') ?>
                    </textarea>

                </div>

                <!-- Supporting photo -->

                <div class="photo-field">

                    <span class="photo-label">
                        Supporting evidence
                        <span class="photo-optional">(Optional)</span>
                    </span>

                    <p class="photo-description">
                        Attach a photo to help the caretaker
                        understand the maintenance issue.
                    </p>

                    <div class="photo-upload-card">

                        <div class="photo-upload-content">

                            <div class="photo-upload-icon" aria-hidden="true">
                                <i class="fa-regular fa-images"></i>
                            </div>

                            <div class="photo-upload-info">
                                <strong>Add a photo</strong>
                                
                                <p>
                                    Show us what's broken or needs attention.
                                </p>

                                <p class="photo-meta">
                                    JPG, PNG or WEBP · Max 5 MB
                                </p>
                            </div>
                        </div>

                        <div class="photo-upload-actions">

                            <button type="button"
                                class="photo-action-btn"
                                id="choosePhoto">

                                <i class="fa-solid fa-upload" aria-hidden="true"></i>
                                Upload image
                            </button>

                            <button type="button" class="photo-action-btn camera-btn"
                                id="takePhoto">

                                <i class="fa-solid fa-camera" aria-hidden="true"></i>
                                Camera

                            </button>

                        </div>

                    </div>

                    <!-- Camera picker -->
                    <input type="file" id="photoCamera"
                        accept="image/*"
                        capture="environment"
                        hidden>

                    <!-- Gallery picker -->
                    <input type="file" id="photoGallery"
                        accept="image/*"
                        hidden>

                    <!-- Actual form upload input -->
                    <input type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp" hidden>

                    <!-- Image preview -->
                    <div class="photo-preview" id="photoPreview" hidden>

                        <img id="photoImg" alt="Selected photo preview">

                        <div class="photo-info">
                            <span class="photo-name" id="photoName"></span>

                            <button type="button" class="photo-remove" id="photoRemove">
                                Remove photo
                            </button>

                        </div>

                    </div>

                    <!-- Upload error -->
                    <p class="photo-error" id="photoError"
                        role="alert"
                        aria-live="assertive"
                        hidden>
                    </p>

                </div>

                <!-- Urgency -->
                <label class="check">
                    <input type="checkbox" name="urgent" value="1"
                        <?= !empty($old['urgent']) ? 'checked' : '' ?>>
                    This is urgent (safety, power or water)
                </label>

                <button type="submit" class="btn-primary">
                    Send report
                </button>

            </form>

        <?php endif; ?>

    </main>

    <!-- Bottom navigation -->
    <nav class="bottom-nav" aria-label="Main">
        <a href="issues.php">My issues</a>

        <a href="submit-issue.php" class="active" aria-current="page">
            Report
        </a>

        <a href="alerts.php">
            Alerts
            <?php if (!empty($unread)): ?>
                <span class="nav-badge">
                    <?= (int) $unread ?>
                </span>
            <?php endif; ?>
        </a>
    </nav>

    <script src="../../js/image-upload.js" defer></script>
</body>

</html>