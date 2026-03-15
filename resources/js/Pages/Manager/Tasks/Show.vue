<script setup>
import { Head, usePage } from "@inertiajs/vue3";
import AppSidebar from "@/Components/AppSidebar.vue";
import { computed, ref, onMounted, onUnmounted, watch } from "vue";

const page = usePage();
const props = defineProps({
    tasks: Object,
});

const permissions = computed(() => page.props?.auth?.permissions ?? {});
const title = computed(() => props.tasks?.task_name);

// State untuk timer real-time
const remainingSeconds = ref(props.tasks.remaining_seconds ?? (props.tasks.estimated_hours * 3600));
const isTimerRunning = ref(props.tasks.is_timer_running || false);
let timerInterval = null;

const formatTimeFromSeconds = (seconds) => {
    if (seconds < 0) seconds = 0;
    const h = Math.floor(seconds / 3600);
    const m = Math.floor((seconds % 3600) / 60);
    const s = Math.floor(seconds % 60);
    return `${h.toString().padStart(2, "0")}:${m.toString().padStart(2, "0")}:${s.toString().padStart(2, "0")}`;
};

const startTimer = () => {
    if (timerInterval) return;
    timerInterval = setInterval(() => {
        if (remainingSeconds.value > 0) {
            remainingSeconds.value--;
        } else {
            stopTimer();
        }
    }, 1000);
};

const stopTimer = () => {
    if (timerInterval) {
        clearInterval(timerInterval);
        timerInterval = null;
    }
};

const progressPercentage = computed(() => {
    const total = props.tasks.estimated_hours * 3600;
    if (total <= 0) return 0;
    const elapsed = total - remainingSeconds.value;
    return Math.min(100, Math.max(0, Math.round((elapsed / total) * 100)));
});

onMounted(() => {
    // Jalankan timer jika status awal memang running
    if (isTimerRunning.value && props.tasks.status === 'in_progress') {
        startTimer();
    }

    // Dengarkan perubahan dari WebSockets
    if (window.Echo) {
        window.Echo.private('tasks')
            .listen('.TimerUpdated', (e) => {
                if (e.taskId === props.tasks.id) {
                    // KOREKSI WAKTU: Hitung selisih waktu sejak timer dimulai di server (untuk akurasi antar device)
                    let finalRemaining = e.remainingSeconds;
                    if (e.isTimerRunning && e.timerStartedAt) {
                        const startedAt = new Date(e.timerStartedAt).getTime();
                        const now = new Date().getTime();
                        // Gunakan Math.round untuk mengambil detik terdekat guna menutupi latensi jaringan
                        const elapsedSinceStart = Math.round((now - startedAt) / 1000);
                        
                        finalRemaining = Math.max(0, e.remainingSeconds - elapsedSinceStart);
                    }

                    remainingSeconds.value = finalRemaining;
                    isTimerRunning.value = e.isTimerRunning;
                    
                    if (isTimerRunning.value && e.status === 'in_progress') {
                        startTimer();
                    } else {
                        stopTimer();
                    }
                }
            });
    }
});

onUnmounted(() => {
    stopTimer();
    if (window.Echo) {
        window.Echo.leaveChannel('tasks');
    }
});

// Update jika props berubah (misal navigasi antar task)
watch(() => props.tasks.remaining_seconds, (newVal) => {
    remainingSeconds.value = newVal;
});
watch(() => props.tasks.is_timer_running, (newVal) => {
    isTimerRunning.value = newVal;
});

const formatDate = (date) => {
    if (!date) return "-";
    return new Date(date).toLocaleDateString("us-US", {
        day: "numeric",
        month: "long",
        year: "numeric",
    });
};

const formatHours = (hours) => {
    if (!hours && hours !== 0) return "00:00";
    const totalMinute = Math.round(hours * 60);
    const h = Math.floor(totalMinute / 60);
    const m = totalMinute % 60;
    return `${h.toString().padStart(2, "0")}:${m.toString().padStart(2, "0")}`;
};

const getStatusBadge = (status) => {
    const statusMap = {
        to_do: {
            bg: "bg-gray-100",
            text: "text-gray-800",
            icon: "M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15",
            label: "To Do",
        },
        in_progress: {
            bg: "bg-blue-100",
            text: "text-blue-800",
            icon: "M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z",
            label: "In Progress",
        },
        in_review: {
            bg: "bg-yellow-100",
            text: "text-yellow-800",
            icon: "M15 12a3 3 0 11-6 0 3 3 0 016 0z M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z",
            label: "In Review",
        },
        done: {
            bg: "bg-green-100",
            text: "text-green-800",
            icon: "M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z",
            label: "Done",
        },
    };
    return (
        statusMap[status] || {
            bg: "bg-gray-100",
            text: "text-gray-800",
            icon: "M5 12h.01M12 12h.01M19 12h.01M6 12a1 1 0 11-2 0 1 1 0 012 0zm7 0a1 1 0 11-2 0 1 1 0 012 0zm7 0a1 1 0 11-2 0 1 1 0 012 0z",
            label: status || "Unknown",
        }
    );
};

const getPriorityBadge = (priority) => {
    const priorityMap = {
        low: {
            bg: "bg-green-100",
            text: "text-green-800",
            icon: "M5 10l7-7m0 0l7 7m-7-7v18",
            label: "Low",
        },
        medium: {
            bg: "bg-yellow-100",
            text: "text-yellow-800",
            icon: "M5 10l7-7m0 0l7 7m-7-7v18",
            label: "Medium",
        },
        high: {
            bg: "bg-orange-100",
            text: "text-orange-800",
            icon: "M5 10l7-7m0 0l7 7m-7-7v18",
            label: "High",
        },
        urgent: {
            bg: "bg-red-100",
            text: "text-red-800",
            icon: "M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z",
            label: "Urgent",
        },
    };
    return (
        priorityMap[priority] || {
            bg: "bg-gray-100",
            text: "text-gray-800",
            icon: "M5 12h.01M12 12h.01M19 12h.01M6 12a1 1 0 11-2 0 1 1 0 012 0zm7 0a1 1 0 11-2 0 1 1 0 012 0zm7 0a1 1 0 11-2 0 1 1 0 012 0z",
            label: priority || "Not set",
        }
    );
};

const formatStatus = (status) => {
    return status?.replace("_", " ") || "Not set";
};

const formatPriority = (priority) => {
    return priority || "Not set";
};
</script>

<template>
    <Head :title="title" />
    <AppSidebar>
        <div class="max-w-7xl mx-auto py-6 sm:px-6 lg:px-8">
            <div class="bg-white shadow overflow-hidden sm:rounded-lg mb-6">
                <div
                    class="px-6 py-5 border-b border-gray-200 sm:flex sm:items-center sm:justify-between"
                >
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <div
                                    class="h-12 w-12 rounded-lg bg-indigo-100 flex items-center justify-center"
                                >
                                    <svg
                                        class="h-6 w-6 text-indigo-600"
                                        fill="none"
                                        stroke="currentColor"
                                        viewBox="0 0 24 24"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"
                                        />
                                    </svg>
                                </div>
                            </div>
                            <div class="ml-4">
                                <h1
                                    class="text-2xl font-bold capitalize text-gray-900 truncate"
                                >
                                    {{ tasks.task_name }}
                                </h1>
                                <span
                                    >CODE:
                                    {{ tasks.task_code }}</span
                                >
                            </div>
                        </div>
                    </div>
                    <div class="mt-4 flex sm:mt-0 sm:ml-4 space-x-3">
                        <button
                            v-if="permissions.edit_task"
                            class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 transition-colors duration-200"
                        >
                            <svg
                                class="-ml-1 mr-2 h-4 w-4 text-gray-500"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"
                                />
                            </svg>
                            Edit
                        </button>
                        <button
                            v-if="permissions.delete_task"
                            class="inline-flex items-center px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-red-600 hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500 transition-colors duration-200"
                        >
                            <svg
                                class="-ml-1 mr-2 h-4 w-4"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"
                                />
                            </svg>
                            Delete
                        </button>
                    </div>
                </div>

                <div
                    class="grid grid-cols-1 sm:grid-cols-4 gap-4 p-6 bg-gray-50"
                >
                    <div class="bg-white rounded-lg p-4 shadow-sm">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <div
                                    class="h-10 w-10 rounded-lg bg-blue-100 flex items-center justify-center"
                                >
                                    <svg
                                        class="h-5 w-5 text-blue-600"
                                        fill="none"
                                        stroke="currentColor"
                                        viewBox="0 0 24 24"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"
                                        />
                                    </svg>
                                </div>
                            </div>
                            <div class="ml-3">
                                <p class="text-sm text-gray-500">Project</p>
                                <p
                                    class="text-sm font-semibold capitalize text-gray-900"
                                >
                                    {{ tasks.project.project_name }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-lg p-4 shadow-sm">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <div
                                    class="h-10 w-10 rounded-lg bg-green-100 flex items-center justify-center"
                                >
                                    <svg
                                        class="h-5 w-5 text-green-600"
                                        fill="none"
                                        stroke="currentColor"
                                        viewBox="0 0 24 24"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"
                                        />
                                    </svg>
                                </div>
                            </div>
                            <div class="ml-3">
                                <p class="text-sm text-gray-500">
                                    Remaining Time
                                </p>
                                <p :class="['text-sm font-bold', isTimerRunning ? 'text-green-600 animate-pulse' : 'text-gray-900']">
                                    {{ formatTimeFromSeconds(remainingSeconds) }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-lg p-4 shadow-sm">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <div
                                    class="h-10 w-10 rounded-lg bg-purple-100 flex items-center justify-center"
                                >
                                    <svg
                                        class="h-5 w-5 text-purple-600"
                                        fill="none"
                                        stroke="currentColor"
                                        viewBox="0 0 24 24"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"
                                        />
                                    </svg>
                                </div>
                            </div>
                            <div class="ml-3">
                                <p class="text-sm text-gray-500">Start Date</p>
                                <p class="text-sm font-semibold text-gray-900">
                                    {{ formatDate(tasks.start_date) }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-lg p-4 shadow-sm">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <div
                                    class="h-10 w-10 rounded-lg bg-orange-100 flex items-center justify-center"
                                >
                                    <svg
                                        class="h-5 w-5 text-orange-600"
                                        fill="none"
                                        stroke="currentColor"
                                        viewBox="0 0 24 24"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"
                                        />
                                    </svg>
                                </div>
                            </div>
                            <div class="ml-3">
                                <p class="text-sm text-gray-500">End Date</p>
                                <p class="text-sm font-semibold text-gray-900">
                                    {{ formatDate(tasks.end_date) }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 p-6">
                    <div class="border rounded-lg overflow-hidden">
                        <div class="bg-gray-50 px-4 py-3 border-b">
                            <h3
                                class="text-sm font-medium text-gray-700 flex items-center"
                            >
                                <svg
                                    class="h-4 w-4 mr-2 text-gray-500"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"
                                    />
                                </svg>
                                Current Status
                            </h3>
                        </div>
                        <div class="p-4">
                            <div class="flex items-center">
                                <div
                                    :class="[
                                        'h-12 w-12 rounded-lg flex items-center justify-center',
                                        getStatusBadge(tasks.status).bg,
                                    ]"
                                >
                                    <svg
                                        :class="[
                                            'h-6 w-6',
                                            getStatusBadge(tasks.status).text,
                                        ]"
                                        fill="none"
                                        stroke="currentColor"
                                        viewBox="0 0 24 24"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            :d="
                                                getStatusBadge(tasks.status)
                                                    .icon
                                            "
                                        />
                                    </svg>
                                </div>
                                <div class="ml-4">
                                    <p
                                        :class="[
                                            'text-lg font-semibold capitalize',
                                            getStatusBadge(tasks.status).text,
                                        ]"
                                    >
                                        {{ formatStatus(tasks.status) }}
                                    </p>
                                    <p class="text-sm text-gray-500">
                                        Current task status
                                    </p>
                                </div>
                            </div>

                            <div class="mt-4">
                                <div class="flex items-center justify-between">
                                    <div class="flex-1">
                                        <div class="flex items-center">
                                            <div
                                                :class="[
                                                    'w-3 h-3 rounded-full',
                                                    tasks.status === 'to_do'
                                                        ? 'bg-gray-600 ring-2 ring-gray-200'
                                                        : 'bg-gray-300',
                                                ]"
                                            ></div>
                                            <div
                                                class="flex-1 h-1 mx-2"
                                                :class="
                                                    tasks.status !== 'to_do'
                                                        ? 'bg-gray-600'
                                                        : 'bg-gray-200'
                                                "
                                            ></div>
                                        </div>
                                        <p class="text-xs mt-1 text-gray-500">
                                            To Do
                                        </p>
                                    </div>
                                    <div class="flex-1">
                                        <div class="flex items-center">
                                            <div
                                                :class="[
                                                    'w-3 h-3 rounded-full',
                                                    tasks.status ===
                                                    'in_progress'
                                                        ? 'bg-blue-600 ring-2 ring-blue-200'
                                                        : 'bg-gray-300',
                                                ]"
                                            ></div>
                                            <div
                                                class="flex-1 h-1 mx-2"
                                                :class="
                                                    tasks.status ===
                                                        'in_review' ||
                                                    tasks.status === 'done'
                                                        ? 'bg-blue-600'
                                                        : 'bg-gray-200'
                                                "
                                            ></div>
                                        </div>
                                        <p class="text-xs mt-1 text-gray-500">
                                            In Progress
                                        </p>
                                    </div>
                                    <div class="flex-1">
                                        <div class="flex items-center">
                                            <div
                                                :class="[
                                                    'w-3 h-3 rounded-full',
                                                    tasks.status === 'in_review'
                                                        ? 'bg-yellow-600 ring-2 ring-yellow-200'
                                                        : 'bg-gray-300',
                                                ]"
                                            ></div>
                                            <div
                                                class="flex-1 h-1 mx-2"
                                                :class="
                                                    tasks.status === 'done'
                                                        ? 'bg-yellow-600'
                                                        : 'bg-gray-200'
                                                "
                                            ></div>
                                        </div>
                                        <p class="text-xs mt-1 text-gray-500">
                                            In Review
                                        </p>
                                    </div>
                                    <div class="flex-1">
                                        <div class="flex items-center">
                                            <div
                                                :class="[
                                                    'w-3 h-3 rounded-full',
                                                    tasks.status === 'done'
                                                        ? 'bg-green-600 ring-2 ring-green-200'
                                                        : 'bg-gray-300',
                                                ]"
                                            ></div>
                                        </div>
                                        <p class="text-xs mt-1 text-gray-500">
                                            Done
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="border rounded-lg overflow-hidden">
                        <div class="bg-gray-50 px-4 py-3 border-b">
                            <h3
                                class="text-sm font-medium text-gray-700 flex items-center"
                            >
                                <svg
                                    class="h-4 w-4 mr-2 text-gray-500"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M13 10V3L4 14h7v7l9-11h-7z"
                                    />
                                </svg>
                                Priority Level
                            </h3>
                        </div>
                        <div class="p-4">
                            <div class="flex items-center">
                                <div
                                    :class="[
                                        'h-12 w-12 rounded-lg flex items-center justify-center',
                                        getPriorityBadge(tasks.priority).bg,
                                    ]"
                                >
                                    <svg
                                        :class="[
                                            'h-6 w-6',
                                            getPriorityBadge(tasks.priority)
                                                .text,
                                        ]"
                                        fill="none"
                                        stroke="currentColor"
                                        viewBox="0 0 24 24"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            :d="
                                                getPriorityBadge(tasks.priority)
                                                    .icon
                                            "
                                        />
                                    </svg>
                                </div>
                                <div class="ml-4">
                                    <p
                                        :class="[
                                            'text-lg font-semibold capitalize',
                                            getPriorityBadge(tasks.priority)
                                                .text,
                                        ]"
                                    >
                                        {{ formatPriority(tasks.priority) }}
                                    </p>
                                    <p class="text-sm text-gray-500">
                                        Task priority level
                                    </p>
                                </div>
                            </div>

                            <div class="mt-4">
                                <div class="flex items-center space-x-1">
                                    <div
                                        class="flex-1 h-2 rounded-l-full"
                                        :class="
                                            tasks.priority === 'low'
                                                ? 'bg-green-500'
                                                : 'bg-green-200'
                                        "
                                    ></div>
                                    <div
                                        class="flex-1 h-2"
                                        :class="
                                            tasks.priority === 'medium'
                                                ? 'bg-yellow-500'
                                                : 'bg-yellow-200'
                                        "
                                    ></div>
                                    <div
                                        class="flex-1 h-2"
                                        :class="
                                            tasks.priority === 'high'
                                                ? 'bg-orange-500'
                                                : 'bg-orange-200'
                                        "
                                    ></div>
                                    <div
                                        class="flex-1 h-2 rounded-r-full"
                                        :class="
                                            tasks.priority === 'urgent'
                                                ? 'bg-red-500'
                                                : 'bg-red-200'
                                        "
                                    ></div>
                                </div>
                                <div
                                    class="flex justify-between mt-2 text-xs text-gray-500"
                                >
                                    <span>Low</span>
                                    <span>Medium</span>
                                    <span>High</span>
                                    <span>Urgent</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="border-t border-gray-200">
                    <div class="px-6 py-4 bg-gray-50">
                        <h3
                            class="text-sm font-medium text-gray-700 flex items-center"
                        >
                            <svg
                                class="h-4 w-4 mr-2 text-gray-500"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                                />
                            </svg>
                            Detailed Information
                        </h3>
                    </div>
                    <dl class="divide-y divide-gray-200">
                        <div class="px-6 py-4 grid grid-cols-3 gap-4">
                            <dt class="text-sm font-medium text-gray-500">
                                Description
                            </dt>
                            <dd class="text-sm text-gray-900 col-span-2">
                                <p
                                    class="whitespace-pre-wrap bg-gray-50 rounded-lg p-3"
                                >
                                    {{
                                        tasks.description ||
                                        "No description provided"
                                    }}
                                </p>
                            </dd>
                        </div>

                        <div class="px-6 py-4 grid grid-cols-3 gap-4">
                            <dt class="text-sm font-medium text-gray-500">
                                Time Tracking
                            </dt>
                            <dd class="text-sm text-gray-900 col-span-2">
                                <div class="bg-gray-50 rounded-lg p-3">
                                    <div
                                        class="flex items-center justify-between mb-2"
                                    >
                                        <span class="text-gray-600"
                                            >Progress ({{ progressPercentage }}%):</span
                                        >
                                        <span class="font-medium"
                                            >{{
                                                formatTimeFromSeconds(remainingSeconds)
                                            }}
                                            left</span
                                        >
                                    </div>
                                    <div
                                        class="w-full bg-gray-200 rounded-full h-2"
                                    >
                                        <div
                                            class="bg-indigo-600 h-2 rounded-full transition-all duration-500"
                                            :style="{ width: progressPercentage + '%' }"
                                        ></div>
                                    </div>
                                    <p class="text-xs text-gray-500 mt-2">
                                        Estimated: {{ formatHours(tasks.estimated_hours) }} hours
                                    </p>
                                </div>
                            </dd>
                        </div>

                        <div class="px-6 py-4 grid grid-cols-3 gap-4">
                            <dt class="text-sm font-medium text-gray-500">
                                Date Range
                            </dt>
                            <dd class="text-sm text-gray-900 col-span-2">
                                <div class="bg-gray-50 rounded-lg p-3">
                                    <div
                                        class="flex items-center justify-between"
                                    >
                                        <div>
                                            <p class="text-xs text-gray-500">
                                                Start Date
                                            </p>
                                            <p class="font-medium">
                                                {{
                                                    formatDate(tasks.start_date)
                                                }}
                                            </p>
                                        </div>
                                        <svg
                                            class="h-4 w-4 text-gray-400"
                                            fill="none"
                                            stroke="currentColor"
                                            viewBox="0 0 24 24"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M14 5l7 7m0 0l-7 7m7-7H3"
                                            />
                                        </svg>
                                        <div>
                                            <p class="text-xs text-gray-500">
                                                End Date
                                            </p>
                                            <p class="font-medium">
                                                {{ formatDate(tasks.end_date) }}
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </dd>
                        </div>

                        <div class="px-6 py-4 grid grid-cols-3 gap-4">
                            <dt class="text-sm font-medium text-gray-500">
                                Timestamps
                            </dt>
                            <dd class="text-sm text-gray-900 col-span-2">
                                <div class="grid grid-cols-2 gap-4">
                                    <div class="bg-gray-50 rounded-lg p-3">
                                        <p class="text-xs text-gray-500">
                                            Created
                                        </p>
                                        <p class="font-medium">
                                            {{ formatDate(tasks.created_at) }}
                                        </p>
                                    </div>
                                    <div class="bg-gray-50 rounded-lg p-3">
                                        <p class="text-xs text-gray-500">
                                            Last Updated
                                        </p>
                                        <p class="font-medium">
                                            {{ formatDate(tasks.updated_at) }}
                                        </p>
                                    </div>
                                </div>
                            </dd>
                        </div>

                        <div
                            class="px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-4 border-t border-gray-200"
                        >
                            <dt class="text-sm font-medium text-gray-500">
                                Task Dependencies
                            </dt>
                            <dd class="text-sm text-gray-900 col-span-2">
                                <div
                                    v-if="tasks.dependencies && tasks.dependencies.length > 0"
                                    class="grid grid-cols-1 sm:grid-cols-2 gap-3"
                                >
                                    <div
                                        v-for="dep in tasks.dependencies"
                                        :key="dep.id"
                                        class="p-3 border border-slate-200 rounded-xl bg-slate-50 flex items-center justify-between group hover:border-indigo-300 transition-colors"
                                    >
                                        <div class="flex items-center gap-2">
                                            <div
                                                class="w-2 h-2 rounded-full bg-indigo-500"
                                            ></div>
                                            <span
                                                class="font-medium text-slate-700 truncate max-w-[320px]"
                                                :title="dep.task_name"
                                                >{{ dep.task_name }}</span
                                            >
                                        </div>
                                        <span
                                            :class="[
                                                'px-2 py-0.5 text-[10px] font-bold rounded-full capitalize whitespace-nowrap',
                                                getStatusBadge(dep.status).bg,
                                                getStatusBadge(dep.status).text,
                                            ]"
                                        >
                                            {{ dep.status.replace("_", " ") }}
                                        </span>
                                    </div>
                                </div>
                                <p
                                    v-else
                                    class="text-gray-400 italic text-sm"
                                >
                                    No dependencies defined for this task.
                                </p>
                            </dd>
                        </div>
                    </dl>
                </div>
            </div>

            <div class="bg-white shadow overflow-hidden sm:rounded-lg">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900">
                        Activity & Comments
                    </h3>
                </div>
                <div class="p-6">
                    <div class="mb-6">
                        <label
                            for="comment"
                            class="block text-sm font-medium text-gray-700 mb-2"
                            >Add a comment</label
                        >
                        <div class="flex items-center space-x-3">
                            <div class="flex-1">
                                <textarea
                                    id="comment"
                                    rows="3"
                                    class="shadow-sm block h-12 w-full focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm border border-gray-300 rounded-md"
                                    placeholder="Write a comment..."
                                >
                                </textarea>
                            </div>
                            <div>
                                <button
                                    type="button"
                                    class="inline-flex items-center px-4 py-3 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500"
                                >
                                    <svg
                                        class="h-6"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        xmlns="http://www.w3.org/2000/svg"
                                    >
                                        <path
                                            d="M10.4995 13.5001L20.9995 3.00005M10.6271 13.8281L13.2552 20.5861C13.4867 21.1815 13.6025 21.4791 13.7693 21.566C13.9139 21.6414 14.0862 21.6415 14.2308 21.5663C14.3977 21.4796 14.5139 21.1821 14.7461 20.587L21.3364 3.69925C21.5461 3.16207 21.6509 2.89348 21.5935 2.72185C21.5437 2.5728 21.4268 2.45583 21.2777 2.40604C21.1061 2.34871 20.8375 2.45352 20.3003 2.66315L3.41258 9.25349C2.8175 9.48572 2.51997 9.60183 2.43326 9.76873C2.35809 9.91342 2.35819 10.0857 2.43353 10.2303C2.52043 10.3971 2.81811 10.5128 3.41345 10.7444L10.1715 13.3725C10.2923 13.4195 10.3527 13.443 10.4036 13.4793C10.4487 13.5114 10.4881 13.5509 10.5203 13.596C10.5566 13.6468 10.5801 13.7073 10.6271 13.8281Z"
                                            stroke="currentColor"
                                            stroke-width="2"
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                        />
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppSidebar>
</template>
