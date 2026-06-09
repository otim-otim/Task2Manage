<script setup lang="ts">
import { ref, computed } from 'vue';
import { Head, useForm, router, usePage, Link } from '@inertiajs/vue3';
import { dashboard } from '@/routes';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Badge } from '@/components/ui/badge';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { ArrowLeft, MessageSquare, Send, Trash2, Calendar, Shield, X, Plus } from '@lucide/vue';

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
    comments: Comment[];
}

const props = defineProps<{
    task: Task;
    users: User[];
}>();

const page = usePage();
const currentUserId = computed(() => {
    const auth = page.props.auth as { user: User | null } | undefined;
    return auth?.user?.id || 0;
});

// Task edit form
const form = useForm({
    title: props.task.title,
    description: props.task.description || '',
    status: props.task.status,
    priority: props.task.priority || 'low',
    due_date: props.task.due_date ? props.task.due_date.substring(0, 10) : '',
    assignee_ids: props.task.assignees.map((u) => u.id),
});

const isAssigneeDropdownOpen = ref(false);
const newComment = ref('');
const isSubmittingComment = ref(false);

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

const handleSave = () => {
    form.put(`/tasks/${props.task.id}`, {
        preserveScroll: true,
    });
};

const handleDelete = () => {
    if (confirm('Are you sure you want to delete this task?')) {
        router.delete(`/tasks/${props.task.id}`, {
            onFinish: () => {
                router.visit(dashboard());
            },
        });
    }
};

const submitComment = () => {
    if (!newComment.value.trim()) return;
    isSubmittingComment.value = true;
    
    router.post('/comments', {
        task_id: props.task.id,
        comment: newComment.value,
    }, {
        preserveScroll: true,
        onSuccess: () => {
            newComment.value = '';
        },
        onFinish: () => {
            isSubmittingComment.value = false;
        }
    });
};

const deleteComment = (commentId: number) => {
    if (!confirm('Delete this comment?')) return;
    router.delete(`/comments/${commentId}`, {
        preserveScroll: true,
    });
};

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

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Dashboard',
                href: dashboard(),
            },
            {
                title: 'Task Details',
                href: '#',
            },
        ],
    },
});
</script>

<template>
    <Head :title="`Task: ${task.title}`" />

    <div class="max-w-6xl mx-auto p-6 space-y-6">
        <!-- Back Button & Actions Header -->
        <div class="flex items-center justify-between gap-4">
            <Link
                :href="dashboard()"
                class="flex items-center gap-2 text-sm text-zinc-500 hover:text-zinc-950 dark:hover:text-zinc-100 font-medium transition-colors"
            >
                <ArrowLeft class="h-4 w-4" />
                Back to Kanban Board
            </Link>

            <Button
                variant="ghost"
                size="sm"
                type="button"
                class="text-red-500 hover:text-red-600 hover:bg-red-50 dark:hover:bg-red-950/20 gap-1.5"
                @click="handleDelete"
            >
                <Trash2 class="h-4 w-4" />
                Delete Task
            </Button>
        </div>

        <!-- Main Task details grid -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Left 2 Cols: Details Form -->
            <div class="lg:col-span-2 space-y-6 bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 rounded-xl p-6 shadow-sm">
                <!-- Creator Metadata badge -->
                <div v-if="task.creator" class="flex items-center gap-2.5 text-xs text-zinc-500 bg-zinc-50 dark:bg-zinc-950/40 p-3 rounded-lg border border-zinc-200/50 dark:border-zinc-850">
                    <Avatar class="h-6 w-6">
                        <AvatarFallback class="text-[9px] font-semibold bg-zinc-250 text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">
                            {{ getInitials(task.creator.name) }}
                        </AvatarFallback>
                    </Avatar>
                    <div class="flex flex-col">
                        <span class="text-zinc-400 dark:text-zinc-500 text-[10px] flex items-center gap-1">
                            <Shield class="h-3 w-3" />
                            Created by
                        </span>
                        <span class="font-medium text-zinc-800 dark:text-zinc-200">{{ task.creator.name }} ({{ task.creator.email }})</span>
                    </div>
                </div>

                <!-- Form -->
                <form @submit.prevent="handleSave" class="space-y-6">
                    <div class="space-y-1">
                        <Label for="title" class="text-sm font-semibold">Title</Label>
                        <Input
                            id="title"
                            v-model="form.title"
                            class="text-base font-medium"
                        />
                        <p v-if="form.errors.title" class="text-xs text-red-500">{{ form.errors.title }}</p>
                    </div>

                    <div class="space-y-1">
                        <Label for="description" class="text-sm font-semibold">Description</Label>
                        <textarea
                            id="description"
                            v-model="form.description"
                            rows="6"
                            placeholder="Add task description..."
                            class="flex w-full rounded-md border border-zinc-200 bg-transparent px-3 py-2 text-sm shadow-sm placeholder:text-zinc-500 focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-zinc-950 disabled:cursor-not-allowed disabled:opacity-50 dark:border-zinc-800 dark:placeholder:text-zinc-400 dark:focus-visible:ring-zinc-300 resize-none"
                        ></textarea>
                        <p v-if="form.errors.description" class="text-xs text-red-500">{{ form.errors.description }}</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="space-y-1">
                            <Label for="status" class="text-xs">Status</Label>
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
                            <Label for="priority" class="text-xs">Priority</Label>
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
                            <Label for="due_date" class="text-xs">Due Date</Label>
                            <Input
                                id="due_date"
                                type="date"
                                v-model="form.due_date"
                                class="w-full"
                            />
                            <p v-if="form.errors.due_date" class="text-xs text-red-500">{{ form.errors.due_date }}</p>
                        </div>
                    </div>

                    <!-- Assignees Selection -->
                    <div class="space-y-2 relative">
                        <Label class="text-xs">Assignees</Label>
                        <div class="flex flex-wrap gap-1.5 items-center p-2.5 min-h-10 rounded-md border border-zinc-200 dark:border-zinc-800 bg-transparent">
                            <div
                                v-for="user in assignedUsers"
                                :key="user.id"
                                class="flex items-center gap-1.5 bg-zinc-100 dark:bg-zinc-800 text-zinc-800 dark:text-zinc-200 text-xs px-2.5 py-1 rounded-full border border-zinc-200/50 dark:border-zinc-700"
                            >
                                <span>{{ user.name }}</span>
                                <button
                                    type="button"
                                    @click="toggleAssignee(user.id)"
                                    class="text-zinc-400 hover:text-zinc-600 dark:hover:text-zinc-200"
                                >
                                    <X class="h-3.5 w-3.5" />
                                </button>
                            </div>
                            
                            <button
                                type="button"
                                @click="isAssigneeDropdownOpen = !isAssigneeDropdownOpen"
                                class="flex items-center gap-1 text-xs text-zinc-500 hover:text-zinc-900 dark:hover:text-zinc-100 font-medium px-2 py-1 rounded"
                            >
                                <Plus class="h-3.5 w-3.5" /> Assign Users
                            </button>
                        </div>

                        <!-- Custom multi-select assignee dropdown -->
                        <div
                            v-if="isAssigneeDropdownOpen"
                            class="absolute z-50 left-0 right-0 mt-1 max-h-48 overflow-y-auto rounded-md border border-zinc-200 bg-white shadow-md dark:border-zinc-800 dark:bg-zinc-950 p-2 space-y-1"
                        >
                            <div class="flex items-center justify-between text-xs px-2 py-1.5 text-zinc-400 border-b border-zinc-100 dark:border-zinc-800 mb-1">
                                <span>Select assignees</span>
                                <button type="button" @click="isAssigneeDropdownOpen = false" class="hover:text-zinc-650 dark:hover:text-zinc-200 font-semibold">Done</button>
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

                    <!-- Submit edits -->
                    <div class="flex justify-end pt-4 border-t border-zinc-150 dark:border-zinc-800/80">
                        <Button type="submit" :disabled="form.processing">
                            {{ form.processing ? 'Saving...' : 'Save Changes' }}
                        </Button>
                    </div>
                </form>
            </div>

            <!-- Right 1 Col: Comments Section -->
            <div class="space-y-4 bg-zinc-50 dark:bg-zinc-900/50 border border-zinc-200 dark:border-zinc-800 rounded-xl p-6 flex flex-col max-h-[80vh]">
                <div class="flex items-center gap-2 border-b border-zinc-250 dark:border-zinc-800 pb-3 mb-2">
                    <MessageSquare class="h-4 w-4 text-zinc-500" />
                    <h4 class="font-semibold text-sm text-zinc-900 dark:text-zinc-50">Task Discussion</h4>
                    <Badge variant="secondary" class="ml-auto text-xs px-2 py-0.5">{{ task.comments.length }}</Badge>
                </div>

                <!-- Comments List -->
                <div class="flex-1 overflow-y-auto space-y-4 min-h-[300px] pr-1">
                    <div v-if="task.comments.length === 0" class="text-center py-12 text-xs text-zinc-400 italic">
                        No discussion yet. Write a comment to get started!
                    </div>
                    
                    <div
                        v-else
                        v-for="comment in task.comments"
                        :key="comment.id"
                        class="bg-white border border-zinc-200/60 dark:border-zinc-800/40 rounded-xl p-3 shadow-sm dark:bg-zinc-900"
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
                                <Trash2 class="h-3.5 w-3.5" />
                            </button>
                        </div>
                        <span class="text-[9px] text-zinc-400 block mt-0.5 mb-2">{{ formatDate(comment.created_at) }}</span>
                        <p class="text-xs text-zinc-700 dark:text-zinc-300 whitespace-pre-wrap leading-relaxed">
                            {{ comment.comment }}
                        </p>
                    </div>
                </div>

                <!-- New Comment Input -->
                <div class="pt-4 border-t border-zinc-200 dark:border-zinc-850">
                    <form @submit.prevent="submitComment" class="relative">
                        <textarea
                            v-model="newComment"
                            placeholder="Add to the discussion..."
                            rows="3"
                            class="flex w-full rounded-md border border-zinc-200 bg-white px-3 py-2 text-xs shadow-sm placeholder:text-zinc-400 focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-zinc-950 dark:border-zinc-800 dark:bg-zinc-900 resize-none pr-10"
                        ></textarea>
                        <button
                            type="submit"
                            :disabled="isSubmittingComment || !newComment.trim()"
                            class="absolute right-2.5 bottom-2.5 p-1 bg-zinc-900 text-white rounded-md hover:bg-zinc-800 dark:bg-zinc-100 dark:text-zinc-900 dark:hover:bg-zinc-200 disabled:opacity-30 disabled:hover:bg-zinc-900"
                        >
                            <Send class="h-3 w-3" />
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</template>
