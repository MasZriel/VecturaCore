<script setup>
import { Head, router, usePage } from "@inertiajs/vue3";
import AppSidebar from "@/Components/AppSidebar.vue";
import { ref, watch } from "vue";
import Modal from "@/Components/Modal.vue";

const props = defineProps({
    logs: Object,
    filters: Object,
    resources: Array,
});

const page = usePage();
const filterForm = ref({
    search: props.filters?.search || "",
    resource: props.filters?.resource || "",
    start_date: props.filters?.start_date || "",
    end_date: props.filters?.end_date || "",
});

const selectedLog = ref(null);
const showDetailModal = ref(false);

const applyFilters = () => {
    // Gunakan route system.logs yang sudah kita buat
    router.get(route('system.logs', { role: page.props.auth.user.role }), filterForm.value, {
        preserveState: true,
        replace: true
    });
};

const resetFilters = () => {
    filterForm.value = { search: "", resource: "", start_date: "", end_date: "" };
    applyFilters();
};

const showDetail = (log) => {
    selectedLog.value = log;
    showDetailModal.value = true;
};

const formatDate = (dateString) => {
    return new Date(dateString).toLocaleString('us-US', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
};

const getActionColor = (action) => {
    switch (action) {
        case 'create': return 'bg-emerald-100 text-emerald-700';
        case 'update': return 'bg-amber-100 text-amber-700';
        case 'delete': return 'bg-rose-100 text-rose-700';
        case 'approval': return 'bg-indigo-100 text-indigo-700';
        default: return 'bg-slate-100 text-slate-700';
    }
};

let debounceTimer = null;
watch(() => filterForm.value.search, () => {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(applyFilters, 500);
});
</script>

<template>
    <Head title="System Audit Logs" />
    <AppSidebar>
        <div class="max-w-7xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
            <div class="mb-8">
                <h1 class="text-3xl font-black text-slate-900 tracking-tight">System Audit Logs</h1>
                <p class="text-slate-500 mt-2 font-medium">Monitoring all administrative actions and system changes.</p>
            </div>

            <!-- Filters Section -->
            <div class="mb-6 bg-white p-4 rounded-3xl border border-slate-100 shadow-sm flex flex-wrap items-center gap-4">
                <div class="flex-grow min-w-[200px]">
                    <input v-model="filterForm.search" type="text" placeholder="Search by description or user..." class="block w-full px-4 py-2 border border-slate-200 rounded-xl bg-slate-50 text-sm focus:ring-2 focus:ring-indigo-500 transition-all">
                </div>
                <select v-model="filterForm.resource" @change="applyFilters" class="border border-slate-200 rounded-xl py-2 px-4 bg-slate-50 text-sm focus:ring-2 focus:ring-indigo-500 transition-all">
                    <option value="">All Resources</option>
                    <option v-for="res in resources" :key="res" :value="res">{{ res }}</option>
                </select>
                <div class="flex items-center gap-2">
                    <input v-model="filterForm.start_date" type="date" @change="applyFilters" class="border border-slate-200 rounded-xl py-2 px-3 bg-slate-50 text-xs focus:ring-2 focus:ring-indigo-500 transition-all">
                    <span class="text-slate-400 font-bold">TO</span>
                    <input v-model="filterForm.end_date" type="date" @change="applyFilters" class="border border-slate-200 rounded-xl py-2 px-3 bg-slate-50 text-xs focus:ring-2 focus:ring-indigo-500 transition-all">
                </div>
                <button @click="resetFilters" class="p-2 text-slate-400 hover:text-rose-500 transition-colors">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-5 h-5"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" /></svg>
                </button>
            </div>

            <div class="bg-white shadow-xl shadow-slate-200/50 rounded-3xl border border-slate-100 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100">
                        <thead class="bg-slate-50/50 text-[10px] font-black text-slate-400 uppercase tracking-widest">
                            <tr>
                                <th class="px-6 py-4 text-left">Timestamp</th>
                                <th class="px-6 py-4 text-left">User</th>
                                <th class="px-6 py-4 text-left">Action</th>
                                <th class="px-6 py-4 text-left">Resource</th>
                                <th class="px-6 py-4 text-left">Description</th>
                                <th class="px-6 py-4 text-center">Detail</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50 text-sm">
                            <tr v-for="log in logs?.data || []" :key="log.id" class="hover:bg-slate-50 transition-colors">
                                <td class="px-6 py-4 whitespace-nowrap font-medium text-slate-500">{{ formatDate(log.created_at) }}</td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center gap-2">
                                        <div class="w-7 h-7 rounded-lg bg-indigo-100 flex items-center justify-center text-indigo-700 font-bold text-[10px]">{{ log.user?.full_name?.charAt(0) }}</div>
                                        <span class="font-bold text-slate-700">{{ log.user?.full_name || 'System' }}</span>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <span :class="['px-2 py-1 rounded-lg text-[10px] font-black uppercase tracking-wider', getActionColor(log.action)]">{{ log.action }}</span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap font-bold text-slate-600 uppercase text-[10px] tracking-widest">{{ log.resource }}</td>
                                <td class="px-6 py-4 text-slate-600 max-w-xs truncate">{{ log.description }}</td>
                                <td class="px-6 py-4 text-center">
                                    <button @click="showDetail(log)" class="p-2 bg-slate-100 hover:bg-indigo-100 text-slate-400 hover:text-indigo-600 rounded-xl transition-all"><svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 12.a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" /></svg></button>
                                </td>
                            </tr>
                            <tr v-if="!logs?.data?.length">
                                <td colspan="6" class="px-6 py-12 text-center text-slate-400 italic bg-slate-50/30">
                                    No audit logs found matching your criteria.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Pagination -->
            <div v-if="logs?.links?.length > 3" class="mt-6 flex justify-center gap-2">
                <button v-for="link in logs.links" :key="link.label" @click="router.get(link.url)" :disabled="!link.url" :class="['px-4 py-2 rounded-xl text-xs font-bold transition-all', link.active ? 'bg-indigo-600 text-white shadow-lg' : 'bg-white text-slate-400 hover:bg-slate-50 border border-slate-100']" v-html="link.label"></button>
            </div>
        </div>

        <!-- Detail Modal -->
        <Modal :show="showDetailModal" @close="showDetailModal = false" max-width="3xl">
            <div v-if="selectedLog" class="p-8">
                <div class="flex items-center justify-between mb-8">
                    <div>
                        <h3 class="text-2xl font-black text-slate-900 tracking-tight">Activity Log Detail</h3>
                        <p class="text-slate-500 font-medium text-sm">Action: <span class="uppercase font-bold text-indigo-600">{{ selectedLog.action }}</span> on <span class="uppercase font-bold text-indigo-600">{{ selectedLog.resource }}</span></p>
                    </div>
                    <button @click="showDetailModal = false" class="p-2 bg-slate-100 hover:bg-rose-100 text-slate-400 hover:text-rose-600 rounded-xl transition-all"><svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-6 h-6"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg></button>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    <div class="space-y-4">
                        <div class="bg-slate-50 p-4 rounded-2xl border border-slate-100">
                            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Triggered By</p>
                            <p class="text-sm font-bold text-slate-900">{{ selectedLog.user?.full_name || 'System' }}</p>
                        </div>
                        <div class="bg-slate-50 p-4 rounded-2xl border border-slate-100">
                            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Timestamp</p>
                            <p class="text-sm font-bold text-slate-900">{{ formatDate(selectedLog.created_at) }}</p>
                        </div>
                        <div class="bg-slate-50 p-4 rounded-2xl border border-slate-100">
                            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">IP Address</p>
                            <p class="text-sm font-mono font-bold text-slate-700">{{ selectedLog.ip_address || 'N/A' }}</p>
                        </div>
                    </div>

                    <div class="space-y-4">
                         <div class="bg-slate-50 p-4 rounded-2xl border border-slate-100">
                            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Description</p>
                            <p class="text-sm font-bold text-slate-900 leading-relaxed">{{ selectedLog.description }}</p>
                        </div>
                        <div class="bg-slate-50 p-4 rounded-2xl border border-slate-100">
                            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">User Agent</p>
                            <p class="text-[10px] font-mono font-bold text-slate-500 line-clamp-3 leading-relaxed">{{ selectedLog.user_agent }}</p>
                        </div>
                    </div>
                </div>

                <!-- Payload Diff (Optional Visual) -->
                <div v-if="selectedLog.payload_after" class="mt-8">
                     <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-4 px-2">Data Changes Snapshot</p>
                     <div class="bg-slate-900 rounded-3xl p-6 shadow-inner overflow-x-auto">
                        <pre class="text-[11px] text-emerald-400 font-mono leading-relaxed">{{ JSON.stringify(selectedLog.payload_after, null, 2) }}</pre>
                     </div>
                </div>
            </div>
        </Modal>
    </AppSidebar>
</template>
