<script setup>
import { Head, Link } from "@inertiajs/vue3";
import AppSidebar from "@/Components/AppSidebar.vue";

const props = defineProps({
    stats: Object,
    recent_approvals: Array,
});

const formatDate = (dateString) => {
    return new Date(dateString).toLocaleDateString('en-US', {
        day: 'numeric',
        month: 'short',
        year: 'numeric'
    });
};

const getInitials = (name) => {
    return name ? name.charAt(0).toUpperCase() : '?';
};
</script>

<template>
    <Head title="Auditor Dashboard" />
    <AppSidebar>
        <div class="max-w-[1600px] mx-auto space-y-8 pb-12">
            <!-- Header -->
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-black text-gray-900 tracking-tight">Audit <span class="text-indigo-600">Control</span></h1>
                    <p class="text-gray-500 font-medium mt-1">Authorize activities and monitor system integrity.</p>
                </div>
                <div class="flex gap-2">
                    <div class="px-4 py-2 bg-emerald-50 text-emerald-600 rounded-xl text-xs font-black uppercase tracking-widest border border-emerald-100 flex items-center gap-2">
                        <span class="w-2 h-2 bg-emerald-500 rounded-full animate-pulse"></span>
                        System Secure
                    </div>
                </div>
            </div>

            <!-- Dashboard Bento Grid -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
                <!-- Stats Overview -->
                <div class="lg:col-span-8 grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="bg-white p-8 rounded-[2.5rem] border border-gray-100 shadow-sm hover:shadow-xl transition-all group">
                        <div class="flex justify-between items-start">
                            <div class="w-14 h-14 bg-indigo-50 text-indigo-600 rounded-2xl flex items-center justify-center group-hover:scale-110 transition-transform">
                                <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                            </div>
                            <span class="text-[10px] font-black text-gray-400 uppercase tracking-[0.2em]">Total Activity</span>
                        </div>
                        <div class="mt-8">
                            <h3 class="text-5xl font-black text-gray-900">{{ stats.total_activity_logs }}</h3>
                            <p class="text-sm font-medium text-gray-400 mt-2">Activity logs recorded in the database.</p>
                        </div>
                    </div>

                    <div class="bg-indigo-600 p-8 rounded-[2.5rem] text-white shadow-xl shadow-indigo-100 relative overflow-hidden group">
                        <div class="relative z-10">
                            <div class="w-14 h-14 bg-white/10 backdrop-blur-md text-white rounded-2xl flex items-center justify-center group-hover:scale-110 transition-transform">
                                <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                            </div>
                            <div class="mt-8">
                                <h3 class="text-5xl font-black">{{ stats.pending_approvals }}</h3>
                                <p class="text-sm font-medium text-indigo-100 mt-2">Activities awaiting your review.</p>
                                <Link :href="route('activityApproval.index', { role: 'auditor' })" class="inline-block mt-6 px-6 py-3 bg-white text-indigo-600 rounded-2xl text-xs font-black uppercase tracking-widest hover:bg-indigo-50 transition-all">
                                    Review Now
                                </Link>
                            </div>
                        </div>
                        <div class="absolute -right-10 -bottom-10 w-40 h-40 bg-white/5 rounded-full blur-3xl"></div>
                    </div>

                    <div class="bg-white p-8 rounded-[2.5rem] border border-gray-100 shadow-sm md:col-span-2 flex items-center justify-between group">
                        <div class="flex items-center gap-6">
                            <div class="w-16 h-16 bg-emerald-50 text-emerald-600 rounded-[1.5rem] flex items-center justify-center group-hover:rotate-12 transition-transform">
                                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                            </div>
                            <div>
                                <h4 class="text-2xl font-black text-gray-900">{{ stats.approved_activities }}</h4>
                                <p class="text-sm font-medium text-gray-400">Reports approved this month.</p>
                            </div>
                        </div>
                        <div class="flex flex-col items-end">
                            <span class="text-[10px] font-black text-emerald-600 bg-emerald-50 px-3 py-1.5 rounded-full uppercase tracking-widest">Compliance OK</span>
                        </div>
                    </div>
                </div>

                <!-- Recent Audit Timeline -->
                <div class="lg:col-span-4 bg-gray-900 rounded-[3rem] p-8 text-white shadow-2xl relative overflow-hidden">
                    <div class="relative z-10">
                        <h3 class="text-xl font-black tracking-tight">Pending Approval</h3>
                        <p class="text-gray-400 text-xs font-medium mt-1">Latest approval queue.</p>

                        <div class="mt-10 space-y-8">
                            <div v-for="log in recent_approvals" :key="log.id" class="relative pl-8 border-l-2 border-white/10 pb-2 last:border-0 last:pb-0 group/item">
                                <div class="absolute -left-[9px] top-0 w-4 h-4 rounded-full bg-indigo-500 border-4 border-gray-900 group-hover/item:scale-125 transition-transform"></div>
                                
                                <div class="flex items-center gap-3 mb-2">
                                    <div class="w-6 h-6 rounded-lg bg-white/10 flex items-center justify-center text-[10px] font-black overflow-hidden">
                                        <img v-if="log.user?.image && log.user.image !== 'user.png'" :src="log.user.image.startsWith('http') ? log.user.image : '/storage/' + log.user.image" class="w-full h-full object-cover" />
                                        <span v-else>{{ getInitials(log.user?.username) }}</span>
                                    </div>
                                    <span class="text-[10px] font-bold text-indigo-400 uppercase tracking-widest">{{ log.user?.username }}</span>
                                </div>
                                
                                <h4 class="text-sm font-bold text-white line-clamp-1">{{ log.task?.task_name }}</h4>
                                <p class="text-[10px] text-gray-500 mt-1 font-medium">{{ formatDate(log.activity_date) }} • {{ log.duration_hours }} Hours</p>
                            </div>

                            <div v-if="recent_approvals.length === 0" class="py-10 text-center text-gray-600">
                                <p class="text-xs font-bold uppercase tracking-widest">All Logs Clear</p>
                            </div>
                        </div>

                        <Link :href="route('activityApproval.index', { role: 'auditor' })" class="w-full mt-10 py-4 bg-white/5 hover:bg-white/10 border border-white/10 rounded-2xl text-center text-xs font-black uppercase tracking-widest transition-all block">
                            View All Requests
                        </Link>
                    </div>
                    
                    <!-- Decorative Element -->
                    <div class="absolute top-0 right-0 p-8 opacity-5">
                        <svg class="w-40 h-40 text-white" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2L3 7v10l9 5 9-5V7l-9-5z" /></svg>
                    </div>
                </div>
            </div>
        </div>
    </AppSidebar>
</template>
