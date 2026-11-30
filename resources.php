<?php
require_once 'config.php';

$pageTitle = 'Learning Resources';
$currentUser = current_user($pdo);

$searchQuery    = trim($_GET['search'] ?? '');
$filterCategory = trim($_GET['category'] ?? '');

$resources = [];
try {
    $sql = "SELECT r.*, u.full_name as author_name 
            FROM resources r
            LEFT JOIN users u ON r.created_by = u.id
            WHERE 1=1";
    $params = [];

    if ($searchQuery !== '') {
        $sql .= " AND (r.title LIKE ? OR r.description LIKE ?)";
        $params[] = "%{$searchQuery}%";
        $params[] = "%{$searchQuery}%";
    }

    if ($filterCategory !== '') {
        $sql .= " AND r.category = ?";
        $params[] = $filterCategory;
    }

    $sql .= " ORDER BY r.id DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $resources = $stmt->fetchAll();
} catch (PDOException $e) {}

// Fetch categories
$categories = [];
try {
    $categories = $pdo->query("SELECT DISTINCT category FROM resources ORDER BY category ASC")->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {}

require_once 'includes/header.php';
?>

<main class="container">
    <div class="page-header" style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 15px;">
        <div>
            <p class="eyebrow">CURRICULUM & SELF-PACED STUDY</p>
            <h1>Resources & Learning Materials</h1>
            <p>Access downloadable documentation, coding cheat sheets, and hands-on video tutorials.</p>
        </div>
        <?php if ($currentUser && $currentUser['role'] === 'admin'): ?>
            <a href="admin/resources.php" class="button button-small">&#43; Add Resource</a>
        <?php endif; ?>
    </div>

    <!-- SEARCH & CATEGORY FILTER -->
    <div class="card" style="margin-bottom: 24px; padding: 18px 24px;">
        <form method="GET" action="resources.php" style="display: flex; gap: 12px; flex-wrap: wrap; align-items: center;">
            <input type="text" id="resourceSearchInput" name="search" value="<?= escape($searchQuery) ?>" placeholder="&#128269; Live search resources by keyword (e.g. Django, Git, SQL, Python)..." style="flex: 1; min-width: 250px;">
            <?php if ($filterCategory !== ''): ?>
                <input type="hidden" name="category" value="<?= escape($filterCategory) ?>">
            <?php endif; ?>
            <button type="submit" class="button button-small">&#128269; Search</button>
            <?php if ($searchQuery !== '' || $filterCategory !== ''): ?>
                <a href="resources.php" class="button button-small button-secondary">Clear</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="filter-bar">
        <a href="resources.php<?= $searchQuery !== '' ? '?search=' . urlencode($searchQuery) : '' ?>" class="filter-chip <?= ($filterCategory === '') ? 'active' : '' ?>">All Topics</a>
        <?php foreach ($categories as $cat): ?>
            <a href="resources.php?category=<?= urlencode($cat) ?><?= $searchQuery !== '' ? '&search=' . urlencode($searchQuery) : '' ?>" class="filter-chip <?= ($filterCategory === $cat) ? 'active' : '' ?>">
                <?= escape($cat) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- RESOURCES GRID -->
    <div class="resources-grid">
        <?php if (!empty($resources)): ?>
            <?php foreach ($resources as $res): ?>
                <div class="resource-card">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <span class="resource-type-pill"><?= escape($res['resource_type']) ?></span>
                        <span style="font-size: 11.5px; font-weight: 700; color: var(--purple); background: var(--lavender); padding: 2px 8px; border-radius: 4px;">
                            <?= escape($res['category']) ?>
                        </span>
                    </div>

                    <h3><?= escape($res['title']) ?></h3>
                    <p><?= escape($res['description']) ?></p>

                    <div style="font-size: 12px; color: var(--muted); margin-top: auto; padding-top: 10px; border-top: 1px solid var(--border-light);">
                        Added: <?= date('M d, Y', strtotime($res['created_at'])) ?>
                    </div>

                    <?php
                    // Determine the resource link: uploaded file takes priority over external link
                    $resLink = '';
                    $resLabel = '&#128279; Open Learning Material &rarr;';
                    $isFile = false;

                    if (!empty($res['file_path'])) {
                        $resLink = escape($res['file_path']);
                        $isFile = true;
                        $ext = strtolower(pathinfo($res['file_path'], PATHINFO_EXTENSION));
                        if (in_array($ext, ['mp4', 'webm', 'mov'])) {
                            $resLabel = '&#127916; Watch Video &rarr;';
                        } elseif (in_array($ext, ['mp3', 'wav'])) {
                            $resLabel = '&#127925; Listen Audio &rarr;';
                        } elseif (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'])) {
                            $resLabel = '&#128444; View Image &rarr;';
                        } elseif ($ext === 'pdf') {
                            $resLabel = '&#128196; Open PDF &rarr;';
                        } elseif (in_array($ext, ['doc', 'docx'])) {
                            $resLabel = '&#128196; Download Document &rarr;';
                        } elseif (in_array($ext, ['xls', 'xlsx'])) {
                            $resLabel = '&#128202; Download Spreadsheet &rarr;';
                        } elseif (in_array($ext, ['ppt', 'pptx'])) {
                            $resLabel = '&#128218; Download Presentation &rarr;';
                        } elseif ($ext === 'zip') {
                            $resLabel = '&#128230; Download Archive &rarr;';
                        } else {
                            $resLabel = '&#128206; Download File &rarr;';
                        }
                    } elseif (!empty($res['external_link'])) {
                        $resLink = escape($res['external_link']);
                    }
                    ?>

                    <?php if (!empty($resLink)): ?>
                        <?php if ($isFile): ?>
                            <?php
                            $fileExt = strtolower(pathinfo($res['file_path'], PATHINFO_EXTENSION));
                            // Show inline preview for images
                            if (in_array($fileExt, ['jpg', 'jpeg', 'png', 'gif', 'webp'])): ?>
                                <div style="margin-top: 8px; text-align: center;">
                                    <img src="<?= $resLink ?>" alt="<?= escape($res['title']) ?>" style="max-width: 100%; max-height: 200px; border-radius: var(--radius-sm); border: 1px solid var(--border);">
                                </div>
                            <?php endif; ?>
                            <?php if (in_array($fileExt, ['mp4', 'webm'])): ?>
                                <div style="margin-top: 8px;">
                                    <video controls style="width: 100%; max-height: 200px; border-radius: var(--radius-sm);">
                                        <source src="<?= $resLink ?>" type="video/<?= $fileExt ?>">
                                        Your browser does not support the video tag.
                                    </video>
                                </div>
                            <?php endif; ?>
                            <a href="<?= $resLink ?>" target="_blank" download class="button button-small button-full" style="margin-top: 8px;">
                                <?= $resLabel ?>
                            </a>
                        <?php else: ?>
                            <a href="<?= $resLink ?>" target="_blank" rel="noopener noreferrer" class="button button-small button-full">
                                <?= $resLabel ?>
                            </a>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="card" style="grid-column: 1 / -1; text-align: center; padding: 40px;">
                <p>No resources found matching your search query.</p>
                <a href="resources.php" class="button button-small" style="margin-top: 10px;">Reset Filters</a>
            </div>
        <?php endif; ?>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const input = document.getElementById('resourceSearchInput');
    if (input) {
        input.addEventListener('input', function() {
            const query = this.value.toLowerCase().trim();
            const cards = document.querySelectorAll('.resource-card');
            cards.forEach(card => {
                const text = card.textContent.toLowerCase();
                card.style.display = text.includes(query) ? '' : 'none';
            });
        });
    }
});
</script>

<?php require_once 'includes/footer.php'; ?>
