<template>
  <div class="chat-widget">
    <!-- Chat Icon -->
    <div class="chat-icon" @click="toggleChat" :class="{ 'has-unread': unreadCount > 0 }">
      <a-badge :count="unreadCount">
        <message-outlined />
      </a-badge>
    </div>

    <!-- Chat Window -->
    <transition name="slide">
      <div v-if="isOpen" class="chat-window">
        <div class="chat-header">
          <h3>Messages</h3>
          <close-outlined class="close-btn" @click="toggleChat" />
        </div>

        <!-- User List -->
        <div v-if="!selectedUser" class="user-list">
          <div v-for="user in users" :key="user.user_id" 
               class="user-item" @click="selectUser(user)">
            <div class="user-avatar">{{ user.name.charAt(0) }}</div>
            <div class="user-info">
              <div class="user-name">{{ user.name }}</div>
              <div class="user-department">{{ user.user_dept }}</div>
            </div>
          </div>
        </div>

        <!-- Chat Messages -->
        <div v-else class="chat-content">
          <div class="chat-header-user">
            <left-outlined class="back-btn" @click="selectedUser = null" />
            <div class="selected-user-info">
              <div class="user-name">{{ selectedUser.name }}</div>
              <div class="user-department">{{ selectedUser.user_dept }}</div>
            </div>
          </div>

            <div class="messages-wrapper">
            <div class="messages" ref="messageContainer">
              <div v-for="msg in messages" :key="msg.id" 
                   :class="['message', msg.sender_id === currentUser.id ? 'sent' : 'received']">
                <div class="message-content">{{ msg.message }}</div>
                <div class="message-time">{{ formatTime(msg.created_at) }}</div>
              </div>
            </div>
          </div>

       <div class="chat-input-wrapper">
            <div class="chat-input">
              <a-input v-model:value="newMessage" 
                       @keyup.enter="sendMessage" 
                       placeholder="Type a message..." />
              <a-button type="primary" @click="sendMessage">
                <send-outlined />
              </a-button>
            </div>
          </div>
        </div>
      </div>
    </transition>
  </div>
</template>

<script setup>
import { ref, onMounted, watch, nextTick } from 'vue';
import { useAuthStore } from '@/components/store/authStore';
import apiClient from '@/services/api';
import { MessageOutlined, CloseOutlined, LeftOutlined, SendOutlined } from '@ant-design/icons-vue';
import dayjs from 'dayjs';

const authStore = useAuthStore();
const currentUser = ref(authStore.user);
const isOpen = ref(false);
const users = ref([]);
const selectedUser = ref(null);
const messages = ref([]);
const newMessage = ref('');
const unreadCount = ref(0);
const messageContainer = ref(null);

// Echo listener setup
onMounted(() => {
  loadUsers();
  getUnreadCount();

  if (currentUser.value) {
    if (window.Echo) {
      window.Echo.leave(`chat.${currentUser.value.user_id}`);
    }

    // Connect to the private channel
    window.Echo.private(`chat.${currentUser.value.user_id}`)
      .listen('.message.received', (e) => {
        console.log('New message received from event:', e);
        
        // Add the message to messages array if we're in the correct chat
        if (selectedUser.value?.user_id === e.message.sender_id) {
          const messageExists = messages.value.some(m => m.id === e.message.id);
          if (!messageExists) {
            messages.value.push(e.message);
            scrollToBottom();
            markAsRead(e.message.sender_id);
          }
        } else {
          // If the chat is closed or we're in another user's chat, just update the unread count
          getUnreadCount();
        }
      });
  }
});

const loadUsers = async () => {
  try {
    const response = await apiClient.get('/dms/chat/users');
    console.log('Users response:', response.data);
    users.value = response.data;
  } catch (error) {
    console.error('Error loading users:', error.response || error);
  }
};

const getUnreadCount = async () => {
  try {
    const response = await apiClient.get('/dms/chat/unread-count');
    unreadCount.value = response.data.count;
  } catch (error) {
    console.error('Error getting unread count:', error);
  }
};

const selectUser = async (user) => {
  selectedUser.value = user;
  messages.value = [];
  try {
    const response = await apiClient.get(`/dms/chat/messages/${user.user_id}`);
    messages.value = response.data;
    await scrollToBottom();
    await markAsRead(user.user_id);
  } catch (error) {
    console.error('Error loading messages:', error);
  }
};

const sendMessage = async () => {
  if (!newMessage.value.trim() || !selectedUser.value) {
    console.log('No message or selected user');
    return;
  }

  const messageContent = newMessage.value.trim();
  newMessage.value = '';

  try {
    const response = await apiClient.post('/dms/chat/messages', {
      receiver_id: selectedUser.value.user_id,
      message: messageContent
    });

    const sentMessage = response.data;
    const messageExists = messages.value.some(m => m.id === sentMessage.id);
    if (!messageExists) {
      messages.value.push(sentMessage);
      await scrollToBottom();
    }
  } catch (error) {
    console.error('Error sending message:', error.response?.data || error);
    newMessage.value = messageContent;
  }
};

const markAsRead = async (userId) => {
  try {
    await apiClient.post(`/dms/chat/mark-read/${userId}`);
    getUnreadCount();
  } catch (error) {
    console.error('Error marking messages as read:', error);
  }
};

const toggleChat = () => {
  isOpen.value = !isOpen.value;
  if (!isOpen.value) {
    selectedUser.value = null;
  }
};

const formatTime = (timestamp) => {
  return dayjs(timestamp).format('HH:mm');
};

const scrollToBottom = async () => {
  await nextTick();
  if (messageContainer.value) {
    messageContainer.value.scrollTop = messageContainer.value.scrollHeight;
  }
};

watch(messages, () => {
  scrollToBottom();
});
</script>



<style scoped>
.chat-widget {
  position: fixed;
  bottom: 20px;
  right: 20px;
  z-index: 1000;
}

.chat-icon {
  width: 50px;
  height: 50px;
  background-color: #1890ff;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  color: white;
  font-size: 24px;
  box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.chat-icon.has-unread {
  animation: pulse 2s infinite;
}

.chat-window {
  position: fixed;
  bottom: 80px;
  right: 20px;
  width: 320px;
  height: 480px;
  max-height: calc(100vh - 100px); /* Responsive height */
  background: white;
  border-radius: 12px;
  box-shadow: 0 5px 20px rgba(0,0,0,0.15);
  display: flex;
  flex-direction: column;
  overflow: hidden; /* Prevent content overflow */
}

.chat-header {
  padding: 15px;
  background: #1890ff;
  color: white;
  border-radius: 12px 12px 0 0;
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.user-list {
  flex: 1;
  overflow-y: auto;
  padding: 10px;
}

.user-item {
  display: flex;
  align-items: center;
  padding: 10px;
  cursor: pointer;
  border-radius: 8px;
  transition: background-color 0.2s;
}

.user-item:hover {
  background-color: #f0f2f5;
}

.user-avatar {
  width: 40px;
  height: 40px;
  background: #1890ff;
  color: white;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  margin-right: 10px;
}

.user-info {
  flex: 1;
}

.user-name {
  font-weight: 500;
}

.user-department {
  font-size: 12px;
  color: #666;
}

.chat-content {
  flex: 1;
  display: flex;
  flex-direction: column;
  height: 100%;
  overflow: hidden;
}
.messages-wrapper {
  flex: 1;
  position: relative;
  overflow: hidden;
}

.messages {
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  overflow-y: auto;
  padding: 15px;
  scroll-behavior: smooth;
}
/* Style scrollbar */
.messages::-webkit-scrollbar {
  width: 6px;
}

.messages::-webkit-scrollbar-track {
  background: #f1f1f1;
  border-radius: 3px;
}

.messages::-webkit-scrollbar-thumb {
  background: #888;
  border-radius: 3px;
}

.messages::-webkit-scrollbar-thumb:hover {
  background: #555;
}
.chat-input-wrapper {
  padding: 10px;
  background: #f9f9f9;
  border-top: 1px solid #eee;
}

.message {
  margin-bottom: 10px;
  max-width: 80%;
  clear: both;
}

.message.sent {
  float: right;
}

.message.received {
  float: left;
}

.message-content {
  padding: 8px 12px;
  border-radius: 15px;
  background: #f0f2f5;
  display: inline-block;
}

.message.sent .message-content {
  background: #1890ff;
  color: white;
}

.message-time {
  font-size: 11px;
  color: #999;
  margin-top: 2px;
  text-align: right;
}
.chat-input .ant-input {
  flex: 1;
}

.chat-input {
  display: flex;
  gap: 10px;
}

.slide-enter-active,
.slide-leave-active {
  transition: all 0.3s ease;
}

.slide-enter-from,
.slide-leave-to {
  transform: translateY(20px);
  opacity: 0;
}

@keyframes pulse {
  0% {
    box-shadow: 0 0 0 0 rgba(24, 144, 255, 0.4);
  }
  70% {
    box-shadow: 0 0 0 10px rgba(24, 144, 255, 0);
  }
  100% {
    box-shadow: 0 0 0 0 rgba(24, 144, 255, 0);
  }
}

.chat-header-user {
  padding: 10px 15px;
  background: #f0f2f5;
  display: flex;
  align-items: center;
  gap: 10px;
}

.back-btn {
  cursor: pointer;
}

.close-btn {
  cursor: pointer;
}
</style>