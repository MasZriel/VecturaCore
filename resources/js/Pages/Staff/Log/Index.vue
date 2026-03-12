<script setup>
import { Head, usePage, router } from "@inertiajs/vue3";
import AppSidebar from "@/Components/AppSidebar.vue";
import { computed, onMounted, onUnmounted } from "vue";

const props = defineProps({
    logs: Object,
});


console.log(props.logs)

onMounted(() => {
    if (window.Echo) {
        window.Echo.private('approvals')
            .listen('.ActivityLogUpdated', (e) => {
                router.reload({ preserveScroll: true });
            });
    }
});

onUnmounted(() => {
    if (window.Echo) {
        window.Echo.leaveChannel('approvals');
    }
});

const page = usePage();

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
        submitted: "bg-sky-100 text-sky-700 border-sky-200", // PM Approved / Level 1
        approved: "bg-emerald-100 text-emerald-700 border-emerald-200", // Final Level 2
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
                                        class="text-xs text-slate-600 line-clamp-2 max-w-xs leading-relaxed italic"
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

                            </tr>
                            <tr v-if="!logs?.data?.length">
                                <td colspan="6" class="px-6 py-20 text-center">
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
    </AppSidebar>
</template>

<style scoped>
.line-clamp-2 {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
</style>
