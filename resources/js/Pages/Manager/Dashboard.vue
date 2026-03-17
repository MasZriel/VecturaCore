<script setup>
import { Head, Link } from "@inertiajs/vue3";
import AppSidebar from "@/Components/AppSidebar.vue";

const props = defineProps({
    stats: Object,
    recent_projects: Array,
});

const formatDate = (dateString) => {
    return new Date(dateString).toLocaleDateString('en-US', {
        day: 'numeric',
        month: 'long',
        year: 'numeric'
    });
};

const getStatusColor = (active, total) => {
    const ratio = active / total;
    if (ratio > 0.7) return 'text-rose-500';
    if (ratio > 0.4) return 'text-amber-500';
    return 'text-emerald-500';
};
</script>

<template>
    <Head title="Manager Dashboard" />
    <AppSidebar>
        <div class="max-w-[1600px] mx-auto space-y-8 pb-12">
            <!-- Header -->
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-6">
                <div>
                    <h1 class="text-3xl font-black text-gray-900 tracking-tight">Project <span class="text-indigo-600">Analytics</span></h1>
                    <p class="text-gray-500 font-medium mt-1">Monitor project progress and team performance in real-time.</p>
                </div>
                <div class="flex gap-3">
                    <Link :href="route('project.create', { role: 'manager' })" class="px-6 py-3 bg-indigo-600 text-white rounded-2xl text-sm font-black hover:bg-indigo-700 transition-all shadow-lg shadow-indigo-200 flex items-center gap-2">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M12 4v16m8-8H4" /></svg>
                        New Project
                    </Link>
                </div>
            </div>

            <!-- Stats Grid -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
                <div class="bg-white p-8 rounded-[2rem] border border-gray-100 shadow-sm flex flex-col justify-between group hover:border-indigo-100 transition-all">
                    <div class="w-12 h-12 bg-blue-50 text-blue-600 rounded-2xl flex items-center justify-center mb-6 group-hover:scale-110 transition-transform">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" /></svg>
                    </div>
                    <div>
                        <p class="text-sm font-bold text-gray-400 uppercase tracking-widest">Total Projects</p>
                        <h3 class="text-4xl font-black text-gray-900 mt-1">{{ stats.total_projects }}</h3>
                    </div>
                </div>

                <div class="bg-white p-8 rounded-[2rem] border border-gray-100 shadow-sm flex flex-col justify-between group hover:border-sky-100 transition-all">
                    <div class="w-12 h-12 bg-sky-50 text-sky-600 rounded-2xl flex items-center justify-center mb-6 group-hover:scale-110 transition-transform">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" /></svg>
                    </div>
                    <div>
                        <p class="text-sm font-bold text-gray-400 uppercase tracking-widest">Active Tasks</p>
                        <h3 class="text-4xl font-black text-gray-900 mt-1">{{ stats.active_tasks }}</h3>
                    </div>
                </div>

                <div class="bg-white p-8 rounded-[2rem] border border-gray-100 shadow-sm flex flex-col justify-between group hover:border-emerald-100 transition-all">
                    <div class="w-12 h-12 bg-emerald-50 text-emerald-600 rounded-2xl flex items-center justify-center mb-6 group-hover:scale-110 transition-transform">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                    </div>
                    <div>
                        <p class="text-sm font-bold text-gray-400 uppercase tracking-widest">Completed</p>
                        <h3 class="text-4xl font-black text-gray-900 mt-1">{{ stats.completed_tasks }}</h3>
                    </div>
                </div>

                <div class="bg-indigo-600 p-8 rounded-[2.5rem] text-white shadow-xl shadow-indigo-200 flex flex-col justify-between relative overflow-hidden">
                    <div class="relative z-10">
                        <p class="text-indigo-100 text-sm font-bold uppercase tracking-widest">Wait Review</p>
                        <h3 class="text-5xl font-black mt-2">{{ stats.pending_tasks }}</h3>
                    </div>
                    <Link :href="route('tasks.index', { role: 'manager' })" class="relative z-10 mt-6 text-xs font-black uppercase tracking-widest bg-white/20 backdrop-blur-md py-3 rounded-xl text-center hover:bg-white/30 transition-all">
                        Review Tasks &rarr;
                    </Link>
                    <div class="absolute -right-4 -bottom-4 w-24 h-24 bg-white/10 rounded-full blur-2xl"></div>
                </div>
            </div>

            <!-- Projects Grid (High-End Card Style) -->
            <div class="space-y-6">
                <div class="flex items-center justify-between">
                    <h3 class="text-xl font-black text-gray-900">Recent Projects</h3>
                    <Link :href="route('project.index', { role: 'manager' })" class="text-sm font-bold text-indigo-600 hover:underline">View All Projects</Link>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <div v-for="project in recent_projects" :key="project.id" class="bg-white rounded-[2.5rem] p-8 border border-gray-100 shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all duration-500 group">
                        <div class="flex justify-between items-start mb-8">
                            <div class="w-14 h-14 bg-gray-50 rounded-2xl flex items-center justify-center group-hover:bg-indigo-600 group-hover:text-white transition-all duration-500">
                                <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z" /></svg>
                            </div>
                            <div class="flex -space-x-2">
                                <div class="w-8 h-8 rounded-full border-2 border-white bg-indigo-100 flex items-center justify-center text-[10px] font-black text-indigo-600 overflow-hidden">
                                    <img v-if="project.created_by?.image && project.created_by.image !== 'user.png'" :src="project.created_by.image.startsWith('http') ? project.created_by.image : '/storage/' + project.created_by.image" class="w-full h-full object-cover" />
                                    <span v-else>{{ project.created_by?.username.charAt(0).toUpperCase() }}</span>
                                </div>
                                <div class="w-8 h-8 rounded-full border-2 border-white bg-gray-100 flex items-center justify-center text-[10px] font-black text-gray-400">+3</div>
                            </div>
                        </div>

                        <h4 class="text-xl font-black text-gray-900 group-hover:text-indigo-600 transition-colors">{{ project.project_name }}</h4>
                        <p class="text-gray-400 text-sm font-medium mt-2 line-clamp-2 leading-relaxed">{{ project.description }}</p>

                        <div class="mt-8 pt-8 border-t border-gray-50 flex items-center justify-between">
                            <div>
                                <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest">Created</p>
                                <p class="text-xs font-bold text-gray-700 mt-1">{{ formatDate(project.created_at) }}</p>
                            </div>
                            <Link :href="route('project.show', { role: 'manager', project: project.id })" class="w-10 h-10 rounded-xl bg-gray-900 text-white flex items-center justify-center hover:bg-indigo-600 transition-all">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3" /></svg>
                            </Link>
                        </div>
                    </div>

                    <!-- Empty State -->
                    <div v-if="recent_projects.length === 0" class="col-span-full py-20 bg-gray-50/50 rounded-[3rem] border-2 border-dashed border-gray-200 flex flex-col items-center justify-center text-center">
                        <div class="w-20 h-20 bg-white rounded-3xl shadow-sm flex items-center justify-center mb-6">
                            <svg class="w-10 h-10 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" /></svg>
                        </div>
                        <h4 class="text-lg font-black text-gray-900">No projects yet</h4>
                        <p class="text-gray-400 font-medium mt-1">Start by creating your first project.</p>
                        <Link :href="route('project.create', { role: 'manager' })" class="mt-6 px-8 py-3 bg-white border border-gray-200 rounded-2xl text-sm font-black hover:bg-gray-50 transition-all">Create New Project</Link>
                    </div>
                </div>
            </div>
        </div>
    </AppSidebar>
</template>
