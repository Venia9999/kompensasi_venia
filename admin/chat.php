<?php
require_once '../config/koneksi.php';
if (!isLoggedInAdmin()) redirect('../mahasiswa/login.php');

$menunggu = $conn->query("SELECT COUNT(*) as c FROM pengajuan WHERE status='Menunggu'")->fetch_assoc()['c'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat Mahasiswa - Admin SIKOMA</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        :root {
            --navy:#1A2B4A; --blue:#2E5BA8; --blue-light:#4A7FD4;
            --gold:#E8A020; --gold-light:#F5C460;
            --bg:#F0F4FA; --white:#FFFFFF; --text:#1A2B4A;
            --muted:#6B7A99; --border:#D8E2F0;
            --success:#16A34A; --danger:#DC2626; --warn:#D97706;
        }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: var(--bg); color: var(--text); display: flex; min-height: 100vh; overflow: hidden; }

        /* SIDEBAR (Diambil dari admin) */
        .sidebar {
            width: 260px; min-height: 100vh; position: fixed; top: 0; left: 0; z-index: 50;
            background: var(--navy); display: flex; flex-direction: column;
        }
        .sidebar-brand { padding: 24px 20px; border-bottom: 1px solid rgba(255,255,255,.08); display: flex; align-items: center; gap: 12px; }
        .sidebar-logo { width: 42px; height: 42px; border-radius: 10px; background: linear-gradient(135deg, var(--gold), var(--gold-light)); display: flex; align-items: center; justify-content: center; font-size: 18px; font-weight: 800; color: var(--navy); flex-shrink: 0; }
        .sidebar-brand .title { color: #fff; font-size: 16px; font-weight: 700; }
        .sidebar-brand .sub   { color: #94A9C9; font-size: 11px; }
        .sidebar-nav { flex: 1; padding: 20px 12px; display: flex; flex-direction: column; gap: 4px; }
        .nav-label { color: #4A6090; font-size: 11px; font-weight: 700; letter-spacing: 1.5px; text-transform: uppercase; padding: 12px 10px 6px; }
        .nav-item { display: flex; align-items: center; gap: 12px; padding: 11px 14px; border-radius: 10px; color: #94A9C9; text-decoration: none; font-size: 14px; font-weight: 500; transition: all .2s; position: relative; }
        .nav-item:hover { background: rgba(255,255,255,.07); color: #fff; }
        .nav-item.active { background: var(--blue); color: #fff; }
        .nav-item i { width: 18px; text-align: center; font-size: 14px; }
        .badge-nav { margin-left: auto; background: var(--gold); color: var(--navy); font-size: 11px; font-weight: 800; padding: 2px 8px; border-radius: 100px; }
        .sidebar-footer { padding: 16px 20px; border-top: 1px solid rgba(255,255,255,.08); }
        .admin-info { display: flex; align-items: center; gap: 10px; margin-bottom: 12px; }
        .admin-avatar { width: 38px; height: 38px; border-radius: 50%; background: linear-gradient(135deg, var(--blue), var(--blue-light)); display: flex; align-items: center; justify-content: center; color: #fff; font-size: 14px; font-weight: 700; flex-shrink: 0; }
        .admin-name { color: #fff; font-size: 14px; font-weight: 600; }
        .admin-role { color: #94A9C9; font-size: 12px; }
        .btn-logout { display: flex; align-items: center; gap: 8px; width: 100%; padding: 10px 14px; background: rgba(220,38,38,.15); color: #F87171; border: 1px solid rgba(220,38,38,.3); border-radius: 8px; font-family: inherit; font-size: 14px; font-weight: 600; cursor: pointer; text-decoration: none; transition: all .2s; }
        .btn-logout:hover { background: rgba(220,38,38,.25); }

        /* MAIN */
        .main { margin-left: 260px; flex: 1; display: flex; flex-direction: column; height: 100vh; }
        .topbar { background: var(--white); border-bottom: 1px solid var(--border); padding: 0 32px; height: 68px; display: flex; align-items: center; justify-content: space-between; flex-shrink: 0; }
        .topbar-left h1 { font-size: 18px; font-weight: 700; color: var(--navy); }
        .topbar-left p  { font-size: 13px; color: var(--muted); }

        /* CHAT LAYOUT */
        .content { flex: 1; display: flex; padding: 24px; gap: 24px; overflow: hidden; }
        
        .chat-sidebar { width: 320px; background: var(--white); border: 1px solid var(--border); border-radius: 16px; display: flex; flex-direction: column; overflow: hidden; flex-shrink: 0; }
        .cs-header { padding: 20px; border-bottom: 1px solid var(--border); }
        .cs-header h2 { font-size: 16px; font-weight: 700; color: var(--navy); margin-bottom: 12px; }
        .search-box { display: flex; align-items: center; background: var(--bg); border-radius: 8px; padding: 0 12px; }
        .search-box i { color: var(--muted); font-size: 14px; }
        .search-box input { flex: 1; background: transparent; border: none; padding: 10px; font-family: inherit; font-size: 13px; outline: none; }
        
        .user-list { flex: 1; overflow-y: auto; }
        .user-item { display: flex; align-items: center; gap: 12px; padding: 16px 20px; border-bottom: 1px solid var(--border); cursor: pointer; transition: background .2s; }
        .user-item:hover, .user-item.active { background: var(--bg); }
        .user-avatar { width: 42px; height: 42px; border-radius: 50%; background: linear-gradient(135deg, var(--gold), var(--gold-light)); color: var(--navy); display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 16px; flex-shrink: 0; position: relative; }
        .unread-badge { position: absolute; top: -2px; right: -2px; background: var(--danger); color: #fff; font-size: 10px; font-weight: 800; width: 18px; height: 18px; border-radius: 50%; display: flex; align-items: center; justify-content: center; border: 2px solid #fff; }
        .user-info { flex: 1; overflow: hidden; }
        .user-name { font-size: 14px; font-weight: 700; color: var(--navy); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; margin-bottom: 4px; }
        .user-msg { font-size: 12px; color: var(--muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        
        .chat-main { flex: 1; background: var(--white); border: 1px solid var(--border); border-radius: 16px; display: flex; flex-direction: column; overflow: hidden; }
        .chat-header { padding: 20px 24px; border-bottom: 1px solid var(--border); display: flex; align-items: center; gap: 14px; }
        .chat-header .avatar { width: 44px; height: 44px; border-radius: 50%; background: var(--gold); color: var(--navy); display: flex; align-items: center; justify-content: center; font-size: 18px; font-weight: 700; }
        .chat-header .info h2 { font-size: 16px; font-weight: 700; color: var(--navy); margin-bottom: 2px; }
        .chat-header .info p { font-size: 13px; color: var(--muted); }
        
        .chat-messages { flex: 1; padding: 24px; overflow-y: auto; background: var(--bg); display: flex; flex-direction: column; gap: 16px; }
        .message { max-width: 70%; display: flex; flex-direction: column; }
        .message.received { align-self: flex-start; }
        .message.sent { align-self: flex-end; }
        .message-bubble { padding: 12px 16px; border-radius: 16px; font-size: 14px; line-height: 1.5; }
        .message.received .message-bubble { background: var(--white); border: 1px solid var(--border); border-bottom-left-radius: 4px; color: var(--text); }
        .message.sent .message-bubble { background: var(--blue); color: var(--white); border-bottom-right-radius: 4px; }
        .message-time { font-size: 11px; color: var(--muted); margin-top: 4px; align-self: flex-end; }
        .message.received .message-time { align-self: flex-start; }
        
        .chat-input { padding: 20px 24px; border-top: 1px solid var(--border); background: var(--white); display: flex; gap: 12px; align-items: center; }
        .chat-input input { flex: 1; padding: 14px 20px; border: 1px solid var(--border); border-radius: 100px; font-family: inherit; font-size: 14px; outline: none; transition: border-color .2s; }
        .chat-input input:focus { border-color: var(--blue); }
        .btn-send { background: var(--blue); color: #fff; width: 48px; height: 48px; border-radius: 50%; border: none; cursor: pointer; display: flex; align-items: center; justify-content: center; font-size: 18px; transition: all .2s; }
        .btn-send:hover { background: var(--navy); transform: scale(1.05); }
        
        .empty-chat { flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: center; color: var(--muted); background: var(--white); }
        .empty-chat i { font-size: 48px; color: var(--border); margin-bottom: 16px; }
        .empty-chat h3 { font-size: 16px; color: var(--navy); margin-bottom: 8px; }
        .empty-chat p { font-size: 14px; text-align: center; }

    </style>
</head>
<body>

<aside class="sidebar">
    <div class="sidebar-brand">
        <div class="sidebar-logo">S</div>
        <div><div class="title">SIKOMA</div><div class="sub">Admin Panel</div></div>
    </div>
    <nav class="sidebar-nav">
        <div class="nav-label">Menu Utama</div>
        <a href="dashboard.php" class="nav-item"><i class="fa fa-tachometer-alt"></i> Dashboard</a>
        <a href="pengajuan.php" class="nav-item">
            <i class="fa fa-file-alt"></i> Pengajuan
            <?php if ($menunggu > 0): ?><span class="badge-nav"><?= $menunggu ?></span><?php endif; ?>
        </a>
        <a href="mahasiswa.php" class="nav-item"><i class="fa fa-user-graduate"></i> Mahasiswa</a>
        <a href="chat.php" class="nav-item active"><i class="fa fa-comments"></i> Chat Mahasiswa</a>
        
        <div class="nav-label">Data Master</div>
        <a href="kategori.php" class="nav-item"><i class="fa fa-tags"></i> Kategori Kegiatan</a>
        <a href="matkul.php" class="nav-item"><i class="fa fa-book"></i> Mata Kuliah</a>
        <a href="verifikasi.php" class="nav-item"><i class="fa fa-history"></i> Riwayat Verifikasi</a>
    </nav>
    <div class="sidebar-footer">
        <div class="admin-info">
            <div class="admin-avatar"><?= strtoupper(substr($_SESSION['admin_nama'], 0, 1)) ?></div>
            <div>
                <div class="admin-name"><?= htmlspecialchars($_SESSION['admin_nama']) ?></div>
                <div class="admin-role">Administrator</div>
            </div>
        </div>
        <a href="logout.php" class="btn-logout"><i class="fa fa-sign-out-alt"></i> Keluar</a>
    </div>
</aside>

<div class="main">
    <div class="topbar">
        <div class="topbar-left">
            <h1>Chat Mahasiswa</h1>
            <p>Pusat bantuan dan komunikasi dengan mahasiswa</p>
        </div>
    </div>

    <div class="content">
        <!-- List Mahasiswa -->
        <div class="chat-sidebar">
            <div class="cs-header">
                <h2>Daftar Pesan</h2>
                <div class="search-box">
                    <i class="fa fa-search"></i>
                    <input type="text" id="search-user" placeholder="Cari mahasiswa...">
                </div>
            </div>
            <div class="user-list" id="user-list">
                <!-- User items rendered by JS -->
            </div>
        </div>

        <!-- Chat Area -->
        <div class="chat-main" id="chat-main" style="display:none;">
            <div class="chat-header">
                <div class="avatar" id="active-avatar">A</div>
                <div class="info">
                    <h2 id="active-name">Nama Mahasiswa</h2>
                    <p id="active-nim">NIM - Prodi</p>
                </div>
            </div>
            
            <div class="chat-messages" id="chat-messages">
                <!-- Messages rendered by JS -->
            </div>
            
            <form class="chat-input" id="chat-form">
                <input type="text" id="message-input" placeholder="Tulis balasan..." required autocomplete="off">
                <button type="submit" class="btn-send"><i class="fa fa-paper-plane"></i></button>
            </form>
        </div>
        
        <div class="empty-chat" id="empty-state">
            <i class="fa fa-comments"></i>
            <h3>Pilih Obrolan</h3>
            <p>Pilih mahasiswa dari daftar di sebelah kiri untuk mulai membaca dan membalas pesan.</p>
        </div>
    </div>
</div>

<script>
    const userList = document.getElementById('user-list');
    const chatMain = document.getElementById('chat-main');
    const emptyState = document.getElementById('empty-state');
    const chatMessages = document.getElementById('chat-messages');
    const chatForm = document.getElementById('chat-form');
    const messageInput = document.getElementById('message-input');
    const searchUser = document.getElementById('search-user');
    
    let activeUserId = null;
    let users = [];
    let lastMessageCount = 0;

    function formatTime(datetimeStr) {
        if (!datetimeStr) return '';
        const date = new Date(datetimeStr);
        return date.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
    }

    function fetchUserList() {
        fetch('../api_chat.php?action=get_chat_list')
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    users = data.data;
                    renderUserList(users);
                }
            })
            .catch(error => console.error('Error:', error));
    }

    function renderUserList(listToRender) {
        userList.innerHTML = '';
        if (listToRender.length === 0) {
            userList.innerHTML = '<div style="padding:20px;text-align:center;color:#6B7A99;font-size:13px;">Tidak ada mahasiswa</div>';
            return;
        }

        let hasSelected = false;

        listToRender.forEach(user => {
            const el = document.createElement('div');
            el.className = `user-item ${user.id_mahasiswa == activeUserId ? 'active' : ''}`;
            el.onclick = () => selectUser(user);
            
            const badge = user.unread_count > 0 ? `<div class="unread-badge">${user.unread_count}</div>` : '';
            const initial = user.nama ? user.nama.charAt(0).toUpperCase() : 'M';
            
            el.innerHTML = `
                <div class="user-avatar">${initial}${badge}</div>
                <div class="user-info">
                    <div class="user-name">${user.nama}</div>
                    <div class="user-msg">${user.last_message || 'Belum ada pesan'}</div>
                </div>
            `;
            userList.appendChild(el);

            // Auto-select first user with unread message or first user overall if none is selected
            if (!activeUserId && !hasSelected && user.last_message) {
                selectUser(user);
                hasSelected = true;
            }
        });

        // If still no user selected, select the first one
        if (!activeUserId && listToRender.length > 0) {
            selectUser(listToRender[0]);
        }
    }
    
    searchUser.addEventListener('input', function(e) {
        const val = e.target.value.toLowerCase();
        const filtered = users.filter(u => u.nama.toLowerCase().includes(val) || u.nim.includes(val));
        renderUserList(filtered);
    });

    function selectUser(user) {
        activeUserId = user.id_mahasiswa;
        document.getElementById('active-name').innerText = user.nama;
        document.getElementById('active-nim').innerText = `${user.nim} - ${user.prodi}`;
        document.getElementById('active-avatar').innerText = user.nama.charAt(0).toUpperCase();
        
        emptyState.style.display = 'none';
        chatMain.style.display = 'flex';
        
        // Re-render list to show active state and clear unread count if any
        const uIdx = users.findIndex(u => u.id_mahasiswa == activeUserId);
        if(uIdx > -1) users[uIdx].unread_count = 0;
        renderUserList(users);
        
        lastMessageCount = 0; // reset
        chatMessages.innerHTML = '<div style="text-align:center;color:var(--muted);margin-top:20px;">Memuat pesan...</div>';
        fetchMessages();
    }

    function fetchMessages() {
        if (!activeUserId) return;
        
        fetch(`../api_chat.php?action=get_messages&target_id=${activeUserId}&target_type=mahasiswa`)
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    renderMessages(data.data);
                }
            })
            .catch(error => console.error('Error fetching messages:', error));
    }

    function renderMessages(messages) {
        if (messages.length === 0) {
            chatMessages.innerHTML = '<div style="text-align:center;color:var(--muted);margin-top:20px;">Belum ada pesan.</div>';
            return;
        }
        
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
        
        if (isScrolledToBottom || lastMessageCount === messages.length) {
            chatMessages.scrollTop = chatMessages.scrollHeight;
        }
    }

    chatForm.addEventListener('submit', function(e) {
        e.preventDefault();
        const msgText = messageInput.value.trim();
        if (!msgText || !activeUserId) return;
        
        const formData = new URLSearchParams();
        formData.append('action', 'send_message');
        formData.append('target_id', activeUserId);
        formData.append('target_type', 'mahasiswa');
        formData.append('message', msgText);
        
        // Optimistic UI
        const msgEl = document.createElement('div');
        msgEl.className = 'message sent';
        msgEl.innerHTML = `
            <div class="message-bubble">${msgText}</div>
            <div class="message-time">${formatTime(new Date().toISOString())}</div>
        `;
        if(chatMessages.innerHTML.includes('Belum ada pesan')) chatMessages.innerHTML = '';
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
                fetchUserList(); // Update last message in sidebar
            }
        })
        .catch(error => console.error('Error sending message:', error));
    });

    // Polling
    fetchUserList();
    setInterval(() => {
        fetchUserList();
        if (activeUserId) fetchMessages();
    }, 3000);
</script>

</body>
</html>
