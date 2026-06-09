<script setup lang="ts">
import { ref, watch, computed } from 'vue';
import { useForm, router } from '@inertiajs/vue3';
import { Plus, Trash2, X, MessageSquare, Send } from '@lucide/vue';
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Badge } from '@/components/ui/badge';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';

interface User {
    id: number;
    name: string;
    email: string;
}

interface Comment {
    id: number;
    comment: string;
    created_at: string;
    user: User;
}

interface Task {
    id: number;
    title: string;
    description: string | null;
    status: string;
    priority: 'low' | 'medium' | 'high' | null;
    due_date: string | null;
    order: number;
    creator: User | null;
    assignees: User[];
}

const props = defineProps<{
    isOpen: boolean;
    task: Task | null; // null means create mode
    users: User[];
    currentUserId: number;
}>();

const emit = defineEmits<{
    (e: 'close'): void;
}>();

// Form setup using Inertia useForm
const form = useForm({
    title: '',
    description: '',
    status: 'todo',
    priority: 'low' as 'low' | 'medium' | 'high' | null,
    due_date: '',
    assignee_ids: [] as number[],
});

// Comments state
const comments = ref<Comment[]>([]);
const newComment = ref('');
const isSubmittingComment = ref(false);
const isLoadingComments = ref(false);

// Multi-select assignee dropdown open state
const isAssigneeDropdownOpen = ref(false);

// Watch for task prop changes to populate form
watch(
    () => props.task,
    (newTask) => {
        if (newTask) {
            form.title = newTask.title;
            form.description = newTask.description || '';
            form.status = newTask.status;
            form.priority = newTask.priority || 'low';
            form.due_date = newTask.due_date ? newTask.due_date.substring(0, 10) : '';
            form.assignee_ids = newTask.assignees.map((u) => u.id);
            fetchComments(newTask.id);
        } else {
            form.title = '';
            form.description = '';
            form.status = 'todo';
            form.priority = 'low';
            form.due_date = '';
            form.assignee_ids = [];
            comments.value = [];
        }
    },
    { immediate: true }
);

const fetchComments = async (taskId: number) => {
    isLoadingComments.value = true;
    try {
        const response = await fetch(`/tasks/${taskId}/comments`);
        if (response.ok) {
            comments.value = await response.json();
        }
    } catch (error) {
        console.error('Failed to fetch comments', error);
    } finally {
        isLoadingComments.value = false;
    }
};

const handleSave = () => {
    if (props.task) {
        // Edit mode
        form.put(`/tasks/${props.task.id}`, {
            onSuccess: () => {
                emit('close');
            },
        });
    } else {
        // Create mode
        form.post('/tasks', {
            onSuccess: () => {
                emit('close');
            },
        });
    }
};

const handleDelete = () => {
    if (props.task && confirm('Are you sure you want to delete this task?')) {
        router.delete(`/tasks/${props.task.id}`, {
            onSuccess: () => {
                emit('close');
            },
        });
    }
};

const submitComment = async () => {
    if (!newComment.value.trim() || !props.task) return;
    isSubmittingComment.value = true;
    try {
        const response = await fetch('/comments', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content || '',
            },
            body: JSON.stringify({
                task_id: props.task.id,
                comment: newComment.value,
            }),
        });

        if (response.ok) {
            newComment.value = '';
            fetchComments(props.task.id);
        }
    } catch (error) {
        console.error('Failed to add comment', error);
    } finally {
        isSubmittingComment.value = false;
    }
};

const deleteComment = async (commentId: number) => {
    if (!confirm('Delete this comment?')) return;
    try {
        const response = await fetch(`/comments/${commentId}`, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content || '',
            },
        });

        if (response.ok && props.task) {
            fetchComments(props.task.id);
        }
    } catch (error) {
        console.error('Failed to delete comment', error);
    }
};

const toggleAssignee = (userId: number) => {
    const idx = form.assignee_ids.indexOf(userId);
    if (idx >= 0) {
        form.assignee_ids.splice(idx, 1);
    } else {
        form.assignee_ids.push(userId);
    }
};

const assignedUsers = computed(() => {
    return props.users.filter((u) => form.assignee_ids.includes(u.id));
});

const getInitials = (name: string) => {
    return name
        .split(' ')
        .map((n) => n[0])
        .slice(0, 2)
        .join('')
        .toUpperCase();
};

const formatDate = (dateStr: string) => {
    return new Date(dateStr).toLocaleString(undefined, {
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
};
</script>

<template>
    <Dialog :open="isOpen" @update:open="emit('close')">
        <DialogContent class="max-w-3xl overflow-hidden rounded-xl border border-zinc-200 bg-white p-0 shadow-lg dark:border-zinc-800 dark:bg-zinc-950 max-h-[90vh] flex flex-col">
            <!-- Modal Header -->
            <DialogHeader class="px-6 py-4 border-b border-zinc-100 dark:border-zinc-800 flex flex-row items-center justify-between">
                <DialogTitle class="text-lg font-semibold text-zinc-900 dark:text-zinc-50">
                    {{ task ? 'Edit Task' : 'Create Task' }}
                </DialogTitle>
                <div class="flex items-center gap-2">
                    <Button
                        v-if="task"
                        variant="ghost"
                        size="icon"
                        type="button"
                        class="h-8 w-8 text-red-500 hover:text-red-600 hover:bg-red-50 dark:hover:bg-red-950/20"
                        @click="handleDelete"
                    >
                        <Trash2 class="h-4 w-4" />
                    </Button>
                </div>
            </DialogHeader>

            <!-- Modal Content - Split layout (Form | Comments) -->
            <div class="flex flex-1 flex-col md:flex-row overflow-y-auto min-h-0">
                <!-- Left: Form inputs -->
                <div :class="['flex-1 p-6 space-y-4 overflow-y-auto', task ? 'md:border-r border-zinc-100 dark:border-zinc-800' : '']">
                    <!-- Creator Info (Only in Edit mode) -->
                    <div v-if="task && task.creator" class="flex items-center gap-2.5 text-xs text-zinc-500 bg-zinc-50 dark:bg-zinc-900/40 p-3 rounded-lg border border-zinc-200/50 dark:border-zinc-850">
                        <Avatar class="h-6 w-6">
                            <AvatarFallback class="text-[9px] font-semibold bg-zinc-200 text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">
                                {{ getInitials(task.creator.name) }}
                            </AvatarFallback>
                        </Avatar>
                        <div class="flex flex-col">
                            <span class="text-zinc-400 dark:text-zinc-500 text-[10px]">Created by</span>
                            <span class="font-medium text-zinc-800 dark:text-zinc-200">{{ task.creator.name }} ({{ task.creator.email }})</span>
                        </div>
                    </div>

                    <!-- Title -->
                    <div class="space-y-1">
                        <Label for="title">Title</Label>
                        <Input
                            id="title"
                            v-model="form.title"
                            placeholder="Enter task title..."
                            class="w-full"
                        />
                        <p v-if="form.errors.title" class="text-xs text-red-500">{{ form.errors.title }}</p>
                    </div>

                    <!-- Description -->
                    <div class="space-y-1">
                        <Label for="description">Description</Label>
                        <textarea
                            id="description"
                            v-model="form.description"
                            rows="4"
                            placeholder="Add detailed task description..."
                            class="flex w-full rounded-md border border-zinc-200 bg-transparent px-3 py-2 text-sm shadow-sm placeholder:text-zinc-500 focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-zinc-950 disabled:cursor-not-allowed disabled:opacity-50 dark:border-zinc-800 dark:placeholder:text-zinc-400 dark:focus-visible:ring-zinc-300 resize-none"
                        ></textarea>
                        <p v-if="form.errors.description" class="text-xs text-red-500">{{ form.errors.description }}</p>
                    </div>

                    <!-- Status, Priority, Due Date -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="space-y-1">
                            <Label for="status">Status</Label>
                            <select
                                id="status"
                                v-model="form.status"
                                class="flex h-9 w-full rounded-md border border-zinc-200 bg-transparent px-3 py-1 text-sm shadow-sm focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-zinc-950 dark:border-zinc-800 dark:bg-zinc-950"
                            >
                                <option value="todo">To Do</option>
                                <option value="in-progress">In Progress</option>
                                <option value="review">Review</option>
                                <option value="done">Done</option>
                            </select>
                            <p v-if="form.errors.status" class="text-xs text-red-500">{{ form.errors.status }}</p>
                        </div>

                        <div class="space-y-1">
                            <Label for="priority">Priority</Label>
                            <select
                                id="priority"
                                v-model="form.priority"
                                class="flex h-9 w-full rounded-md border border-zinc-200 bg-transparent px-3 py-1 text-sm shadow-sm focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-zinc-950 dark:border-zinc-800 dark:bg-zinc-950"
                            >
                                <option value="low">Low</option>
                                <option value="medium">Medium</option>
                                <option value="high">High</option>
                            </select>
                            <p v-if="form.errors.priority" class="text-xs text-red-500">{{ form.errors.priority }}</p>
                        </div>

                        <div class="space-y-1 sm:col-span-2">
                            <Label for="due_date">Due Date</Label>
                            <Input
                                id="due_date"
                                type="date"
                                v-model="form.due_date"
                                class="w-full"
                            />
                            <p v-if="form.errors.due_date" class="text-xs text-red-500">{{ form.errors.due_date }}</p>
                        </div>
                    </div>

                    <!-- Assignees -->
                    <div class="space-y-2 relative">
                        <Label>Assignees</Label>
                        <div class="flex flex-wrap gap-1.5 items-center p-2 min-h-9 rounded-md border border-zinc-200 dark:border-zinc-800 bg-transparent">
                            <div
                                v-for="user in assignedUsers"
                                :key="user.id"
                                class="flex items-center gap-1 bg-zinc-100 dark:bg-zinc-800 text-zinc-800 dark:text-zinc-200 text-xs px-2 py-0.5 rounded-full"
                            >
                                <span>{{ user.name }}</span>
                                <button
                                    type="button"
                                    @click="toggleAssignee(user.id)"
                                    class="text-zinc-400 hover:text-zinc-600 dark:hover:text-zinc-200"
                                >
                                    <X class="h-3 w-3" />
                                </button>
                            </div>
                            
                            <button
                                type="button"
                                @click="isAssigneeDropdownOpen = !isAssigneeDropdownOpen"
                                class="flex items-center gap-1 text-xs text-zinc-500 hover:text-zinc-900 dark:hover:text-zinc-100 font-medium px-2 py-0.5 rounded"
                            >
                                <Plus class="h-3 w-3" /> Assign
                            </button>
                        </div>

                        <!-- Custom multi-select assignee dropdown -->
                        <div
                            v-if="isAssigneeDropdownOpen"
                            class="absolute z-50 left-0 right-0 mt-1 max-h-48 overflow-y-auto rounded-md border border-zinc-200 bg-white shadow-md dark:border-zinc-800 dark:bg-zinc-950 p-2 space-y-1"
                        >
                            <div class="flex items-center justify-between text-xs px-2 py-1 text-zinc-400 border-b border-zinc-100 dark:border-zinc-800 mb-1">
                                <span>Select users</span>
                                <button type="button" @click="isAssigneeDropdownOpen = false" class="hover:text-zinc-600 dark:hover:text-zinc-200">Done</button>
                            </div>
                            <div
                                v-for="user in users"
                                :key="user.id"
                                @click="toggleAssignee(user.id)"
                                class="flex items-center justify-between px-2 py-1.5 rounded text-sm hover:bg-zinc-50 dark:hover:bg-zinc-900 cursor-pointer"
                            >
                                <span>{{ user.name }}</span>
                                <input
                                    type="checkbox"
                                    :checked="form.assignee_ids.includes(user.id)"
                                    @click.stop
                                    @change="toggleAssignee(user.id)"
                                    class="rounded border-zinc-300 dark:border-zinc-800 text-zinc-900 focus:ring-zinc-950"
                                />
                            </div>
                        </div>
                        <p v-if="form.errors.assignee_ids" class="text-xs text-red-500">{{ form.errors.assignee_ids }}</p>
                    </div>
                </div>

                <!-- Right: Comments Section (Only in Edit mode) -->
                <div v-if="task" class="w-full md:w-80 p-6 flex flex-col bg-zinc-50 dark:bg-zinc-950/20 overflow-y-auto">
                    <div class="flex items-center gap-2 border-b border-zinc-100 dark:border-zinc-800 pb-3 mb-4">
                        <MessageSquare class="h-4 w-4 text-zinc-500" />
                        <h4 class="font-medium text-sm text-zinc-900 dark:text-zinc-50">Comments</h4>
                        <Badge variant="secondary" class="ml-auto text-[10px]">{{ comments.length }}</Badge>
                    </div>

                    <!-- Comments List -->
                    <div class="flex-1 overflow-y-auto space-y-3 min-h-[200px] max-h-[300px] md:max-h-none pr-1">
                        <div v-if="isLoadingComments" class="text-center py-4 text-xs text-zinc-400">
                            Loading comments...
                        </div>
                        <div v-else-if="comments.length === 0" class="text-center py-6 text-xs text-zinc-400 italic">
                            No comments yet. Be the first to add one!
                        </div>
                        
                        <div
                            v-else
                            v-for="comment in comments"
                            :key="comment.id"
                            class="bg-white border border-zinc-200/60 dark:border-zinc-800/40 rounded-lg p-2.5 shadow-sm dark:bg-zinc-900"
                        >
                            <div class="flex items-start justify-between gap-2">
                                <span class="text-xs font-semibold text-zinc-900 dark:text-zinc-100 leading-tight">
                                    {{ comment.user.name }}
                                </span>
                                <button
                                    v-if="comment.user.id === currentUserId"
                                    type="button"
                                    @click="deleteComment(comment.id)"
                                    class="text-zinc-400 hover:text-red-500 transition-colors"
                                >
                                    <Trash2 class="h-3 w-3" />
                                </button>
                            </div>
                            <span class="text-[9px] text-zinc-400 block mt-0.5 mb-1.5">{{ formatDate(comment.created_at) }}</span>
                            <p class="text-xs text-zinc-700 dark:text-zinc-300 whitespace-pre-wrap leading-relaxed">
                                {{ comment.comment }}
                            </p>
                        </div>
                    </div>

                    <!-- New Comment Input -->
                    <div class="mt-4 pt-4 border-t border-zinc-100 dark:border-zinc-800">
                        <form @submit.prevent="submitComment" class="relative">
                            <textarea
                                v-model="newComment"
                                placeholder="Add a comment..."
                                rows="2"
                                class="flex w-full rounded-md border border-zinc-200 bg-white px-3 py-1.5 text-xs shadow-sm placeholder:text-zinc-400 focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-zinc-950 dark:border-zinc-800 dark:bg-zinc-900 resize-none pr-8"
                            ></textarea>
                            <button
                                type="submit"
                                :disabled="isSubmittingComment || !newComment.trim()"
                                class="absolute right-2 bottom-2 p-1 text-zinc-500 hover:text-zinc-900 dark:hover:text-zinc-100 disabled:opacity-30 disabled:hover:text-zinc-500"
                            >
                                <Send class="h-3.5 w-3.5" />
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="px-6 py-4 border-t border-zinc-100 dark:border-zinc-800 flex justify-end gap-2 bg-zinc-50 dark:bg-zinc-950">
                <Button variant="outline" type="button" @click="emit('close')">Cancel</Button>
                <Button :disabled="form.processing" type="button" @click="handleSave">
                    {{ form.processing ? 'Saving...' : 'Save Task' }}
                </Button>
            </div>
        </DialogContent>
    </Dialog>
</template>
