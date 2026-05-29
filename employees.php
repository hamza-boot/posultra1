<?php
require_once 'includes/header.php';
if (!user_can('manage_employees')) exit;
require_once 'config/db.php';
$branches = $pdo->query('SELECT id, name FROM branches')->fetchAll();
?>

<div class="space-y-4 max-w-4xl mx-auto">
    <div class="flex justify-between items-center">
        <h1 class="font-bold text-lg">الموظفين والصلاحيات</h1>
        <button onclick="openUserModal()" class="bg-blue-600 text-white px-4 py-2 rounded-xl text-sm font-bold">+ موظف</button>
    </div>
    <p class="text-xs text-gray-500">كل صلاحية مستقلة — يظهر للموظف فقط ما يُفعَّل له</p>
    <div id="usersTable" class="bg-white rounded-xl border overflow-hidden text-sm"></div>
</div>

<div id="userModal" class="fixed inset-0 bg-black/40 hidden justify-center items-center z-50 p-4 overflow-y-auto">
    <div class="bg-white rounded-2xl max-w-lg w-full p-6 my-8">
        <h3 class="font-bold mb-4">بيانات الموظف</h3>
        <form id="userForm" onsubmit="saveUser(event)" class="space-y-3">
            <input type="hidden" id="userId" value="0">
            <input id="userUsername" required placeholder="اسم المستخدم" class="w-full border rounded-lg p-2">
            <input type="password" id="userPassword" placeholder="كلمة المرور" class="w-full border rounded-lg p-2">
            <select id="userBranch" class="w-full border rounded-lg p-2">
                <option value="">— بدون فرع (مدير) —</option>
                <?php foreach ($branches as $b): ?>
                <option value="<?php echo $b['id']; ?>"><?php echo htmlspecialchars($b['name']); ?></option>
                <?php endforeach; ?>
            </select>
            <div id="permGrid" class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-60 overflow-y-auto border rounded-lg p-3"></div>
            <div class="flex gap-2 justify-end">
                <button type="button" onclick="closeUserModal()" class="px-4 py-2 border rounded-lg">إلغاء</button>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg font-bold">حفظ</button>
            </div>
        </form>
    </div>
</div>

<script>
let permLabels = {};
function loadUsers() {
    fetch('api/manage_users.php?action=list').then(r=>r.json()).then(res => {
        if (!res.success) return;
        permLabels = res.labels || {};
        const grid = document.getElementById('permGrid');
        grid.innerHTML = Object.entries(permLabels).map(([k,l]) =>
            `<label class="flex items-center gap-2 text-xs"><input type="checkbox" name="perm" value="${k}"> ${l}</label>`
        ).join('');
        document.getElementById('usersTable').innerHTML = res.data.map(u => `
            <div class="p-4 border-b flex justify-between items-start gap-2">
                <div><b>${u.username}</b><br><span class="text-xs text-gray-500">${(u.permissions||[]).length} صلاحية</span></div>
                <div class="flex gap-1">
                    <button onclick='editUser(${JSON.stringify(u).replace(/'/g,"&#39;")})' class="text-blue-600 px-2"><i class="fa-solid fa-pen"></i></button>
                    <button onclick="deleteUser(${u.id})" class="text-red-600 px-2"><i class="fa-solid fa-trash"></i></button>
                </div>
            </div>`).join('');
    });
}
function openUserModal() {
    document.getElementById('userId').value = 0;
    document.getElementById('userUsername').value = '';
    document.getElementById('userPassword').value = '';
    document.querySelectorAll('#permGrid input').forEach(c => c.checked = false);
    document.getElementById('userModal').classList.replace('hidden','flex');
}
function editUser(u) {
    document.getElementById('userId').value = u.id;
    document.getElementById('userUsername').value = u.username;
    document.getElementById('userPassword').value = '';
    document.getElementById('userBranch').value = u.branch_id || '';
    document.querySelectorAll('#permGrid input').forEach(c => {
        c.checked = (u.permissions || []).includes(c.value);
    });
    document.getElementById('userModal').classList.replace('hidden','flex');
}
function closeUserModal() { document.getElementById('userModal').classList.replace('flex','hidden'); }
function saveUser(e) {
    e.preventDefault();
    const fd = new FormData();
    fd.append('action','save');
    fd.append('id', document.getElementById('userId').value);
    fd.append('username', document.getElementById('userUsername').value);
    fd.append('password', document.getElementById('userPassword').value);
    fd.append('branch_id', document.getElementById('userBranch').value);
    const perms = [...document.querySelectorAll('#permGrid input:checked')].map(c=>c.value);
    fd.append('permissions', JSON.stringify(perms));
    fetch('api/manage_users.php', {method:'POST', body:fd}).then(r=>r.json()).then(res => {
        alert(res.message || (res.success ? 'تم' : 'خطأ'));
        if (res.success) { closeUserModal(); loadUsers(); }
    });
}
function deleteUser(id) {
    if (!confirm('حذف؟')) return;
    const fd = new FormData(); fd.append('action','delete'); fd.append('id', id);
    fetch('api/manage_users.php', {method:'POST', body:fd}).then(()=>loadUsers());
}
document.addEventListener('DOMContentLoaded', loadUsers);
</script>
<?php require_once 'includes/footer.php'; ?>
