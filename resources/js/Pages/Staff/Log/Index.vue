<script setup>
import { Head, usePage, router } from "@inertiajs/vue3";
import AppSidebar from "@/Components/AppSidebar.vue";
import { ref, computed, onMounted, onUnmounted, watch } from "vue";

const props = defineProps({
    logs: Object,
    filters: Object,
});

const filterForm = ref({
    search: props.filters?.search || "",
    start_date: props.filters?.start_date || "",
    end_date: props.filters?.end_date || "",
});

const applyFilters = () => {
    router.get(route('activityLogs.index', { role: page.props.auth.user.role }), filterForm.value, {
        preserveState: true,
        replace: true
    });
};

const resetFilters = () => {
    filterForm.value.search = "";
    filterForm.value.start_date = "";
    filterForm.value.end_date = "";
    applyFilters();
};

let debounceTimer = null;
watch(() => filterForm.value.search, () => {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(applyFilters, 500);
});

onMounted(() => {
    if (window.Echo) {
        window.Echo.private("approvals").listen(".ActivityLogUpdated", (e) => {
            router.reload({ preserveScroll: true });
        });
    }
});

onUnmounted(() => {
    if (window.Echo) {
        window.Echo.leaveChannel("approvals");
    }
});

const page = usePage();
const openModal = ref(false);
const selectedLog = ref(null);

const toggleOpen = (log) => {
    if (openModal.value === log.id) {
        openModal.value = false;
        selectedLog.value = null;
    } else {
        openModal.value = log.id;
        selectedLog.value = log;
    }
};

const closeModal = () => {
    openModal.value = false;
    selectedLog.value = null;
};

const formatDateTime = (dateString) => {
    if (!dateString) return "-";
    const date = new Date(dateString);
    return date.toLocaleTimeString("en-US", {
        hour: "2-digit",
        minute: "2-digit",
        hour12: true,
    });
};

const formatDate = (dateString) => {
    if (!dateString) return "-";
    const date = new Date(dateString);
    const today = new Date().toISOString().split("T")[0];

    if (dateString === today) return "Today";

    return date.toLocaleDateString("en-US", {
        weekday: "short",
        day: "numeric",
        month: "short",
        year: "numeric",
    });
};

const formatFullDateTime = (dateString) => {
    if (!dateString) return "-";
    const date = new Date(dateString);
    return date.toLocaleDateString("en-US", {
        weekday: "long",
        year: "numeric",
        month: "long",
        day: "numeric",
        hour: "2-digit",
        minute: "2-digit",
        second: "2-digit",
    });
};

const formatDuration = (hours) => {
    if (!hours) return "00:00:00";
    const totalSeconds = Math.round(parseFloat(hours) * 3600);
    const h = String(Math.floor(totalSeconds / 3600)).padStart(2, "0");
    const m = String(Math.floor((totalSeconds % 3600) / 60)).padStart(2, "0");
    const s = String(totalSeconds % 60).padStart(2, "0");
    return `${h}:${m}:${s}`;
};

const getStatusBadge = (status) => {
    const statusMap = {
        draft: "bg-slate-100 text-slate-700",
        pending: "bg-amber-100 text-amber-700 border-amber-200",
        submitted: "bg-sky-100 text-sky-700 border-sky-200",
        approved: "bg-emerald-100 text-emerald-700 border-emerald-200",
        rejected: "bg-rose-100 text-rose-700 border-rose-200",
    };
    return statusMap[status] || "bg-slate-100 text-slate-700";
};

const getStatusLabel = (status) => {
    const labels = {
        pending: "Waiting for PM Approval",
        submitted: "Waiting for Auditor Review",
        approved: "Approved & Finalized",
        rejected: "Rejected",
    };
    return labels[status] || status.replace(/_/g, " ");
};
</script>

<template>
    <Head title="My Activity Logs" />
    <AppSidebar>
        <div class="max-w-7xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
            <div class="mb-8 flex items-center justify-between">
                <div>
                    <h1
                        class="text-3xl font-black text-slate-900 tracking-tight"
                    >
                        Activity History
                    </h1>
                    <p class="text-slate-500 mt-2 font-medium">
                        Track your daily work logs and approval status.
                    </p>
                </div>
                <div
                    class="bg-indigo-50 px-4 py-2 rounded-2xl border border-indigo-100"
                >
                    <span
                        class="text-xs font-bold text-indigo-600 uppercase tracking-widest"
                        >Total Logs: {{ logs?.total || 0 }}</span
                    >
                </div>
            </div>

            <!-- Filters Section -->
            <div class="mb-6 bg-white p-4 rounded-3xl border border-slate-100 shadow-sm flex flex-wrap items-center gap-4">
                <div class="flex-grow min-w-[200px]">
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <svg class="h-4 w-4 text-slate-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                        </span>
                        <input 
                            v-model="filterForm.search"
                            type="text" 
                            placeholder="Search by task name..." 
                            class="block w-full pl-10 pr-3 py-2 border border-slate-200 rounded-xl leading-5 bg-slate-50 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm transition-all"
                        >
                    </div>
                </div>
                
                <div class="flex items-center gap-3">
                    <div class="flex items-center gap-2">
                        <label class="text-xs font-bold text-slate-400 uppercase tracking-wider">Date From:</label>
                        <input 
                            v-model="filterForm.start_date"
                            type="date" 
                            @change="applyFilters"
                            class="block border border-slate-200 rounded-xl py-2 px-3 bg-slate-50 text-xs focus:ring-2 focus:ring-indigo-500 transition-all"
                        >
                    </div>
                    <div class="flex items-center gap-2">
                        <label class="text-xs font-bold text-slate-400 uppercase tracking-wider">To:</label>
                        <input 
                            v-model="filterForm.end_date"
                            type="date" 
                            @change="applyFilters"
                            class="block border border-slate-200 rounded-xl py-2 px-3 bg-slate-50 text-xs focus:ring-2 focus:ring-indigo-500 transition-all"
                        >
                    </div>
                    
                    <button 
                        @click="resetFilters"
                        class="p-2 text-slate-400 hover:text-rose-500 hover:bg-rose-50 rounded-xl transition-all"
                        title="Reset Filters"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-5 h-5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
                        </svg>
                    </button>
                </div>
            </div>

            <div
                class="bg-white shadow-xl shadow-slate-200/50 rounded-3xl border border-slate-100 overflow-hidden transition-all duration-300"
            >
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100">
                        <thead class="bg-slate-50/50">
                            <tr>
                                <th
                                    class="px-6 py-4 text-left text-[10px] font-black text-slate-400 uppercase tracking-[0.2em]"
                                >
                                    Activity Date
                                </th>
                                <th
                                    class="px-6 py-4 text-left text-[10px] font-black text-slate-400 uppercase tracking-[0.2em]"
                                >
                                    Task & Project
                                </th>
                                <th
                                    class="px-6 py-4 text-left text-[10px] font-black text-slate-400 uppercase tracking-[0.2em]"
                                >
                                    Description
                                </th>
                                <th
                                    class="px-6 py-4 text-left text-[10px] font-black text-slate-400 uppercase tracking-[0.2em]"
                                >
                                    Duration
                                </th>
                                <th
                                    class="px-6 py-4 text-left text-[10px] font-black text-slate-400 uppercase tracking-[0.2em]"
                                >
                                    Status
                                </th>
                                <th
                                    class="px-6 py-4 text-left text-[10px] font-black text-slate-400 uppercase tracking-[0.2em]"
                                >
                                    Time Sent
                                </th>
                                <th
                                    class="px-6 py-4 text-left text-[10px] font-black text-slate-400 uppercase tracking-[0.2em]"
                                >
                                    Notes
                                </th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-slate-50">
                            <tr
                                v-for="log in logs?.data"
                                :key="log.id"
                                class="group hover:bg-slate-50/50 transition-all duration-200"
                            >
                                <td class="px-6 py-5 whitespace-nowrap">
                                    <div class="flex flex-col">
                                        <span
                                            class="text-sm font-bold text-slate-900"
                                            >{{
                                                formatDate(log.activity_date)
                                            }}</span
                                        >
                                        <span
                                            v-if="
                                                log.activity_date ===
                                                new Date()
                                                    .toISOString()
                                                    .split('T')[0]
                                            "
                                            class="text-[9px] text-emerald-500 font-black uppercase mt-0.5"
                                            >Today</span
                                        >
                                    </div>
                                </td>
                                <td class="px-6 py-5">
                                    <div class="flex flex-col max-w-[200px]">
                                        <span
                                            class="text-sm font-bold text-slate-900 truncate"
                                            >{{ log.task.task_name }}</span
                                        >
                                        <span
                                            class="text-[11px] text-slate-400 font-medium truncate"
                                            >{{
                                                log.task.project?.project_name
                                            }}</span
                                        >
                                    </div>
                                </td>
                                <td class="px-6 py-5">
                                    <p
                                        class="text-xs text-slate-600 line-clamp-2 max-w-xs leading-relaxed italic truncate"
                                    >
                                        "{{ log.description }}"
                                    </p>
                                </td>
                                <td class="px-6 py-5 whitespace-nowrap">
                                    <div
                                        class="inline-flex items-center px-2.5 py-1 bg-slate-900 rounded-lg shadow-sm"
                                    >
                                        <span
                                            class="text-xs font-mono font-bold text-white tracking-wider"
                                            >{{
                                                formatDuration(
                                                    log.duration_hours,
                                                )
                                            }}</span
                                        >
                                    </div>
                                </td>
                                <td class="px-6 py-5 whitespace-nowrap">
                                    <span
                                        :class="[
                                            'px-2.5 py-1 rounded-lg border text-[10px] font-black uppercase tracking-wider shadow-sm',
                                            getStatusBadge(log.status),
                                        ]"
                                    >
                                        {{ getStatusLabel(log.status) }}
                                    </span>
                                </td>
                                <td class="px-6 py-5 whitespace-nowrap">
                                    <div
                                        class="flex items-center gap-1.5 text-slate-500"
                                    >
                                        <svg
                                            class="w-3.5 h-3.5"
                                            fill="none"
                                            viewBox="0 0 24 24"
                                            stroke="currentColor"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"
                                            />
                                        </svg>
                                        <span class="text-xs font-bold">{{
                                            formatDateTime(log.created_at)
                                        }}</span>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <button
                                        v-if="log.status === 'rejected'"
                                        @click="toggleOpen(log)"
                                        class="p-2 hover:bg-slate-100 rounded-lg transition-all duration-200"
                                        :class="{ 'bg-slate-100': openModal === log.id }"
                                    >
                                        <svg
                                            class="h-6 w-6"
                                            :class="{ 'rotate-12': openModal === log.id }"
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            xmlns="http://www.w3.org/2000/svg"
                                        >
                                            <!-- Kertas dengan sudut membulat -->
                                            <rect
                                                x="4"
                                                y="3"
                                                width="16"
                                                height="18"
                                                rx="3"
                                                stroke="#2D3436"
                                                stroke-width="1.5"
                                            />

                                            <!-- Garis dekoratif (pendek) -->
                                            <path
                                                d="M8 8H12"
                                                stroke="#2D3436"
                                                stroke-width="1.5"
                                                stroke-linecap="round"
                                            />
                                            <path
                                                d="M8 12H16"
                                                stroke="#2D3436"
                                                stroke-width="1.5"
                                                stroke-linecap="round"
                                            />
                                            <path
                                                d="M8 16H14"
                                                stroke="#2D3436"
                                                stroke-width="1.5"
                                                stroke-linecap="round"
                                            />

                                            <!-- Pulpen Minimalis -->
                                            <g>
                                                <path
                                                    d="M19 5L17 7L18 8L20 6L19 5Z"
                                                    fill="#00CEC9"
                                                />
                                                <rect
                                                    x="15.5"
                                                    y="6.5"
                                                    width="2"
                                                    height="7"
                                                    rx="1"
                                                    transform="rotate(-45 15.5 6.5)"
                                                    fill="#2D3436"
                                                />
                                            </g>
                                        </svg>
                                    </button>
                                </td>
                            </tr>

                            <tr v-if="!logs?.data?.length">
                                <td colspan="7" class="px-6 py-20 text-center">
                                    <div class="flex flex-col items-center">
                                        <div
                                            class="w-16 h-16 bg-slate-100 rounded-2xl flex items-center justify-center mb-4"
                                        >
                                            <svg
                                                class="w-8 h-8 text-slate-400"
                                                fill="none"
                                                viewBox="0 0 24 24"
                                                stroke="currentColor"
                                            >
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="2"
                                                    d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"
                                                />
                                            </svg>
                                        </div>
                                        <p class="text-slate-400 font-bold">
                                            No activity logs found
                                        </p>
                                        <p class="text-xs text-slate-300 mt-1">
                                            Activities you log from tasks will
                                            appear here.
                                        </p>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <Teleport to="body">
            <div
                v-if="openModal && selectedLog"
                class="fixed inset-0 z-50 overflow-y-auto"
                aria-labelledby="modal-title"
                role="dialog"
                aria-modal="true"
            >
                <div
                    class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm transition-opacity"
                    @click="closeModal"
                ></div>

                <div class="flex min-h-full items-center justify-center p-4">
                    <div
                        class="relative transform overflow-hidden rounded-2xl bg-white shadow-2xl transition-all max-w-2xl w-full"
                        @click.stop
                    >
                        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 bg-rose-100 rounded-xl flex items-center justify-center">
                                    <svg class="w-5 h-5 text-rose-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                    </svg>
                                </div>
                                <div>
                                    <h3 class="text-lg font-black text-slate-900" id="modal-title">
                                        Rejection Details
                                    </h3>

                                </div>
                            </div>
                            <button
                                @click="closeModal"
                                class="p-2 hover:bg-slate-100 rounded-lg transition-colors"
                            >
                                <svg class="w-5 h-5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>

                        <div class="px-6 py-5 max-h-[70vh] overflow-y-auto">
                            <div class="mb-6">
                                <span
                                    :class="['px-3 py-1.5 rounded-lg border text-xs font-black uppercase tracking-wider inline-flex items-center gap-2', getStatusBadge(selectedLog.status)]"
                                >
                                    <span class="w-1.5 h-1.5 rounded-full bg-current"></span>
                                    {{ getStatusLabel(selectedLog.status) }}
                                </span>
                            </div>

                            <div class="grid grid-cols-2 gap-4 mb-6">
                                <div class="bg-slate-50 rounded-xl p-4">
                                    <p class="text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2">Activity Date</p>
                                    <p class="text-sm font-bold text-slate-900">{{ formatFullDateTime(selectedLog.activity_date) }}</p>
                                </div>
                                <div class="bg-slate-50 rounded-xl p-4">
                                    <p class="text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2">Duration</p>
                                    <p class="text-sm font-bold text-slate-900">{{ formatDuration(selectedLog.duration_hours) }}</p>
                                </div>
                            </div>

                            <div class="bg-slate-50 rounded-xl p-4 mb-6">
                                <p class="text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2">Task</p>
                                <p class="text-sm font-bold text-slate-900 mb-1">{{ selectedLog.task.task_name }}</p>
                                <p class="text-xs text-slate-500">{{ selectedLog.task.project?.project_name }}</p>
                            </div>

                            <div class="bg-slate-50 rounded-xl p-4 mb-6">
                                <p class="text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2">Description</p>
                                <p class="text-sm text-slate-700 italic">"{{ selectedLog.description }}"</p>
                            </div>

                            <div
                                v-if="selectedLog.status === 'rejected' && selectedLog.rejection_note"
                                class="bg-rose-50 border-2 border-rose-200 rounded-xl p-5"
                            >
                                <div class="flex items-start gap-3">
                                    <div class="w-8 h-8 bg-rose-200 rounded-lg flex items-center justify-center flex-shrink-0">
                                        <svg class="w-4 h-4 text-rose-700" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                    </div>
                                    <div class="flex-1">
                                        <div class="flex items-center justify-between mb-2">
                                            <p class="text-xs font-black text-rose-800 uppercase tracking-wider">Rejection Reason</p>
                                            <span class="text-[10px] font-bold text-rose-600 bg-rose-100 px-2 py-0.5 rounded-full">
                                                {{ formatDateTime(selectedLog.updated_at) }}
                                            </span>
                                        </div>
                                        <p class="text-sm text-rose-900 leading-relaxed">
                                            {{ selectedLog.rejection_note }}
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <div
                                v-else-if="selectedLog.status === 'rejected'"
                                class="bg-amber-50 border-2 border-amber-200 rounded-xl p-5"
                            >
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 bg-amber-200 rounded-lg flex items-center justify-center">
                                        <svg class="w-4 h-4 text-amber-700" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                    </div>
                                    <p class="text-sm text-amber-800 font-medium">
                                        No rejection note provided
                                    </p>
                                </div>
                            </div>
                            <div class="mt-6 pt-4 border-t border-slate-100">
                                <div class="flex justify-between text-xs">
                                    <span class="text-slate-400 font-medium">Created: {{ formatFullDateTime(selectedLog.created_at) }}</span>
                                    <span class="text-slate-400 font-medium">Last Updated: {{ formatFullDateTime(selectedLog.updated_at) }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/50 flex justify-end">
                            <button
                                @click="closeModal"
                                class="px-4 py-2 bg-white border border-slate-200 rounded-lg text-sm font-bold text-slate-600 hover:bg-slate-50 transition-colors"
                            >
                                Close
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </Teleport>
    </AppSidebar>
</template>

<style scoped>
.line-clamp-2 {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.rotate-12 {
    transform: rotate(12deg);
    transition: transform 0.2s ease;
}
</style>
