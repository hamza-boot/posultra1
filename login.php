<?php
// login.php
session_start();
require_once 'config/db.php';

// إذا كان المستخدم مسجلاً دخوله بالفعل، نقوم بإعادة توجيهه للمكان المناسب
if (isset($_SESSION['user_id'])) {
    require_once __DIR__ . '/config/permissions.php';
    if (empty($_SESSION['permissions'])) {
        $_SESSION['permissions'] = load_user_permissions($pdo, (int)$_SESSION['user_id']);
    }
    if (in_array('view_dashboard', $_SESSION['permissions'], true)) {
        header('Location: mobile.php');
    } elseif (in_array('use_pos', $_SESSION['permissions'], true)) {
        header('Location: pos.php');
    } else {
        header('Location: inventory.php');
    }
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    if (!empty($username) && !empty($password)) {
        try {
            // الاستعلام للتحقق من بيانات المستخدم (الرقم السري محفوظ كنص عادي في قاعدة البيانات)
            $stmt = $pdo->prepare("SELECT id, username, password, role, branch_id FROM users WHERE username = ? LIMIT 1");
            $stmt->execute([$username]);
            $user = $stmt->fetch();

            if ($user && $password === $user['password']) {
                require_once __DIR__ . '/config/permissions.php';
                $_SESSION['user_id']   = $user['id'];
                $_SESSION['username']  = $user['username'];
                $_SESSION['role']      = $user['role'];
                $_SESSION['branch_id'] = $user['branch_id'] ?? 1;
                $_SESSION['permissions'] = load_user_permissions($pdo, (int)$user['id']);

                if (in_array('view_dashboard', $_SESSION['permissions'], true)) {
                    header('Location: mobile.php');
                } elseif (in_array('use_pos', $_SESSION['permissions'], true)) {
                    header('Location: pos.php');
                } else {
                    header('Location: inventory.php');
                }
                exit;
            } else {
                $error = 'اسم المستخدم أو كلمة المرور غير صحيحة!';
            }
        } catch (\PDOException $e) {
            $error = 'حدث خطأ في قاعدة البيانات: ' . $e->getMessage();
        }
    } else {
        $error = 'الرجاء إدخال جميع الحقول!';
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="manifest" href="manifest.json">
    <meta name="theme-color" content="#2563eb">
    <title>تسجيل الدخول - PosUltra1</title>
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #1e3a8a, #3b82f6);
        }
    </style>
</head>
<body class="h-screen flex items-center justify-center p-4">

    <div class="bg-white/95 backdrop-blur-md p-8 rounded-2xl shadow-2xl max-w-md w-full border border-white/20">
        <!-- شعار وعنوان النظام -->
        <div class="text-center mb-8">
            <div class="bg-blue-600 text-white w-16 h-16 rounded-2xl flex items-center justify-center mx-auto mb-4 shadow-lg">
                <i class="fa-solid fa-cash-register text-3xl"></i>
            </div>
            <h2 class="text-2xl font-black text-gray-800">نِظام PosUltra1</h2>
            <p class="text-sm text-gray-500 mt-1">تسجيل الدخول لإدارة المحل ونقاط البيع</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="bg-red-50 border-r-4 border-red-500 text-red-700 p-3 rounded mb-6 text-sm flex items-center gap-2">
                <i class="fa-solid fa-triangle-exclamation"></i>
                <span><?php echo $error; ?></span>
            </div>
        <?php endif; ?>

        <!-- استمارة تسجيل الدخول -->
        <form action="login.php" method="POST" class="space-y-5">
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-2">اسم المستخدم</label>
                <div class="relative">
                    <span class="absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400">
                        <i class="fa-solid fa-user"></i>
                    </span>
                    <input type="text" name="username" required placeholder="ادخل اسم المستخدم..." 
                           class="w-full pl-4 pr-10 py-3 border rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 border-gray-200 transition">
                </div>
            </div>

            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-2">كلمة المرور</label>
                <div class="relative">
                    <span class="absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400">
                        <i class="fa-solid fa-lock"></i>
                    </span>
                    <input type="password" name="password" required placeholder="ادخل كلمة المرور..." 
                           class="w-full pl-4 pr-10 py-3 border rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 border-gray-200 transition">
                </div>
            </div>

            <button type="submit" 
                    class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 px-4 rounded-xl transition shadow-lg hover:shadow-blue-500/20 flex justify-center items-center gap-2">
                <i class="fa-solid fa-right-to-bracket"></i> دخول للنظام
            </button>
        </form>

        <div class="text-center mt-6 text-xs text-gray-400">
            نسخة التطوير PosUltra1 - 2026
        </div>
    </div>

</body>
</html>
