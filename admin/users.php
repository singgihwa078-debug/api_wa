<?php
session_start();

if (!isset($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit;
}

require_once "../config/database.php";

if (empty($_SESSION["admin_csrf"])) {
    $_SESSION["admin_csrf"] = bin2hex(random_bytes(32));
}

$result = $conn->query("SELECT id, nama, email, no_hp, role FROM users ORDER BY id DESC");
$users = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];

$adminInisial = strtoupper(substr($_SESSION["admin_nama"], 0, 1));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola User · Admin API_WA</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="admin.css">
</head>
<body>

<nav class="navbar">
    <div class="navbar-brand"><span class="brand-dot" aria-hidden="true"></span>API_WA <span class="navbar-brand-sub">Admin</span></div>
    <div class="navbar-user">
        <div class="user-chip">
            <span class="user-chip-avatar"><?= htmlspecialchars($adminInisial) ?></span>
            <span class="user-chip-name"><?= htmlspecialchars($_SESSION["admin_nama"]) ?></span>
        </div>
        <a href="logout.php" class="btn-logout">Keluar</a>
    </div>
</nav>

<main class="admin-wrapper">

    <div class="page-head">
        <div>
            <h1>Kelola User</h1>
            <p>Tambah, ubah, atau hapus akun pengguna API_WA.</p>
        </div>
        <button type="button" class="btn-primary" id="btnTambah">+ Tambah User</button>
    </div>

    <div id="toast" class="toast" hidden></div>

    <div class="table-card">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Email</th>
                    <th>No. WhatsApp</th>
                    <th>Role</th>
                    <th class="col-actions">Aksi</th>
                </tr>
            </thead>
            <tbody id="tbodyUsers">
                <?php if (empty($users)): ?>
                    <tr><td colspan="5" class="empty-row">Belum ada data user.</td></tr>
                <?php else: foreach ($users as $u): ?>
                    <tr data-id="<?= (int) $u['id'] ?>"
                        data-nama="<?= htmlspecialchars($u['nama'], ENT_QUOTES) ?>"
                        data-email="<?= htmlspecialchars($u['email'], ENT_QUOTES) ?>"
                        data-no_hp="<?= htmlspecialchars($u['no_hp'], ENT_QUOTES) ?>"
                        data-role="<?= htmlspecialchars($u['role'], ENT_QUOTES) ?>">
                        <td><?= htmlspecialchars($u['nama']) ?></td>
                        <td><?= htmlspecialchars($u['email']) ?></td>
                        <td class="mono"><?= htmlspecialchars($u['no_hp']) ?></td>
                        <td><span class="role-badge role-<?= htmlspecialchars($u['role']) ?>"><?= htmlspecialchars($u['role']) ?></span></td>
                        <td class="col-actions">
                            <button type="button" class="btn-icon btn-edit" title="Edit">
                                <svg viewBox="0 0 24 24" fill="none"><path d="M12 20h9M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            </button>
                            <?php if ((int) $u['id'] !== (int) $_SESSION["admin_id"]): ?>
                            <button type="button" class="btn-icon btn-delete" title="Hapus">
                                <svg viewBox="0 0 24 24" fill="none"><path d="M3 6h18M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2m3 0-1 14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2L4 6h16z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            </button>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>

</main>

<!-- Modal Tambah/Edit -->
<div class="modal-overlay" id="modalOverlay" hidden>
    <div class="modal">
        <div class="modal-head">
            <h2 id="modalTitle">Tambah User</h2>
            <button type="button" class="modal-close" id="modalClose">&times;</button>
        </div>

        <div id="modalAlert" class="alert alert-error" hidden></div>

        <form id="formUser">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION["admin_csrf"]) ?>">
            <input type="hidden" name="action" id="formAction" value="create">
            <input type="hidden" name="id" id="formId" value="">

            <div class="form-group">
                <label for="f_nama">Nama</label>
                <input type="text" id="f_nama" name="nama" required>
            </div>
            <div class="form-group">
                <label for="f_email">Email</label>
                <input type="email" id="f_email" name="email" required>
            </div>
            <div class="form-group">
                <label for="f_no_hp">No. WhatsApp</label>
                <input type="text" id="f_no_hp" name="no_hp" placeholder="628123456789" required>
            </div>
            <div class="form-group">
                <label for="f_role">Role</label>
                <select id="f_role" name="role">
                    <option value="user">user</option>
                    <option value="admin">admin</option>
                </select>
            </div>
            <div class="form-group">
                <label for="f_password" id="labelPassword">Password</label>
                <input type="password" id="f_password" name="password" autocomplete="new-password">
                <small class="field-hint" id="hintPassword">Minimal 8 karakter.</small>
            </div>

            <div class="form-actions">
                <button type="button" class="btn-secondary" id="btnBatal">Batal</button>
                <button type="submit" class="btn-primary" id="btnSimpan">Simpan</button>
            </div>
        </form>
    </div>
</div>

<script>
const overlay = document.getElementById('modalOverlay');
const modalTitle = document.getElementById('modalTitle');
const modalAlert = document.getElementById('modalAlert');
const form = document.getElementById('formUser');
const formAction = document.getElementById('formAction');
const formId = document.getElementById('formId');
const labelPassword = document.getElementById('labelPassword');
const hintPassword = document.getElementById('hintPassword');
const toast = document.getElementById('toast');

function showToast(msg, isError) {
    toast.textContent = msg;
    toast.hidden = false;
    toast.className = 'toast ' + (isError ? 'toast-error' : 'toast-success');
    setTimeout(() => { toast.hidden = true; }, 3500);
}

function openModal(mode, data) {
    form.reset();
    modalAlert.hidden = true;
    if (mode === 'create') {
        modalTitle.textContent = 'Tambah User';
        formAction.value = 'create';
        formId.value = '';
        labelPassword.textContent = 'Password';
        hintPassword.textContent = 'Minimal 8 karakter.';
        document.getElementById('f_password').required = true;
        document.getElementById('f_role').value = 'user';
    } else {
        modalTitle.textContent = 'Edit User';
        formAction.value = 'update';
        formId.value = data.id;
        document.getElementById('f_nama').value = data.nama;
        document.getElementById('f_email').value = data.email;
        document.getElementById('f_no_hp').value = data.no_hp;
        document.getElementById('f_role').value = data.role;
        labelPassword.textContent = 'Password Baru (opsional)';
        hintPassword.textContent = 'Kosongkan jika tidak ingin mengubah password.';
        document.getElementById('f_password').required = false;
    }
    overlay.hidden = false;
}

function closeModal() {
    overlay.hidden = true;
}

document.getElementById('btnTambah').addEventListener('click', () => openModal('create'));
document.getElementById('btnBatal').addEventListener('click', closeModal);
document.getElementById('modalClose').addEventListener('click', closeModal);
overlay.addEventListener('click', (e) => { if (e.target === overlay) closeModal(); });

document.querySelectorAll('.btn-edit').forEach(btn => {
    btn.addEventListener('click', () => {
        const row = btn.closest('tr');
        openModal('edit', {
            id: row.dataset.id,
            nama: row.dataset.nama,
            email: row.dataset.email,
            no_hp: row.dataset.no_hp,
            role: row.dataset.role
        });
    });
});

document.querySelectorAll('.btn-delete').forEach(btn => {
    btn.addEventListener('click', async () => {
        const row = btn.closest('tr');
        if (!confirm('Hapus user "' + row.dataset.nama + '"? Tindakan ini tidak bisa dibatalkan.')) return;

        const fd = new FormData();
        fd.append('action', 'delete');
        fd.append('id', row.dataset.id);
        fd.append('csrf_token', '<?= htmlspecialchars($_SESSION["admin_csrf"]) ?>');

        try {
            const res = await fetch('actions/user_action.php', { method: 'POST', body: fd });
            const json = await res.json();
            if (json.success) {
                row.remove();
                showToast(json.message || 'User berhasil dihapus.', false);
            } else {
                showToast(json.message || 'Gagal menghapus user.', true);
            }
        } catch (err) {
            showToast('Terjadi kesalahan jaringan.', true);
        }
    });
});

form.addEventListener('submit', async (e) => {
    e.preventDefault();
    modalAlert.hidden = true;

    const btnSimpan = document.getElementById('btnSimpan');
    btnSimpan.disabled = true;
    btnSimpan.textContent = 'Menyimpan...';

    try {
        const res = await fetch('actions/user_action.php', { method: 'POST', body: new FormData(form) });
        const json = await res.json();

        if (json.success) {
            closeModal();
            showToast(json.message || 'Data berhasil disimpan.', false);
            setTimeout(() => location.reload(), 600);
        } else {
            modalAlert.textContent = json.message || 'Gagal menyimpan data.';
            modalAlert.hidden = false;
        }
    } catch (err) {
        modalAlert.textContent = 'Terjadi kesalahan jaringan.';
        modalAlert.hidden = false;
    } finally {
        btnSimpan.disabled = false;
        btnSimpan.textContent = 'Simpan';
    }
});
</script>

</body>
</html>