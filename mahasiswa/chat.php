<?php
require_once '../config/koneksi.php';
if (!isLoggedInMahasiswa()) redirect('login.php');

$id = $_SESSION['mahasiswa_id'];

// Data mahasiswa
$mhs = $conn->query("SELECT * FROM mahasiswa WHERE id_mahasiswa = $id")->fetch_assoc();

// Asumsi Admin ID yang dituju adalah 1 (Administrator utama)
// Bisa juga di-query dari tabel admin jika ada banyak admin
$admin_id = 1; 

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Chat Admin - SIKOMA Mahasiswa</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        :root {
            --navy: #1A2B4A; --blue: #2E5BA8; --blue-light: #4A7FD4;
            --gold: #E8A020; --gold-light: #F5C460;
            --bg: #F0F4FA; --white: #fff; --text: #1A2B4A;
            --muted: #6B7A99; --border: #D8E2F0;
            --success: #16A34A; --danger: #DC2626; --warn: #D97706;
        }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: var(--bg); color: var(--text); display: flex; min-height: 100vh; }

        /* SIDEBAR (Diambil dari struktur yang ada) */
        .sidebar { width: 260px; min-height: 100vh; position: fixed; top: 0; left: 0; z-index: 50; background: var(--navy); display: flex; flex-direction: column; }
        .sidebar-brand { padding: 24px 20px; border-bottom: 1px solid rgba(255,255,255,.08); display: flex; align-items: center; gap: 12px; }
        .sidebar-logo { width: 42px; height: 42px; border-radius: 10px; background: linear-gradient(135deg, var(--gold), var(--gold-light)); display: flex; align-items: center; justify-content: center; font-size: 18px; font-weight: 800; color: var(--navy); flex-shrink: 0; }
        .sidebar-brand .title { color: #fff; font-size: 16px; font-weight: 700; }
        .sidebar-brand .sub { color: #94A9C9; font-size: 11px; }
        .sidebar-nav { flex: 1; padding: 20px 12px; display: flex; flex-direction: column; gap: 4px; }
        .nav-label { color: #4A6090; font-size: 11px; font-weight: 700; letter-spacing: 1.5px; text-transform: uppercase; padding: 12px 10px 6px; }
        .nav-item { display: flex; align-items: center; gap: 12px; padding: 11px 14px; border-radius: 10px; color: #94A9C9; text-decoration: none; font-size: 14px; font-weight: 500; transition: all .2s; }
        .nav-item:hover { background: rgba(255,255,255,.07); color: #fff; }
        .nav-item.active { background: var(--blue); color: #fff; }
        .nav-item i { width: 18px; text-align: center; }
        .sidebar-footer { padding: 16px 20px; border-top: 1px solid rgba(255,255,255,.08); }
        .mhs-info { display: flex; align-items: center; gap: 10px; margin-bottom: 12px; }
        .mhs-avatar { width: 40px; height: 40px; border-radius: 50%; background: linear-gradient(135deg, var(--gold), var(--gold-light)); display: flex; align-items: center; justify-content: center; font-size: 16px; font-weight: 800; color: var(--navy); flex-shrink: 0; }
        .mhs-name { color: #fff; font-size: 13px; font-weight: 700; }
        .mhs-nim  { color: #94A9C9; font-size: 11px; }
        .btn-logout { display: flex; align-items: center; gap: 8px; width: 100%; padding: 10px 14px; background: rgba(220,38,38,.15); color: #F87171; border: 1px solid rgba(220,38,38,.3); border-radius: 8px; font-family: inherit; font-size: 14px; font-weight: 600; cursor: pointer; text-decoration: none; transition: all .2s; }
        .btn-logout:hover { background: rgba(220,38,38,.25); }

        /* MAIN */
        .main { margin-left: 260px; flex: 1; display: flex; flex-direction: column; height: 100vh; }
        .topbar { background: var(--white); border-bottom: 1px solid var(--border); padding: 0 32px; height: 68px; display: flex; align-items: center; justify-content: space-between; position: sticky; top: 0; z-index: 40; }
        .topbar-left h1 { font-size: 18px; font-weight: 700; color: var(--navy); }
        .topbar-left p  { font-size: 13px; color: var(--muted); }
        .content { padding: 28px 32px; flex: 1; display: flex; flex-direction: column; overflow: hidden; }

        /* CHAT UI */
        .chat-container { background: var(--white); border: 1px solid var(--border); border-radius: 16px; display: flex; flex-direction: column; flex: 1; overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,0.03); }
        .chat-header { padding: 20px 24px; border-bottom: 1px solid var(--border); display: flex; align-items: center; gap: 14px; background: #fff; }
        .chat-header .avatar { width: 44px; height: 44px; border-radius: 50%; background: var(--blue-light); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 18px; font-weight: 700; }
        .chat-header .info h2 { font-size: 16px; font-weight: 700; color: var(--navy); margin-bottom: 2px; }
        .chat-header .info p { font-size: 13px; color: var(--success); display: flex; align-items: center; gap: 6px; font-weight: 600; }
        .chat-header .info p::before { content: ''; width: 8px; height: 8px; background: var(--success); border-radius: 50%; display: inline-block; }
        
        .chat-messages { flex: 1; padding: 24px; overflow-y: auto; background: var(--bg); display: flex; flex-direction: column; gap: 16px; }
        .message { max-width: 70%; display: flex; flex-direction: column; }
        .message.received { align-self: flex-start; }
        .message.sent { align-self: flex-end; }
        .message-bubble { padding: 12px 16px; border-radius: 16px; font-size: 14px; line-height: 1.5; position: relative; }
        .message.received .message-bubble { background: var(--white); border: 1px solid var(--border); border-bottom-left-radius: 4px; color: var(--text); }
        .message.sent .message-bubble { background: var(--blue); color: var(--white); border-bottom-right-radius: 4px; }
        .message-time { font-size: 11px; color: var(--muted); margin-top: 4px; align-self: flex-end; }
        .message.received .message-time { align-self: flex-start; }
        
        .chat-input { padding: 20px 24px; border-top: 1px solid var(--border); background: var(--white); display: flex; gap: 12px; align-items: center; }
        .chat-input input { flex: 1; padding: 14px 20px; border: 1px solid var(--border); border-radius: 100px; font-family: inherit; font-size: 14px; outline: none; transition: border-color .2s; }
        .chat-input input:focus { border-color: var(--blue); }
        .btn-send { background: var(--blue); color: #fff; width: 48px; height: 48px; border-radius: 50%; border: none; cursor: pointer; display: flex; align-items: center; justify-content: center; font-size: 18px; transition: all .2s; }
        .btn-send:hover { background: var(--navy); transform: scale(1.05); }
        .btn-send:active { transform: scale(0.95); }
        
        /* Empty State */
        .empty-chat { flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: center; color: var(--muted); }
        .empty-chat i { font-size: 48px; color: var(--border); margin-bottom: 16px; }
        .empty-chat h3 { font-size: 16px; color: var(--navy); margin-bottom: 8px; }
        .empty-chat p { font-size: 14px; text-align: center; max-width: 300px; }

    </style>
</head>
<body>

<aside class="sidebar">
    <div class="sidebar-brand">
        <div class="sidebar-logo">S</div>
        <div><div class="title">SIKOMA</div><div class="sub">Portal Mahasiswa</div></div>
    </div>
    <nav class="sidebar-nav">
        <div class="nav-label">Menu</div>
        <a href="dashboard.php" class="nav-item"><i class="fa fa-tachometer-alt"></i> Dashboard</a>
        <a href="pengajuan.php" class="nav-item"><i class="fa fa-paper-plane"></i> Ajukan Kegiatan</a>
        <a href="riwayat.php" class="nav-item"><i class="fa fa-history"></i> Riwayat Pengajuan</a>
        <a href="chat.php" class="nav-item active"><i class="fa fa-comments"></i> Chat Admin</a>
        <div class="nav-label">Akun</div>
        <a href="profil.php" class="nav-item"><i class="fa fa-user"></i> Profil Saya</a>
    </nav>
    <div class="sidebar-footer">
        <div class="mhs-info">
            <?php if (!empty($mhs['foto']) && file_exists("../uploads/profil/".$mhs['foto'])): ?>
                <img src="../uploads/profil/<?= $mhs['foto'] ?>" class="mhs-avatar" style="object-fit:cover;">
            <?php else: ?>
                <div class="mhs-avatar"><?= strtoupper(substr($mhs['nama'], 0, 1)) ?></div>
            <?php endif; ?>
            <div>
                <div class="mhs-name"><?= htmlspecialchars($mhs['nama']) ?></div>
                <div class="mhs-nim"><?= $mhs['nim'] ?></div>
            </div>
        </div>
        <a href="logout.php" class="btn-logout"><i class="fa fa-sign-out-alt"></i> Keluar</a>
    </div>
</aside>

<div class="main">
    <div class="topbar">
        <div class="topbar-left">
            <h1>Chat dengan Admin</h1>
            <p>Tanyakan seputar kompensasi langsung ke admin</p>
        </div>
    </div>

    <div class="content">
        <div class="chat-container">
            <div class="chat-header">
                <div class="avatar"><i class="fa fa-user-shield"></i></div>
                <div class="info">
                    <h2>Administrator</h2>
                    <p>Online</p>
                </div>
            </div>
            
            <div class="chat-messages" id="chat-messages">
                <!-- Pesan akan dimuat di sini oleh JS -->
                <div class="empty-chat" id="empty-chat" style="display:none;">
                    <i class="fa fa-comments"></i>
                    <h3>Belum ada pesan</h3>
                    <p>Mulai percakapan dengan admin sekarang.</p>
                </div>
            </div>
            
            <form class="chat-input" id="chat-form">
                <input type="text" id="message-input" placeholder="Tulis pesan..." required autocomplete="off">
                <button type="submit" class="btn-send"><i class="fa fa-paper-plane"></i></button>
            </form>
        </div>
    </div>
</div>

<script>
    const adminId = <?= $admin_id ?>;
    const chatMessages = document.getElementById('chat-messages');
    const chatForm = document.getElementById('chat-form');
    const messageInput = document.getElementById('message-input');
    const emptyChat = document.getElementById('empty-chat');
    
    let lastMessageCount = 0;

    function formatTime(datetimeStr) {
        const date = new Date(datetimeStr);
        return date.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
    }

    function renderMessages(messages) {
        if (messages.length === 0) {
            emptyChat.style.display = 'flex';
            return;
        }
        
        emptyChat.style.display = 'none';
        
        if (messages.length === lastMessageCount) return; // No new messages
        
        const isScrolledToBottom = chatMessages.scrollHeight - chatMessages.clientHeight <= chatMessages.scrollTop + 50;
        
        chatMessages.innerHTML = '';
        messages.forEach(msg => {
            const isMe = msg.is_me;
            const msgClass = isMe ? 'sent' : 'received';
            
            const msgEl = document.createElement('div');
            msgEl.className = `message ${msgClass}`;
            msgEl.innerHTML = `
                <div class="message-bubble">${msg.pesan}</div>
                <div class="message-time">${formatTime(msg.waktu_kirim)}</div>
            `;
            chatMessages.appendChild(msgEl);
        });
        
        lastMessageCount = messages.length;
        
        // Auto scroll
        if (isScrolledToBottom || lastMessageCount === messages.length) {
            chatMessages.scrollTop = chatMessages.scrollHeight;
        }
    }

    function fetchMessages() {
        fetch(`../api_chat.php?action=get_messages&target_id=${adminId}&target_type=admin`)
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    renderMessages(data.data);
                }
            })
            .catch(error => console.error('Error fetching messages:', error));
    }

    chatForm.addEventListener('submit', function(e) {
        e.preventDefault();
        const msgText = messageInput.value.trim();
        if (!msgText) return;
        
        const formData = new URLSearchParams();
        formData.append('action', 'send_message');
        formData.append('target_id', adminId);
        formData.append('target_type', 'admin');
        formData.append('message', msgText);
        
        // Optimistic UI update
        const tempMsg = {
            pesan: msgText,
            waktu_kirim: new Date().toISOString(),
            is_me: true
        };
        const msgEl = document.createElement('div');
        msgEl.className = 'message sent';
        msgEl.innerHTML = `
            <div class="message-bubble">${tempMsg.pesan}</div>
            <div class="message-time">${formatTime(tempMsg.waktu_kirim)}</div>
        `;
        emptyChat.style.display = 'none';
        chatMessages.appendChild(msgEl);
        chatMessages.scrollTop = chatMessages.scrollHeight;
        messageInput.value = '';
        
        fetch('../api_chat.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: formData.toString()
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                fetchMessages();
            } else {
                alert('Gagal mengirim pesan');
            }
        })
        .catch(error => console.error('Error sending message:', error));
    });

    // Fetch messages initially and every 3 seconds
    fetchMessages();
    setInterval(fetchMessages, 3000);
</script>

</body>
</html>
