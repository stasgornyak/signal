<x-layouts.app>
    <!-- Breadcrumbs -->
    <div class="mb-6 flex items-center text-sm">
        <span class="text-gray-500 dark:text-gray-400">{{ __('Users') }}</span>
    </div>

    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-800 dark:text-gray-100">{{ __('Users') }}</h1>
        <p class="text-gray-600 dark:text-gray-400 mt-1">{{ __('Send message to any user') }}</p>
    </div>

    <div class="max-w-4xl mx-auto" x-data="chatPanel()">
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow divide-y divide-gray-200 dark:divide-gray-700">
            @forelse ($users as $user)
                <div class="flex items-center justify-between px-6 py-4">
                    <div class="flex items-center gap-3">
                        <div class="flex items-center justify-center h-10 w-10 rounded-full bg-gray-200 dark:bg-gray-700 text-sm font-medium text-gray-700 dark:text-gray-300">
                            {{ $user->initials() }}
                        </div>
                        <div>
                            <p class="font-medium text-gray-900 dark:text-gray-100">{{ $user->name }}</p>
                            <p class="text-sm text-gray-500 dark:text-gray-400">{{ $user->email }}</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-3">
                        <span
                            class="inline-flex items-center justify-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 dark:bg-red-900 text-red-800 dark:text-red-200"
                            x-show="getUnreadCount({{ $user->id }}) > 0"
                            x-text="getUnreadCount({{ $user->id }})"
                            x-cloak
                        ></span>

                        <x-button
                            variant="primary"
                            size="sm"
                            @click="openChat({{ $user->id }}, '{{ $user->name }}')"
                        >
                            {{ __('Send message') }}
                        </x-button>
                    </div>
                </div>
            @empty
                <div class="px-6 py-12 text-center text-gray-500 dark:text-gray-400">
                    {{ __('No other users found.') }}
                </div>
            @endforelse
        </div>

        <!-- Chat Panel -->
        <div
            x-show="activeUserId"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 translate-y-4"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 translate-y-4"
            class="mt-6 bg-white dark:bg-gray-800 rounded-lg shadow"
            x-cloak
        >
            <!-- Chat Header -->
            <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200 dark:border-gray-700">
                <h2 class="font-semibold text-gray-900 dark:text-gray-100" x-text="activeUserName"></h2>
                <button @click="closeChat()" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                    <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd" />
                    </svg>
                </button>
            </div>

            <!-- Messages -->
            <div class="h-80 overflow-y-auto p-6 flex flex-col gap-3" x-ref="messagesContainer">
                <template x-if="loading">
                    <div class="flex items-center justify-center h-full">
                        <p class="text-gray-500 dark:text-gray-400">{{ __('Loading...') }}</p>
                    </div>
                </template>

                <template x-if="!loading && messages.length === 0">
                    <div class="flex items-center justify-center h-full">
                        <p class="text-gray-500 dark:text-gray-400">{{ __('No messages yet. Start the conversation!') }}</p>
                    </div>
                </template>

                <template x-for="message in messages" :key="message.id">
                    <div :class="message.sender_id === authUserId ? 'ml-auto' : 'mr-auto'" class="max-w-xs lg:max-w-md">
                        <div
                            :class="message.sender_id === authUserId
                                ? 'bg-blue-600 text-white rounded-br-none'
                                : 'bg-gray-200 dark:bg-gray-700 text-gray-900 dark:text-gray-100 rounded-bl-none'"
                            class="px-4 py-2 rounded-lg"
                        >
                            <p class="text-sm font-medium mb-0.5" x-show="message.sender_id !== authUserId" x-text="message.sender?.name"></p>
                            <p x-text="message.text"></p>
                        </div>
                        <p
                            class="text-xs text-gray-400 mt-1"
                            :class="message.sender_id === authUserId ? 'text-right' : 'text-left'"
                            x-text="formatTime(message.created_at)"
                        ></p>
                    </div>
                </template>
            </div>

            <!-- Send Form -->
            <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-700">
                <form @submit.prevent="sendMessage()" class="flex gap-3">
                    <input
                        type="text"
                        x-model="newMessage"
                        x-ref="messageInput"
                        placeholder="{{ __('Type a message...') }}"
                        class="flex-1 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 px-4 py-2 text-gray-900 dark:text-gray-100 placeholder-gray-400 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 focus:outline-none"
                        :disabled="sending"
                    >
                    <x-button variant="primary" type="submit" ::disabled="sending || !newMessage.trim()">
                        {{ __('Send') }}
                    </x-button>
                </form>
            </div>
        </div>
    </div>

    <script>
        function chatPanel() {
            return {
                activeUserId: null,
                activeUserName: '',
                messages: [],
                newMessage: '',
                loading: false,
                sending: false,
                authUserId: {{ auth()->id() }},
                echoChannel: null,
                unreadCounts: {
                    @foreach ($users as $user)
                        {{ $user->id }}: {{ $user->unread_messages_count }},
                    @endforeach
                },

                init() {
                    if (window.Echo) {
                        this.echoChannel = window.Echo.private(`messages.${this.authUserId}`);
                        this.echoChannel.listen('MessageSent', (data) => {
                            if (this.activeUserId === data.sender_id) {
                                this.messages.push(data);
                                this.$nextTick(() => this.scrollToBottom());
                            } else {
                                this.unreadCounts[data.sender_id] = (this.unreadCounts[data.sender_id] || 0) + 1;
                            }
                        });
                    }
                },

                destroy() {
                    if (this.echoChannel) {
                        window.Echo.leave(`messages.${this.authUserId}`);
                    }
                },

                getUnreadCount(userId) {
                    return this.unreadCounts[userId] || 0;
                },

                async openChat(userId, userName) {
                    this.activeUserId = userId;
                    this.activeUserName = userName;
                    this.messages = [];
                    this.loading = true;

                    try {
                        const { data } = await window.axios.get(`/messages/${userId}`);
                        this.messages = data;
                        this.unreadCounts[userId] = 0;
                    } catch (error) {
                        console.error('Failed to fetch messages:', error);
                    } finally {
                        this.loading = false;
                        this.$nextTick(() => this.scrollToBottom());
                        this.$nextTick(() => this.$refs.messageInput?.focus());
                    }
                },

                closeChat() {
                    this.activeUserId = null;
                    this.activeUserName = '';
                    this.messages = [];
                    this.newMessage = '';
                },

                async sendMessage() {
                    if (!this.newMessage.trim() || this.sending) return;

                    this.sending = true;
                    const text = this.newMessage;
                    this.newMessage = '';

                    try {
                        const { data } = await window.axios.post('/messages', {
                            receiver_id: this.activeUserId,
                            text: text,
                        });
                        this.messages.push(data);
                        this.$nextTick(() => this.scrollToBottom());
                    } catch (error) {
                        console.error('Failed to send message:', error);
                        this.newMessage = text;
                    } finally {
                        this.sending = false;
                        this.$refs.messageInput?.focus();
                    }
                },

                scrollToBottom() {
                    const container = this.$refs.messagesContainer;
                    if (container) {
                        container.scrollTop = container.scrollHeight;
                    }
                },

                formatTime(dateString) {
                    const date = new Date(dateString);
                    return date.toLocaleString(undefined, {
                        month: 'short',
                        day: 'numeric',
                        hour: '2-digit',
                        minute: '2-digit',
                    });
                },
            };
        }
    </script>
</x-layouts.app>
