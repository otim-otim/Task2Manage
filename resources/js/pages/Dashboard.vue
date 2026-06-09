<script setup lang="ts">
import { computed } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import { dashboard } from '@/routes';
import KanbanBoard from '@/components/KanbanBoard.vue';

interface User {
    id: number;
    name: string;
    email: string;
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
    tasks: Task[];
    users: User[];
}>();

const page = usePage();
const currentUserId = computed(() => {
    const auth = page.props.auth as { user: User | null } | undefined;
    return auth?.user?.id || 0;
});

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Dashboard',
                href: dashboard(),
            },
        ],
    },
});

const handleMoveTask = (taskId: number, newStatus: string, newOrder: number) => {
    const task = props.tasks.find((t) => t.id === taskId);
    if (!task) return;

    const previousStatus = task.status;
    const previousOrder = task.order;

    // Optimistic Update
    task.status = newStatus;
    task.order = newOrder;

    router.put(
        `/tasks/${taskId}/status`,
        {
            status: newStatus,
            order: newOrder,
        },
        {
            preserveScroll: true,
            onError: () => {
                // Rollback on failure
                task.status = previousStatus;
                task.order = previousOrder;
            },
        }
    );
};
</script>

<template>
    <Head title="Kanban Tasks Dashboard" />

    <div class="flex h-full flex-1 flex-col gap-6 p-6 overflow-y-auto">
        <!-- Dashboard Header -->
        <div class="flex flex-col gap-1">
            <h2 class="text-2xl font-bold tracking-tight text-zinc-900 dark:text-zinc-50">Task Kanban Board</h2>
            <p class="text-sm text-zinc-500 dark:text-zinc-400">
                Manage your tasks and project progression. Drag and drop cards to change status.
            </p>
        </div>

        <!-- Kanban Board Component -->
        <KanbanBoard
            :tasks="tasks"
            :users="users"
            :current-user-id="currentUserId"
            @move-task="handleMoveTask"
        />
    </div>
</template>
