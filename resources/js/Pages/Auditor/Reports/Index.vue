<script setup>
import { Head, router, usePage } from "@inertiajs/vue3";
import AppSidebar from "@/Components/AppSidebar.vue";
import { ref, watch } from "vue";

const page = usePage();
const props = defineProps({
    data: Object,
    filters: Object,
    projects: Array,
    users: Array,
});

const filterForm = ref({
    start_date: props.filters.start_date,
    end_date: props.filters.end_date,
    project_id: props.filters.project_id || "",
    user_id: props.filters.user_id || "",
});

const applyFilter = () => {
    router.get(route('reports.index', { role: page.props.auth.user.role }), filterForm.value, { 
        preserveState: true,
        replace: true 
    });
};

const exportReport = () => {
    const params = new URLSearchParams(filterForm.value).toString();
    window.location.href = route('reports.export', { role: page.props.auth.user.role }) + '?' + params;
};

const formatDuration = (hours) => {
    if (!hours) return "00:00:00";
    const totalSeconds = Math.round(hours * 3600);
    const h = String(Math.floor(totalSeconds / 3600)).padStart(2, "0");
    const m = String(Math.floor((totalSeconds % 3600) / 60)).padStart(2, "0");
    const s = String(totalSeconds % 60).padStart(2, "0");
    return `${h}:${m}:${s}`;
};

const formatDate = (date) => {
    if (!date) return "-";
    return new Date(date).toLocaleDateString("en-US", {
        day: "numeric",
        month: "short",
        year: "numeric",
    });
};
</script>

<template>
    <Head title="Reports & Summary" />
    <AppSidebar>
        <div class="max-w-7xl mx-auto py-6 sm:px-6 lg:px-8">
            <div class="mb-8 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold text-slate-900">Reports & Analytics</h1>
                    <p class="text-sm text-slate-500 mt-1">Monitor productivity, project workload, and task compliance.</p>
                </div>
                
                <!-- Filter Bar -->
                <div class="bg-white p-3 rounded-2xl border border-slate-200 shadow-sm flex flex-wrap items-center gap-3">
                    <div class="flex items-center gap-2">
                        <input type="date" v-model="filterForm.start_date" @change="applyFilter" class="text-xs border-slate-200 rounded-lg focus:ring-indigo-500 focus:border-indigo-500 py-1.5">
                        <span class="text-slate-400 text-xs">to</span>
                        <input type="date" v-model="filterForm.end_date" @change="applyFilter" class="text-xs border-slate-200 rounded-lg focus:ring-indigo-500 focus:border-indigo-500 py-1.5">
                    </div>
                    <select v-model="filterForm.project_id" @change="applyFilter" class="text-xs border-slate-200 rounded-lg focus:ring-indigo-500 focus:border-indigo-500 py-1.5">
                        <option value="">All Projects</option>
                        <option v-for="p in projects" :key="p.id" :value="p.id">{{ p.project_name }}</option>
                    </select>
                    <select v-model="filterForm.user_id" @change="applyFilter" class="text-xs border-slate-200 rounded-lg focus:ring-indigo-500 focus:border-indigo-500 py-1.5">
                        <option value="">All Staff</option>
                        <option v-for="u in users" :key="u.id" :value="u.id">{{ u.full_name }}</option>
                    </select>
                    
                    <button @click="exportReport" class="flex items-center gap-2 px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-lg transition-colors shadow-sm">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-3.5 h-3.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                        </svg>
                        Export CSV
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                <!-- User Working Hours -->
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/50">
                        <h2 class="text-sm font-bold text-slate-800 uppercase tracking-wider">Working Hours per User</h2>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-100">
                            <thead class="bg-white">
                                <tr>
                                    <th class="px-6 py-3 text-left text-[10px] font-bold text-slate-400 uppercase tracking-widest">User</th>
                                    <th class="px-6 py-3 text-right text-[10px] font-bold text-slate-400 uppercase tracking-widest">Total Hours</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-50">
                                <tr v-for="user in data.userWorkHours" :key="user.id" class="hover:bg-slate-50 transition-colors">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center gap-3">
                                            <div class="w-8 h-8 rounded-lg bg-indigo-100 flex items-center justify-center text-indigo-700 text-xs font-bold">
                                                {{ user.full_name.charAt(0) }}
                                            </div>
                                            <div class="flex flex-col">
                                                <span class="text-sm font-semibold text-slate-900">{{ user.full_name }}</span>
                                                <span class="text-[10px] text-slate-500">@{{ user.username }}</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-bold text-indigo-600">
                                        {{ formatDuration(user.total_hours) }}
                                    </td>
                                </tr>
                                <tr v-if="!data.userWorkHours.length">
                                    <td colspan="2" class="px-6 py-8 text-center text-sm text-slate-400 italic">No data found</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Project Workload -->
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/50">
                        <h2 class="text-sm font-bold text-slate-800 uppercase tracking-wider">Workload per Project</h2>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-100">
                            <thead class="bg-white">
                                <tr>
                                    <th class="px-6 py-3 text-left text-[10px] font-bold text-slate-400 uppercase tracking-widest">Project</th>
                                    <th class="px-6 py-3 text-right text-[10px] font-bold text-slate-400 uppercase tracking-widest">Logged Time</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-50">
                                <tr v-for="project in data.projectWorkload" :key="project.id" class="hover:bg-slate-50 transition-colors">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex flex-col">
                                            <span class="text-sm font-semibold text-slate-900">{{ project.project_name }}</span>
                                            <span class="text-[10px] text-slate-500 font-mono">{{ project.project_code }}</span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-bold text-emerald-600">
                                        {{ formatDuration(project.total_hours) }}
                                    </td>
                                </tr>
                                <tr v-if="!data.projectWorkload.length">
                                    <td colspan="2" class="px-6 py-8 text-center text-sm text-slate-400 italic">No data found</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Delayed Tasks -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/50 flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-800 uppercase tracking-wider">Delayed Tasks (Completed after Deadline)</h2>
                    <span class="px-2 py-0.5 rounded-md bg-rose-100 text-rose-700 text-[10px] font-bold uppercase tracking-wider">Alert</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100">
                        <thead class="bg-white">
                            <tr>
                                <th class="px-6 py-3 text-left text-[10px] font-bold text-slate-400 uppercase tracking-widest">Task / Project</th>
                                <th class="px-6 py-3 text-left text-[10px] font-bold text-slate-400 uppercase tracking-widest">Assigned Staff</th>
                                <th class="px-6 py-3 text-left text-[10px] font-bold text-slate-400 uppercase tracking-widest">Deadline</th>
                                <th class="px-6 py-3 text-left text-[10px] font-bold text-slate-400 uppercase tracking-widest">Completed At</th>
                                <th class="px-6 py-3 text-right text-[10px] font-bold text-slate-400 uppercase tracking-widest">Delay</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50">
                            <tr v-for="task in data.delayedTasks" :key="task.id" class="hover:bg-rose-50/30 transition-colors">
                                <td class="px-6 py-4">
                                    <div class="flex flex-col">
                                        <span class="text-sm font-semibold text-slate-900">{{ task.task_name }}</span>
                                        <span class="text-[10px] text-slate-500 italic">{{ task.project?.project_name }}</span>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex -space-x-2">
                                        <div v-for="user in task.assigned_users" :key="user.id" 
                                            class="w-6 h-6 rounded-full border-2 border-white bg-indigo-500 flex items-center justify-center text-[8px] text-white font-bold"
                                            :title="user.full_name">
                                            {{ user.full_name.charAt(0) }}
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-xs text-slate-600 font-medium">
                                    {{ formatDate(task.end_date) }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-xs text-rose-600 font-bold">
                                    {{ formatDate(task.last_activity_date) }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-rose-50 text-rose-600 border border-rose-100">
                                        LATE
                                    </span>
                                </td>
                            </tr>
                            <tr v-if="!data.delayedTasks.length">
                                <td colspan="5" class="px-6 py-8 text-center text-sm text-emerald-500 font-medium">
                                    🎉 Great job! No tasks are delayed in this period.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AppSidebar>
</template>
