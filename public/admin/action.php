<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/app/bootstrap.php';
require_admin();

function positive_id(mixed $value): int
{
    $id = filter_var($value, FILTER_VALIDATE_INT);
    if (!$id || $id < 1) {
        throw new RuntimeException('The selected item is invalid.');
    }
    return $id;
}

function checkbox_value(string $key): int
{
    return isset($_POST[$key]) && $_POST[$key] === '1' ? 1 : 0;
}

const MAX_UPLOAD_BYTES = 4 * 1024 * 1024; // Vercel rejects request bodies over 4.5 MB

function save_portfolio_image(): ?string
{
    $file = $_FILES['image'] ?? null;
    if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (in_array($file['error'] ?? null, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
        throw new RuntimeException('Artwork must be 4 MB or smaller.');
    }
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'] ?? '')) {
        throw new RuntimeException('The artwork could not be uploaded. Please try another image.');
    }
    if ((int) ($file['size'] ?? 0) > MAX_UPLOAD_BYTES) {
        throw new RuntimeException('Artwork must be 4 MB or smaller.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowed = ['image/jpeg', 'image/png', 'image/webp'];
    if (!in_array($mime, $allowed, true)) {
        throw new RuntimeException('Use a JPG, PNG or WebP image.');
    }

    $imageInfo = getimagesize($file['tmp_name']);
    if ($imageInfo === false || $imageInfo[0] > 6000 || $imageInfo[1] > 6000) {
        throw new RuntimeException('The image could not be read or its dimensions are too large.');
    }

    $bytes = file_get_contents($file['tmp_name']);
    if ($bytes === false) {
        throw new RuntimeException('The artwork could not be read. Please try again.');
    }

    return media_store($bytes, $mime, (int) $imageInfo[0], (int) $imageInfo[1]);
}

function remove_portfolio_image(?string $path): void
{
    try {
        $mediaId = media_id_from_url($path);
        if ($mediaId !== null) {
            media_delete($mediaId);
            return;
        }
        // Images uploaded to disk by earlier versions of the site.
        if ($path && preg_match('#^/uploads/portfolio/[a-f0-9]{40}\.(jpg|png|webp)$#', $path)) {
            $fullPath = dirname(__DIR__) . $path;
            if (is_file($fullPath)) {
                unlink($fullPath);
            }
        }
    } catch (Throwable $exception) {
        error_log('Growmarr could not remove an outdated portfolio image (' . $exception->getMessage() . ').');
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Use the dashboard forms to update website content.');
}

$anchor = '#inquiries';
$newImage = null;
$oldImage = null;
try {
    verify_csrf($_POST['csrf_token'] ?? null);
    $pdo = db();
    $action = (string) ($_POST['action'] ?? '');

    switch ($action) {
        case 'save_service':
            $anchor = '#services';
            $id = filter_var($_POST['id'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
            $name = safe_text((string) ($_POST['name'] ?? ''), 120);
            $description = safe_text((string) ($_POST['description'] ?? ''), 3000);
            $icon = (string) ($_POST['icon'] ?? 'spark');
            if (!in_array($icon, ['social', 'target', 'design', 'video', 'spark'], true)) {
                throw new RuntimeException('Choose a valid service icon.');
            }
            $order = filter_var($_POST['display_order'] ?? 0, FILTER_VALIDATE_INT);
            if ($order === false || $order < 0 || $order > 999) {
                throw new RuntimeException('Display order must be between 0 and 999.');
            }
            $values = ['name' => $name, 'description' => $description, 'icon' => $icon, 'display_order' => $order, 'is_active' => checkbox_value('is_active')];
            if ($id > 0) {
                $values['id'] = positive_id($id);
                $statement = $pdo->prepare('UPDATE services SET name=:name, description=:description, icon=:icon, display_order=:display_order, is_active=:is_active WHERE id=:id');
            } else {
                $statement = $pdo->prepare('INSERT INTO services (name, description, icon, display_order, is_active) VALUES (:name, :description, :icon, :display_order, :is_active)');
            }
            $statement->execute($values);
            flash('success', 'Service saved.');
            break;

        case 'save_project':
            $anchor = '#portfolio';
            $id = filter_var($_POST['id'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
            $title = safe_text((string) ($_POST['title'] ?? ''), 180);
            $category = safe_text((string) ($_POST['category'] ?? ''), 100);
            $description = safe_text((string) ($_POST['description'] ?? ''), 5000);
            $newImage = save_portfolio_image();
            $values = ['title' => $title, 'category' => $category, 'description' => $description, 'is_demo' => checkbox_value('is_demo'), 'is_published' => checkbox_value('is_published')];

            if ($id > 0) {
                $id = positive_id($id);
                $existing = $pdo->prepare('SELECT image_path FROM portfolio WHERE id=:id');
                $existing->execute(['id' => $id]);
                $oldImage = $existing->fetchColumn();
                if ($oldImage === false) {
                    throw new RuntimeException('That portfolio item no longer exists.');
                }
                $values['id'] = $id;
                if ($newImage !== null) {
                    $values['image_path'] = $newImage;
                    $statement = $pdo->prepare('UPDATE portfolio SET title=:title, category=:category, description=:description, is_demo=:is_demo, is_published=:is_published, image_path=:image_path WHERE id=:id');
                } else {
                    $statement = $pdo->prepare('UPDATE portfolio SET title=:title, category=:category, description=:description, is_demo=:is_demo, is_published=:is_published WHERE id=:id');
                }
            } else {
                $values['image_path'] = $newImage;
                $statement = $pdo->prepare('INSERT INTO portfolio (title, category, description, is_demo, is_published, image_path) VALUES (:title, :category, :description, :is_demo, :is_published, :image_path)');
            }

            $statement->execute($values);
            if ($newImage !== null && $oldImage !== null) {
                remove_portfolio_image(is_string($oldImage) ? $oldImage : null);
            }
            $newImage = null;
            flash('success', 'Portfolio item saved.');
            break;

        case 'save_testimonial':
            $anchor = '#testimonials';
            $id = filter_var($_POST['id'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
            $values = [
                'client_name' => safe_text((string) ($_POST['client_name'] ?? ''), 120),
                'role' => trim((string) ($_POST['role'] ?? '')) ?: null,
                'company' => trim((string) ($_POST['company'] ?? '')) ?: null,
                'quote' => safe_text((string) ($_POST['quote'] ?? ''), 5000),
                'is_published' => checkbox_value('is_published'),
            ];
            if (strlen((string) $values['role']) > 120 || strlen((string) $values['company']) > 160) {
                throw new RuntimeException('Role or company exceeds the allowed length.');
            }
            if ($id > 0) {
                $values['id'] = positive_id($id);
                $statement = $pdo->prepare('UPDATE testimonials SET client_name=:client_name, role=:role, company=:company, quote=:quote, is_published=:is_published WHERE id=:id');
            } else {
                $statement = $pdo->prepare('INSERT INTO testimonials (client_name, role, company, quote, is_published) VALUES (:client_name, :role, :company, :quote, :is_published)');
            }
            $statement->execute($values);
            flash('success', 'Testimonial saved.');
            break;

        case 'update_inquiry':
            $id = positive_id($_POST['id'] ?? null);
            $status = (string) ($_POST['status'] ?? '');
            if (!in_array($status, ['new', 'contacted', 'qualified', 'closed'], true)) {
                throw new RuntimeException('Choose a valid inquiry status.');
            }
            $statement = $pdo->prepare('UPDATE inquiries SET status=:status WHERE id=:id');
            $statement->execute(['status' => $status, 'id' => $id]);
            flash('success', 'Inquiry status updated.');
            break;

        case 'delete_inquiry':
            $id = positive_id($_POST['id'] ?? null);
            $statement = $pdo->prepare('DELETE FROM inquiries WHERE id=:id');
            $statement->execute(['id' => $id]);
            flash('success', 'Inquiry deleted.');
            break;

        case 'change_password':
            $currentPassword = (string) ($_POST['current_password'] ?? '');
            $newPassword = (string) ($_POST['new_password'] ?? '');
            $confirmation = (string) ($_POST['confirm_password'] ?? '');
            if (strlen($newPassword) < 12 || !hash_equals($newPassword, $confirmation)) {
                throw new RuntimeException('New passwords must match and be at least 12 characters.');
            }

            $adminId = positive_id($_SESSION['admin_id'] ?? null);
            $statement = $pdo->prepare('SELECT password_hash FROM admins WHERE id = :id LIMIT 1');
            $statement->execute(['id' => $adminId]);
            $currentHash = $statement->fetchColumn();
            if (!is_string($currentHash) || !password_verify($currentPassword, $currentHash)) {
                throw new RuntimeException('Your current password is incorrect.');
            }
            if (password_verify($newPassword, $currentHash)) {
                throw new RuntimeException('Choose a password different from your current one.');
            }

            $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
            if (!is_string($newHash)) {
                throw new RuntimeException('The new password could not be secured. Please try again.');
            }

            $statement = $pdo->prepare('UPDATE admins SET password_hash = :password_hash WHERE id = :id');
            $statement->execute(['password_hash' => $newHash, 'id' => $adminId]);
            session_regenerate_id(true);
            $anchor = '#account';
            flash('success', 'Your password has been changed.');
            break;

        case 'delete_service':
        case 'delete_testimonial':
        case 'delete_project':
            $id = positive_id($_POST['id'] ?? null);
            if ($action === 'delete_service') {
                $anchor = '#services';
                $statement = $pdo->prepare('DELETE FROM services WHERE id=:id');
                $statement->execute(['id' => $id]);
                flash('success', 'Service deleted.');
            } elseif ($action === 'delete_testimonial') {
                $anchor = '#testimonials';
                $statement = $pdo->prepare('DELETE FROM testimonials WHERE id=:id');
                $statement->execute(['id' => $id]);
                flash('success', 'Testimonial deleted.');
            } else {
                $anchor = '#portfolio';
                $statement = $pdo->prepare('SELECT image_path FROM portfolio WHERE id=:id');
                $statement->execute(['id' => $id]);
                $oldImage = $statement->fetchColumn();
                $statement = $pdo->prepare('DELETE FROM portfolio WHERE id=:id');
                $statement->execute(['id' => $id]);
                remove_portfolio_image(is_string($oldImage) ? $oldImage : null);
                flash('success', 'Portfolio item deleted.');
            }
            break;

        default:
            throw new RuntimeException('That dashboard action is not available.');
    }
} catch (RuntimeException $exception) {
    if ($newImage !== null) {
        remove_portfolio_image($newImage);
    }
    flash('error', $exception->getMessage());
} catch (Throwable $exception) {
    if ($newImage !== null) {
        remove_portfolio_image($newImage);
    }
    error_log('Growmarr admin update failed (' . get_class($exception) . ').');
    flash('error', 'The update could not be completed. Check your entries and try again.');
}

redirect('/admin/dashboard.php' . $anchor);
