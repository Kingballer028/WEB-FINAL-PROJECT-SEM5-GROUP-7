<?php
$inAdmin = true;
require_once __DIR__ . '/../config.php';

require_admin($pdo);

$pageTitle = 'Manage Learning Resources';
$currentUser = current_user($pdo);

// Allowed file types for upload
$allowedMimes = [
    'application/pdf',
    'application/msword',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'application/vnd.ms-excel',
    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    'application/vnd.ms-powerpoint',
    'application/vnd.openxmlformats-officedocument.presentationml.presentation',
    'application/zip',
    'text/plain',
    'text/html',
    'text/css',
    'text/csv',
    'image/jpeg',
    'image/png',
    'image/gif',
    'image/webp',
    'image/svg+xml',
    'video/mp4',
    'video/webm',
    'video/quicktime',
    'audio/mpeg',
    'audio/wav',
    'application/json',
    'application/xml',
];
$maxFileSize = 50 * 1024 * 1024; // 50 MB
$uploadDir   = __DIR__ . '/../assets/resources/';

// Handle Resource Creation & Deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'create_resource') {
        $title        = trim($_POST['title'] ?? '');
        $category     = trim($_POST['category'] ?? 'General');
        $resourceType = trim($_POST['resource_type'] ?? 'guide');
        $link         = trim($_POST['external_link'] ?? '');
        $description  = trim($_POST['description'] ?? '');
        $filePath     = null;

        // Check if a file was uploaded
        $hasFile = isset($_FILES['resource_file']) && $_FILES['resource_file']['error'] !== UPLOAD_ERR_NO_FILE;

        if (empty($title)) {
            set_flash('error', 'Title is required.');
        } elseif (!$hasFile && empty($link)) {
            set_flash('error', 'Please either upload a file or provide a URL link.');
        } else {
            // Handle file upload
            if ($hasFile) {
                $file = $_FILES['resource_file'];

                if ($file['error'] !== UPLOAD_ERR_OK) {
                    $uploadErrors = [
                        UPLOAD_ERR_INI_SIZE   => 'File exceeds the server upload limit.',
                        UPLOAD_ERR_FORM_SIZE  => 'File exceeds the form size limit.',
                        UPLOAD_ERR_PARTIAL    => 'File was only partially uploaded.',
                        UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder on server.',
                        UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk.',
                    ];
                    $errMsg = $uploadErrors[$file['error']] ?? 'Unknown upload error.';
                    set_flash('error', 'Upload failed: ' . $errMsg);
                    redirect('resources.php');
                }

                // Validate MIME type
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $detectedMime = $finfo->file($file['tmp_name']);
                if (!in_array($detectedMime, $allowedMimes, true)) {
                    set_flash('error', 'File type not allowed (' . htmlspecialchars($detectedMime) . '). Allowed: PDF, Word, Excel, PowerPoint, images, videos, audio, text, ZIP.');
                    redirect('resources.php');
                }

                // Validate file size
                if ($file['size'] > $maxFileSize) {
                    set_flash('error', 'File is too large. Maximum size is 50 MB.');
                    redirect('resources.php');
                }

                // Generate safe filename
                $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                $safeName = time() . '_' . preg_replace('/[^a-zA-Z0-9_\-]/', '_', pathinfo($file['name'], PATHINFO_FILENAME)) . '.' . $ext;
                $destPath = $uploadDir . $safeName;

                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }

                if (move_uploaded_file($file['tmp_name'], $destPath)) {
                    $filePath = 'assets/resources/' . $safeName;
                } else {
                    set_flash('error', 'Failed to save uploaded file.');
                    redirect('resources.php');
                }
            }

            try {
                $stmt = $pdo->prepare(
                    "INSERT INTO resources (title, category, resource_type, external_link, file_path, description, created_by)
                     VALUES (?, ?, ?, ?, ?, ?, ?)"
                );
                $stmt->execute([
                    $title,
                    $category,
                    $resourceType,
                    $link ?: null,
                    $filePath,
                    $description,
                    $currentUser['id']
                ]);
                set_flash('success', 'New learning material added successfully!');
            } catch (PDOException $e) {
                set_flash('error', 'Error: ' . $e->getMessage());
            }
        }
        redirect('resources.php');
    } elseif ($_POST['action'] === 'delete_resource') {
        $resId = (int)($_POST['resource_id'] ?? 0);
        try {
            // Delete the uploaded file if it exists
            $stmt = $pdo->prepare("SELECT file_path FROM resources WHERE id = ?");
            $stmt->execute([$resId]);
            $row = $stmt->fetch();
            if ($row && !empty($row['file_path'])) {
                $fullPath = __DIR__ . '/../' . $row['file_path'];
                if (file_exists($fullPath)) {
                    unlink($fullPath);
                }
            }

            $stmt = $pdo->prepare("DELETE FROM resources WHERE id = ?");
            $stmt->execute([$resId]);
            set_flash('info', 'Resource deleted from library.');
        } catch (PDOException $e) {
            set_flash('error', 'Error: ' . $e->getMessage());
        }
        redirect('resources.php');
    }
}

// Fetch all resources
$resources = [];
try {
    $resources = $pdo->query("SELECT * FROM resources ORDER BY id DESC")->fetchAll();
} catch (PDOException $e) {}

require_once __DIR__ . '/../includes/header.php';
?>

<main class="container">
    <div class="page-header" style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 15px;">
        <div>
            <p class="eyebrow">CURRICULUM REPOSITORY</p>
            <h1>Manage Learning Materials</h1>
            <p>Upload files (PDF, Word, videos, images) or add external links to tutorials and guides.</p>
        </div>
        <a href="index.php" class="button button-small button-secondary">&larr; Back to Admin Overview</a>
    </div>

    <!-- ADMIN SUB-BAR -->
    <div class="filter-bar" style="margin-bottom: 25px;">
        <a href="index.php" class="filter-chip">&#9881; Overview</a>
        <a href="users.php" class="filter-chip">&#128101; Manage Users</a>
        <a href="events.php" class="filter-chip">&#128197; Manage Workshops</a>
        <a href="resources.php" class="filter-chip active">&#128218; Manage Resources (<?= count($resources) ?>)</a>
        <a href="reports.php" class="filter-chip">&#128202; Reports &amp; Analytics</a>
    </div>

    <div class="dashboard-grid">
        <!-- RESOURCES LIST -->
        <div class="card">
            <div class="card-header" style="flex-wrap: wrap; gap: 10px;">
                <h2>All Curated Resources</h2>
                <input type="text" id="adminResourceSearch" placeholder="&#128269; Quick search resources..." style="padding: 6px 12px; font-size: 12.5px; border: 1px solid var(--border); border-radius: var(--radius-sm); width: 220px;">
            </div>

            <div class="admin-table-container">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Resource</th>
                            <th>Category</th>
                            <th>Type</th>
                            <th>Source</th>
                            <th>Added</th>
                            <th style="text-align: right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($resources)): ?>
                            <?php foreach ($resources as $r): ?>
                                <tr>
                                    <td>
                                        <strong><?= escape($r['title']) ?></strong>
                                    </td>
                                    <td><span class="role-badge role-mentor"><?= escape($r['category']) ?></span></td>
                                    <td><span class="resource-type-pill"><?= escape($r['resource_type']) ?></span></td>
                                    <td>
                                        <?php if (!empty($r['file_path'])): ?>
                                            <a href="../<?= escape($r['file_path']) ?>" target="_blank" style="font-size: 11.5px; color: var(--success); font-weight: 700;">
                                                &#128206; Uploaded File
                                            </a>
                                        <?php elseif (!empty($r['external_link'])): ?>
                                            <a href="<?= escape($r['external_link']) ?>" target="_blank" style="font-size: 11.5px; color: var(--purple);">
                                                &#128279; <?= escape(substr($r['external_link'], 0, 30)) ?>...
                                            </a>
                                        <?php else: ?>
                                            <span style="color: var(--muted); font-size: 11.5px;">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><small><?= date('M d, Y', strtotime($r['created_at'])) ?></small></td>
                                    <td style="text-align: right;">
                                        <form method="POST" action="resources.php" style="margin: 0; display: inline-block;" onsubmit="return confirm('Delete this resource?');">
                                            <input type="hidden" name="action" value="delete_resource">
                                            <input type="hidden" name="resource_id" value="<?= (int)$r['id'] ?>">
                                            <button type="submit" class="button button-small button-danger" style="font-size: 11px; padding: 4px 8px;">
                                                Delete
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ADD RESOURCE FORM -->
        <div class="card">
            <div class="card-header">
                <h2>&#43; Add Learning Material</h2>
            </div>

            <form method="POST" action="resources.php" enctype="multipart/form-data">
                <input type="hidden" name="action" value="create_resource">

                <div class="form-group">
                    <label for="title">Title</label>
                    <input type="text" id="title" name="title" placeholder="e.g. Django ORM Cheat Sheet" required>
                </div>

                <div class="form-group">
                    <label for="category">Category</label>
                    <input type="text" id="category" name="category" placeholder="e.g. Django, Python, Security, Frontend" required>
                </div>

                <div class="form-group">
                    <label for="resource_type">Material Type</label>
                    <select id="resource_type" name="resource_type">
                        <option value="guide">Guide</option>
                        <option value="tutorial">Tutorial</option>
                        <option value="template">Code Template</option>
                        <option value="video">Video</option>
                        <option value="pdf">PDF Document</option>
                        <option value="image">Image</option>
                        <option value="document">Document (Word / Excel / PPT)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="resource_file">Upload File <span style="color: var(--muted); font-weight: normal;">(PDF, Word, Excel, PPT, images, videos, audio, ZIP — max 50 MB)</span></label>
                    <input type="file" id="resource_file" name="resource_file" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.csv,.html,.css,.json,.xml,.zip,.jpg,.jpeg,.png,.gif,.webp,.svg,.mp4,.webm,.mov,.mp3,.wav" style="padding: 10px; border: 2px dashed var(--border); border-radius: var(--radius-sm); background: var(--lavender-light); cursor: pointer;">
                    <small style="color: var(--muted); display: block; margin-top: 4px;">Selected file will be uploaded to the server. Leave empty if providing a URL instead.</small>
                </div>

                <div class="form-group">
                    <label for="external_link">Or Paste External URL / Link <span style="color: var(--muted); font-weight: normal;">(optional if file uploaded)</span></label>
                    <input type="url" id="external_link" name="external_link" placeholder="https://...">
                </div>

                <div class="form-group">
                    <label for="description">Short Summary</label>
                    <textarea id="description" name="description" rows="3" placeholder="Explain what students will learn from this resource..."></textarea>
                </div>

                <button type="submit" class="button button-full button-large">
                    Save to Library &rarr;
                </button>
            </form>
        </div>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('adminResourceSearch');
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const query = this.value.toLowerCase().trim();
            const rows = document.querySelectorAll('.card .admin-table tbody tr');
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(query) ? '' : 'none';
            });
        });
    }

    // Show filename when file is selected
    const fileInput = document.getElementById('resource_file');
    if (fileInput) {
        fileInput.addEventListener('change', function() {
            if (this.files.length > 0) {
                var sizeMB = (this.files[0].size / (1024 * 1024)).toFixed(2);
                this.nextElementSibling.textContent = 'Selected: ' + this.files[0].name + ' (' + sizeMB + ' MB)';
            }
        });
    }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
