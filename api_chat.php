<?php
require_once 'config/koneksi.php';

header('Content-Type: application/json');

// Pastikan user login (bisa admin atau mahasiswa)
if (!isLoggedInAdmin() && !isLoggedInMahasiswa()) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$action = isset($_GET['action']) ? $_GET['action'] : (isset($_POST['action']) ? $_POST['action'] : '');

// Tentukan identitas user saat ini
$current_user_id = null;
$current_user_type = null;

if (isLoggedInAdmin()) {
    $current_user_id = $_SESSION['admin_id'];
    $current_user_type = 'admin';
} else {
    $current_user_id = $_SESSION['mahasiswa_id'];
    $current_user_type = 'mahasiswa';
}

if ($action === 'get_messages') {
    $target_id = isset($_GET['target_id']) ? (int)$_GET['target_id'] : 0;
    $target_type = isset($_GET['target_type']) ? sanitize($_GET['target_type']) : '';
    
    if (!$target_id || !$target_type) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid parameters']);
        exit;
    }
    
    // Tandai pesan sudah dibaca jika penerima adalah user saat ini
    $update_read = $conn->query("UPDATE pesan SET status_baca = 1 WHERE id_pengirim = $target_id AND tipe_pengirim = '$target_type' AND id_penerima = $current_user_id AND tipe_penerima = '$current_user_type' AND status_baca = 0");

    // Ambil percakapan
    $query = "SELECT * FROM pesan WHERE 
              (id_pengirim = $current_user_id AND tipe_pengirim = '$current_user_type' AND id_penerima = $target_id AND tipe_penerima = '$target_type') 
              OR 
              (id_pengirim = $target_id AND tipe_pengirim = '$target_type' AND id_penerima = $current_user_id AND tipe_penerima = '$current_user_type') 
              ORDER BY waktu_kirim ASC";
              
    $result = $conn->query($query);
    $messages = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $messages[] = [
                'id_pesan' => $row['id_pesan'],
                'id_pengirim' => $row['id_pengirim'],
                'tipe_pengirim' => $row['tipe_pengirim'],
                'pesan' => htmlspecialchars($row['pesan']),
                'waktu_kirim' => $row['waktu_kirim'],
                'is_me' => ($row['id_pengirim'] == $current_user_id && $row['tipe_pengirim'] == $current_user_type)
            ];
        }
    }
    
    echo json_encode(['status' => 'success', 'data' => $messages]);
    exit;
}

elseif ($action === 'send_message') {
    $target_id = isset($_POST['target_id']) ? (int)$_POST['target_id'] : 0;
    $target_type = isset($_POST['target_type']) ? sanitize($_POST['target_type']) : '';
    $message = isset($_POST['message']) ? sanitize($_POST['message']) : '';
    
    if (!$target_id || !$target_type || empty($message)) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid parameters']);
        exit;
    }
    
    $query = "INSERT INTO pesan (id_pengirim, tipe_pengirim, id_penerima, tipe_penerima, pesan, status_baca) VALUES 
              ($current_user_id, '$current_user_type', $target_id, '$target_type', '$message', 0)";
              
    if ($conn->query($query)) {
        echo json_encode(['status' => 'success', 'message' => 'Message sent']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Failed to send message']);
    }
    exit;
}

elseif ($action === 'get_chat_list') {
    // Biasanya ini dipanggil oleh Admin untuk melihat daftar mahasiswa
    if ($current_user_type === 'admin') {
        // Ambil semua mahasiswa, dan cari pesan terakhir (jika ada) dan jumlah pesan belum dibaca
        $query = "SELECT m.id_mahasiswa, m.nama, m.nim, m.prodi, m.foto,
                  (SELECT pesan FROM pesan WHERE 
                    (id_pengirim = m.id_mahasiswa AND tipe_pengirim = 'mahasiswa' AND id_penerima = $current_user_id AND tipe_penerima = 'admin') OR
                    (id_pengirim = $current_user_id AND tipe_pengirim = 'admin' AND id_penerima = m.id_mahasiswa AND tipe_penerima = 'mahasiswa')
                   ORDER BY waktu_kirim DESC LIMIT 1) as last_message,
                  (SELECT waktu_kirim FROM pesan WHERE 
                    (id_pengirim = m.id_mahasiswa AND tipe_pengirim = 'mahasiswa' AND id_penerima = $current_user_id AND tipe_penerima = 'admin') OR
                    (id_pengirim = $current_user_id AND tipe_pengirim = 'admin' AND id_penerima = m.id_mahasiswa AND tipe_penerima = 'mahasiswa')
                   ORDER BY waktu_kirim DESC LIMIT 1) as last_time,
                  (SELECT COUNT(*) FROM pesan WHERE id_pengirim = m.id_mahasiswa AND tipe_pengirim = 'mahasiswa' AND id_penerima = $current_user_id AND tipe_penerima = 'admin' AND status_baca = 0) as unread_count
                  FROM mahasiswa m
                  ORDER BY last_time DESC, m.nama ASC";
                  
        $result = $conn->query($query);
        $list = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $list[] = [
                    'id_mahasiswa' => $row['id_mahasiswa'],
                    'nama' => htmlspecialchars($row['nama']),
                    'nim' => $row['nim'],
                    'prodi' => htmlspecialchars($row['prodi']),
                    'foto' => $row['foto'],
                    'last_message' => htmlspecialchars($row['last_message'] ?? ''),
                    'last_time' => $row['last_time'],
                    'unread_count' => $row['unread_count']
                ];
            }
        }
        echo json_encode(['status' => 'success', 'data' => $list]);
        exit;
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Unauthorized for this action']);
        exit;
    }
}

elseif ($action === 'get_unread_count') {
    // Ambil jumlah pesan yang belum dibaca secara total
    $query = "SELECT COUNT(*) as c FROM pesan WHERE id_penerima = $current_user_id AND tipe_penerima = '$current_user_type' AND status_baca = 0";
    $count = $conn->query($query)->fetch_assoc()['c'];
    echo json_encode(['status' => 'success', 'unread_count' => $count]);
    exit;
}

echo json_encode(['status' => 'error', 'message' => 'Unknown action']);
