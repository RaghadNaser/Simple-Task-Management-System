<template>
    <div class="task-card p-6 border rounded-lg shadow-md bg-white">
        <!-- Task Details Section -->
        <div class="mb-6">
            <h2 class="text-2xl font-bold text-gray-800 mb-2">{{ task.title }}</h2>
            
            <p v-if="task.description" class="text-gray-600 mb-4">
                {{ task.description }}
            </p>

            <!-- Task Status Badge -->
            <div class="flex items-center gap-4 mb-4">
                <span class="px-3 py-1 rounded-full text-sm font-medium" :class="statusClasses">
                    {{ formatStatus(task.status) }}
                </span>
            </div>

            <!-- Owner Information -->
            <div class="text-sm text-gray-500 mb-2">
                <span class="font-semibold">Owner:</span> 
                {{ task.owner?.name || 'Unknown' }}
            </div>

            <!-- Assigned User Information -->
            <div class="text-sm text-gray-500 mb-4">
                <span class="font-semibold">Assigned to:</span> 
                <span v-if="task.assigned_user">
                    {{ task.assigned_user.name }}
                </span>
                <span v-else class="text-gray-400 italic">Not assigned</span>
            </div>
        </div>

        <!-- Assignment Section -->
        <div class="border-t pt-4">
            <h3 class="text-lg font-semibold text-gray-700 mb-3">Assign Task</h3>
            
            <div class="flex gap-3 items-end">
                <!-- User Selection Dropdown -->
                <div class="flex-1">
                    <label for="user-select" class="block text-sm font-medium text-gray-700 mb-1">
                        Select User
                    </label>
                    <select
                        id="user-select"
                        v-model="selectedUserId"
                        :disabled="isLoading || task.status === 'completed'"
                        class="w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 disabled:bg-gray-100 disabled:cursor-not-allowed"
                    >
                        <option value="">-- Select a user --</option>
                        <option 
                            v-for="user in users" 
                            :key="user.id" 
                            :value="user.id"
                        >
                            {{ user.name }} ({{ user.email }})
                        </option>
                    </select>
                </div>

                <!-- Assign Button -->
                <button
                    @click="assignTask"
                    :disabled="!selectedUserId || isLoading || task.status === 'completed'"
                    class="px-6 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 disabled:bg-gray-400 disabled:cursor-not-allowed transition-colors"
                >
                    <span v-if="isLoading">Assigning...</span>
                    <span v-else>Assign</span>
                </button>
            </div>

            <!-- Error Message -->
            <div 
                v-if="errorMessage" 
                class="mt-3 p-3 bg-red-50 border border-red-200 rounded-md text-red-700 text-sm"
            >
                <strong>Error:</strong> {{ errorMessage }}
            </div>

            <!-- Success Message -->
            <div 
                v-if="successMessage" 
                class="mt-3 p-3 bg-green-50 border border-green-200 rounded-md text-green-700 text-sm"
            >
                <strong>Success:</strong> {{ successMessage }}
            </div>

            <!-- Info Message for Completed Tasks -->
            <div 
                v-if="task.status === 'completed'" 
                class="mt-3 p-3 bg-yellow-50 border border-yellow-200 rounded-md text-yellow-700 text-sm"
            >
                <strong>Note:</strong> Completed tasks cannot be reassigned.
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { router } from '@inertiajs/vue3'
import axios from 'axios'

// Props
const props = defineProps({
    task: {
        type: Object,
        required: true,
        default: () => ({
            id: null,
            title: '',
            description: '',
            status: 'pending',
            owner_id: null,
            assigned_to: null,
            owner: null,
            assigned_user: null,
        })
    },
    ownerId: {
        type: Number,
        required: true
    }
})

// Emits
const emit = defineEmits(['task-updated'])

// Reactive State
const users = ref([])
const selectedUserId = ref('')
const isLoading = ref(false)
const errorMessage = ref('')
const successMessage = ref('')

// Computed Properties
const statusClasses = computed(() => {
    const statusMap = {
        'pending': 'bg-yellow-100 text-yellow-800',
        'in_progress': 'bg-blue-100 text-blue-800',
        'completed': 'bg-green-100 text-green-800'
    }
    return statusMap[props.task.status] || 'bg-gray-100 text-gray-800'
})

// Methods
const formatStatus = (status) => {
    const statusMap = {
        'pending': 'Pending',
        'in_progress': 'In Progress',
        'completed': 'Completed'
    }
    return statusMap[status] || status
}

/**
 * Fetch all users from the API
 * In a real application, this would be a dedicated endpoint like GET /api/users
 */
const fetchUsers = async () => {
    try {
        // For demo purposes, we'll create a mock endpoint or use a seeder
        // In production, you'd have: const response = await axios.get('/api/users')
        // For now, we'll use a placeholder - you should create a UsersController with index method
        const response = await axios.get('/api/users')
        users.value = response.data.data || response.data || []
    } catch (error) {
        console.error('Error fetching users:', error)
        errorMessage.value = 'Failed to load users. Please refresh the page.'
    }
}

/**
 * Call the API endpoint to assign the task
 */
const assignTask = async () => {
    if (!selectedUserId.value) {
        errorMessage.value = 'Please select a user to assign the task to.'
        return
    }

    // Reset messages
    errorMessage.value = ''
    successMessage.value = ''
    isLoading.value = true

    try {
        const response = await axios.post(
            `/api/tasks/${props.task.id}/assign`,
            {
                user_id: selectedUserId.value,
                owner_id: props.ownerId
            }
        )

        if (response.data.success) {
            successMessage.value = response.data.message || 'Task assigned successfully!'
            
            // Clear selection
            selectedUserId.value = ''
            
            // Emit event to parent component
            emit('task-updated', response.data.data.task)
            
            // Reload page to get updated data
            router.reload({ only: ['tasks'], preserveScroll: true })
            
            // Clear success message after 3 seconds
            setTimeout(() => {
                successMessage.value = ''
            }, 3000)
        } else {
            errorMessage.value = response.data.message || 'Failed to assign task.'
        }
    } catch (error) {
        if (error.response?.data?.errors) {
            // Handle validation errors
            const errors = error.response.data.errors
            const firstError = Object.values(errors)[0]
            errorMessage.value = Array.isArray(firstError) ? firstError[0] : firstError
        } else if (error.response?.data?.message) {
            errorMessage.value = error.response.data.message
        } else {
            errorMessage.value = 'An error occurred while assigning the task. Please try again.'
        }
        console.error('Error assigning task:', error)
    } finally {
        isLoading.value = false
    }
}

// Lifecycle
onMounted(() => {
    fetchUsers()
})
</script>

<style scoped>
.task-card {
    max-width: 800px;
    margin: 0 auto;
}

/* Smooth transitions for messages */
.fade-enter-active, .fade-leave-active {
    transition: opacity 0.3s;
}
.fade-enter-from, .fade-leave-to {
    opacity: 0;
}
</style>
