<script setup>
import { Head, Link, usePage, router } from '@inertiajs/vue3';
import AppSidebar from '@/Components/AppSidebar.vue';
import Modal from '@/Components/Modal.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { onMounted, onUnmounted, ref, watch, computed } from 'vue';
import {
    Combobox,
    ComboboxInput,
    ComboboxButton,
    ComboboxOptions,
    ComboboxOption,
    TransitionRoot,
} from "@headlessui/vue";

const props = defineProps({
    revisions: Array,
    filters: Object,
    users: Array,
});

const page = usePage();
const showDetailsModal = ref(false);
const selectedRevision = ref(null);

const search = ref(props.filters.search || '');
const date = ref(props.filters.date || '');
const userId = ref(props.filters.user_id || '');
const userQuery = ref("");

const filteredUsers = computed(() =>
    userQuery.value === ""
        ? props.users
        : props.users.filter((user) =>
              user.full_name
                  .toLowerCase()
                  .replace(/\s+/g, "")
                  .includes(userQuery.value.toLowerCase().replace(/\s+/g, ""))
          )
);

const selectedUserLabel = computed(() => {
    if (!userId.value) return "All Users";
    const user = props.users.find(u => u.id == userId.value);
    return user ? user.full_name : "All Users";
});

const viewDetails = (revision) => {
    selectedRevision.value = revision;
    showDetailsModal.value = true;
};

const closeDetailsModal = () => {
    showDetailsModal.value = false;
    selectedRevision.value = null;
};

const resetFilters = () => {
    search.value = '';
    date.value = '';
    userId.value = '';
};

// Real-time listener
onMounted(() => {
    window.Echo.channel('activity-revisions')
        .listen('.revision.created', (e) => {
            router.reload({
                only: ['revisions'],
                preserveScroll: true
            });
        });
});

onUnmounted(() => {
    window.Echo.leaveChannel('activity-revisions');
});

// Helper: Format Tanggal & Waktu
const formatDateTime = (date) => {
    return new Date(date).toLocaleString('en-US', {
        month: 'short',
        day: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        hour12: true
    });
};

// Helper: Warna berdasarkan aksi
const getActionClasses = (action) => {
    switch (action) {
        case 'approved': return 'bg-emerald-50 text-emerald-700 border-emerald-100';
        case 'rejected': return 'bg-rose-50 text-rose-700 border-rose-100';
        case 'submitted': return 'bg-blue-50 text-blue-700 border-blue-100';
        default: return 'bg-slate-50 text-slate-700 border-slate-100';
    }
};

const permissions = computed(() => page.props.auth.permissions);

// Menentukan role string berdasarkan permission (consistent with AppSidebar)
const currentRole = computed(() => {
    if (permissions.value.can_manage_users) return "admin";
    if (permissions.value.can_manage_projects) return "manager";
    if (
        permissions.value.can_projects_read &&
        !permissions.value.can_manage_activity_report
    )
        return "staff";
    return "auditor";
});

let timeout = null;
watch([search, date, userId], () => {
    clearTimeout(timeout);
    timeout = setTimeout(() => {
        router.get(route('revision.index', { role: currentRole.value }), {
            search: search.value,
            date: date.value,
            user_id: userId.value,
        }, {
            preserveState: true,
            replace: true,
            preserveScroll: true,
        });
    }, 300);
});
</script>

<template>
    <Head title="Revision History" />

    <AppSidebar>
        <div class="py-8 bg-slate-50 min-h-screen">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

                <!-- Header Section -->
                <div class="mb-8 flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div>
                        <h1 class="text-2xl font-bold text-slate-900">Activity Revision History</h1>
                        <p class="text-sm text-slate-500 mt-1">Detailed audit trail of all activity modifications and approvals.</p>
                    </div>
                </div>

                <!-- Filter Section -->
                <div class="mb-8 bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <!-- Search by Project/Task -->
                        <div>
                            <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-2">Search Project / Task</label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                    </svg>
                                </span>
                                <input 
                                    v-model="search"
                                    type="text" 
                                    placeholder="Type project or task name..."
                                    class="w-full pl-10 pr-4 py-2 text-sm border border-slate-200 rounded-xl focus:ring-indigo-500 focus:border-indigo-500 transition-all"
                                />
                            </div>
                        </div>

                        <!-- Filter by Date -->
                        <div>
                            <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-2">Filter by Date</label>
                            <input 
                                v-model="date"
                                type="date" 
                                class="w-full px-4 py-2 text-sm border border-slate-200 rounded-xl focus:ring-indigo-500 focus:border-indigo-500 transition-all"
                            />
                        </div>

                        <!-- Filter by User -->
                        <div>
                            <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-2">Filter by User</label>
                            <Combobox v-model="userId">
                                <div class="relative">
                                    <div class="relative w-full cursor-default overflow-hidden rounded-xl bg-white text-left border border-slate-200 focus-within:ring-1 focus-within:ring-indigo-500 focus-within:border-indigo-500 transition-all sm:text-sm">
                                        <ComboboxInput
                                            class="w-full border-none py-2.5 pl-4 pr-10 text-sm leading-5 text-slate-700 focus:ring-0"
                                            :displayValue="() => selectedUserLabel"
                                            @change="userQuery = $event.target.value"
                                            placeholder="Search user..."
                                        />
                                        <ComboboxButton class="absolute inset-y-0 right-0 flex items-center pr-2">
                                            <svg class="h-4 w-4 text-slate-400" viewBox="0 0 20 20" fill="none" stroke="currentColor">
                                                <path d="M7 7l3-3 3 3m0 6l-3 3-3-3" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                            </svg>
                                        </ComboboxButton>
                                    </div>
                                    <TransitionRoot
                                        leave="transition ease-in duration-100"
                                        leaveFrom="opacity-100"
                                        leaveTo="opacity-0"
                                        @after-leave="userQuery = ''"
                                    >
                                        <ComboboxOptions class="absolute z-50 mt-1 max-h-60 w-full overflow-auto rounded-xl bg-white py-1 text-base shadow-lg ring-1 ring-black ring-opacity-5 focus:outline-none sm:text-sm border border-slate-200">
                                            <div v-if="filteredUsers.length === 0 && userQuery !== ''" class="relative cursor-default select-none py-2 px-4 text-slate-700 font-medium">
                                                No users found.
                                            </div>

                                            <ComboboxOption
                                                v-show="userQuery === ''"
                                                :value="''"
                                                v-slot="{ active, selected }"
                                                as="template"
                                            >
                                                <li class="relative cursor-pointer select-none py-2.5 pl-10 pr-4" :class="{ 'bg-indigo-600 text-white': active, 'text-slate-900': !active }">
                                                    <span class="block truncate" :class="{ 'font-bold': selected, 'font-medium': !selected }">
                                                        All Users
                                                    </span>
                                                    <span v-if="selected" class="absolute inset-y-0 left-0 flex items-center pl-3" :class="{ 'text-white': active, 'text-indigo-600': !active }">
                                                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                                            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
                                                        </svg>
                                                    </span>
                                                </li>
                                            </ComboboxOption>

                                            <ComboboxOption
                                                v-for="user in filteredUsers"
                                                :key="user.id"
                                                :value="user.id"
                                                v-slot="{ active, selected }"
                                                as="template"
                                            >
                                                <li class="relative cursor-pointer select-none py-2.5 pl-10 pr-4" :class="{ 'bg-indigo-600 text-white': active, 'text-slate-900': !active }">
                                                    <span class="block truncate" :class="{ 'font-bold': selected, 'font-medium': !selected }">
                                                        {{ user.full_name }}
                                                    </span>
                                                    <span v-if="selected" class="absolute inset-y-0 left-0 flex items-center pl-3" :class="{ 'text-white': active, 'text-indigo-600': !active }">
                                                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                                            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
                                                        </svg>
                                                    </span>
                                                </li>
                                            </ComboboxOption>
                                        </ComboboxOptions>
                                    </TransitionRoot>
                                </div>
                            </Combobox>
                        </div>
                    </div>
                    
                    <!-- Reset Button -->
                    <div v-if="search || date || userId" class="mt-4 flex justify-end">
                        <button 
                            @click="resetFilters"
                            class="text-[10px] font-bold text-rose-500 hover:text-rose-700 uppercase tracking-widest flex items-center gap-1.5 transition-colors"
                        >
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                            Clear All Filters
                        </button>
                    </div>
                </div>

                <!-- Empty State -->
                <div v-if="revisions.length === 0" class="bg-white p-16 rounded-3xl shadow-sm border border-slate-200 text-center">
                    <div class="w-20 h-20 bg-slate-100 rounded-full flex items-center justify-center mx-auto mb-4">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-10 h-10 text-slate-400">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                        </svg>
                    </div>
                    <h3 class="text-xl font-bold text-slate-800">No History Records</h3>
                    <p class="text-slate-500 mt-2">There are no revision logs matching your criteria.</p>
                </div>

                <!-- Table Layout -->
                <div v-else class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-slate-50 border-b border-slate-200">
                                    <th class="px-6 py-4 text-[10px] font-bold text-slate-500 uppercase tracking-widest">Date & Time</th>
                                    <th class="px-6 py-4 text-[10px] font-bold text-slate-500 uppercase tracking-widest">User / Role</th>
                                    <th class="px-6 py-4 text-[10px] font-bold text-slate-500 uppercase tracking-widest">Project / Task</th>
                                    <th class="px-6 py-4 text-[10px] font-bold text-slate-500 uppercase tracking-widest">Notes</th>
                                    <th class="px-6 py-4 text-[10px] font-bold text-slate-500 uppercase tracking-widest text-center">Status Change</th>
                                    <th class="px-6 py-4 text-[10px] font-bold text-slate-500 uppercase tracking-widest text-center">Action</th>
                                    <th class="px-6 py-4 text-[10px] font-bold text-slate-500 uppercase tracking-widest text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-for="rev in revisions" :key="rev.id" class="hover:bg-slate-50/50 transition-colors">
                                    <!-- Date & Time -->
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="text-sm font-medium text-slate-900">{{ formatDateTime(rev.created_at) }}</span>
                                    </td>

                                    <!-- User / Role -->
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center gap-3">
                                            <div class="w-8 h-8 rounded-lg bg-slate-100 flex items-center justify-center text-slate-700 font-bold text-xs border border-slate-200 overflow-hidden">
                                                <img
                                                    v-if="rev.user?.image && rev.user?.image !== 'user.png'"
                                                    :src="rev.user.image.startsWith('http') ? rev.user.image : '/storage/' + rev.user.image"
                                                    :alt="rev.user.full_name"
                                                    class="h-full w-full object-cover"
                                                />
                                                <template v-else>
                                                    {{ rev.user?.full_name?.charAt(0) || '?' }}
                                                </template>
                                            </div>
                                            <div>
                                                <div class="text-sm font-bold text-slate-900">{{ rev.user?.full_name || 'Unknown' }}</div>
                                                <div class="text-[10px] font-bold text-indigo-500 uppercase tracking-tighter">{{ rev.role?.role_name.replace("_", " ") || 'N/A' }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <!-- Project / Task -->
                                    <td class="px-6 py-4">
                                        <div class="text-[11px] font-bold text-slate-900 uppercase line-clamp-1 mb-0.5">{{ rev.activity_log?.task?.project?.project_name || 'N/A' }}</div>
                                        <div class="text-xs text-slate-500 line-clamp-1">{{ rev.activity_log?.task?.task_name || 'N/A' }}</div>
                                    </td>

                                    <!-- Notes -->
                                    <td class="px-6 py-4 max-w-xs">
                                        <div class="group relative cursor-help">
                                            <p class="text-xs text-slate-600 italic line-clamp-1">
                                                "{{ rev.comment || 'No specific comment provided.' }}"
                                            </p>
                                            <!-- Tooltip style on hover -->
                                            <div class="absolute invisible group-hover:visible z-10 bg-slate-800 text-white text-[11px] p-2 rounded-lg -top-2 left-0 -translate-y-full w-48 shadow-xl">
                                                {{ rev.comment || 'No specific comment provided.' }}
                                                <div class="absolute w-2 h-2 bg-slate-800 rotate-45 left-4 -bottom-1"></div>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- Status Change -->
                                    <td class="px-6 py-4 whitespace-nowrap text-center">
                                        <div v-if="rev.payload_before && rev.payload_after" class="flex items-center justify-center gap-2">
                                            <span class="text-[10px] font-bold text-rose-600 bg-rose-50 px-1.5 py-0.5 rounded border border-rose-100 uppercase tracking-tighter">{{ rev.payload_before.status }}</span>
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="w-3 h-3 text-slate-300">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                                            </svg>
                                            <span class="text-[10px] font-bold text-emerald-600 bg-emerald-50 px-1.5 py-0.5 rounded border border-emerald-100 uppercase tracking-tighter">{{ rev.payload_after.status }}</span>
                                        </div>
                                        <span v-else class="text-xs text-slate-400 italic">No state change</span>
                                    </td>

                                    <!-- Action -->
                                    <td class="px-6 py-4 whitespace-nowrap text-center">
                                        <span :class="['px-2.5 py-1 rounded-lg text-[10px] font-bold uppercase tracking-wider border', getActionClasses(rev.action)]">
                                            {{ rev.action }}
                                        </span>
                                    </td>

                                    <!-- Button Actions -->
                                    <td class="px-6 py-4 whitespace-nowrap text-center">
                                        <button 
                                            @click="viewDetails(rev)"
                                            class="p-2 text-slate-400 hover:text-indigo-600 hover:bg-indigo-50 rounded-xl transition-all"
                                            title="View Details"
                                        >
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                            </svg>
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Footer Info -->
                <div v-if="revisions.length > 0" class="mt-6 flex justify-between items-center px-2">
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest italic">Secured Audit Trail • Reference Log System</p>
                    <p class="text-[10px] font-medium text-slate-400">Showing {{ revisions.length }} revision records</p>
                </div>

            </div>
        </div>

        <!-- Detail Modal -->
        <Modal :show="showDetailsModal" @close="closeDetailsModal" max-width="2xl">
            <div class="p-8" v-if="selectedRevision">
                <div class="flex items-center justify-between mb-8 pb-4 border-b border-slate-100">
                    <div>
                        <h2 class="text-xl font-bold text-slate-900">Revision Details</h2>
                        <p class="text-xs text-slate-400 uppercase font-bold tracking-[0.1em] mt-1">Audit Reference ID: #{{ selectedRevision.id.split('-')[0].toUpperCase() }}</p>
                    </div>
                    <button @click="closeDetailsModal" class="p-2 text-slate-400 hover:text-slate-600 transition-colors">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    <!-- Basic Info -->
                    <div class="space-y-6">
                        <div>
                            <label class="text-[10px] font-bold text-slate-400 uppercase tracking-widest block mb-1.5">User Information</label>
                            <div class="flex items-center gap-4 bg-slate-50 p-4 rounded-2xl border border-slate-100">
                                <div class="w-12 h-12 rounded-xl bg-white border border-slate-200 flex items-center justify-center text-slate-700 font-bold shadow-sm overflow-hidden">
                                    <img
                                        v-if="selectedRevision.user?.image && selectedRevision.user?.image !== 'user.png'"
                                        :src="selectedRevision.user.image.startsWith('http') ? selectedRevision.user.image : '/storage/' + selectedRevision.user.image"
                                        :alt="selectedRevision.user.full_name"
                                        class="h-full w-full object-cover"
                                    />
                                    <template v-else>
                                        {{ selectedRevision.user?.full_name?.charAt(0) || '?' }}
                                    </template>
                                </div>
                                <div>
                                    <p class="font-bold text-slate-900">{{ selectedRevision.user?.full_name || 'Unknown' }}</p>
                                    <p class="text-xs font-bold text-indigo-500 uppercase">{{ selectedRevision.role?.role_name.replace("_", " ") || 'N/A' }}</p>
                                </div>
                            </div>

                        </div>

                        <div>
                            <label class="text-[10px] font-bold text-slate-400 uppercase tracking-widest block mb-1.5">Timeline</label>
                            <div class="bg-slate-50 p-4 rounded-2xl border border-slate-100">
                                <p class="text-sm font-medium text-slate-900">{{ formatDateTime(selectedRevision.created_at) }}</p>
                                <p class="text-[11px] text-slate-400 font-medium mt-1 italic italic">System Timestamp Recorded</p>
                            </div>
                        </div>

                        <div>
                            <label class="text-[10px] font-bold text-slate-400 uppercase tracking-widest block mb-1.5">Action Taken</label>
                            <div :class="['inline-block px-4 py-2 rounded-xl text-xs font-bold uppercase tracking-widest border shadow-sm', getActionClasses(selectedRevision.action)]">
                                {{ selectedRevision.action }}
                            </div>
                        </div>
                    </div>

                    <!-- Task & Change Info -->
                    <div class="space-y-6">
                        <div>
                            <label class="text-[10px] font-bold text-slate-400 uppercase tracking-widest block mb-1.5">Project & Task</label>
                            <div class="bg-slate-50 p-4 rounded-2xl border border-slate-100 space-y-2">
                                <div class="flex items-center gap-2">
                                    <div class="w-1.5 h-1.5 rounded-full bg-indigo-500"></div>
                                    <p class="text-xs font-bold text-slate-900 uppercase tracking-tight line-clamp-1">{{ selectedRevision.activity_log?.task?.project?.project_name || 'N/A' }}</p>
                                </div>
                                <p class="text-sm text-slate-600 pl-3.5">{{ selectedRevision.activity_log?.task?.task_name || 'N/A' }}</p>
                            </div>
                        </div>

                        <div v-if="selectedRevision.payload_before && selectedRevision.payload_after">
                            <label class="text-[10px] font-bold text-slate-400 uppercase tracking-widest block mb-1.5">Status Progression</label>
                            <div class="grid grid-cols-1 gap-2 bg-slate-50 p-4 rounded-2xl border border-slate-100">
                                <div class="flex items-center justify-between">
                                    <span class="text-[10px] font-bold text-slate-400">FROM:</span>
                                    <span class="text-[10px] font-black text-rose-600 uppercase tracking-tight bg-white px-2 py-1 rounded-lg border border-rose-100">{{ selectedRevision.payload_before.status }}</span>
                                </div>
                                <div class="flex justify-center py-1">
                                    <svg class="w-4 h-4 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 14l-7 7m0 0l-7-7m7 7V3" />
                                    </svg>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-[10px] font-bold text-slate-400">TO:</span>
                                    <span class="text-[10px] font-black text-emerald-600 uppercase tracking-tight bg-white px-2 py-1 rounded-lg border border-emerald-100">{{ selectedRevision.payload_after.status }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Notes / Comment - Full Width -->
                <div class="mt-8 pt-8 border-t border-slate-100">
                    <label class="text-[10px] font-bold text-slate-400 uppercase tracking-widest block mb-2 px-1">Revision Auditor Comments</label>
                    <div class="bg-slate-50 rounded-2xl p-6 border border-slate-100 shadow-inner">
                        <p class="text-sm text-slate-600 leading-relaxed italic">
                            "{{ selectedRevision.comment || 'No specific auditor comments were recorded for this audit entry.' }}"
                        </p>
                    </div>
                </div>

                <div class="mt-8 flex justify-end">
                    <SecondaryButton @click="closeDetailsModal" class="px-8 py-2.5 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 font-bold uppercase text-[10px] tracking-widest">
                        Close Audit Entry
                    </SecondaryButton>
                </div>
            </div>
        </Modal>
    </AppSidebar>
</template>

<style scoped>
.line-clamp-1 {
    display: -webkit-box;
    -webkit-line-clamp: 1;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
</style>
