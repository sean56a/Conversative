<?php
session_start();
if (!isset($_SESSION['user_id'])) {
  header('Location: index.php');
  exit;
}
$username = $_SESSION['username'];
$userId = $_SESSION['user_id'];
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Chat</title>
  <link rel="stylesheet" href="style.css">
  <script type="text/javascript" src="mess.js" defer></script>
  <style>
    /* ===== CHAT BOX ===== */
    #chat-box {
      height: 700px;
      overflow-y: auto;
      box-shadow: 0 2px 5px 0 #11121a66;
    }

    /* ===== CONVERSATION LIST ===== */
    #conversation-list {
      height: 700px;
      overflow-y: auto;
      box-shadow: 0 2px 5px 0 #11121a66;
      background: #f9fafb;
      padding: 1rem;
      border-radius: .5rem;
    }

    #conversation-list div {
      display: flex;
      align-items: center;
      justify-content: space-between;
      border-radius: .5rem;
      cursor: pointer;
      transition: background 0.2s, transform 0.1s;
      color: #111;
      width: 100%;
      /* ensures full width */
      box-sizing: border-box;
      /* makes padding count in width */
    }

    #conversation-list div:hover {
      background: #e5e7eb;
      transform: translateY(-1px);
    }

    #conversation-list img {
      width: 42px;
      height: 42px;
      border-radius: 50%;
      object-fit: cover;
      box-shadow: 0 1px 3px rgba(0, 0, 0, 0.15);
    }

    #conversation-list .user-info {
      flex: 1;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }

    #conversation-list .user-text {
      display: flex;
      flex-direction: column;
      justify-content: center;
    }

    #conversation-list .user-name {
      font-weight: 600;
      font-size: 0.95rem;
      color: #111;
    }

    #conversation-list .last-message {
      font-size: 0.85rem;
      color: #555;
      opacity: 0.9;
    }

    #conversation-list .time {
      font-size: 0.75rem;
      color: #9ca3af;
      white-space: nowrap;
      text-align: right;
    }
  </style>
</head>

<body>
  <!-- Sidebar -->
  <!-- Sidebar -->
  <nav id="sidebar">
    <ul>
      <li>
        <span class="logo">Conversative</span>
        <button onclick="toggleSidebar()" id="toggle-btn">
          <svg xmlns="http://www.w3.org/2000/svg" height="24px" viewBox="0 -960 960 960" width="24px" fill="#e8eaed">
            <path
              d="m313-480 155 156q11 11 11.5 27.5T468-268q-11 11-28 11t-28-11L228-452q-6-6-8.5-13t-2.5-15q0-8 2.5-15t8.5-13l184-184q11-11 27.5-11.5T468-692q11 11 11 28t-11 28L313-480Zm264 0 155 156q11 11 11.5 27.5T732-268q-11 11-28 11t-28-11L492-452q-6-6-8.5-13t-2.5-15q0-8 2.5-15t8.5-13l184-184q11-11 27.5-11.5T732-692q11 11 11 28t-11 28L577-480Z" />
          </svg>
        </button>
      </li>
      <li>
        <a href="dashboard.php">
          <svg xmlns="http://www.w3.org/2000/svg" height="24px" viewBox="0 -960 960 960" width="24px" fill="#e8eaed">
            <path
              d="M520-640v-160q0-17 11.5-28.5T560-840h240q17 0 28.5 11.5T840-800v160q0 17-11.5 28.5T800-600H560q-17 0-28.5-11.5T520-640ZM120-480v-320q0-17 11.5-28.5T160-840h240q17 0 28.5 11.5T440-800v320q0 17-11.5 28.5T400-440H160q-17 0-28.5-11.5T120-480Zm400 320v-320q0-17 11.5-28.5T560-520h240q17 0 28.5 11.5T840-480v320q0 17-11.5 28.5T800-120H560q-17 0-28.5-11.5T520-160Zm-400 0v-160q0-17 11.5-28.5T160-360h240q17 0 28.5 11.5T440-320v160q0 17-11.5 28.5T400-120H160q-17 0-28.5-11.5T120-160Zm80-360h160v-240H200v240Zm400 320h160v-240H600v240Zm0-480h160v-80H600v80ZM200-200h160v-80H200v80Zm160-320Zm240-160Zm0 240ZM360-280Z" />
          </svg>
          <span>Dashboard</span>
        </a>
      </li>

      <li class="active">
        <a href="mess.php">
          <svg xmlns="http://www.w3.org/2000/svg" height="24px" viewBox="0 0 24 24" width="24px" fill="#e8eaed">
            <path
              d="M20 2H4C2.897 2 2 2.897 2 4v14c0 1.103.897 2 2 2h14l4 4V4c0-1.103-.897-2-2-2zm-2 12H6v-2h12v2zm0-4H6V8h12v2z" />
          </svg>
          <span>Chat</span>
        </a>
      </li>

      <li>
        <a href="profile.php">
          <svg xmlns="http://www.w3.org/2000/svg" height="24px" viewBox="0 -960 960 960" width="24px" fill="#e8eaed">
            <path
              d="M480-480q-66 0-113-47t-47-113q0-66 47-113t113-47q66 0 113 47t47 113q0 66-47 113t-113 47ZM160-240v-32q0-34 17.5-62.5T224-378q62-31 126-46.5T480-440q66 0 130 15.5T736-378q29 15 46.5 43.5T800-272v32q0 33-23.5 56.5T720-160H240q-33 0-56.5-23.5T160-240Zm80 0h480v-32q0-11-5.5-20T700-306q-54-27-109-40.5T480-360q-56 0-111 13.5T260-306q-9 5-14.5 14t-5.5 20v32Zm240-320q33 0 56.5-23.5T560-640q0-33-23.5-56.5T480-720q-33 0-56.5 23.5T400-640q0 33 23.5 56.5T480-560Zm0-80Zm0 400Z" />
          </svg>
          <span>Profile</span>
        </a>
      </li>

      <li>
        <a href="user_settings.php">
          <svg xmlns="http://www.w3.org/2000/svg" height="24px" viewBox="0 0 24 24" width="24px" fill="#e8eaed">
            <path
              d="M19.43 12.98c.04-.32.07-.65.07-.98s-.03-.66-.07-.98l2.11-1.65c.19-.15.24-.42.12-.64l-2-3.46c-.12-.22-.39-.3-.61-.22l-2.49 1c-.52-.4-1.08-.73-1.69-.98l-.38-2.65A.495.495 0 0014 2h-4c-.25 0-.46.18-.49.42l-.38 2.65c-.61.25-1.17.58-1.69.98l-2.49-1c-.23-.09-.49 0-.61.22l-2 3.46c-.12.22-.07.49.12.64l2.11 1.65c-.05.32-.08.65-.08.98s.03.66.08.98l-2.11 1.65c-.19.15-.24.42-.12.64l2 3.46c.12.22.39.3.61.22l2.49-1c.52.4 1.08.73 1.69.98l.38 2.65c.03.24.24.42.49.42h4c.25 0 .46-.18.49-.42l.38-2.65c.61-.25 1.17-.58 1.69-.98l2.49 1c.23.09.49 0 .61-.22l2-3.46c.12-.22.07-.49-.12-.64l-2.11-1.65zM12 15.5c-1.93 0-3.5-1.57-3.5-3.5S10.07 8.5 12 8.5s3.5 1.57 3.5 3.5-1.57 3.5-3.5 3.5z" />
          </svg>
          <span>Settings</span>
        </a>
      </li>

      <li>
        <a href="logout.php">
          <svg xmlns="http://www.w3.org/2000/svg" height="24px" viewBox="0 0 24 24" width="24px" fill="#e8eaed">
            <path
              d="M16 13v-2H7V8l-5 4 5 4v-3h9zm3-10H5c-1.1 0-2 .9-2 2v6h2V5h14v14H5v-6H3v6c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2z" />
          </svg>
          <span>Logout</span>
        </a>
      </li>
    </ul>
  </nav>

  <!-- MAIN -->
  <main class="flex-1 flex flex-col h-screen p-4">
    <h2 class="text-3xl font-bold mb-4 text-gray-900 drop-shadow-md">
      Hi, <?php echo htmlspecialchars($username); ?>!
    </h2>

    <!-- Conversation List -->
    <div id="conversation-list" class="flex-1 rounded bg-white">
      <p class="text-gray-500 text-center mt-4">Loading conversations...</p>
    </div>

    <!-- Chat Section -->
    <div id="chat-section" style="display:none;">

      <!-- 🔙 Back Button -->
      <div style="display:flex;justify-content:flex-end;margin-bottom:10px;">
        <button id="back-button" style="
          padding:8px 18px;
          background:rgba(99,102,241,0.1);
          color:#4f46e5;
          border:1px solid rgba(99,102,241,0.3);
          border-radius:10px;
          cursor:pointer;
          font-weight:500;
          backdrop-filter:blur(10px);
          -webkit-backdrop-filter:blur(10px);
          box-shadow:0 2px 6px rgba(0,0,0,0.08);
          transition:all 0.25s ease;">
          ← Back
        </button>
      </div>

      <!-- Chat Box -->
      <div id="chat-box" class="flex-1 p-4 overflow-y-auto space-y-2 bg-gray-50 rounded shadow"></div>

      <!-- Send Form -->
      <form id="chat-form" class="flex mt-2 gap-2">
        <input type="text" name="message" placeholder="Type your message..."
          class="flex-1 p-3 border rounded outline-none" required>
        <button type="submit"
          class="bg-blue-500 text-white px-6 rounded hover:bg-blue-600 transition-colors">Send</button>
      </form>
    </div>
  </main>

  <script>
    const chatBox = document.getElementById('chat-box');
    const chatForm = document.getElementById('chat-form');
    const loggedInUser = "<?php echo addslashes($username); ?>";
    let currentChatUser = null;
    let fetchInterval = null;

    // 🔙 Back Button
    const backBtn = document.getElementById("back-button");
    backBtn.addEventListener("click", () => {
      document.getElementById('chat-section').style.display = 'none';
      document.getElementById('conversation-list').style.display = 'block';
      if (fetchInterval) clearInterval(fetchInterval);
    });
    backBtn.addEventListener("mouseenter", () => {
      backBtn.style.background = "rgba(99,102,241,0.2)";
      backBtn.style.transform = "translateY(-1px)";
    });
    backBtn.addEventListener("mouseleave", () => {
      backBtn.style.background = "rgba(99,102,241,0.1)";
      backBtn.style.transform = "translateY(0)";
    });

   // 🧩 Load Conversations (Safe)
async function loadConversations() {
  try {
    const res = await fetch('mess_controller.php?action=users');
    const users = await res.json();
    const container = document.getElementById('conversation-list');
    container.innerHTML = '';

    for (const u of users) {
      if (u.id == <?php echo $userId; ?>) continue;

      const msgRes = await fetch(`mess_controller.php?action=fetch&target_id=${u.id}`);
      const msgs = await msgRes.json();
      const last = msgs[msgs.length - 1];

      let lastMsgText = 'No messages yet';
      let lastMsgStyle = 'color:#6b7280;';
      let highlight = '';
      let timeText = '';

      if (last) {
        const time = new Date(last.timestamp);
        timeText = time.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });

        if (last.sender_id == <?php echo $userId; ?>) {
          lastMsgText = `You: ${last.message}`;
          lastMsgStyle = 'color:#4f46e5;';
        } else {
          lastMsgText = last.message;
          lastMsgStyle = 'color:#111;font-weight:600;';
          highlight = 'border-left:4px solid #6366f1;background:rgba(99,102,241,0.06);';
        }
      }

      // Create outer div
      const div = document.createElement('div');
      div.style.cssText = `display:flex;align-items:center;gap:.75rem;padding:.75rem;border-radius:.5rem;cursor:pointer;transition:background 0.2s,transform 0.1s;${highlight}`;
      div.onmouseenter = () => { div.style.background = 'rgba(99,102,241,0.1)'; };
      div.onmouseleave = () => { div.style.background = highlight ? 'rgba(99,102,241,0.06)' : 'transparent'; };
      div.onclick = () => openChat(u.id, u.username);

      // Avatar
      const avatarImg = document.createElement('img');
      avatarImg.src = u.avatar || 'https://via.placeholder.com/40';
      avatarImg.alt = u.username;
      avatarImg.style.cssText = 'width:42px;height:42px;border-radius:50%;object-fit:cover;box-shadow:0 1px 3px rgba(0,0,0,0.12);';

      // User info container
      const userInfo = document.createElement('div');
      userInfo.classList.add('user-info');

      const userText = document.createElement('div');
      userText.classList.add('user-text');

      const userName = document.createElement('div');
      userName.classList.add('user-name');
      userName.textContent = u.username;

      const lastMsg = document.createElement('div');
      lastMsg.classList.add('last-message');
      lastMsg.style.cssText = lastMsgStyle;
      lastMsg.textContent = lastMsgText;

      const timeDiv = document.createElement('div');
      timeDiv.classList.add('time');
      timeDiv.textContent = timeText;

      // Assemble elements
      userText.appendChild(userName);
      userText.appendChild(lastMsg);
      userInfo.appendChild(userText);
      userInfo.appendChild(timeDiv);

      div.appendChild(avatarImg);
      div.appendChild(userInfo);

      container.appendChild(div);
    }
  } catch (err) {
    console.error('Error loading conversations:', err);
  }
}


    // 💬 Open Chat
    async function openChat(userId, username) {
      currentChatUser = userId;
      document.getElementById('conversation-list').style.display = 'none';
      document.getElementById('chat-section').style.display = 'block';
      fetchMessages();
      if (fetchInterval) clearInterval(fetchInterval);
      fetchInterval = setInterval(fetchMessages, 1500);
    }

  // Helper function to escape HTML
function escapeHTML(str) {
  const div = document.createElement('div');
  div.textContent = str;
  return div.innerHTML;
}

// 📨 Fetch Messages
async function fetchMessages() {
  if (!currentChatUser) return;
  try {
    const res = await fetch(`mess_controller.php?action=fetch&target_id=${currentChatUser}`);
    const data = await res.json();
    chatBox.innerHTML = '';

    data.forEach(msg => {
      const msgEl = document.createElement('div');
      msgEl.classList.add('p-2', 'rounded-md', 'shadow-sm', 'max-w-xs', 'break-words');

      if (msg.username === loggedInUser) {
        msgEl.classList.add('bg-blue-100', 'text-blue-900', 'self-end', 'ml-auto');
      } else {
        msgEl.classList.add('bg-white', 'text-gray-800', 'self-start', 'mr-auto');
      }

      // Container for avatar + username
      const headerDiv = document.createElement('div');
      headerDiv.classList.add('flex', 'items-center', 'gap-2');
      headerDiv.style.alignItems = 'center';

      const avatarImg = document.createElement('img');
      avatarImg.src = msg.avatar || 'https://via.placeholder.com/40';
      avatarImg.alt = escapeHTML(msg.username);
      avatarImg.style.width = '36px';
      avatarImg.style.height = '36px';
      avatarImg.style.borderRadius = '50%';
      avatarImg.style.objectFit = 'cover';
      avatarImg.style.marginRight = '6px';

      const usernameStrong = document.createElement('strong');
      usernameStrong.style.lineHeight = '36px';
      usernameStrong.innerHTML = escapeHTML(msg.username);

      headerDiv.appendChild(avatarImg);
      headerDiv.appendChild(usernameStrong);
      msgEl.appendChild(headerDiv);

      // Message text
      const messageDiv = document.createElement('div');
      messageDiv.innerHTML = escapeHTML(msg.message);
      msgEl.appendChild(messageDiv);

      // Timestamp
      const timeDiv = document.createElement('div');
      timeDiv.classList.add('text-gray-500', 'text-xs', 'mt-1', 'text-right');
      timeDiv.textContent = new Date(msg.timestamp).toLocaleTimeString();
      msgEl.appendChild(timeDiv);

      chatBox.appendChild(msgEl);
    });

    chatBox.scrollTop = chatBox.scrollHeight;
  } catch (err) {
    console.error('Failed to fetch messages', err);
  }
}


    // 🚀 Send Message
    chatForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      if (!currentChatUser) return;
      const formData = new FormData(chatForm);
      formData.append('target_id', currentChatUser);
      formData.append('username', loggedInUser);

      try {
        await fetch('mess_controller.php?action=send', { method: 'POST', body: formData });
        chatForm.reset();
        fetchMessages();
      } catch (err) {
        console.error('Failed to send message', err);
      }
    });

    // 🔄 Initial Load
    loadConversations();
  </script>
</body>

</html>