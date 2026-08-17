<?php
// ==========================================
// MANAGE USERS – FloodMind Kelani
// ==========================================
session_start();

$host = "127.0.0.1";
$user = "root";
$pass = "";
$db   = "floodmind kelani";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

$profile = null;
if (isset($_SESSION['user_phone'])) {
    $stmt = $pdo->prepare("SELECT * FROM user_subscribers WHERE phone_number = ?");
    $stmt->execute([$_SESSION['user_phone']]);
    $profile = $stmt->fetch();
}

// Fetch all users
$users = $pdo->query("SELECT * FROM user_subscribers ORDER BY created_at DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users – FloodMind Kelani</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: #0f172a; color: #e2e8f0; font-family: 'Inter', system-ui, sans-serif; }
        .glass-panel {
            background: rgba(30, 41, 59, 0.7);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.06);
            box-shadow: 0 8px 32px rgba(0,0,0,0.4);
        }
        .table-dark-custom {
            background: transparent;
            color: #e2e8f0;
        }
        .table-dark-custom th {
            background: rgba(15, 23, 42, 0.8);
            color: #94a3b8;
            font-size: 0.65rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            border-bottom: 1px solid #1e293b;
            padding: 0.75rem 0.5rem;
        }
        .table-dark-custom td {
            padding: 0.75rem 0.5rem;
            border-bottom: 1px solid #1e293b;
            vertical-align: middle;
        }
        .table-dark-custom tr:hover td {
            background: rgba(59, 130, 246, 0.05);
        }
        .form-control-dark {
            background: #1e293b;
            border: 1px solid #334155;
            color: #e2e8f0;
            border-radius: 0.75rem;
            padding: 0.6rem 1rem;
            font-size: 0.8rem;
            transition: all 0.2s;
            width: 100%;
        }
        .form-control-dark:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.2);
            outline: none;
        }
        .form-control-dark::placeholder { color: #64748b; }
        .form-select-dark {
            background: #1e293b;
            border: 1px solid #334155;
            color: #e2e8f0;
            border-radius: 0.75rem;
            padding: 0.6rem 2rem 0.6rem 1rem;
            font-size: 0.8rem;
            appearance: none;
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%2394a3b8' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='M6 8l4 4 4-4'/%3e%3c/svg%3e");
            background-position: right 0.75rem center;
            background-repeat: no-repeat;
            background-size: 1.2em;
            width: 100%;
        }
        .form-select-dark:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.2);
            outline: none;
        }
        .form-select-dark option { background: #1e293b; color: #e2e8f0; }
        .btn-primary-custom {
            background: linear-gradient(135deg, #3b82f6, #14b8a6);
            border: none;
            color: white;
            font-weight: 700;
            padding: 0.5rem 1.25rem;
            border-radius: 0.75rem;
            transition: all 0.2s;
            font-size: 0.8rem;
        }
        .btn-primary-custom:hover {
            transform: translateY(-1px);
            box-shadow: 0 8px 25px -6px rgba(59, 130, 246, 0.4);
        }
        .btn-danger-custom {
            background: #b91c1c;
            border: none;
            color: white;
            font-weight: 600;
            padding: 0.25rem 0.75rem;
            border-radius: 0.5rem;
            font-size: 0.7rem;
            transition: all 0.2s;
        }
        .btn-danger-custom:hover { background: #7f1d1d; }
        .btn-edit-custom {
            background: #1e293b;
            border: 1px solid #334155;
            color: #94a3b8;
            padding: 0.25rem 0.75rem;
            border-radius: 0.5rem;
            font-size: 0.7rem;
            transition: all 0.2s;
        }
        .btn-edit-custom:hover { background: #334155; color: #e2e8f0; }
        .modal-overlay {
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.7);
            backdrop-filter: blur(4px);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 999;
        }
        .modal-overlay.active { display: flex; }
        .modal-box {
            max-width: 600px;
            width: 95%;
            background: #1e293b;
            border: 1px solid #334155;
            border-radius: 1.5rem;
            padding: 2rem;
            box-shadow: 0 25px 50px -12px rgba(0,0,0,0.8);
            animation: modalPop 0.3s ease;
        }
        @keyframes modalPop {
            0% { transform: scale(0.95); opacity: 0; }
            100% { transform: scale(1); opacity: 1; }
        }
        .scroll-table {
            max-height: 500px;
            overflow-y: auto;
        }
        .scroll-table::-webkit-scrollbar { width: 6px; }
        .scroll-table::-webkit-scrollbar-track { background: #1e293b; }
        .scroll-table::-webkit-scrollbar-thumb { background: #3b82f6; border-radius: 3px; }
        @media (max-width: 640px) {
            .glass-panel { padding: 1rem !important; }
            .table-dark-custom td, .table-dark-custom th { font-size: 0.7rem; padding: 0.4rem 0.3rem; }
            .btn-primary-custom { width: 100%; }
        }
    </style>
</head>
<body>

    <!-- ===== HEADER ===== -->
    <header class="bg-slate-900/80 backdrop-blur-md border-b border-slate-800 sticky top-0 z-50 shadow-2xl">
        <div class="max-w-7xl mx-auto px-6 py-4 flex flex-col sm:flex-row justify-between items-center gap-4">
            <div class="flex items-center gap-4">
                <div class="bg-gradient-to-br from-blue-600 to-teal-500 p-2.5 rounded-xl shadow-lg shadow-blue-500/20">
                    <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/>
                    </svg>
                </div>
                <div>
                    <h1 class="text-xl font-black bg-gradient-to-r from-blue-400 via-indigo-400 to-teal-400 bg-clip-text text-transparent uppercase tracking-wider">FloodMind Kelani</h1>
                    <p class="text-[10px] font-mono text-slate-400 tracking-widest uppercase">User Management</p>
                </div>
            </div>
            <div class="flex items-center gap-4">
                <?php if ($profile): ?>
                    <div class="bg-slate-950/60 px-4 py-2 rounded-xl border border-slate-800 text-right flex items-center gap-3">
                        <div class="w-2 h-2 rounded-full bg-emerald-500 animate-ping"></div>
                        <div>
                            <p class="text-[10px] uppercase font-mono tracking-wider text-slate-500">Admin</p>
                            <p class="text-xs font-bold text-blue-400"><?= htmlspecialchars($profile['full_name']) ?></p>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="flex items-center gap-2 bg-amber-500/10 border border-amber-500/20 px-4 py-2 rounded-xl text-amber-400 text-xs font-mono">
                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                        GUEST
                    </div>
                <?php endif; ?>
                <a href="admin_dashboard.php" class="bg-slate-800 hover:bg-slate-700 text-xs px-4 py-2 border border-slate-700 rounded-xl font-mono tracking-wide text-slate-300 transition-all cursor-pointer">
                    <i class="fa-solid fa-arrow-left me-1"></i> Admin
                </a>
                <a href="dashboard.php" class="bg-slate-800 hover:bg-slate-700 text-xs px-4 py-2 border border-slate-700 rounded-xl font-mono tracking-wide text-slate-300 transition-all cursor-pointer">
                    <i class="fa-solid fa-gauge-high me-1"></i> Dashboard
                </a>
            </div>
        </div>
    </header>

    <!-- ===== MAIN CONTENT ===== -->
    <main class="max-w-7xl mx-auto px-4 sm:px-6 py-6 space-y-6">

        <section class="glass-panel p-5 rounded-2xl shadow-xl">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                <div class="flex items-center gap-2">
                    <span class="text-blue-400 text-sm"><i class="fa-solid fa-users"></i></span>
                    <h2 class="text-sm font-bold font-mono uppercase tracking-wider text-slate-200">All Subscribers</h2>
                </div>
                <button onclick="openAddModal()" class="btn-primary-custom">
                    <i class="fa-solid fa-plus me-1"></i> Add User
                </button>
            </div>

            <div class="scroll-table rounded-xl border border-slate-800">
                <table class="table-dark-custom w-full text-sm">
                    <thead>
                        <tr>
                            <th>Phone</th>
                            <th>Full Name</th>
                            <th>Email</th>
                            <th>District</th>
                            <th>Local Authority</th>
                            <th>GN Zone</th>
                            <th style="width: 120px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="userTableBody">
                        <?php foreach ($users as $u): ?>
                            <tr data-phone="<?= htmlspecialchars($u['phone_number']) ?>">
                                <td class="font-mono"><?= htmlspecialchars($u['phone_number']) ?></td>
                                <td><?= htmlspecialchars($u['full_name']) ?></td>
                                <td><?= htmlspecialchars($u['email']) ?></td>
                                <td><?= htmlspecialchars($u['district']) ?></td>
                                <td><?= htmlspecialchars($u['local_authority']) ?></td>
                                <td><?= htmlspecialchars($u['gn_zone']) ?></td>
                                <td>
                                    <button onclick="openEditModal('<?= htmlspecialchars($u['phone_number']) ?>')" class="btn-edit-custom">
                                        <i class="fa-solid fa-edit"></i> Edit
                                    </button>
                                    <button onclick="deleteUser('<?= htmlspecialchars($u['phone_number']) ?>')" class="btn-danger-custom">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($users)): ?>
                            <tr><td colspan="7" class="text-center text-slate-400 py-4">No users found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

    </main>

    <!-- ===== MODAL (Add/Edit) ===== -->
    <div id="userModal" class="modal-overlay">
        <div class="modal-box">
            <div class="flex justify-between items-center mb-4">
                <h3 id="modalTitle" class="text-lg font-bold text-slate-200">Add User</h3>
                <button onclick="closeModal()" class="text-slate-400 hover:text-white text-xl">&times;</button>
            </div>
            <form id="userForm">
                <input type="hidden" id="editPhone" name="editPhone" value="">
                <div class="space-y-3">
                    <div>
                        <label class="block text-[10px] font-mono tracking-widest uppercase text-slate-400 mb-1">Phone Number</label>
                        <input type="text" id="phoneInput" name="phone" class="form-control-dark" placeholder="947XXXXXXXX" required>
                    </div>
                    <div>
                        <label class="block text-[10px] font-mono tracking-widest uppercase text-slate-400 mb-1">Full Name</label>
                        <input type="text" id="nameInput" name="full_name" class="form-control-dark" placeholder="Full Name" required>
                    </div>
                    <div>
                        <label class="block text-[10px] font-mono tracking-widest uppercase text-slate-400 mb-1">Email</label>
                        <input type="email" id="emailInput" name="email" class="form-control-dark" placeholder="email@example.com" required>
                    </div>
                    <div>
                        <label class="block text-[10px] font-mono tracking-widest uppercase text-slate-400 mb-1">Address</label>
                        <input type="text" id="addressInput" name="address" class="form-control-dark" placeholder="Street, City">
                    </div>

                    <!-- ===== CASCADING GEOGRAPHIC DROPDOWNS ===== -->
                    <div>
                        <label class="block text-[10px] font-mono tracking-widest uppercase text-slate-400 mb-1">District</label>
                        <select id="editDistrict" name="district" class="form-select-dark" required>
                            <option value="">Select District</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-mono tracking-widest uppercase text-slate-400 mb-1">Local Authority</label>
                        <select id="editLocalAuth" name="local_authority" class="form-select-dark" required disabled>
                            <option value="">Select Local Authority</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-mono tracking-widest uppercase text-slate-400 mb-1">GN Zone</label>
                        <select id="editGn" name="gn_zone" class="form-select-dark" required disabled>
                            <option value="">Select GN Zone</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-[10px] font-mono tracking-widest uppercase text-slate-400 mb-1">Password (leave blank to keep unchanged during edit)</label>
                        <input type="password" id="passwordInput" name="password" class="form-control-dark" placeholder="New password (optional)">
                    </div>
                </div>
                <div class="flex justify-end gap-3 mt-4">
                    <button type="button" onclick="closeModal()" class="btn-edit-custom">Cancel</button>
                    <button type="submit" class="btn-primary-custom">Save</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ===== FOOTER ===== -->
    <footer class="bg-slate-950 border-t border-slate-900 py-6 mt-8">
        <div class="max-w-7xl mx-auto px-6 flex flex-col sm:flex-row justify-between items-center gap-4 text-[11px] font-mono text-slate-500">
            <p>&copy; <?= date('Y') ?> FloodMind Kelani EWS Infrastructure.</p>
            <div class="flex items-center gap-2 bg-slate-900 border border-slate-800 px-4 py-1.5 rounded-xl text-slate-400">
                <span>User Management</span>
                <span class="text-blue-500 font-bold tracking-wide uppercase">Vexel IT</span>
                <span class="text-slate-700">|</span>
                <span class="text-slate-300">by kavizz</span>
            </div>
        </div>
    </footer>

    <!-- ===== SCRIPTS ===== -->
    <script>
        // Global location data cache
        let locationData = [];

        // DOM refs
        const districtSelect = document.getElementById('editDistrict');
        const localAuthSelect = document.getElementById('editLocalAuth');
        const gnSelect = document.getElementById('editGn');

        // Load locations on page load – point to the main dashboard file
        document.addEventListener('DOMContentLoaded', () => {
            // CHANGE THIS URL to the file that has the ?action=get_locations endpoint
            fetch('dashboard.php?action=get_locations')
                .then(res => res.json())
                .then(data => {
                    locationData = data;
                    populateDistrictOptions();
                    setupCascading();
                })
                .catch(err => {
                    console.error('Failed to load locations:', err);
                    alert('Could not load geographic data. Please ensure the dashboard file is accessible.');
                });
        });

        function populateDistrictOptions() {
            const districts = [...new Set(locationData.map(item => item.district))];
            districtSelect.innerHTML = '<option value="">Select District</option>';
            districts.forEach(d => {
                districtSelect.innerHTML += `<option value="${d}">${d}</option>`;
            });
        }

        function setupCascading() {
            districtSelect.addEventListener('change', function() {
                localAuthSelect.innerHTML = '<option value="">Select Local Authority</option>';
                gnSelect.innerHTML = '<option value="">Select GN Zone</option>';
                localAuthSelect.disabled = true;
                gnSelect.disabled = true;

                if (this.value) {
                    const authorities = [...new Set(locationData.filter(i => i.district === this.value).map(i => i.local_authority))];
                    authorities.forEach(a => {
                        localAuthSelect.innerHTML += `<option value="${a}">${a}</option>`;
                    });
                    localAuthSelect.disabled = false;
                }
            });

            localAuthSelect.addEventListener('change', function() {
                gnSelect.innerHTML = '<option value="">Select GN Zone</option>';
                gnSelect.disabled = true;

                if (this.value && districtSelect.value) {
                    const zones = [...new Set(locationData.filter(i => i.district === districtSelect.value && i.local_authority === this.value).map(i => i.gn_zone))];
                    zones.forEach(g => {
                        gnSelect.innerHTML += `<option value="${g}">${g}</option>`;
                    });
                    gnSelect.disabled = false;
                }
            });
        }

        // Open Add Modal
        function openAddModal() {
            document.getElementById('modalTitle').innerText = 'Add User';
            document.getElementById('editPhone').value = '';
            document.getElementById('userForm').reset();
            document.getElementById('passwordInput').required = true;
            document.getElementById('passwordInput').placeholder = 'New password (required)';
            // Reset dropdowns to default
            districtSelect.value = '';
            localAuthSelect.innerHTML = '<option value="">Select Local Authority</option>';
            gnSelect.innerHTML = '<option value="">Select GN Zone</option>';
            localAuthSelect.disabled = true;
            gnSelect.disabled = true;
            document.getElementById('userModal').classList.add('active');
        }

        // Open Edit Modal
        function openEditModal(phone) {
            document.getElementById('modalTitle').innerText = 'Edit User';
            document.getElementById('editPhone').value = phone;
            document.getElementById('passwordInput').required = false;
            document.getElementById('passwordInput').placeholder = 'Leave blank to keep current';

            // Fetch user data
            fetch(`user_operations.php?action=get_user&phone=${encodeURIComponent(phone)}`)
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        const u = data.user;
                        document.getElementById('phoneInput').value = u.phone_number;
                        document.getElementById('nameInput').value = u.full_name;
                        document.getElementById('emailInput').value = u.email;
                        document.getElementById('addressInput').value = u.address;
                        document.getElementById('passwordInput').value = '';

                        // Set district dropdown and trigger change to populate authorities
                        districtSelect.value = u.district;
                        // Manually trigger change event to populate authorities
                        const event = new Event('change');
                        districtSelect.dispatchEvent(event);

                        // After authorities are populated, set local authority
                        // Need to wait for the async population? We'll set a small timeout.
                        setTimeout(() => {
                            localAuthSelect.value = u.local_authority;
                            // Trigger change to populate GN zones
                            const event2 = new Event('change');
                            localAuthSelect.dispatchEvent(event2);
                            setTimeout(() => {
                                gnSelect.value = u.gn_zone;
                            }, 100);
                        }, 150);

                        document.getElementById('userModal').classList.add('active');
                    } else {
                        alert('Failed to load user data.');
                    }
                });
        }

        function closeModal() {
            document.getElementById('userModal').classList.remove('active');
        }

        // Form submit
        document.getElementById('userForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const editPhone = document.getElementById('editPhone').value;
            const action = editPhone ? 'update_user' : 'add_user';
            formData.append('action', action);

            // Validate that geographic fields are selected
            if (!formData.get('district') || !formData.get('local_authority') || !formData.get('gn_zone')) {
                alert('Please select District, Local Authority, and GN Zone.');
                return;
            }

            fetch('user_operations.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(err => alert('Network error: ' + err.message));
        });

        // Delete user
        function deleteUser(phone) {
            if (!confirm('Are you sure you want to delete this user? This action cannot be undone.')) return;
            fetch('user_operations.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `action=delete_user&phone=${encodeURIComponent(phone)}`
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    alert('User deleted.');
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            });
        }
    </script>
</body>
</html>