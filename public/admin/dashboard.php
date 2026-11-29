<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/app/bootstrap.php';
require_admin();

try {
    $pdo = db();
    $services = $pdo->query('SELECT * FROM services ORDER BY display_order, id')->fetchAll();
    $projects = $pdo->query('SELECT * FROM portfolio ORDER BY created_at DESC, id DESC')->fetchAll();
    $testimonials = $pdo->query('SELECT * FROM testimonials ORDER BY created_at DESC, id DESC')->fetchAll();
    $inquiries = $pdo->query('SELECT * FROM inquiries ORDER BY created_at DESC, id DESC LIMIT 100')->fetchAll();
    $counts = [
        'inquiries' => (int) $pdo->query("SELECT COUNT(*) FROM inquiries WHERE status = 'new'")->fetchColumn(),
        'services' => count($services),
        'projects' => count($projects),
        'testimonials' => count($testimonials),
    ];
} catch (Throwable $exception) {
    error_log('Growmarr admin dashboard could not load (' . get_class($exception) . ').');
    http_response_code(503);
    exit('The dashboard is temporarily unavailable. Check the application log in storage/logs/.');
}

$editType = (string) ($_GET['edit'] ?? '');
$editId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
$editItem = null;
$editSets = ['service' => $services, 'project' => $projects, 'testimonial' => $testimonials];
if (isset($editSets[$editType]) && $editId) {
    foreach ($editSets[$editType] as $item) {
        if ((int) $item['id'] === $editId) {
            $editItem = $item;
            break;
        }
    }
}

$success = flash('success');
$error = flash('error');
admin_header('Admin dashboard');
?>
<section class="admin-heading">
    <div><p class="admin-eyebrow">YOUR CREATIVE CONTROL ROOM</p><h1>Good to see you.</h1><p>Signed in as <?= h($_SESSION['admin_email'] ?? 'admin') ?>. Keep your public content fresh and your inquiries moving.</p></div>
    <a class="admin-button admin-button-light" href="/" target="_blank" rel="noopener noreferrer">View website ↗</a>
</section>
<?php if ($success): ?><div class="notice notice-success" role="status"><?= h($success) ?></div><?php endif; ?>
<?php if ($error): ?><div class="notice notice-error" role="alert"><?= h($error) ?></div><?php endif; ?>
<section class="stats-grid" aria-label="Dashboard overview">
    <article><span>New inquiries</span><strong><?= $counts['inquiries'] ?></strong></article>
    <article><span>Services</span><strong><?= $counts['services'] ?></strong></article>
    <article><span>Portfolio projects</span><strong><?= $counts['projects'] ?></strong></article>
    <article><span>Testimonials</span><strong><?= $counts['testimonials'] ?></strong></article>
</section>

<section class="admin-section" id="inquiries">
    <div class="admin-section-heading"><div><p class="admin-eyebrow">INBOX</p><h2>Inquiries</h2></div><span class="section-count"><?= count($inquiries) ?> latest</span></div>
    <?php if ($inquiries === []): ?><p class="admin-empty">No inquiries yet. New contact form submissions will appear here.</p><?php else: ?>
        <div class="table-wrap"><table><thead><tr><th>Contact</th><th>Interested in</th><th>Message</th><th>Received</th><th>Status</th></tr></thead><tbody>
        <?php foreach ($inquiries as $inquiry): ?>
            <tr>
                <td><strong><?= h($inquiry['name']) ?></strong><a href="mailto:<?= h($inquiry['email']) ?>"><?= h($inquiry['email']) ?></a><?php if ($inquiry['phone']): ?><a href="tel:<?= h($inquiry['phone']) ?>"><?= h($inquiry['phone']) ?></a><?php endif; ?><?php if ($inquiry['business_name']): ?><span><?= h($inquiry['business_name']) ?></span><?php endif; ?></td>
                <td><?= h($inquiry['service_interested'] ?: 'Not specified') ?><small><?= h($inquiry['budget'] ?: '') ?></small></td>
                <td class="inquiry-message"><?= nl2br(h($inquiry['message'])) ?></td>
                <td><?= h(format_db_date($inquiry['created_at'])) ?></td>
                <td><form action="/admin/action.php" method="post" class="inline-form">
                    <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="update_inquiry"><input type="hidden" name="id" value="<?= (int) $inquiry['id'] ?>">
                    <select name="status" aria-label="Status for inquiry from <?= h($inquiry['name']) ?>">
                        <?php foreach (['new' => 'New', 'contacted' => 'Contacted', 'qualified' => 'Qualified', 'closed' => 'Closed'] as $value => $label): ?><option value="<?= h($value) ?>" <?= $inquiry['status'] === $value ? 'selected' : '' ?>><?= h($label) ?></option><?php endforeach; ?>
                    </select><button class="small-button" type="submit">Save</button>
                </form><form action="/admin/action.php" method="post" class="inline-form" data-confirm="Permanently delete this inquiry from <?= h($inquiry['name']) ?>?"><input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="delete_inquiry"><input type="hidden" name="id" value="<?= (int) $inquiry['id'] ?>"><button class="small-button button-danger" type="submit">Delete</button></form></td>
            </tr>
        <?php endforeach; ?>
        </tbody></table></div>
    <?php endif; ?>
</section>

<section class="admin-section" id="services">
    <div class="admin-section-heading"><div><p class="admin-eyebrow">WHAT YOU OFFER</p><h2>Services</h2></div><a class="small-button" href="/admin/dashboard.php#services">+ New service</a></div>
    <div class="manager-layout">
        <div class="managed-list"><?php foreach ($services as $service): ?>
            <article class="managed-item"><div><strong><?= h($service['name']) ?></strong><p><?= h($service['description']) ?></p><span class="pill <?= (int) $service['is_active'] ? 'pill-green' : '' ?>"><?= (int) $service['is_active'] ? 'Visible' : 'Hidden' ?></span></div><div class="item-actions"><a class="small-button" href="/admin/dashboard.php?edit=service&id=<?= (int) $service['id'] ?>#service-form">Edit</a><form action="/admin/action.php" method="post" data-confirm="Delete this service?"><input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="delete_service"><input type="hidden" name="id" value="<?= (int) $service['id'] ?>"><button class="small-button button-danger" type="submit">Delete</button></form></div></article>
        <?php endforeach; if ($services === []): ?><p class="admin-empty">Add your first service using the form.</p><?php endif; ?></div>
        <form class="editor-card" id="service-form" action="/admin/action.php" method="post">
            <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="save_service"><input type="hidden" name="id" value="<?= (int) ($editType === 'service' ? ($editItem['id'] ?? 0) : 0) ?>">
            <h3><?= $editType === 'service' && $editItem ? 'Edit service' : 'Add a service' ?></h3>
            <label>Service name<input name="name" maxlength="120" required value="<?= h($editType === 'service' ? ($editItem['name'] ?? '') : '') ?>"></label>
            <label>Description<textarea name="description" rows="4" maxlength="3000" required><?= h($editType === 'service' ? ($editItem['description'] ?? '') : '') ?></textarea></label>
            <div class="editor-row"><label>Icon<select name="icon"><?php foreach (['social', 'target', 'design', 'video', 'spark'] as $icon): ?><option value="<?= h($icon) ?>" <?= ($editType === 'service' && ($editItem['icon'] ?? '') === $icon) ? 'selected' : '' ?>><?= h(ucfirst($icon)) ?></option><?php endforeach; ?></select></label><label>Order<input type="number" name="display_order" min="0" max="999" value="<?= h($editType === 'service' ? ($editItem['display_order'] ?? '0') : '0') ?>"></label></div>
            <label class="checkbox-label"><input type="checkbox" name="is_active" value="1" <?= !($editType === 'service' && $editItem) || (int) $editItem['is_active'] ? 'checked' : '' ?>> Show this service on the website</label>
            <button class="admin-button" type="submit">Save service <span aria-hidden="true">↗</span></button>
        </form>
    </div>
</section>

<section class="admin-section" id="portfolio">
    <div class="admin-section-heading"><div><p class="admin-eyebrow">WHAT YOU'VE MADE</p><h2>Portfolio</h2></div><a class="small-button" href="/admin/dashboard.php#portfolio">+ New project</a></div>
    <div class="manager-layout">
        <div class="managed-list"><?php foreach ($projects as $project): ?>
            <article class="managed-item"><div><strong><?= h($project['title']) ?></strong><p><?= h($project['category']) ?> · <?= (int) $project['is_demo'] ? 'Sample concept' : 'Client work' ?></p><span class="pill <?= (int) $project['is_published'] ? 'pill-green' : '' ?>"><?= (int) $project['is_published'] ? 'Published' : 'Draft' ?></span></div><div class="item-actions"><a class="small-button" href="/admin/dashboard.php?edit=project&id=<?= (int) $project['id'] ?>#project-form">Edit</a><form action="/admin/action.php" method="post" data-confirm="Delete this portfolio item? Its uploaded image will also be removed."><input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="delete_project"><input type="hidden" name="id" value="<?= (int) $project['id'] ?>"><button class="small-button button-danger" type="submit">Delete</button></form></div></article>
        <?php endforeach; if ($projects === []): ?><p class="admin-empty">No portfolio items yet. Add published work or clearly labelled concepts.</p><?php endif; ?></div>
        <form class="editor-card" id="project-form" action="/admin/action.php" method="post" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="save_project"><input type="hidden" name="id" value="<?= (int) ($editType === 'project' ? ($editItem['id'] ?? 0) : 0) ?>">
            <h3><?= $editType === 'project' && $editItem ? 'Edit project' : 'Add a project' ?></h3>
            <label>Project title<input name="title" maxlength="180" required value="<?= h($editType === 'project' ? ($editItem['title'] ?? '') : '') ?>"></label>
            <label>Category<input name="category" maxlength="100" required placeholder="e.g. Branding" value="<?= h($editType === 'project' ? ($editItem['category'] ?? '') : '') ?>"></label>
            <label>Description<textarea name="description" rows="4" maxlength="5000" required><?= h($editType === 'project' ? ($editItem['description'] ?? '') : '') ?></textarea></label>
            <label>Artwork image (JPG, PNG or WebP; max 4 MB)<input name="image" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"></label>
            <?php if ($editType === 'project' && $editItem && $editItem['image_path']): ?><p class="current-image">Current image: <a href="<?= h($editItem['image_path']) ?>" target="_blank" rel="noopener noreferrer">View artwork ↗</a></p><?php endif; ?>
            <label class="checkbox-label"><input type="checkbox" name="is_demo" value="1" <?= !($editType === 'project' && $editItem) || (int) $editItem['is_demo'] ? 'checked' : '' ?>> Clearly label this as a sample/demo concept</label>
            <label class="checkbox-label"><input type="checkbox" name="is_published" value="1" <?= $editType === 'project' && $editItem && (int) $editItem['is_published'] ? 'checked' : '' ?>> Publish on the website</label>
            <button class="admin-button" type="submit">Save project <span aria-hidden="true">↗</span></button>
        </form>
    </div>
</section>

<section class="admin-section" id="testimonials">
    <div class="admin-section-heading"><div><p class="admin-eyebrow">WORDS FROM CLIENTS</p><h2>Testimonials</h2></div><a class="small-button" href="/admin/dashboard.php#testimonials">+ New testimonial</a></div>
    <p class="admin-hint">Only publish genuine client feedback shared with permission. The public section stays hidden when no testimonial is published.</p>
    <div class="manager-layout">
        <div class="managed-list"><?php foreach ($testimonials as $testimonial): ?>
            <article class="managed-item"><div><strong><?= h($testimonial['client_name']) ?></strong><p><?= h(strlen($testimonial['quote']) > 180 ? substr($testimonial['quote'], 0, 177) . '...' : $testimonial['quote']) ?></p><span class="pill <?= (int) $testimonial['is_published'] ? 'pill-green' : '' ?>"><?= (int) $testimonial['is_published'] ? 'Published' : 'Hidden' ?></span></div><div class="item-actions"><a class="small-button" href="/admin/dashboard.php?edit=testimonial&id=<?= (int) $testimonial['id'] ?>#testimonial-form">Edit</a><form action="/admin/action.php" method="post" data-confirm="Delete this testimonial?"><input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="delete_testimonial"><input type="hidden" name="id" value="<?= (int) $testimonial['id'] ?>"><button class="small-button button-danger" type="submit">Delete</button></form></div></article>
        <?php endforeach; if ($testimonials === []): ?><p class="admin-empty">No testimonials yet. The public section will remain hidden until a genuine testimonial is published.</p><?php endif; ?></div>
        <form class="editor-card" id="testimonial-form" action="/admin/action.php" method="post">
            <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="save_testimonial"><input type="hidden" name="id" value="<?= (int) ($editType === 'testimonial' ? ($editItem['id'] ?? 0) : 0) ?>">
            <h3><?= $editType === 'testimonial' && $editItem ? 'Edit testimonial' : 'Add a testimonial' ?></h3>
            <label>Client name<input name="client_name" maxlength="120" required value="<?= h($editType === 'testimonial' ? ($editItem['client_name'] ?? '') : '') ?>"></label>
            <div class="editor-row"><label>Role<input name="role" maxlength="120" value="<?= h($editType === 'testimonial' ? ($editItem['role'] ?? '') : '') ?>"></label><label>Company<input name="company" maxlength="160" value="<?= h($editType === 'testimonial' ? ($editItem['company'] ?? '') : '') ?>"></label></div>
            <label>Genuine feedback<textarea name="quote" rows="5" maxlength="5000" required><?= h($editType === 'testimonial' ? ($editItem['quote'] ?? '') : '') ?></textarea></label>
            <label class="checkbox-label"><input type="checkbox" name="is_published" value="1" <?= $editType === 'testimonial' && $editItem && (int) $editItem['is_published'] ? 'checked' : '' ?>> Publish this testimonial</label>
            <button class="admin-button" type="submit">Save testimonial <span aria-hidden="true">↗</span></button>
        </form>
    </div>
</section>
<section class="admin-section" id="account">
    <div class="admin-section-heading">
        <div><p class="admin-eyebrow">ACCOUNT SECURITY</p><h2>Change password</h2></div>
    </div>
    <p class="admin-hint">Choose a unique password with at least 12 characters. For account recovery when you cannot sign in, run <code>php bin/create-admin.php --reset</code> from the project directory.</p>
    <form class="editor-card account-password-form" action="/admin/action.php" method="post">
        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="change_password">
        <label>Current password<input type="password" name="current_password" autocomplete="current-password" required></label>
        <label>New password<input type="password" name="new_password" autocomplete="new-password" minlength="12" required></label>
        <label>Confirm new password<input type="password" name="confirm_password" autocomplete="new-password" minlength="12" required></label>
        <button class="admin-button" type="submit">Update password <span aria-hidden="true">↗</span></button>
    </form>
</section>
<?php admin_footer(); ?>
