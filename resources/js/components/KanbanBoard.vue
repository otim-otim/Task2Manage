<script setup lang="ts">
import { ref, computed } from 'vue';
import { Plus, Search, Filter, Circle } from '@lucide/vue';
import TaskCard from './TaskCard.vue';
import TaskModal from './TaskModal.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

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
    currentUserId: number;
}>();

const emit = defineEmits<{
    (e: 'move-task', taskId: number, newStatus: string, newOrder: number): void;
}>();

// Kanban columns configuration
const columns = [
    { id: 'todo', name: 'To Do', color: 'border-t-zinc-400 bg-zinc-500/5 dark:bg-zinc-500/10' },
    { id: 'in-progress', name: 'In Progress', color: 'border-t-blue-500 bg-blue-500/5 dark:bg-blue-500/10' },
    { id: 'review', name: 'Review', color: 'border-t-amber-500 bg-amber-500/5 dark:bg-amber-500/10' },
    { id: 'done', name: 'Done', color: 'border-t-emerald-500 bg-emerald-500/5 dark:bg-emerald-500/10' },
];

// Search & Filter state
const searchQuery = ref('');
const filterPriority = ref<string>('all');
const filterAssignee = ref<string>('all');

// Modals State
const isModalOpen = ref(false);
const selectedTask = ref<Task | null>(null);

// Drag State
const draggedTaskId = ref<number | null>(null);

const filteredTasks = computed(() => {
    return props.tasks.filter((task) => {
        const matchesSearch = task.title.toLowerCase().includes(searchQuery.value.toLowerCase()) ||
            (task.description && task.description.toLowerCase().includes(searchQuery.value.toLowerCase()));
            
        const matchesPriority = filterPriority.value === 'all' || task.priority === filterPriority.value;
        
        const matchesAssignee = filterAssignee.value === 'all' || 
            (filterAssignee.value === 'unassigned' && task.assignees.length === 0) ||
            task.assignees.some((a) => a.id.toString() === filterAssignee.value);

        return matchesSearch && matchesPriority && matchesAssignee;
    });
});

const getTasksByStatus = (statusId: string) => {
    return filteredTasks.value
        .filter((task) => task.status === statusId)
        .sort((a, b) => a.order - b.order);
};

// Open task modal for creation
const openCreateModal = (statusId: string = 'todo') => {
    selectedTask.value = null;
    isModalOpen.value = true;
};

// Open task modal for editing
const openEditModal = (task: Task) => {
    selectedTask.value = task;
    isModalOpen.value = true;
};

// Drag & Drop
const onDragStart = (e: DragEvent, task: Task) => {
    draggedTaskId.value = task.id;
    if (e.dataTransfer) {
        e.dataTransfer.effectAllowed = 'move';
        e.dataTransfer.setData('text/plain', task.id.toString());
    }
};

const onDragOver = (e: DragEvent) => {
    e.preventDefault();
};

const onDrop = (e: DragEvent, columnStatus: string) => {
    const taskIdStr = e.dataTransfer?.getData('text/plain');
    if (!taskIdStr) return;
    const taskId = parseInt(taskIdStr);
    
    // Find task
    const task = props.tasks.find((t) => t.id === taskId);
    if (!task) return;
    
    // Calculate new order (appended to column)
    const targetColumnTasks = props.tasks.filter((t) => t.status === columnStatus);
    const newOrder = targetColumnTasks.length;

    emit('move-task', taskId, columnStatus, newOrder);
    draggedTaskId.value = null;
};
</script>

<template>
    <div class="flex flex-col gap-6 h-full flex-1">
        <!-- Toolbar (Filters & Search) -->
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-4 bg-zinc-50/50 p-4 rounded-xl border border-zinc-200 dark:border-zinc-800 dark:bg-zinc-900/20">
            <div class="flex items-center flex-1 gap-2 max-w-md">
                <Search class="h-4 w-4 text-zinc-400 shrink-0" />
                <Input
                    type="text"
                    placeholder="Search tasks..."
                    v-model="searchQuery"
                    class="h-9 w-full bg-white dark:bg-zinc-950"
                />
            </div>
            
            <div class="flex flex-wrap items-center gap-3">
                <!-- Priority Filter -->
                <div class="flex items-center gap-1.5">
                    <Filter class="h-3.5 w-3.5 text-zinc-400" />
                    <select
                        v-model="filterPriority"
                        class="h-9 rounded-md border border-zinc-200 bg-white px-2.5 py-1 text-xs shadow-sm focus-visible:outline-none dark:border-zinc-800 dark:bg-zinc-950 text-zinc-700 dark:text-zinc-300"
                    >
                        <option value="all">All Priorities</option>
                        <option value="high">High</option>
                        <option value="medium">Medium</option>
                        <option value="low">Low</option>
                    </select>
                </div>

                <!-- Assignee Filter -->
                <select
                    v-model="filterAssignee"
                    class="h-9 rounded-md border border-zinc-200 bg-white px-2.5 py-1 text-xs shadow-sm focus-visible:outline-none dark:border-zinc-800 dark:bg-zinc-950 text-zinc-700 dark:text-zinc-300"
                >
                    <option value="all">All Assignees</option>
                    <option value="unassigned">Unassigned</option>
                    <option v-for="user in users" :key="user.id" :value="user.id.toString()">
                        {{ user.name }}
                    </option>
                </select>

                <!-- Create Task Button -->
                <Button size="sm" @click="openCreateModal('todo')" class="h-9">
                    <Plus class="h-4 w-4 mr-1.5" />
                    New Task
                </Button>
            </div>
        </div>

        <!-- Kanban Board Columns -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5 items-start flex-1 min-h-[500px]">
            <div
                v-for="col in columns"
                :key="col.id"
                @dragover="onDragOver"
                @drop="onDrop($event, col.id)"
                class="flex flex-col max-h-[80vh] rounded-xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-900/40 p-4"
            >
                <!-- Column Header -->
                <div class="flex items-center justify-between border-b border-zinc-200 dark:border-zinc-800/80 pb-3 mb-4">
                    <div class="flex items-center gap-2">
                        <span :class="['w-2 h-2 rounded-full', col.id === 'todo' ? 'bg-zinc-400' : col.id === 'in-progress' ? 'bg-blue-500' : col.id === 'review' ? 'bg-amber-500' : 'bg-emerald-500']"></span>
                        <h3 class="font-semibold text-sm text-zinc-900 dark:text-zinc-50">{{ col.name }}</h3>
                        <span class="text-xs bg-zinc-200 dark:bg-zinc-800 text-zinc-600 dark:text-zinc-400 font-medium px-2 py-0.5 rounded-full">
                            {{ getTasksByStatus(col.id).length }}
                        </span>
                    </div>
                    
                    <button
                        @click="openCreateModal(col.id)"
                        class="text-zinc-400 hover:text-zinc-950 dark:hover:text-zinc-50 transition-colors"
                    >
                        <Plus class="h-4 w-4" />
                    </button>
                </div>

                <!-- Task Cards Area -->
                <div class="flex-1 overflow-y-auto space-y-3 pr-1 min-h-[150px]">
                    <TaskCard
                        v-for="task in getTasksByStatus(col.id)"
                        :key="task.id"
                        :task="task"
                        @click="openEditModal"
                        @dragstart="onDragStart"
                    />

                    <!-- Empty column drop indicator / state -->
                    <div
                        v-if="getTasksByStatus(col.id).length === 0"
                        class="flex flex-col items-center justify-center border border-dashed border-zinc-200 dark:border-zinc-800 rounded-xl p-8 text-center text-xs text-zinc-400"
                    >
                        <Circle class="h-6 w-6 stroke-[1.5] text-zinc-300 mb-2" />
                        <span>Drop tasks here</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Task Create/Edit Modal -->
        <TaskModal
            v-if="isModalOpen"
            :is-open="isModalOpen"
            :task="selectedTask"
            :users="users"
            :current-user-id="currentUserId"
            @close="isModalOpen = false"
        />
    </div>
</template>
