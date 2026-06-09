<script setup lang="ts">
import { computed } from 'vue';
import { Calendar, AlertCircle, MessageSquare } from '@lucide/vue';
import { Badge } from '@/components/ui/badge';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Tooltip, TooltipContent, TooltipProvider, TooltipTrigger } from '@/components/ui/tooltip';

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

import { router } from '@inertiajs/vue3';

const props = defineProps<{
    task: Task;
}>();

const emit = defineEmits<{
    (e: 'dragstart', event: DragEvent, task: Task): void;
}>();

const priorityColor = computed(() => {
    switch (props.task.priority) {
        case 'high':
            return 'bg-red-500/10 text-red-600 hover:bg-red-500/15 border-red-500/20';
        case 'medium':
            return 'bg-amber-500/10 text-amber-600 hover:bg-amber-500/15 border-amber-500/20';
        case 'low':
            return 'bg-emerald-500/10 text-emerald-600 hover:bg-emerald-500/15 border-emerald-500/20';
        default:
            return 'bg-zinc-500/10 text-zinc-600 hover:bg-zinc-500/15 border-zinc-500/20';
    }
});

const isOverdue = computed(() => {
    if (!props.task.due_date) return false;
    if (props.task.status === 'done') return false;
    const due = new Date(props.task.due_date);
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    return due < today;
});

const formattedDate = computed(() => {
    if (!props.task.due_date) return '';
    return new Date(props.task.due_date).toLocaleDateString(undefined, {
        month: 'short',
        day: 'numeric',
    });
});

const getInitials = (name: string) => {
    return name
        .split(' ')
        .map((n) => n[0])
        .slice(0, 2)
        .join('')
        .toUpperCase();
};

const handleDragStart = (e: DragEvent) => {
    emit('dragstart', e, props.task);
};
</script>

<template>
    <div
        draggable="true"
        @dragstart="handleDragStart"
        @click="router.visit('/tasks/' + task.id)"
        class="group relative flex flex-col gap-3 rounded-xl border border-zinc-200 bg-white p-4 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:border-zinc-300 hover:shadow-md cursor-grab active:cursor-grabbing dark:border-zinc-800 dark:bg-zinc-900 dark:hover:border-zinc-700"
    >
        <!-- Title & Priority -->
        <div class="flex items-start justify-between gap-2">
            <h4 class="font-medium text-sm text-zinc-900 line-clamp-2 dark:text-zinc-50 leading-snug">
                {{ task.title }}
            </h4>
            <Badge v-if="task.priority" :class="[priorityColor, 'capitalize border font-normal px-2 py-0 h-5 text-[10px]']">
                {{ task.priority }}
            </Badge>
        </div>

        <!-- Description -->
        <p v-if="task.description" class="text-xs text-zinc-500 line-clamp-2 leading-normal dark:text-zinc-400">
            {{ task.description }}
        </p>

        <!-- Footer / Meta -->
        <div class="flex items-center justify-between gap-2 pt-2 mt-auto border-t border-zinc-100 dark:border-zinc-800/50">
            <div class="flex items-center gap-2">
                <!-- Due Date -->
                <div
                    v-if="task.due_date"
                    :class="[
                        'flex items-center gap-1 text-[10px] font-medium px-1.5 py-0.5 rounded',
                        isOverdue
                            ? 'bg-red-500/10 text-red-600 dark:text-red-400'
                            : 'text-zinc-500 dark:text-zinc-400'
                    ]"
                >
                    <Calendar class="h-3 w-3" />
                    <span>{{ formattedDate }}</span>
                </div>
            </div>

            <!-- Avatars -->
            <div class="flex items-center">
                <TooltipProvider>
                    <!-- Creator Avatar (Far left, offset or separated) -->
                    <Tooltip v-if="task.creator">
                        <TooltipTrigger as-child>
                            <div class="mr-2 pr-2 border-r border-zinc-200 dark:border-zinc-800">
                                <Avatar class="h-5 w-5 ring-1 ring-zinc-200 dark:ring-zinc-800">
                                    <AvatarFallback class="text-[9px] font-semibold bg-zinc-100 text-zinc-600">
                                        {{ getInitials(task.creator.name) }}
                                    </AvatarFallback>
                                </Avatar>
                            </div>
                        </TooltipTrigger>
                        <TooltipContent>
                            <p class="text-xs">Created by {{ task.creator.name }}</p>
                        </TooltipContent>
                    </Tooltip>
                </TooltipProvider>

                <!-- Assignees Stack -->
                <div v-if="task.assignees.length > 0" class="flex -space-x-1.5 overflow-hidden">
                    <TooltipProvider v-for="(assignee, index) in task.assignees.slice(0, 3)" :key="assignee.id">
                        <Tooltip>
                            <TooltipTrigger as-child>
                                <Avatar class="h-5 w-5 ring-2 ring-white dark:ring-zinc-900">
                                    <AvatarFallback class="text-[9px] font-semibold bg-zinc-200 text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">
                                        {{ getInitials(assignee.name) }}
                                    </AvatarFallback>
                                </Avatar>
                            </TooltipTrigger>
                            <TooltipContent>
                                <p class="text-xs">Assigned: {{ assignee.name }}</p>
                            </TooltipContent>
                        </Tooltip>
                    </TooltipProvider>

                    <!-- Extra assignees counter -->
                    <div
                        v-if="task.assignees.length > 3"
                        class="flex h-5 w-5 items-center justify-center rounded-full bg-zinc-100 text-[9px] font-bold text-zinc-500 ring-2 ring-white dark:bg-zinc-800 dark:text-zinc-400 dark:ring-zinc-900"
                    >
                        +{{ task.assignees.length - 3 }}
                    </div>
                </div>
                
                <span v-else class="text-[10px] text-zinc-400 italic dark:text-zinc-500">
                    Unassigned
                </span>
            </div>
        </div>
    </div>
</template>
