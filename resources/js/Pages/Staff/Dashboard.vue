<script setup>
import { Head, Link, usePage } from "@inertiajs/vue3";
import AppSidebar from "@/Components/AppSidebar.vue";
import { computed } from "vue";

const props = defineProps({
    stats: Object,
    recent_logs: Array,
});

const page = usePage();
const user = computed(() => page.props.auth.user);

const formatDate = (dateString) => {
    return new Date(dateString).toLocaleDateString('en-US', {
        day: 'numeric',
        month: 'long',
    });
};

const getStatusStyle = (status) => {
    const map = {
        approved: 'bg-emerald-50 text-emerald-600 border-emerald-100',
        pending: 'bg-amber-50 text-amber-600 border-amber-100',
        rejected: 'bg-rose-50 text-rose-600 border-rose-100',
        draft: 'bg-gray-50 text-gray-500 border-gray-100'
    };
    return map[status] || map.draft;
};
</script>

<template>
    <Head title="Staff Dashboard" />
    <AppSidebar>
        <div class="max-w-[1400px] mx-auto space-y-8 pb-12">
            <!-- Welcome Section -->
            <div class="bg-gray-900 rounded-[3rem] p-10 text-white relative overflow-hidden shadow-2xl">
                <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-8">
                    <div>
                        <h1 class="text-4xl font-black tracking-tight">Hello, <span class="text-indigo-400">{{ user.full_name.split(' ')[0] }}</span>! 👋</h1>
                        <p class="text-gray-400 font-medium mt-2 max-w-md">Glad to see you back. You have <span class="text-white font-bold">{{ stats.active_tasks }} active tasks</span> today. Keep it up!</p>
                        
                        <div class="flex gap-4 mt-8">
                            <Link :href="route('tasks.index', { role: 'staff' })" class="px-6 py-3 bg-indigo-600 hover:bg-indigo-500 rounded-2xl text-sm font-black transition-all shadow-lg shadow-indigo-900/50">
                                Start Working
                            </Link>
                            <Link :href="route('activityLogs.index', { role: 'staff' })" class="px-6 py-3 bg-white/10 hover:bg-white/20 backdrop-blur-md rounded-2xl text-sm font-black transition-all">
                                Log Activity
                            </Link>
                        </div>
                    </div>

                    <div class="flex items-center gap-6 bg-white/5 backdrop-blur-xl p-6 rounded-[2.5rem] border border-white/10">
                        <div class="text-center px-4">
                            <p class="text-indigo-300 text-[10px] font-black uppercase tracking-widest">Work Hours</p>
                            <p class="text-3xl font-black mt-1">{{ parseFloat(stats.total_hours).toFixed(1) }}h</p>
                        </div>
                        <div class="w-px h-12 bg-white/10"></div>
                        <div class="text-center px-4">
                            <p class="text-emerald-400 text-[10px] font-black uppercase tracking-widest">Completed</p>
                            <p class="text-3xl font-black mt-1">{{ stats.completed_tasks }}</p>
                        </div>
                    </div>
                </div>

                <!-- Abstract Decorations -->
                <div class="absolute right-0 top-0 w-64 h-64 bg-indigo-500/20 rounded-full blur-3xl -mr-20 -mt-20"></div>
                <div class="absolute left-1/4 bottom-0 w-40 h-40 bg-violet-500/10 rounded-full blur-3xl -mb-20"></div>
            </div>

            <!-- Dashboard Content -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
                <!-- Tasks Progress -->
                <div class="lg:col-span-4 space-y-6">
                    <div class="bg-white rounded-[2.5rem] p-8 border border-gray-100 shadow-sm">
                        <h3 class="text-lg font-black text-gray-900">Task Summary</h3>
                        
                        <div class="mt-8 space-y-6">
                            <div class="space-y-2">
                                <div class="flex justify-between text-xs font-bold uppercase tracking-wider">
                                    <span class="text-gray-400">Completion Rate</span>
                                    <span class="text-indigo-600">{{ stats.my_tasks > 0 ? Math.round((stats.completed_tasks / stats.my_tasks) * 100) : 0 }}%</span>
                                </div>
                                <div class="h-3 bg-gray-100 rounded-full overflow-hidden">
                                    <div class="h-full bg-indigo-600 rounded-full transition-all duration-1000" :style="{ width: (stats.my_tasks > 0 ? (stats.completed_tasks / stats.my_tasks) * 100 : 0) + '%' }"></div>
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-4">
                                <div class="p-4 bg-sky-50 rounded-2xl border border-sky-100">
                                    <p class="text-[10px] font-black text-sky-600 uppercase tracking-widest">Active</p>
                                    <p class="text-2xl font-black text-sky-900 mt-1">{{ stats.active_tasks }}</p>
                                </div>
                                <div class="p-4 bg-amber-50 rounded-2xl border border-amber-100">
                                    <p class="text-[10px] font-black text-amber-600 uppercase tracking-widest">Pending</p>
                                    <p class="text-2xl font-black text-amber-900 mt-1">{{ stats.my_tasks - stats.active_tasks - stats.completed_tasks }}</p>
                                </div>
                            </div>
                        </div>

                        <div class="mt-8 p-6 bg-indigo-50 rounded-[2rem] border border-indigo-100">
                            <p class="text-xs font-bold text-indigo-700 leading-relaxed">"Finish small tasks today to achieve big dreams tomorrow."</p>
                        </div>
                    </div>
                </div>

                <!-- Recent Activity Logs -->
                <div class="lg:col-span-8 bg-white rounded-[2.5rem] border border-gray-100 shadow-sm overflow-hidden flex flex-col">
                    <div class="p-8 flex justify-between items-center border-b border-gray-50">
                        <div>
                            <h3 class="text-xl font-black text-gray-900">Recent Activity Logs</h3>
                            <p class="text-xs text-gray-500 font-medium mt-1">Your latest task execution history.</p>
                        </div>
                        <Link :href="route('activityLogs.index', { role: 'staff' })" class="text-sm font-bold text-indigo-600 hover:underline">All Logs</Link>
                    </div>

                    <div class="flex-1 p-2">
                        <div v-for="log in recent_logs" :key="log.id" class="flex items-center gap-6 p-4 hover:bg-gray-50 rounded-2xl transition-all group">
                            <div class="w-12 h-12 rounded-2xl bg-gray-100 flex items-center justify-center text-gray-400 group-hover:bg-white group-hover:shadow-sm transition-all font-black text-xs">
                                {{ formatDate(log.activity_date).split(' ')[0] }}
                            </div>
                            
                            <div class="flex-1">
                                <h4 class="text-sm font-black text-gray-900 line-clamp-1 group-hover:text-indigo-600 transition-colors">{{ log.task?.task_name }}</h4>
                                <p class="text-xs text-gray-400 font-medium mt-0.5 line-clamp-1">{{ log.description }}</p>
                            </div>

                            <div class="text-right flex flex-col items-end gap-2">
                                <span class="text-xs font-black text-gray-900">{{ log.duration_hours }}h</span>
                                <span :class="['px-2 py-1 rounded-lg text-[8px] font-black uppercase tracking-widest border shadow-sm', getStatusStyle(log.status)]">
                                    {{ log.status }}
                                </span>
                            </div>
                        </div>

                        <!-- Empty State -->
                        <div v-if="recent_logs.length === 0" class="h-64 flex flex-col items-center justify-center text-gray-400">
                            <svg class="w-12 h-12 mb-4 opacity-20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                            <p class="text-sm font-bold tracking-widest uppercase">No activity yet</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppSidebar>
</template>
