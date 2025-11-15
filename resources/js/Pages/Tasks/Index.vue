<template>
    <Head title="Tasks" />
    
    <div class="min-h-screen bg-gray-100 py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h1 class="text-2xl font-bold mb-6">Task Management</h1>
                    
                    <div class="mb-6 flex gap-4 items-end">
                        <div class="flex-1">
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Filter by Owner
                            </label>
                            <select
                                v-model="selectedOwnerId"
                                @change="applyFilters"
                                class="w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                            >
                                <option value="">All Tasks</option>
                                <option 
                                    v-for="user in users" 
                                    :key="user.id" 
                                    :value="user.id"
                                >
                                    {{ user.name }} ({{ user.email }})
                                </option>
                            </select>
                        </div>
                        
                        <div class="flex-1">
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Filter by Assigned To
                            </label>
                            <select
                                v-model="selectedAssignedTo"
                                @change="applyFilters"
                                class="w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                            >
                                <option value="">All Tasks</option>
                                <option 
                                    v-for="user in users" 
                                    :key="user.id" 
                                    :value="user.id"
                                >
                                    {{ user.name }} ({{ user.email }})
                                </option>
                            </select>
                        </div>
                        
                        <button
                            @click="clearFilters"
                            class="px-4 py-2 bg-gray-200 text-gray-700 rounded-md hover:bg-gray-300"
                        >
                            Clear Filters
                        </button>
                    </div>
                    
                    <div v-if="tasks.length > 0" class="space-y-4">
                        <div 
                            v-for="task in tasks" 
                            :key="task.id"
                            class="border rounded-lg p-4"
                        >
                            <TaskAssign 
                                :task="task" 
                                :owner-id="task.owner_id"
                                @task-updated="handleTaskUpdate"
                            />
                        </div>
                    </div>
                    
                    <div v-else class="text-center text-gray-500 py-8">
                        No tasks found. Create a task using the API.
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { Head, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import TaskAssign from '../../../components/TaskAssign.vue';

const props = defineProps({
    tasks: {
        type: Array,
        default: () => []
    },
    users: {
        type: Array,
        default: () => []
    },
    filters: {
        type: Object,
        default: () => ({})
    }
});

const selectedOwnerId = ref(props.filters.owner_id || '');
const selectedAssignedTo = ref(props.filters.assigned_to || '');

const applyFilters = () => {
    router.get('/tasks', {
        owner_id: selectedOwnerId.value || null,
        assigned_to: selectedAssignedTo.value || null,
    }, {
        preserveState: true,
        preserveScroll: true,
    });
};

const clearFilters = () => {
    selectedOwnerId.value = '';
    selectedAssignedTo.value = '';
    router.get('/tasks', {}, {
        preserveState: true,
        preserveScroll: true,
    });
};

const handleTaskUpdate = (updatedTask) => {
    router.reload({ only: ['tasks'] });
};
</script>

