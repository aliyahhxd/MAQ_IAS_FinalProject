<?php
// ============================================================
// pages/profile.php — Gym Member Profile (View / Update / Delete)
// ============================================================
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';

Auth::requireLogin();
$user    = Auth::currentUser();
if (!$user) {
    header('Location: /maq/index.php?error=session');
    exit;
}
$initial = strtoupper(substr($user['full_name'], 0, 1));
$dashboardLink = ($user['role_name'] ?? '') === 'admin'
  ? '/maq/pages/admin/dashboard.php'
  : '/maq/pages/dashboard.php';
$roleTag = (($user['role_name'] ?? '') === 'admin') ? 'Gym Manager' : 'Gym Member';

$securityQuestions = [
    "What was the name of your first pet?",
    "What is your mother's maiden name?",
    "What city were you born in?",
    "What was the name of your elementary school?",
    "What is your favorite childhood movie?",
    "What was your childhood nickname?",
];

renderHead('My Membership Info');
?>
<?php renderNavbar($user); ?>

<style>
  .profile-page-shell { min-height: calc(100vh - 96px); display: flex; align-items: center; justify-content: center; padding: 1.25rem; }
  .profile-wrap { width: 100%; max-width: 1200px; margin: 0 auto; }
  .profile-layout { display: grid; grid-template-columns: 320px 1fr; gap: 1rem; align-items: start; }
  .profile-card { background: #fff; border: 1px solid rgb(var(--pink-200)); border-radius: 16px; box-shadow: var(--shadow); }
  .profile-main { display: grid; gap: 1rem; }
  .profile-card { padding: 1.25rem; }
  .profile-top { display: flex; align-items: center; justify-content: space-between; gap: 1rem; }
  .avatar { width: 56px; height: 56px; border-radius: 14px; display: grid; place-items: center; color: #fff; font-weight: 700; background: linear-gradient(135deg, rgb(var(--pink-500)), rgb(var(--pink-600))); }
  .meta { display: flex; align-items: center; gap: .75rem; }
  .profile-grid { display: grid; grid-template-columns: 1fr 1fr; gap: .75rem; margin-top: 1rem; }
  .field { border: 1px solid rgb(var(--pink-200)); border-radius: 12px; padding: .75rem; display: flex; gap: .6rem; align-items: flex-start; }
  .field svg { width: 24px; height: 24px; color: rgb(var(--pink-500)); flex-shrink: 0; margin-top: 2px; }
  .label { font-size: .75rem; color: rgb(var(--pink-700)); text-transform: uppercase; font-weight: 700; letter-spacing: .04em; }
  .value { margin-top: 2px; font-size: .92rem; color: rgb(var(--pink-900)); word-break: break-word; }
  .btn-row { display: flex; gap: .6rem; flex-wrap: wrap; margin-top: .75rem; }
  .btn-danger { background: #ef4444; color: #fff; border-color: #ef4444; }
  .btn-danger:hover { background: #dc2626; border-color: #dc2626; }
  .readonly input, .readonly textarea, .readonly select { background: #fdf2f8; cursor: not-allowed; opacity: .9; }
  #verify-modal, #delete-modal, #delete-success-modal { position: fixed; inset: 0; background: rgba(0,0,0,.45); display: none; align-items: center; justify-content: center; padding: 1rem; z-index: 200; }
  .modal-card { width: 100%; max-width: 480px; background: #fff; border: 1px solid rgb(var(--pink-200)); border-radius: 16px; padding: 1.25rem; box-shadow: 0 30px 60px rgba(0,0,0,.2); }
  .side-card { position: sticky; top: 96px; }
  .photo-wrap { display:flex; flex-direction:column; gap:.75rem; align-items:center; text-align:center; }
  .photo-initial { width: 140px; height: 140px; border-radius: 20px; display:grid; place-items:center; font-size: 3rem; font-weight: 800; color: white; background: linear-gradient(135deg, rgb(var(--pink-500)), rgb(var(--pink-600))); border: 1px solid rgb(var(--pink-200)); }
  .role-pill { display:inline-flex; align-items:center; justify-content:center; padding:.35rem .7rem; border-radius:999px; font-size:.72rem; font-weight:800; text-transform:uppercase; letter-spacing:.05em; border:1px solid rgb(var(--pink-200)); background: rgb(var(--pink-50)); color: rgb(var(--pink-800)); }
  @media (max-width: 980px) {
    .profile-layout { grid-template-columns: 1fr; }
    .side-card { position: static; }
    .profile-grid { grid-template-columns: 1fr; }
  }
</style>

<div class="profile-page-shell">
<div class="profile-wrap">
  <div class="profile-layout">
    <aside class="profile-card side-card">
      <div class="photo-wrap">
        <div class="photo-initial" id="profile-initial"><?= $initial ?></div>

        <div>
          <div style="font-weight:800; font-size:1.05rem; color: rgb(var(--pink-900));"><?= htmlspecialchars($user['full_name']) ?></div>
          <div class="upload-hint"><?= htmlspecialchars($user['email']) ?></div>
          <div style="margin-top:.5rem;"><span class="role-pill"><?= htmlspecialchars($roleTag) ?></span></div>
        </div>
        <div style="padding-bottom:.25rem;"></div>
      </div>
    </aside>

    <main class="profile-main">
    <!-- Member Overview -->
    <section class="profile-card">
      <div class="profile-top">
        <div class="meta">
          <div class="avatar"><?= $initial ?></div>
          <div>
            <h2 style="margin:0; font-size:1.2rem;"><?= htmlspecialchars($user['full_name']) ?></h2>
            <div class="value"><?= htmlspecialchars($user['email']) ?></div>
            <div class="label" style="margin-top:.25rem;"><?= htmlspecialchars($user['role_label']) ?></div>
          </div>
        </div>
      </div>
      <div class="profile-grid">
        <div class="field"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg><div><div class="label">Contact Number <span style="display:inline-block; margin-left:.35rem; padding:.08rem .4rem; border-radius:999px; background:rgb(var(--pink-100)); color:rgb(var(--pink-800)); font-size:.62rem;">Data Protected</span></div><div class="value"><?= htmlspecialchars($user['contact_number'] ?: '—') ?></div></div></div>
        <div class="field"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path></svg><div><div class="label">Address <span style="display:inline-block; margin-left:.35rem; padding:.08rem .4rem; border-radius:999px; background:rgb(var(--pink-100)); color:rgb(var(--pink-800)); font-size:.62rem;">Data Protected</span></div><div class="value"><?= htmlspecialchars($user['address'] ?: '—') ?></div></div></div>
        <div class="field"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg><div><div class="label">Birthdate</div><div class="value"><?= $user['birthdate'] ? date('F d, Y', strtotime($user['birthdate'])) : '—' ?></div></div></div>
        <div class="field"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg><div><div class="label">Security Question</div><div class="value"><?= htmlspecialchars($user['security_question']) ?></div></div></div>
      </div>
    </section>

    <!-- Membership Security / Edit -->
    <section class="profile-card">
      <div class="profile-top">
        <div>
          <h3 style="margin:0;">Membership Security & Edit</h3>
          <p class="value" style="margin-top:.25rem;">Fields are read-only by default. Click Edit to verify and unlock.</p>
        </div>
        <button class="btn btn-primary" id="btn-open-verify">Edit Profile</button>
      </div>

      <form id="update-form" class="readonly" style="margin-top:1rem;">
        <div class="profile-grid">
          <div>
            <label class="label">Full Name</label>
            <input disabled type="text" name="full_name" class="form-control" value="<?= htmlspecialchars($user['full_name']) ?>" required>
          </div>
          <div>
            <label class="label">Contact Number</label>
            <input disabled type="tel" name="contact_number" class="form-control" value="<?= htmlspecialchars($user['contact_number']) ?>" required>
          </div>
          <div>
            <label class="label">Birthdate</label>
            <input disabled type="date" name="birthdate" class="form-control" value="<?= htmlspecialchars($user['birthdate']) ?>" max="<?= date('Y-m-d', strtotime('-13 years')) ?>" required>
          </div>
          <div>
            <label class="label">Security Question</label>
            <select disabled name="security_question" class="form-control">
              <?php foreach ($securityQuestions as $q): ?>
              <option value="<?= htmlspecialchars($q) ?>" <?= ($user['security_question'] === $q) ? 'selected' : '' ?>><?= htmlspecialchars($q) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div style="margin-top:.75rem;">
          <label class="label">Address</label>
          <textarea disabled name="address" class="form-control" rows="2" required><?= htmlspecialchars($user['address']) ?></textarea>
        </div>
        <div class="profile-grid" style="margin-top:.75rem;">
          <div>
            <label class="label">New Security Answer</label>
            <input disabled type="password" name="security_answer" class="form-control" placeholder="Leave blank to keep current">
          </div>
          <div>
            <label class="label">New Password</label>
            <input disabled type="password" name="new_password" id="new-pwd" class="form-control" placeholder="Optional">
          </div>
          <div>
            <label class="label">Confirm New Password</label>
            <input disabled type="password" name="confirm_new_password" id="confirm-new-pwd" class="form-control" placeholder="Confirm password">
          </div>
        </div>
        <div id="update-alert" style="margin-top:.75rem;"></div>
        <div class="btn-row">
          <button disabled type="submit" class="btn btn-primary" id="btn-update">Save Changes</button>
        </div>
      </form>
    </section>

    <!-- Danger Zone -->
    <section class="profile-card" style="border-color:#fecaca;">
      <h3 style="margin:0; color:#b91c1c;">Danger Zone</h3>
      <p class="value" style="margin-top:.35rem;">Deleting your gym membership is permanent and cannot be undone.</p>
      <div class="btn-row">
        <button class="btn btn-danger" id="btn-delete-account">Delete My Membership</button>
      </div>
    </section>
    </main>
  </div>
</div>
</div>

<!-- Verify Edit Modal -->
<div id="verify-modal">
  <div class="modal-card">
    <h3 style="margin:0 0 .5rem 0;">Verify Identity</h3>
    <p class="value">Verifying Identity... Please enter your password to confirm membership changes.</p>
    <div style="margin-top:.75rem;">
      <label class="label">Current Password</label>
      <input type="password" id="verify-password" class="form-control" placeholder="Enter current password">
    </div>
    <div id="verify-alert" style="margin-top:.75rem;"></div>
    <div class="btn-row">
      <button class="btn btn-secondary" id="btn-close-verify">Cancel</button>
      <button class="btn btn-primary" id="btn-verify">Verify & Unlock</button>
    </div>
  </div>
</div>

<!-- Delete Modal -->
<div id="delete-modal">
  <div class="modal-card">
    <h3 style="margin:0 0 .5rem 0; color:#b91c1c;">Delete Membership</h3>
    <p class="value">This action is permanent.</p>
    <div style="margin-top:.75rem;">
      <label class="label">Security Answer</label>
      <input type="password" id="delete-sec-answer" class="form-control" placeholder="Your security answer">
    </div>
    <div style="margin-top:.75rem;">
      <label class="label">Type DELETE to confirm</label>
      <input type="text" id="delete-confirm-text" class="form-control" placeholder="DELETE">
    </div>
    <div id="delete-alert" style="margin-top:.75rem;"></div>
    <div class="btn-row">
      <button class="btn btn-secondary" id="btn-cancel-delete">Cancel</button>
      <button class="btn btn-danger" id="btn-confirm-delete">Delete My Membership</button>
    </div>
  </div>
</div>

<!-- Delete Success Modal -->
<div id="delete-success-modal" style="display:none;">
  <div class="modal-card">
    <h3 style="margin:0 0 .5rem 0; color:#b91c1c;">Membership Cancelled</h3>
    <p class="value">Membership Cancelled. We’re sorry to see you go! Go back to login.</p>
    <div class="btn-row" style="margin-top:1rem; justify-content:flex-end;">
      <button class="btn btn-primary" type="button" id="btn-go-login">Go to Login</button>
    </div>
  </div>
</div>

<script>
const form = document.getElementById('update-form');
const verifyModal = document.getElementById('verify-modal');
const deleteModal = document.getElementById('delete-modal');
const deleteSuccessModal = document.getElementById('delete-success-modal');
const updateBtn = document.getElementById('btn-update');

function setEditing(enabled) {
  form.classList.toggle('readonly', !enabled);
  form.querySelectorAll('input, textarea, select, button[type="submit"]').forEach((el) => {
    if (el.id !== 'btn-update') el.disabled = !enabled;
  });
  updateBtn.disabled = !enabled;
}
setEditing(false);

document.getElementById('btn-open-verify').addEventListener('click', () => {
  verifyModal.style.display = 'flex';
});
document.getElementById('btn-close-verify').addEventListener('click', () => {
  verifyModal.style.display = 'none';
});

document.getElementById('btn-verify').addEventListener('click', async () => {
  const pwd = document.getElementById('verify-password').value;
  const alertEl = document.getElementById('verify-alert');
  if (!pwd) {
    alertEl.innerHTML = '<div class="alert alert-danger">Please enter your password.</div>';
    return;
  }
  const btn = document.getElementById('btn-verify');
  btn.disabled = true;
  btn.textContent = 'Verifying...';
  const fd = new FormData();
  fd.append('password', pwd);
  try {
    const res = await fetch('/maq/api/verify-password.php', { method: 'POST', body: fd });
    const json = await res.json();
    if (json.success) {
      setEditing(true);
      verifyModal.style.display = 'none';
      document.getElementById('verify-password').value = '';
    } else {
      alertEl.innerHTML = `<div class="alert alert-danger">${json.message}</div>`;
    }
  } catch {
    alertEl.innerHTML = '<div class="alert alert-danger">Network error.</div>';
  }
  btn.disabled = false;
  btn.textContent = 'Verify & Unlock';
});

form.addEventListener('submit', async (e) => {
  e.preventDefault();
  const alertEl = document.getElementById('update-alert');
  const newPwd = document.getElementById('new-pwd').value;
  const confPwd = document.getElementById('confirm-new-pwd').value;
  if (newPwd && newPwd !== confPwd) {
    alertEl.innerHTML = '<div class="alert alert-danger">New passwords do not match.</div>';
    return;
  }
  updateBtn.disabled = true;
  updateBtn.textContent = 'Saving...';
  try {
    const res = await fetch('/maq/api/update-profile.php', { method: 'POST', body: new FormData(form) });
    const json = await res.json();
    alertEl.innerHTML = json.success
      ? '<div class="alert alert-success">Profile updated successfully!</div>'
      : `<div class="alert alert-danger">${json.message}</div>`;
    if (json.success) setTimeout(() => location.reload(), 1200);
  } catch {
    alertEl.innerHTML = '<div class="alert alert-danger">Network error.</div>';
  }
  updateBtn.disabled = false;
  updateBtn.textContent = 'Save Changes';
});

document.getElementById('btn-delete-account').addEventListener('click', () => {
  deleteModal.style.display = 'flex';
});
document.getElementById('btn-cancel-delete').addEventListener('click', () => {
  deleteModal.style.display = 'none';
});
document.getElementById('btn-confirm-delete').addEventListener('click', async () => {
  const secAns = document.getElementById('delete-sec-answer').value;
  const confText = document.getElementById('delete-confirm-text').value;
  const alertEl = document.getElementById('delete-alert');
  if (confText !== 'DELETE') {
    alertEl.innerHTML = '<div class="alert alert-danger">You must type DELETE exactly.</div>';
    return;
  }
  if (!secAns) {
    alertEl.innerHTML = '<div class="alert alert-danger">Please enter your security answer.</div>';
    return;
  }
  const btn = document.getElementById('btn-confirm-delete');
  btn.disabled = true;
  btn.textContent = 'Deleting...';
  const fd = new FormData();
  fd.append('security_answer', secAns);
  try {
    const res = await fetch('/maq/api/delete-account.php', { method: 'POST', body: fd });
    const json = await res.json();
    if (json.success) {
      // Replace current UI with a success state (no immediate redirect)
      deleteModal.style.display = 'none';
      if (deleteSuccessModal) deleteSuccessModal.style.display = 'flex';
    } else {
      alertEl.innerHTML = `<div class="alert alert-danger">${json.message}</div>`;
    }
  } catch {
    alertEl.innerHTML = '<div class="alert alert-danger">Network error.</div>';
  }
  btn.disabled = false;
  btn.textContent = 'Delete My Account';
});

document.getElementById('btn-go-login').addEventListener('click', () => {
  window.location.href = '/maq/index.php';
});
</script>

<?php renderFooter(); ?>
