<?php
require_once __DIR__ . '/../includes/auth.php';
$uID = requireLogin();
require __DIR__ . '/../includes/index-db.php';

try {
    require __DIR__ . '/../includes/connect-db.php';
    $items = getItems($db, $uID);
    $categories = getCategories($db);
    $locations  = getLocations($db);
} catch (RuntimeException $error) {
    error_log('Pantry Buddy database error: ' . $error->getMessage());
    http_response_code(500);
    exit('Database request failed.');
}

$today      = date('Y-m-d');
$three_days = date('Y-m-d', strtotime('+3 days'));
$search = strtolower(trim($_GET['search'] ?? ''));
$category_filter = $_GET['category'] ?? '';
$location_filter = $_GET['location'] ?? '';
$expiration_filter = $_GET['expiration'] ?? '';
$sort = $_GET['sort'] ?? 'expiration_asc';
$filtered_items = array_filter($items, function ($item) use (
    $search,
    $category_filter,
    $location_filter,
    $expiration_filter
) {
    if ($search !== '' && strpos(strtolower($item['name']), $search) === false) {
        return false;
    }

    if ($category_filter !== '' && $item['category'] !== $category_filter) {
        return false;
    }

    if ($location_filter !== '' && $item['location'] !== $location_filter) {
        return false;
    }

    $today = date('Y-m-d');
    $three_days = date('Y-m-d', strtotime('+3 days'));
    $expiration = $item['expiration_date'];

    if ($expiration_filter === 'soon' &&
        ($expiration < $today || $expiration > $three_days)) {
        return false;
    }

    if ($expiration_filter === 'expired' && $expiration >= $today) {
        return false;
    }

    if ($expiration_filter === 'fresh' && $expiration <= $three_days) {
        return false;
    }

    return true;
});
usort($filtered_items, function ($a, $b) use ($sort) {
    switch ($sort) {
        case 'expiration_desc':
            return strcmp($b['expiration_date'], $a['expiration_date']);

        case 'name_asc':
            return strcmp($a['name'], $b['name']);

        case 'name_desc':
            return strcmp($b['name'], $a['name']);

        case 'category':
            return strcmp($a['category'], $b['category']);

        case 'location':
            return strcmp($a['location'], $b['location']);

        case 'expiration_asc':
        default:
            return strcmp($a['expiration_date'], $b['expiration_date']);
    }
});

function escape_html($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
function expiration_status($expiration) {
    $today = date('Y-m-d');
    $three_days = date('Y-m-d', strtotime('+3 days'));

    if ($expiration < $today) {
        return 'expired';
    }

    if ($expiration <= $three_days) {
        return 'soon';
    }

    return 'fresh';
}
$stats = [
    'total_items' => count($items),
    'expiring_soon' => 0,
    'expired_items' => 0,
    'favorites' => 0,
];
foreach ($items as $item) {
    $status = expiration_status($item['expiration_date']);
    $stats['expiring_soon'] += (int) ($status === 'soon');
    $stats['expired_items'] += (int) ($status === 'expired');
    $stats['favorites'] += (int) !empty($item['favorite']);
}

$pageTitle = 'Inventory Dashboard';
require __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">

    <?php if (!empty($_SESSION['flash'])): ?>
    <div class="alert alert-<?= escape_html($_SESSION['flash']['type']) ?> alert-dismissible fade show">
        <?= escape_html($_SESSION['flash']['text']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <?php unset($_SESSION['flash']); ?>
    <?php endif; ?>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="dashboard-title">Pantry Dashboard</h1>
            <p class="text-muted mb-0">
                Manage your food inventory and reduce food waste.
            </p>
        </div>

        <div class="d-flex align-items-center gap-2 ms-auto">
            <button type="button" class="btn btn-outline-success"
                    data-bs-toggle="modal" data-bs-target="#consumeModal"
                <?= empty($items) ? 'disabled' : '' ?>>
                Log Consumption
            </button>
            <button type="button" class="btn btn-success"
                    data-bs-toggle="modal" data-bs-target="#itemModal" data-mode="add">
                + Add Food
            </button>
        </div>
    </div>

    <!-- Statistics -->
    <div class="row g-3 mb-4">

        <div class="col-md-3">
            <div class="card stat-card">
                <div class="card-body">
                    <p class="text-muted mb-1">Total Items</p>
                    <h2 class="fw-bold">
                        <?= escape_html($stats['total_items']) ?>
                    </h2>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card stat-card border-start border-warning border-4">
                <div class="card-body">
                    <p class="text-muted mb-1">Expiring Soon</p>
                    <h2 class="fw-bold text-warning">
                        <?= escape_html($stats['expiring_soon']) ?>
                    </h2>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card stat-card border-start border-danger border-4">
                <div class="card-body">
                    <p class="text-muted mb-1">Expired Items</p>
                    <h2 class="fw-bold text-danger">
                        <?= escape_html($stats['expired_items']) ?>
                    </h2>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card stat-card border-start border-success border-4">
                <div class="card-body">
                    <p class="text-muted mb-1">Favorites</p>
                    <h2 class="fw-bold text-success">
                        <?= escape_html($stats['favorites']) ?>
                    </h2>
                </div>
            </div>
        </div>

    </div>

    <!-- Search and filters -->
    <div class="card inventory-card mb-4">
        <div class="card-body">

            <form method="GET" action="inventory.php">

                <div class="row g-3">

                    <div class="col-md-3">
                        <label class="form-label">Search Food</label>
                        <input
                            type="text"
                            name="search"
                            class="form-control"
                            placeholder="Search inventory..."
                            value="<?= escape_html($_GET['search'] ?? '') ?>"
                        >
                    </div>

                    <div class="col-md-2">
                        <label class="form-label">Category</label>
                        <select name="category" class="form-select">
                            <option value="">All Categories</option>

                            <?php foreach ($categories as $category): ?>
                                <option
                                    value="<?= escape_html($category) ?>"
                                    <?= $category_filter === $category
                                        ? 'selected' : '' ?>
                                >
                                    <?= escape_html($category) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label">Location</label>
                        <select name="location" class="form-select">
                            <option value="">All Locations</option>

                            <?php foreach ($locations as $location): ?>
                                <option
                                    value="<?= escape_html($location) ?>"
                                    <?= $location_filter === $location
                                        ? 'selected' : '' ?>
                                >
                                    <?= escape_html($location) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label">Expiration</label>
                        <select name="expiration" class="form-select">
                            <option value="">All Items</option>
                            <option value="soon"
                                <?= $expiration_filter === 'soon'
                                    ? 'selected' : '' ?>>
                                Expiring Soon
                            </option>
                            <option value="expired"
                                <?= $expiration_filter === 'expired'
                                    ? 'selected' : '' ?>>
                                Expired
                            </option>
                            <option value="fresh"
                                <?= $expiration_filter === 'fresh'
                                    ? 'selected' : '' ?>>
                                Not Expiring Soon
                            </option>
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label">Sort By</label>
                        <select name="sort" class="form-select">
                            <option value="expiration_asc"
                                <?= $sort === 'expiration_asc'
                                    ? 'selected' : '' ?>>
                                Expiration (Soonest)
                            </option>
                            <option value="expiration_desc"
                                <?= $sort === 'expiration_desc'
                                    ? 'selected' : '' ?>>
                                Expiration (Latest)
                            </option>
                            <option value="name_asc"
                                <?= $sort === 'name_asc'
                                    ? 'selected' : '' ?>>
                                Name (A-Z)
                            </option>
                            <option value="name_desc"
                                <?= $sort === 'name_desc'
                                    ? 'selected' : '' ?>>
                                Name (Z-A)
                            </option>
                            <option value="category"
                                <?= $sort === 'category'
                                    ? 'selected' : '' ?>>
                                Category
                            </option>
                            <option value="location"
                                <?= $sort === 'location'
                                    ? 'selected' : '' ?>>
                                Location
                            </option>
                        </select>
                    </div>

                    <div class="col-12">
                        <button class="btn btn-success" type="submit">
                            Apply Filters
                        </button>

                        <a href="inventory.php" class="btn btn-outline-secondary">
                            Clear Filters
                        </a>
                    </div>

                </div>

            </form>

        </div>
    </div>

    <!-- Inventory -->
    <div class="card inventory-card">

        <div class="card-header bg-white py-3">
            <h5 class="mb-0 fw-bold">My Inventory</h5>
        </div>

        <div class="table-responsive">

            <table class="table table-hover align-middle mb-0">

                <thead class="table-light">
                    <tr>
                        <th>Food Name</th>
                        <th>Category</th>
                        <th>Location</th>
                        <th>Quantity</th>
                        <th>Purchase Date</th>
                        <th>Expiration Date</th>
                        <th>Favorite</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (empty($filtered_items)): ?>

                    <tr>
                        <td colspan="8" class="text-center py-4 text-muted">
                            No items match your filters.
                        </td>
                    </tr>

                <?php else: ?>

                    <?php foreach ($filtered_items as $item): ?>

                        <?php
                        $status = expiration_status($item['expiration_date']);

                        $row_class = match ($status) {
                            'expired' => 'expired-row',
                            'soon' => 'soon-row',
                            default => 'fresh-row'
                        };
                        ?>

                        <tr class="<?= $row_class ?>">

                            <td class="fw-semibold">
                                <?= escape_html($item['name']) ?>
                            </td>

                            <td><?= escape_html($item['category']) ?></td>

                            <td><?= escape_html($item['location']) ?></td>

                            <td>
                                <?= escape_html($item['amount']) ?>
                                <?= escape_html($item['unit']) ?>
                            </td>

                            <td>
                                <?= escape_html($item['purchase_date']) ?>
                            </td>

                            <td>
                                <?= escape_html($item['expiration_date']) ?>

                                <?php if ($status === 'expired'): ?>
                                    <span class="badge bg-danger ms-1">
                                        Expired
                                    </span>
                                <?php elseif ($status === 'soon'): ?>
                                    <span class="badge bg-warning text-dark ms-1">
                                        Expiring Soon
                                    </span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <?php if ($item['favorite']): ?>
                                    <span class="favorite">♥</span>
                                <?php else: ?>
                                    <span class="text-muted">☆</span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <button type="button" class="btn btn-sm btn-outline-primary"
                                    data-bs-toggle="modal" data-bs-target="#itemModal"
                                    data-mode="edit"
                                    data-id="<?= (int)$item['id'] ?>"
                                    data-name="<?= escape_html($item['name']) ?>"
                                    data-category="<?= escape_html($item['category']) ?>"
                                    data-location="<?= escape_html($item['location']) ?>"
                                    data-amount="<?= escape_html($item['amount']) ?>"
                                    data-unit="<?= escape_html($item['unit']) ?>"
                                    data-purchase="<?= escape_html($item['purchase_date']) ?>"
                                    data-expiration="<?= escape_html($item['expiration_date']) ?>"
                                    data-favorite="<?= $item['favorite'] ? '1' : '0' ?>">
                                    Edit
                                </button>

                                <!-- TODO: Connect to Delete Food functionality -->
                                <form method="POST" action="delete_food.php" class="d-inline"
                                        onsubmit="return confirm('Delete this item?');">
                                    <input type="hidden" name="csrf" value="<?= escape_html($_SESSION['csrf']) ?>">
                                    <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                </form>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

                </tbody>

            </table>

        </div>
    </div>

</div>

<div class="modal fade" id="itemModal" tabindex="-1" aria-labelledby="itemModalTitle"
     aria-hidden="true" data-today="<?= escape_html($today) ?>">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="add_food.php" id="itemForm" class="modal-content">
            <input type="hidden" name="csrf" value="<?= escape_html($_SESSION['csrf']) ?>">
            <input type="hidden" name="id" id="itemId">

            <div class="modal-header">
                <h5 class="modal-title" id="itemModalTitle">Add Food</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label" for="itemName">Food Name</label>
                    <input type="text" name="name" id="itemName" class="form-control" maxlength="100" required>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <label class="form-label" for="itemCategory">Category</label>
                        <select name="category" id="itemCategory" class="form-select" required>
                            <option value="">Choose...</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?= escape_html($category) ?>"><?= escape_html($category) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label" for="itemLocation">Location</label>
                        <select name="location" id="itemLocation" class="form-select" required>
                            <option value="">Choose...</option>
                            <?php foreach ($locations as $location): ?>
                                <option value="<?= escape_html($location) ?>"><?= escape_html($location) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <label class="form-label" for="itemAmount">Amount</label>
                        <input type="number" name="amount" id="itemAmount" class="form-control"
                               min="0.01" step="any" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label" for="itemUnit">Unit</label>
                        <input type="text" name="unit" id="itemUnit" class="form-control"
                               maxlength="20" placeholder="lbs, oz, pieces..." required>
                    </div>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <label class="form-label" for="itemPurchase">Purchase Date</label>
                        <input type="date" name="purchase_date" id="itemPurchase" class="form-control" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label" for="itemExpiration">Expiration Date</label>
                        <input type="date" name="expiration_date" id="itemExpiration" class="form-control" required>
                    </div>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="favorite" value="1" id="itemFavorite">
                    <label class="form-check-label" for="itemFavorite">Favorite</label>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-success" id="itemSubmit">Add Food</button>
            </div>
        </form>
    </div>
</div>
<?php
$consume_options = $items;
usort($consume_options, fn($a, $b) => strcasecmp($a['name'], $b['name']));
?>
<div class="modal fade" id="consumeModal" tabindex="-1" aria-labelledby="consumeModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="consume_food.php" class="modal-content">
            <input type="hidden" name="csrf" value="<?= escape_html($_SESSION['csrf']) ?>">

            <div class="modal-header">
                <h5 class="modal-title" id="consumeModalTitle">Log Consumption</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label" for="consumeItem">Food</label>
                    <select name="id" id="consumeItem" class="form-select" required>
                        <option value="">Choose from your pantry...</option>
                        <?php foreach ($consume_options as $opt): ?>
                            <option value="<?= (int)$opt['id'] ?>"
                                    data-amount="<?= escape_html($opt['amount']) ?>"
                                    data-unit="<?= escape_html($opt['unit']) ?>">
                                <?= escape_html($opt['name']) ?>
                                (<?= escape_html((float)$opt['amount']) ?> <?= escape_html($opt['unit']) ?> left)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="consumeAmount">Amount used</label>
                    <div class="input-group">
                        <input type="number" name="amount" id="consumeAmount" class="form-control"
                               min="0.01" step="any" required>
                        <span class="input-group-text" id="consumeUnit">unit</span>
                    </div>
                </div>
                <div class="mb-1">
                    <label class="form-label" for="consumeType">Usage Type</label>
                    <select name="type" id="consumeType" class="form-select" required>
                        <option value="eaten">Eaten</option>
                        <option value="wasted">Wasted</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-success">Log</button>
            </div>
        </form>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
const itemModal = document.getElementById('itemModal');
itemModal.addEventListener('show.bs.modal', (event) => {
    const d = event.relatedTarget.dataset;
    const edit = d.mode === 'edit';

    document.getElementById('itemForm').action = edit ? 'edit_food.php' : 'add_food.php';
    document.getElementById('itemModalTitle').textContent = edit ? 'Edit Food' : 'Add Food';
    document.getElementById('itemSubmit').textContent = edit ? 'Save Changes' : 'Add Food';

    document.getElementById('itemId').value         = edit ? d.id : '';
    document.getElementById('itemName').value       = edit ? d.name : '';
    document.getElementById('itemCategory').value   = edit ? d.category : '';
    document.getElementById('itemLocation').value   = edit ? d.location : '';
    document.getElementById('itemAmount').value     = edit ? d.amount : '';
    document.getElementById('itemUnit').value       = edit ? d.unit : '';
    document.getElementById('itemPurchase').value   = edit ? d.purchase : itemModal.dataset.today;
    document.getElementById('itemExpiration').value = edit ? d.expiration : '';
    document.getElementById('itemFavorite').checked = edit && d.favorite === '1';
});
const consumeItem = document.getElementById('consumeItem');
consumeItem.addEventListener('change', () => {
    const opt = consumeItem.selectedOptions[0];
    const amount = document.getElementById('consumeAmount');
    document.getElementById('consumeUnit').textContent = opt.dataset.unit || 'unit';
    amount.max = opt.dataset.amount || '';
    amount.value = '';
});
</script>

<footer class="text-center text-muted py-4">
    Pantry Buddy &copy; <?= date('Y') ?>
</footer>

</body>
</html>
