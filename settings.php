<?php
// System Settings Page
$pageTitle = "System Settings";
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

// Require Admin level
Auth::requireAdmin();

$activeTab = $_GET['tab'] ?? 'rates';

try {
    $db = DB::getConnection();

    // ==========================================
    // POST ACTIONS PROCESSING
    // ==========================================
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
        $action = $_POST['action'];

        // A1. Update Rates Configuration
        if ($action === 'update_rates') {
            $ratesInput = $_POST['rates'] ?? [];
            
            $db->beginTransaction();
            $stmt = $db->prepare("UPDATE rates SET per_hour_fee = ? WHERE vehicle_type = ?");
            foreach ($ratesInput as $type => $fee) {
                $stmt->execute([(float)$fee, $type]);
            }
            $db->commit();
            
            $_SESSION['flash_success'] = "Hourly parking rates updated successfully.";
            header("Location: settings.php?tab=rates");
            exit;
        }

        // A2. Add New Parking Slot
        if ($action === 'add_slot') {
            $slotNumber = strtoupper(trim($_POST['slot_number'] ?? ''));
            $floor = trim($_POST['floor'] ?? '');
            $zone = trim($_POST['zone'] ?? '');
            $vehicleType = $_POST['vehicle_type'] ?? 'car';

            if (empty($slotNumber) || empty($floor) || empty($zone)) {
                $_SESSION['flash_error'] = "All slot fields are required.";
            } else {
                // Check duplicate slot number
                $check = $db->prepare("SELECT slot_id FROM slots WHERE slot_number = ?");
                $check->execute([$slotNumber]);
                if ($check->fetch()) {
                    $_SESSION['flash_error'] = "Slot number {$slotNumber} already exists.";
                } else {
                    $stmt = $db->prepare("INSERT INTO slots (slot_number, floor, zone, vehicle_type, status) VALUES (?, ?, ?, ?, 'free')");
                    $stmt->execute([$slotNumber, $floor, $zone, $vehicleType]);
                    $_SESSION['flash_success'] = "Slot {$slotNumber} created successfully.";
                }
            }
            header("Location: settings.php?tab=slots");
            exit;
        }

        // A3. Delete Parking Slot
        if ($action === 'delete_slot') {
            $slotId = (int)($_POST['slot_id'] ?? 0);
            
            if ($slotId > 0) {
                // Verify slot is not occupied before deletion
                $check = $db->prepare("SELECT status FROM slots WHERE slot_id = ?");
                $check->execute([$slotId]);
                $status = $check->fetchColumn();

                if ($status === 'occupied') {
                    $_SESSION['flash_error'] = "Cannot delete slot: It is currently occupied.";
                } else {
                    $stmt = $db->prepare("DELETE FROM slots WHERE slot_id = ?");
                    $stmt->execute([$slotId]);
                    $_SESSION['flash_success'] = "Parking slot deleted successfully.";
                }
            }
            header("Location: settings.php?tab=slots");
            exit;
        }

        // A4. Add New User System Account
        if ($action === 'add_user') {
            $name = trim($_POST['name'] ?? '');
            $username = trim($_POST['username'] ?? '');
            $role = $_POST['role'] ?? 'operator';
            $password = $_POST['password'] ?? '';

            if (empty($name) || empty($username) || empty($password)) {
                $_SESSION['flash_error'] = "All user fields are required.";
            } else {
                // Check duplicate username
                $check = $db->prepare("SELECT user_id FROM users WHERE username = ?");
                $check->execute([$username]);
                if ($check->fetch()) {
                    $_SESSION['flash_error'] = "Username '{$username}' already taken.";
                } else {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $db->prepare("INSERT INTO users (name, username, role, password_hash) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$name, $username, $role, $hash]);
                    $_SESSION['flash_success'] = "User account '{$name}' created successfully.";
                }
            }
            header("Location: settings.php?tab=users");
            exit;
        }

        // A5. Delete User System Account
        if ($action === 'delete_user') {
            $userId = (int)($_POST['user_id'] ?? 0);
            $currentUser = Auth::getCurrentUser();

            if ($userId === (int)$currentUser['id']) {
                $_SESSION['flash_error'] = "Self-deletion is forbidden.";
            } elseif ($userId > 0) {
                $stmt = $db->prepare("DELETE FROM users WHERE user_id = ?");
                $stmt->execute([$userId]);
                $_SESSION['flash_success'] = "User account deleted successfully.";
            }
            header("Location: settings.php?tab=users");
            exit;
        }
    }

    // ==========================================
    // GET VIEW QUERIES
    // ==========================================
    // 1. Fetch Rates
    $ratesStmt = $db->query("SELECT vehicle_type, per_hour_fee FROM rates");
    $rates = $ratesStmt->fetchAll(PDO::FETCH_KEY_PAIR);

    // 2. Fetch Slots
    $slotsStmt = $db->query("SELECT slot_id, slot_number, floor, zone, vehicle_type, status FROM slots ORDER BY slot_number ASC");
    $slots = $slotsStmt->fetchAll();

    // 3. Fetch Users
    $usersStmt = $db->query("SELECT user_id, name, username, role, created_at FROM users ORDER BY name ASC");
    $users = $usersStmt->fetchAll();

} catch (PDOException $e) {
    $_SESSION['flash_error'] = "Settings error: " . $e->getMessage();
    $rates = $slots = $users = [];
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">System Settings</h1>
        <p class="page-subtitle">Configure hourly pricing rates, control slot layouts, and manage accounts</p>
    </div>
</div>

<!-- Tabs selector navigation -->
<div class="widget-filters" style="margin-bottom: 24px; border-bottom: 1px solid var(--border-color); padding-bottom: 12px; gap: 8px;">
    <a href="settings.php?tab=rates" class="btn <?php echo $activeTab === 'rates' ? 'btn-primary' : ''; ?>" style="border-radius: 30px;">
        <i class="fa-solid fa-dollar-sign"></i> Hourly Rates
    </a>
    <a href="settings.php?tab=slots" class="btn <?php echo $activeTab === 'slots' ? 'btn-primary' : ''; ?>" style="border-radius: 30px;">
        <i class="fa-solid fa-square-parking"></i> Manage Slots
    </a>
    <a href="settings.php?tab=users" class="btn <?php echo $activeTab === 'users' ? 'btn-primary' : ''; ?>" style="border-radius: 30px;">
        <i class="fa-solid fa-users-gear"></i> User Accounts
    </a>
</div>

<!-- Tab panels -->
<?php if ($activeTab === 'rates'): ?>
    <!-- 1. Rates Configuration Pane -->
    <div class="card-widget" style="max-width: 500px;">
        <div class="widget-header">
            <h3 class="widget-title">Configure Parking Rates</h3>
        </div>
        <form action="settings.php" method="POST">
            <input type="hidden" name="action" value="update_rates">
            
            <div class="form-group">
                <label for="rate_car" class="form-label">Car / SUV Hourly Fee ($)</label>
                <input type="number" step="0.01" min="0" name="rates[car]" id="rate_car" class="form-control" value="<?php echo number_format($rates['car'] ?? 2.00, 2); ?>" required>
            </div>
            
            <div class="form-group">
                <label for="rate_bike" class="form-label">Motorcycle / Bicycle Hourly Fee ($)</label>
                <input type="number" step="0.01" min="0" name="rates[bike]" id="rate_bike" class="form-control" value="<?php echo number_format($rates['bike'] ?? 1.00, 2); ?>" required>
            </div>
            
            <div class="form-group" style="margin-bottom: 26px;">
                <label for="rate_truck" class="form-label">Heavy Truck / Bus Hourly Fee ($)</label>
                <input type="number" step="0.01" min="0" name="rates[truck]" id="rate_truck" class="form-control" value="<?php echo number_format($rates['truck'] ?? 5.00, 2); ?>" required>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; padding: 12px;">
                Save Changes
                <i class="fa-solid fa-save" style="margin-left: 6px;"></i>
            </button>
        </form>
    </div>

<?php elseif ($activeTab === 'slots'): ?>
    <!-- 2. Slots Layout Management -->
    <div class="dashboard-layout" style="grid-template-columns: 3fr 2fr;">
        <!-- Slots List Table -->
        <div class="card-widget">
            <div class="widget-header">
                <h3 class="widget-title">Active Parking Slots</h3>
            </div>
            <div class="table-responsive" style="max-height: 500px;">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Slot Code</th>
                            <th>Floor</th>
                            <th>Zone</th>
                            <th>Vehicle Type</th>
                            <th>Status</th>
                            <th style="text-align: right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($slots)): ?>
                            <tr>
                                <td colspan="6" style="text-align: center; color: var(--text-muted); padding: 20px;">No slots found.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($slots as $slot): ?>
                                <tr>
                                    <td style="font-family: 'Fira Code', monospace; font-weight: 600;"><?php echo htmlspecialchars($slot['slot_number']); ?></td>
                                    <td><?php echo htmlspecialchars($slot['floor']); ?></td>
                                    <td><?php echo htmlspecialchars($slot['zone']); ?></td>
                                    <td style="text-transform: capitalize;"><?php echo htmlspecialchars($slot['vehicle_type']); ?></td>
                                    <td>
                                        <span class="badge badge-<?php echo $slot['status']; ?>"><?php echo $slot['status']; ?></span>
                                    </td>
                                    <td style="text-align: right;">
                                        <form action="settings.php" method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete slot <?php echo $slot['slot_number']; ?>?')">
                                            <input type="hidden" name="action" value="delete_slot">
                                            <input type="hidden" name="slot_id" value="<?php echo $slot['slot_id']; ?>">
                                            <button type="submit" class="btn btn-danger" style="padding: 6px 12px; font-size: 12px;" <?php echo $slot['status'] === 'occupied' ? 'disabled' : ''; ?>>
                                                <i class="fa-solid fa-trash"></i>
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

        <!-- Add Slot Form -->
        <div class="card-widget">
            <div class="widget-header">
                <h3 class="widget-title">Create Parking Slot</h3>
            </div>
            <form action="settings.php" method="POST">
                <input type="hidden" name="action" value="add_slot">
                
                <div class="form-group">
                    <label for="slot_number" class="form-label">Slot Number (Unique Code)</label>
                    <input type="text" name="slot_number" id="slot_number" class="form-control" placeholder="e.g. A-111" style="text-transform: uppercase; font-family: 'Fira Code', monospace;" required>
                </div>

                <div class="form-group">
                    <label for="floor" class="form-label">Floor</label>
                    <select name="floor" id="floor" class="form-control" required>
                        <option value="Floor 1">Floor 1</option>
                        <option value="Floor 2">Floor 2</option>
                        <option value="Floor 3">Floor 3</option>
                        <option value="Floor 4">Floor 4</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="zone" class="form-label">Zone</label>
                    <select name="zone" id="zone" class="form-control" required>
                        <option value="Zone A">Zone A</option>
                        <option value="Zone B">Zone B</option>
                        <option value="Zone C">Zone C</option>
                        <option value="Zone D">Zone D</option>
                    </select>
                </div>

                <div class="form-group" style="margin-bottom: 26px;">
                    <label for="vehicle_type_slot" class="form-label">Supported Vehicle Type</label>
                    <select name="vehicle_type" id="vehicle_type_slot" class="form-control" required>
                        <option value="car">Car / SUV</option>
                        <option value="bike">Motorcycle / Bicycle</option>
                        <option value="truck">Heavy Truck / Bus</option>
                    </select>
                </div>

                <button type="submit" class="btn btn-success" style="width: 100%; padding: 12px;">
                    Create Slot
                    <i class="fa-solid fa-plus" style="margin-left: 6px;"></i>
                </button>
            </form>
        </div>
    </div>

<?php elseif ($activeTab === 'users'): ?>
    <!-- 3. User Accounts CRUD -->
    <div class="dashboard-layout" style="grid-template-columns: 3fr 2fr;">
        <!-- Users List Table -->
        <div class="card-widget">
            <div class="widget-header">
                <h3 class="widget-title">Active User Accounts</h3>
            </div>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Full Name</th>
                            <th>Username</th>
                            <th>System Role</th>
                            <th>Created At</th>
                            <th style="text-align: right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($user['name']); ?></strong></td>
                                <td><code style="font-family: 'Fira Code', monospace;"><?php echo htmlspecialchars($user['username']); ?></code></td>
                                <td style="text-transform: capitalize;">
                                    <span class="badge <?php echo $user['role'] === 'admin' ? 'badge-occupied' : 'badge-free'; ?>">
                                        <?php echo $user['role']; ?>
                                    </span>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                <td style="text-align: right;">
                                    <form action="settings.php" method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete user account <?php echo $user['name']; ?>?')">
                                        <input type="hidden" name="action" value="delete_user">
                                        <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                                        <button type="submit" class="btn btn-danger" style="padding: 6px 12px; font-size: 12px;" <?php echo (int)$user['user_id'] === (int)$currentUser['id'] ? 'disabled' : ''; ?>>
                                            <i class="fa-solid fa-user-xmark"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Add User Account Form -->
        <div class="card-widget">
            <div class="widget-header">
                <h3 class="widget-title">Create User Account</h3>
            </div>
            <form action="settings.php" method="POST">
                <input type="hidden" name="action" value="add_user">
                
                <div class="form-group">
                    <label for="user_name" class="form-label">Full Name</label>
                    <input type="text" name="name" id="user_name" class="form-control" placeholder="e.g. John Doe" required>
                </div>

                <div class="form-group">
                    <label for="user_username" class="form-label">Username</label>
                    <input type="text" name="username" id="user_username" class="form-control" placeholder="e.g. johndoe" required>
                </div>

                <div class="form-group">
                    <label for="user_password" class="form-label">Password</label>
                    <input type="password" name="password" id="user_password" class="form-control" placeholder="••••••••" required>
                </div>

                <div class="form-group" style="margin-bottom: 26px;">
                    <label for="user_role" class="form-label">System Role</label>
                    <select name="role" id="user_role" class="form-control" required>
                        <option value="operator">Operator (Gate Staff)</option>
                        <option value="admin">System Administrator</option>
                    </select>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 12px;">
                    Register User
                    <i class="fa-solid fa-user-plus" style="margin-left: 6px;"></i>
                </button>
            </form>
        </div>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
