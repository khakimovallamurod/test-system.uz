<?php
require_once '../config.php';
require_once '../includes/auth.php';

require_login();
check_role_access('teacher');

$teacher_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Check if post_max_size was exceeded
    if (empty($_POST) && empty($_FILES) && isset($_SERVER['CONTENT_LENGTH']) && $_SERVER['CONTENT_LENGTH'] > 0) {
        $_SESSION['flash_error'] = "Fayl hajmi juda katta! Server ruxsat etgan miqdordan oshib ketdi.";
    } elseif (isset($_POST['action'])) {
        if ($_POST['action'] === 'add') {
            $title = trim($_POST['title'] ?? '');
            $description = trim($_POST['description'] ?? '');

            if (empty($title) || empty($_FILES['video_file']['name'])) {
                $_SESSION['flash_error'] = "Barcha majburiy maydonlarni to'ldiring (Video kiritish majburiy)!";
            } else {
                $ext = strtolower(pathinfo($_FILES['video_file']['name'], PATHINFO_EXTENSION));
                if ($ext !== 'mp4') {
                    $_SESSION['flash_error'] = "Faqat MP4 formatidagi video yuklash mumkin!";
                } else {
                    $video_name = uniqid('vid_') . '.mp4';
                    $target = '../uploads/videos/' . $video_name;

                    echo "<pre>";
                    print_r($_FILES);
                    echo "\nTMP: " . $_FILES['video_file']['tmp_name'];
                    echo "\nTARGET DIR: " . realpath('../uploads/videos/');
                    echo "\nUPLOAD ERROR: " . $_FILES['video_file']['error'];
                    
                    if (!move_uploaded_file($_FILES['video_file']['tmp_name'], $target)) {
                        die("\nmove_uploaded_file() FAILED");
                    }
                    
                    // If we didn't die, it means move_uploaded_file succeeded. We will proceed to DB insert.
                    $insert = $db->insert('video_lessons', [
                        'title' => $title,
                        'description' => $description,
                        'video_file' => $video_name,
                        'teacher_id' => $teacher_id
                    ]);
                    if ($insert) {
                        die("\nUPLOAD OK (DB Inserted)");
                    } else {
                        die("\nUPLOAD OK (DB FAILED)");
                    }
                }
            }
        } elseif ($_POST['action'] === 'edit') {
            $id = (int)$_POST['id'];
            $title = trim($_POST['title'] ?? '');
            $description = trim($_POST['description'] ?? '');

            if (empty($title)) {
                $_SESSION['flash_error'] = "Video nomini kiritish majburiy!";
            } else {
                $check = $db->get_data_by_table('video_lessons', ['id' => $id, 'teacher_id' => $teacher_id]);
                if ($check) {
                    $video_name = $check['video_file'];
                    $upload_ok = true;

                    if (!empty($_FILES['video_file']['name'])) {
                        $ext = strtolower(pathinfo($_FILES['video_file']['name'], PATHINFO_EXTENSION));
                        if ($ext !== 'mp4') {
                            $_SESSION['flash_error'] = "Faqat MP4 formatidagi video yuklash mumkin!";
                            $upload_ok = false;
                        } else {
                            $new_video_name = uniqid('vid_') . '.mp4';
                            if (move_uploaded_file($_FILES['video_file']['tmp_name'], '../uploads/videos/' . $new_video_name)) {
                                if (file_exists('../uploads/videos/' . $video_name)) {
                                    @unlink('../uploads/videos/' . $video_name);
                                }
                                $video_name = $new_video_name;
                            } else {
                                $_SESSION['flash_error'] = "Yangi videoni yuklashda xatolik!";
                                $upload_ok = false;
                            }
                        }
                    }

                    if ($upload_ok) {
                        $update = $db->update('video_lessons', [
                            'title' => $title,
                            'description' => $description,
                            'video_file' => $video_name
                        ], "id=$id");
                        if ($update) $_SESSION['flash_success'] = "Video dars muvaffaqiyatli yangilandi!";
                        else $_SESSION['flash_error'] = "Xatolik yuz berdi!";
                    }
                }
            }
        } elseif ($_POST['action'] === 'delete') {
            $id = (int)$_POST['id'];
            $check = $db->get_data_by_table('video_lessons', ['id' => $id, 'teacher_id' => $teacher_id]);
            if ($check) {
                if (file_exists('../uploads/videos/' . $check['video_file'])) {
                    @unlink('../uploads/videos/' . $check['video_file']);
                }
                $delete = $db->delete('video_lessons', "id=$id");
                if ($delete) $_SESSION['flash_success'] = "Video dars o'chirildi!";
                else $_SESSION['flash_error'] = "Xatolik yuz berdi!";
            }
        }
    }
    header("Location: video_lessons.php");
    exit;
}

$error = $_SESSION['flash_error'] ?? '';
$success = $_SESSION['flash_success'] ?? '';
unset($_SESSION['flash_error'], $_SESSION['flash_success']);

// Fetch video lessons
$query = "SELECT * FROM video_lessons WHERE teacher_id = $teacher_id ORDER BY id DESC";
$result = $db->query($query);
$videos = [];
if($result) {
    while($row = mysqli_fetch_assoc($result)) {
        $videos[] = $row;
    }
}

// Function to extract Youtube ID removed

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<!-- Add SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<div class="flex-1 flex flex-col min-w-0 bg-slate-50">
    <?php include '../includes/navbar.php'; ?>
    
    <main class="flex-1 overflow-y-auto p-4 sm:p-6 pb-24 md:pb-6">
        <div class="w-full">
            <div class="flex justify-between items-center mb-6">
                <div>
                    <h1 class="text-2xl font-bold text-slate-900">Video Darslar</h1>
                    <p class="text-sm text-slate-500 mt-1">Yaratilgan video darslar ro'yxatini boshqarish</p>
                </div>
                <button onclick="openAddModal()" class="inline-flex items-center justify-center px-4 py-2 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-[#064e3b] hover:bg-green-900 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-900 transition-colors">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path></svg>
                    Yangi dars qo'shish
                </button>
            </div>

            <?php if ($error): ?>
                <div class="mb-4 p-4 rounded-xl bg-red-50 text-red-600 text-sm"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="mb-4 p-4 rounded-xl bg-green-50 text-green-600 text-sm"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>

            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                <div class="overflow-x-auto w-full">
                    <table class="min-w-full w-full divide-y divide-slate-200" id="videosTable">
                        <thead class="bg-slate-50">
                            <tr>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">№</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Rasm</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Nomi</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Izoh</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Sana</th>
                                <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-slate-500 uppercase tracking-wider">Amallar</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-slate-200">
                            <?php if (count($videos) > 0): ?>
                                <?php $i = 1; foreach ($videos as $row): 
                                    $video_path = "../uploads/videos/" . $row['video_file'];
                                ?>
                                    <tr class="hover:bg-slate-50 transition-colors">
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-500">
                                            <?php echo $i++; ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <video src="<?php echo htmlspecialchars($video_path); ?>" class="w-20 h-14 rounded object-cover bg-black" preload="metadata" muted></video>
                                        </td>
                                        <td class="px-6 py-4">
                                            <div class="text-sm font-semibold text-slate-900"><?php echo htmlspecialchars($row['title']); ?></div>
                                            <a href="<?php echo htmlspecialchars($video_path); ?>" target="_blank" class="text-xs text-blue-500 hover:underline">Videoni ko'rish</a>
                                        </td>
                                        <td class="px-6 py-4">
                                            <div class="text-sm text-slate-500 line-clamp-2 max-w-xs"><?php echo htmlspecialchars($row['description']); ?></div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-500">
                                            <?php echo date('d.m.Y H:i', strtotime($row['created_at'])); ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                            <button onclick="openEditModal(<?php echo htmlspecialchars(json_encode($row), ENT_QUOTES, 'UTF-8'); ?>)" class="text-indigo-600 hover:text-indigo-900 bg-indigo-50 hover:bg-indigo-100 p-2 rounded-lg transition-colors mr-2">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                            </button>
                                            <button onclick="deleteVideo(<?php echo $row['id']; ?>)" class="text-red-600 hover:text-red-900 bg-red-50 hover:bg-red-100 p-2 rounded-lg transition-colors">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="px-6 py-10 text-center text-slate-500">
                                        Hali hech qanday video dars yaratilmagan.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>
</div>

<!-- Modal (Add/Edit) -->
<div id="videoModal" class="fixed inset-0 z-[1200] hidden overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 bg-slate-900 bg-opacity-75 transition-opacity" aria-hidden="true" onclick="closeModal()"></div>
        <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
        <div class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full relative z-[1300]">
            <form method="POST" action="video_lessons.php" enctype="multipart/form-data">
                <input type="hidden" name="action" id="modalAction" value="add">
                <input type="hidden" name="id" id="modalId" value="">
                
                <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                    <h3 class="text-lg leading-6 font-medium text-slate-900 mb-5" id="modalTitle">Yangi video qo'shish</h3>
                    
                    <div class="space-y-4">
                        <div>
                            <label for="title" class="block text-sm font-medium text-slate-700 mb-1">Video nomi *</label>
                            <input type="text" name="title" id="title" required class="block w-full px-3 py-2 border border-slate-300 rounded-xl text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#064e3b] focus:border-transparent">
                        </div>
                        <div>
                            <label for="video_file" class="block text-sm font-medium text-slate-700 mb-1">Video fayl (MP4) *</label>
                            <input type="file" name="video_file" id="video_file" accept="video/mp4" class="block w-full px-3 py-2 border border-slate-300 rounded-xl text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#064e3b] focus:border-transparent">
                            <p class="text-xs text-slate-500 mt-1" id="videoFileHelp">Faqat .mp4 formatidagi videolar yuklash mumkin.</p>
                        </div>
                        <div>
                            <label for="description" class="block text-sm font-medium text-slate-700 mb-1">Qisqacha izoh (Tavsifi)</label>
                            <textarea name="description" id="description" rows="3" class="block w-full px-3 py-2 border border-slate-300 rounded-xl text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#064e3b] focus:border-transparent"></textarea>
                        </div>
                    </div>
                </div>
                <div class="bg-slate-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse border-t border-slate-200">
                    <button type="submit" class="w-full inline-flex justify-center rounded-xl border border-transparent shadow-sm px-4 py-2 bg-[#064e3b] text-base font-medium text-white hover:bg-green-900 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-900 sm:ml-3 sm:w-auto sm:text-sm transition-colors">
                        Saqlash
                    </button>
                    <button type="button" onclick="closeModal()" class="mt-3 w-full inline-flex justify-center rounded-xl border border-slate-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-slate-700 hover:bg-slate-50 focus:outline-none sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm transition-colors">
                        Bekor qilish
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Hidden Delete Form -->
<form id="deleteForm" method="POST" action="video_lessons.php" class="hidden">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="id" id="deleteId" value="">
</form>

<script>
    const modal = document.getElementById('videoModal');

    function openAddModal() {
        document.getElementById('modalTitle').textContent = "Yangi video qo'shish";
        document.getElementById('modalAction').value = "add";
        document.getElementById('modalId').value = "";
        document.getElementById('title').value = "";
        document.getElementById('description').value = "";
        document.getElementById('video_file').value = "";
        document.getElementById('video_file').required = true;
        document.getElementById('videoFileHelp').textContent = "Faqat .mp4 formatidagi videolar yuklash mumkin.";
        modal.classList.remove('hidden');
    }
    
    function openEditModal(data) {
        document.getElementById('modalTitle').innerText = 'Videoni tahrirlash';
        document.getElementById('modalAction').value = 'edit';
        document.getElementById('modalId').value = data.id;
        document.getElementById('title').value = data.title;
        document.getElementById('description').value = data.description;
        document.getElementById('video_file').value = "";
        document.getElementById('video_file').required = false;
        document.getElementById('videoFileHelp').textContent = "Yangi video yuklamasangiz, eskisi qoladi (Faqat MP4).";
        modal.classList.remove('hidden');
    }
    
    function closeModal() {
        modal.classList.add('hidden');
    }

    function deleteVideo(id) {
        Swal.fire({
            title: 'Haqiqatan ham o\'chirmoqchimisiz?',
            text: "Bu amalni qaytarib bo'lmaydi!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#94a3b8',
            confirmButtonText: 'Ha, o\'chirish!',
            cancelButtonText: 'Bekor qilish',
            scrollbarPadding: false,
            customClass: {
                popup: 'rounded-2xl z-[1500]'
            }
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('deleteId').value = id;
                document.getElementById('deleteForm').submit();
            }
        })
    }
</script>

<?php include '../includes/footer.php'; ?>
