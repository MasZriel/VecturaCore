<script setup>
import { Head, Link } from "@inertiajs/vue3";
import AppSidebar from "@/Components/AppSidebar.vue";

const props = defineProps({
    stats: Object,
    recent_users: Array,
});

const formatDate = (dateString) => {
    return new Date(dateString).toLocaleDateString('en-US', {
        day: 'numeric',
        month: 'long',
        year: 'numeric'
    });
};

// Simple visualization data
const getProgressWidth = (value, total) => {
    return (total > 0 ? (value / total) * 100 : 0) + '%';
};
</script>

<template>
    <Head title="Admin Dashboard" />
    <AppSidebar>
        <div class="max-w-[1600px] mx-auto space-y-8 pb-12">
            <!-- Header Section with Greeting -->
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <h1 class="text-3xl font-black text-gray-900 tracking-tight">System <span class="text-transparent bg-clip-text bg-gradient-to-r from-indigo-600 to-violet-600">Overview</span></h1>
                    <p class="text-gray-500 font-medium mt-1">Welcome back, Admin. Here is the system performance today.</p>
                </div>
                <div class="flex items-center gap-3 bg-white p-1.5 rounded-2xl shadow-sm border border-gray-100">
                    <button class="px-4 py-2 text-sm font-bold text-gray-600 hover:bg-gray-50 rounded-xl transition-all">Export Report</button>
                    <button class="px-4 py-2 text-sm font-bold bg-gray-900 text-white rounded-xl hover:bg-gray-800 transition-all shadow-md shadow-gray-200">System Logs</button>
                </div>
            </div>

            <!-- Bento Grid Stats -->
            <div class="grid grid-cols-1 md:grid-cols-12 gap-6">
                <!-- Main Stats (Hero Card) -->
                <div class="md:col-span-8 bg-gradient-to-br from-indigo-600 via-indigo-700 to-violet-800 rounded-[2.5rem] p-8 text-white relative overflow-hidden shadow-2xl shadow-indigo-200">
                    <div class="relative z-10 flex flex-col h-full justify-between">
                        <div>
                            <span class="px-3 py-1 bg-white/20 backdrop-blur-md rounded-full text-[10px] font-bold uppercase tracking-wider">User Growth</span>
                            <h2 class="text-5xl font-black mt-4">{{ stats.total_users }}</h2>
                            <p class="text-indigo-100 font-medium mt-2">Total registered users in the system.</p>
                        </div>
                        
                        <div class="mt-12 grid grid-cols-2 md:grid-cols-4 gap-6">
                            <div class="bg-white/10 backdrop-blur-md p-4 rounded-2xl border border-white/10">
                                <p class="text-indigo-200 text-xs font-bold uppercase tracking-tighter">Active</p>
                                <p class="text-xl font-black">{{ stats.total_users - stats.pending_approvals }}</p>
                            </div>
                            <div class="bg-white/10 backdrop-blur-md p-4 rounded-2xl border border-white/10">
                                <p class="text-indigo-200 text-xs font-bold uppercase tracking-tighter">Pending</p>
                                <p class="text-xl font-black">{{ stats.pending_approvals }}</p>
                            </div>
                            <div class="bg-white/10 backdrop-blur-md p-4 rounded-2xl border border-white/10">
                                <p class="text-indigo-200 text-xs font-bold uppercase tracking-tighter">Projects</p>
                                <p class="text-xl font-black">{{ stats.active_projects }}</p>
                            </div>
                            <div class="bg-white/10 backdrop-blur-md p-4 rounded-2xl border border-white/10">
                                <p class="text-indigo-200 text-xs font-bold uppercase tracking-tighter">Tasks</p>
                                <p class="text-xl font-black">{{ stats.total_tasks }}</p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Decorative Circles -->
                    <div class="absolute -right-20 -top-20 w-80 h-80 bg-white/10 rounded-full blur-3xl"></div>
                    <div class="absolute -left-20 -bottom-20 w-80 h-80 bg-indigo-500/20 rounded-full blur-3xl"></div>
                </div>

                <!-- Secondary Stats (Bento Side) -->
                <div class="md:col-span-4 grid grid-rows-2 gap-6">
                    <div class="bg-white rounded-[2rem] p-6 border border-gray-100 shadow-sm hover:shadow-xl transition-all duration-500 group">
                        <div class="flex justify-between items-start">
                            <div class="p-4 bg-amber-50 rounded-2xl text-amber-600 group-hover:scale-110 transition-transform">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                </svg>
                            </div>
                            <Link :href="route('admin.approval')" class="text-[10px] font-bold text-indigo-600 uppercase tracking-widest hover:underline">Review All</Link>
                        </div>
                        <div class="mt-4">
                            <h3 class="text-sm font-bold text-gray-500 uppercase tracking-wider">Need Approval</h3>
                            <div class="flex items-end gap-2 mt-1">
                                <p class="text-3xl font-black text-gray-900">{{ stats.pending_approvals }}</p>
                                <p class="text-xs text-amber-600 font-bold mb-1.5">Users Pending</p>
                            </div>
                            <!-- Progress Bar -->
                            <div class="mt-4 h-2 bg-gray-100 rounded-full overflow-hidden">
                                <div class="h-full bg-amber-500 rounded-full" :style="{ width: getProgressWidth(stats.pending_approvals, stats.total_users) }"></div>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-[2rem] p-6 border border-gray-100 shadow-sm hover:shadow-xl transition-all duration-500 group">
                        <div class="flex justify-between items-start">
                            <div class="p-4 bg-emerald-50 rounded-2xl text-emerald-600 group-hover:scale-110 transition-transform">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                            <span class="text-[10px] font-bold text-emerald-600 uppercase tracking-widest">Active Now</span>
                        </div>
                        <div class="mt-4">
                            <h3 class="text-sm font-bold text-gray-500 uppercase tracking-wider">System Health</h3>
                            <div class="flex items-center gap-2 mt-1">
                                <p class="text-3xl font-black text-gray-900">98.2%</p>
                                <div class="flex gap-0.5">
                                    <div class="w-1 h-3 bg-emerald-500 rounded-full"></div>
                                    <div class="w-1 h-5 bg-emerald-500 rounded-full"></div>
                                    <div class="w-1 h-4 bg-emerald-500 rounded-full"></div>
                                    <div class="w-1 h-6 bg-emerald-500 rounded-full"></div>
                                </div>
                            </div>
                            <p class="text-xs text-gray-400 font-medium mt-1">System is running optimally.</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Content Section -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
                <!-- Recent Users List -->
                <div class="lg:col-span-8 bg-white rounded-[2.5rem] border border-gray-100 shadow-sm overflow-hidden">
                    <div class="p-8 border-b border-gray-50 flex justify-between items-center bg-gray-50/30">
                        <div>
                            <h3 class="text-xl font-black text-gray-900">Recent User Registrations</h3>
                            <p class="text-xs text-gray-500 font-medium mt-1">List of the latest users who joined the system.</p>
                        </div>
                        <Link :href="route('admin.users.index')" class="p-3 bg-white border border-gray-200 rounded-xl hover:bg-gray-50 transition-all shadow-sm">
                            <svg class="w-5 h-5 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3" />
                            </svg>
                        </Link>
                    </div>
                    <div class="p-2">
                        <table class="w-full text-left border-separate border-spacing-y-2">
                            <thead>
                                <tr class="text-[10px] uppercase tracking-[0.2em] text-gray-400 font-black">
                                    <th class="px-6 py-4">Identity</th>
                                    <th class="px-6 py-4">Status</th>
                                    <th class="px-6 py-4 text-center">Joined Date</th>
                                    <th class="px-6 py-4 text-right">Activity</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="user in recent_users" :key="user.id" class="group hover:bg-gray-50 rounded-2xl transition-all duration-300">
                                    <td class="px-6 py-4 first:rounded-l-2xl">
                                        <div class="flex items-center gap-4">
                                            <div class="relative">
                                                <div class="w-12 h-12 rounded-2xl bg-indigo-50 flex items-center justify-center overflow-hidden border-2 border-white shadow-sm transition-transform group-hover:scale-110">
                                                    <img v-if="user.image && user.image !== 'user.png'" :src="user.image.startsWith('http') ? user.image : '/storage/' + user.image" class="w-full h-full object-cover" />
                                                    <span v-else class="text-indigo-600 font-black text-lg">{{ user.username.charAt(0).toUpperCase() }}</span>
                                                </div>
                                                <div v-if="user.status === 'active'" class="absolute -bottom-1 -right-1 w-4 h-4 bg-emerald-500 border-2 border-white rounded-full"></div>
                                            </div>
                                            <div>
                                                <p class="text-sm font-black text-gray-900 group-hover:text-indigo-600 transition-colors">{{ user.username }}</p>
                                                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-tighter">{{ user.email }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span :class="[
                                            'px-3 py-1.5 rounded-xl text-[9px] font-black uppercase tracking-widest inline-block shadow-sm',
                                            user.status === 'active' ? 'bg-emerald-50 text-emerald-600 border border-emerald-100' : 'bg-amber-50 text-amber-600 border border-amber-100'
                                        ]">
                                            {{ user.status }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-center text-xs font-bold text-gray-500">
                                        {{ formatDate(user.created_at) }}
                                    </td>
                                    <td class="px-6 py-4 text-right last:rounded-r-2xl">
                                        <div class="flex justify-end gap-1">
                                            <div v-for="i in 3" :key="i" class="w-1 h-4 bg-gray-200 rounded-full group-hover:bg-indigo-300 transition-colors" :style="{ height: (Math.random() * 16 + 4) + 'px' }"></div>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Quick Actions & Alerts -->
                <div class="lg:col-span-4 space-y-6">
                    <div class="bg-gray-900 rounded-[2.5rem] p-8 text-white shadow-xl relative overflow-hidden group">
                        <h3 class="text-xl font-black relative z-10">Quick Actions</h3>
                        <p class="text-gray-400 text-xs font-medium mt-2 relative z-10">Fast access to key management features.</p>
                        
                        <div class="mt-8 space-y-3 relative z-10">
                            <Link :href="route('admin.users.index')" class="flex items-center justify-between p-4 bg-white/5 hover:bg-white/10 rounded-2xl transition-all border border-white/5 group/btn">
                                <span class="text-sm font-bold">Manage Users</span>
                                <svg class="w-5 h-5 group-hover/btn:translate-x-1 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
                            </Link>
                            <Link :href="route('admin.approval')" class="flex items-center justify-between p-4 bg-white/5 hover:bg-white/10 rounded-2xl transition-all border border-white/5 group/btn">
                                <span class="text-sm font-bold">Pending Requests</span>
                                <div class="flex items-center gap-2">
                                    <span v-if="stats.pending_approvals > 0" class="w-5 h-5 bg-amber-500 rounded-full flex items-center justify-center text-[10px] font-black text-white">{{ stats.pending_approvals }}</span>
                                    <svg class="w-5 h-5 group-hover/btn:translate-x-1 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
                                </div>
                            </Link>
                            <button class="w-full flex items-center justify-between p-4 bg-indigo-600 hover:bg-indigo-500 rounded-2xl transition-all shadow-lg shadow-indigo-900/20 group/btn">
                                <span class="text-sm font-bold">System Backup</span>
                                <svg class="w-5 h-5 group-hover/btn:rotate-12 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" /></svg>
                            </button>
                        </div>

                        <!-- Abstract Pattern -->
                        <div class="absolute top-0 right-0 p-4 opacity-10 group-hover:opacity-20 transition-opacity">
                            <svg class="w-32 h-32" viewBox="0 0 200 200" xmlns="http://www.w3.org/2000/svg">
                                <path fill="#FFFFFF" d="M44.7,-76.4C58.8,-69.2,71.8,-59.1,79.6,-45.8C87.4,-32.6,90,-16.3,88.5,-0.9C87,14.6,81.4,29.1,73.1,41.4C64.8,53.7,53.8,63.7,41.1,70.8C28.4,77.9,14.2,82.1,-0.6,83.1C-15.3,84.1,-30.7,82,-44.2,75.4C-57.7,68.8,-69.3,57.7,-77.1,44.4C-84.9,31.1,-89,15.6,-88.1,0.5C-87.2,-14.5,-81.4,-29,-73.1,-42.2C-64.8,-55.4,-54.1,-67.2,-41.2,-75.1C-28.3,-83,-14.1,-87,0.7,-88.2C15.5,-89.4,30.6,-83.6,44.7,-76.4Z" transform="translate(100 100)" />
                            </svg>
                        </div>
                    </div>

                    <div class="bg-indigo-50 rounded-[2.5rem] p-8 border border-indigo-100">
                        <h4 class="font-black text-indigo-900">Security Audit</h4>
                        <p class="text-xs text-indigo-600 font-medium mt-1">Current system security status.</p>
                        
                        <div class="mt-6 flex items-center gap-4">
                            <div class="flex-1 h-2 bg-indigo-200 rounded-full overflow-hidden">
                                <div class="h-full bg-indigo-600 rounded-full w-[85%]"></div>
                            </div>
                            <span class="text-xs font-black text-indigo-900">85% Secure</span>
                        </div>
                        <p class="text-[10px] text-indigo-400 font-bold mt-4 uppercase tracking-widest leading-relaxed">Last update: 2 hours ago. No critical threats found.</p>
                    </div>
                </div>
            </div>
        </div>
    </AppSidebar>
</template>

<style scoped>
.shadow-2xl {
    box-shadow: 0 25px 50px -12px rgba(79, 70, 229, 0.15);
}
</style>
