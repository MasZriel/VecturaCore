<script setup>
import { Head, router, usePage, Link } from "@inertiajs/vue3";
import AppSidebar from "@/Components/AppSidebar.vue";
import { ref, watch, onMounted, onUnmounted, computed } from "vue";
import Modal from "@/Components/Modal.vue";
import {
    Listbox,
    ListboxButton,
    ListboxOptions,
    ListboxOption,
} from "@headlessui/vue";

const props = defineProps({
    logs: Object,
    filters: Object,
    resources: Array,
});

const page = usePage();

// Real-time listener
onMounted(() => {
    window.Echo.channel("system-logs").listen(".log.created", (e) => {
        router.reload({
            only: ["logs", "resources"],
            preserveScroll: true,
        });
    });
});

onUnmounted(() => {
    window.Echo.leaveChannel("system-logs");
});

const filterForm = ref({
    search: props.filters?.search || "",
    resource: props.filters?.resource || "",
    start_date: props.filters?.start_date || "",
    end_date: props.filters?.end_date || "",
});

const selectedResourceLabel = computed(() => {
    return filterForm.value.resource || "All Resources";
});

const selectedLog = ref(null);
const showDetailModal = ref(false);

const applyFilters = () => {
    const userRole = page.props.auth.user?.role;

    if (!userRole) {
        console.error("User role not found for routing");
        return;
    }

    router.get(route("system.logs", { role: userRole }), filterForm.value, {
        preserveState: true,
        replace: true,
    });
};

watch(() => filterForm.value.resource, () => {
    applyFilters();
});

const resetFilters = () => {
    filterForm.value = {
        search: "",
        resource: "",
        start_date: "",
        end_date: "",
    };
    applyFilters();
};

const showDetail = (log) => {
    selectedLog.value = log;
    showDetailModal.value = true;
};

const formatDate = (dateString) => {
    return new Date(dateString).toLocaleString("us-US", {
        day: "2-digit",
        month: "short",
        year: "numeric",
        hour: "2-digit",
        minute: "2-digit",
    });
};

const getActionColor = (action) => {
    switch (action) {
        case "create":
            return "bg-emerald-100 text-emerald-700";
        case "update":
            return "bg-amber-100 text-amber-700";
        case "delete":
            return "bg-rose-100 text-rose-700";
        case "approval":
            return "bg-indigo-100 text-indigo-700";
        default:
            return "bg-slate-100 text-slate-700";
    }
};

const formatDescription = (description) => {
    if (!description) return "";

    const statusRegex = /\(Status:\s*([^\)]+)\)/i;
    const match = description.match(statusRegex);

    if (match) {
        const status = match[1].toLowerCase().trim();
        let badgeClass = "";

        switch (status) {
            case "in_progress":
            case "in progress":
                badgeClass = "bg-blue-100 text-blue-700 border-blue-200";
                break;
            case "completed":
            case "done":
                badgeClass =
                    "bg-emerald-100 text-emerald-700 border-emerald-200";
                break;
            case "pending":
                badgeClass = "bg-amber-100 text-amber-700 border-amber-200";
                break;
            case "cancelled":
                badgeClass = "bg-rose-100 text-rose-700 border-rose-200";
                break;
            default:
                badgeClass = "bg-slate-100 text-slate-700 border-slate-200";
        }

        const badgeHtml = `<span class="inline-flex items-center px-1.5 py-0.5 rounded-md text-[10px] font-bold border ${badgeClass} ml-1 capitalize">${status.replace("_", " ")}</span>`;
        return description.replace(match[0], badgeHtml);
    }

    return description;
};

let debounceTimer = null;
watch(
    () => filterForm.value.search,
    () => {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(applyFilters, 500);
    },
);

console.log("DEBUG LOGS:", props.logs);
</script>

<template>
    <Head title="System Audit Logs" />
    <AppSidebar>
        <div class="max-w-7xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
            <div class="mb-8">
                <h1 class="text-3xl font-black text-slate-900 tracking-tight">
                    System Audit Logs
                </h1>
                <p class="text-slate-500 mt-2 font-medium">
                    Monitoring all administrative actions and system changes.
                </p>
            </div>

            <!-- Filters Section -->
            <div
                class="mb-6 bg-white p-4 rounded-3xl border border-slate-100 shadow-sm flex flex-wrap items-center gap-4"
            >
                <div class="flex-grow min-w-[200px]">
                    <input
                        v-model="filterForm.search"
                        type="text"
                        placeholder="Search by description or user..."
                        class="block w-full px-4 py-2 border border-slate-200 rounded-xl bg-slate-50 text-sm focus:ring-2 focus:ring-indigo-500 transition-all shadow-sm"
                    />
                </div>

                <!-- Resource Filter (Headless UI) -->
                <Listbox v-model="filterForm.resource">
                    <div class="relative min-w-[160px]">
                        <ListboxButton
                            class="relative w-full pl-4 pr-10 py-2 text-sm border border-slate-200 rounded-xl bg-slate-50 text-left focus:outline-none focus:ring-2 focus:ring-indigo-500 transition-all shadow-sm cursor-pointer"
                        >
                            <span class="block truncate font-medium text-slate-700">
                                {{ selectedResourceLabel }}
                            </span>
                            <span class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                                <svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                </svg>
                            </span>
                        </ListboxButton>
                        <transition
                            leave-active-class="transition duration-100 ease-in"
                            leave-from-class="opacity-100"
                            leave-to-class="opacity-0"
                        >
                            <ListboxOptions
                                class="absolute z-50 mt-2 w-full max-h-60 overflow-auto bg-white border border-slate-100 rounded-xl shadow-xl py-1 focus:outline-none text-sm"
                            >
                                <ListboxOption
                                    v-slot="{ active, selected }"
                                    value=""
                                    as="template"
                                >
                                    <li :class="['px-4 py-2 cursor-pointer flex items-center justify-between', active ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600']">
                                        <span :class="[selected ? 'font-bold' : 'font-normal']">All Resources</span>
                                        <svg v-if="selected" class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
                                        </svg>
                                    </li>
                                </ListboxOption>
                                <ListboxOption
                                    v-for="res in resources"
                                    :key="res"
                                    :value="res"
                                    v-slot="{ active, selected }"
                                    as="template"
                                >
                                    <li :class="['px-4 py-2 cursor-pointer flex items-center justify-between', active ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600']">
                                        <span :class="[selected ? 'font-bold' : 'font-normal']">{{ res }}</span>
                                        <svg v-if="selected" class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
                                        </svg>
                                    </li>
                                </ListboxOption>
                            </ListboxOptions>
                        </transition>
                    </div>
                </Listbox>

                <div class="flex items-center gap-2">
                    <input
                        v-model="filterForm.start_date"
                        type="date"
                        @change="applyFilters"
                        class="border border-slate-200 rounded-xl py-2 px-3 bg-slate-50 text-xs focus:ring-2 focus:ring-indigo-500 transition-all shadow-sm"
                    />
                    <span class="text-slate-400 font-bold">TO</span>
                    <input
                        v-model="filterForm.end_date"
                        type="date"
                        @change="applyFilters"
                        class="border border-slate-200 rounded-xl py-2 px-3 bg-slate-50 text-xs focus:ring-2 focus:ring-indigo-500 transition-all shadow-sm"
                    />
                </div>
                <button
                    @click="resetFilters"
                    class="p-2 text-slate-400 hover:text-rose-500 transition-colors"
                >
                    <svg
                        xmlns="http://www.w3.org/2000/svg"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke-width="2"
                        stroke="currentColor"
                        class="w-5 h-5"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99"
                        />
                    </svg>
                </button>
            </div>

            <div
                class="bg-white shadow-xl shadow-slate-200/50 rounded-3xl border border-slate-100 overflow-hidden"
            >
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100">
                        <thead
                            class="bg-slate-50/50 text-[10px] font-black text-slate-400 uppercase tracking-widest"
                        >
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
                            <tr
                                v-for="log in logs?.data || []"
                                :key="log.id"
                                class="hover:bg-slate-50 transition-colors"
                            >
                                <td
                                    class="px-6 py-4 whitespace-nowrap font-medium text-slate-500"
                                >
                                    {{ formatDate(log.created_at) }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center gap-2">
                                        <div
                                            class="w-7 h-7 rounded-lg bg-indigo-100 flex items-center justify-center text-indigo-700 font-bold text-[10px] overflow-hidden"
                                        >
                                            <img
                                                v-if="log.user?.image && log.user?.image !== 'user.png'"
                                                :src="log.user.image.startsWith('http') ? log.user.image : '/storage/' + log.user.image"
                                                :alt="log.user.full_name"
                                                class="h-full w-full object-cover"
                                            />
                                            <template v-else>
                                                {{ log.user?.full_name?.charAt(0) }}
                                            </template>
                                        </div>
                                        <span
                                            class="font-bold text-slate-700"
                                            >{{
                                                log.user?.full_name || "System"
                                            }}</span
                                        >
                                    </div>
                                </td>

                                <td class="px-6 py-4">
                                    <span
                                        :class="[
                                            'px-2 py-1 rounded-lg text-[10px] font-black uppercase tracking-wider',
                                            getActionColor(log.action),
                                        ]"
                                        >{{
                                            log.action.replace("_", " ")
                                        }}</span
                                    >
                                </td>
                                <td
                                    class="px-6 py-4 whitespace-nowrap font-bold text-slate-600 uppercase text-[10px] tracking-widest"
                                >
                                    {{ log.resource }}
                                </td>
                                <td
                                    class="px-6 py-4 text-slate-600 max-w-xs truncate"
                                    v-html="formatDescription(log.description)"
                                ></td>
                                <td class="px-6 py-4 text-center">
                                    <button
                                        @click="showDetail(log)"
                                        class="p-2 bg-slate-100 hover:bg-indigo-100 text-slate-400 hover:text-indigo-600 rounded-xl transition-all"
                                    >
                                        <svg
                                            xmlns="http://www.w3.org/2000/svg"
                                            fill="none"
                                            viewBox="0 0 24 24"
                                            stroke-width="2"
                                            stroke="currentColor"
                                            class="w-4 h-4"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z"
                                            />
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"
                                            />
                                        </svg>
                                    </button>
                                </td>
                            </tr>
                            <tr v-if="!logs?.data?.length">
                                <td
                                    colspan="6"
                                    class="px-6 py-12 text-center text-slate-400 italic bg-slate-50/30"
                                >
                                    No audit logs found matching your criteria.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Pagination & Info -->
            <div v-if="logs?.data?.length > 0" class="mt-6 flex flex-col md:flex-row items-center justify-between gap-4 px-2">
                <p class="text-xs font-bold text-slate-400 uppercase tracking-widest">
                    Showing {{ logs.from || 0 }} to {{ logs.to || 0 }} of {{ logs.total }} system actions
                </p>

                <div
                    v-if="logs?.links?.length > 3"
                    class="flex flex-wrap justify-center gap-2"
                >
                    <template v-for="(link, index) in logs.links" :key="index">
                        <Link
                            v-if="index === 0 || 
                                  index === logs.links.length - 1 || 
                                  link.active || 
                                  (index >= logs.current_page - 2 && index <= logs.current_page + 2)"
                            :href="link.url ?? ''"
                            as="button"
                            :disabled="!link.url"
                            :class="[
                                'px-4 py-2 rounded-xl text-xs font-bold transition-all whitespace-nowrap',
                                link.active
                                    ? 'bg-indigo-600 text-white shadow-lg'
                                    : 'bg-white text-slate-400 hover:bg-slate-50 border border-slate-100',
                                !link.url ? 'opacity-50 cursor-not-allowed' : ''
                            ]"
                            v-html="link.label"
                        />
                        <span 
                            v-else-if="(index === 1 && logs.current_page > 4) || 
                                       (index === logs.links.length - 2 && logs.current_page < logs.last_page - 3)"
                            class="px-2 py-2 text-slate-300"
                        >...</span>
                    </template>
                </div>
            </div>
        </div>

        <!-- Detail Modal -->
        <Modal
            :show="showDetailModal"
            @close="showDetailModal = false"
            max-width="xl"
        >
            <div v-if="selectedLog" class="p-6">
                <div class="flex items-start justify-between mb-6">
                    <div>
                        <h3
                            class="text-lg font-black text-slate-900 tracking-tight"
                        >
                            Activity Detail
                        </h3>
                        <div class="flex items-center gap-2 mt-1.5">
                            <span
                                :class="[
                                    'px-2 py-0.5 rounded-md text-[9px] font-black uppercase tracking-wider',
                                    getActionColor(selectedLog.action),
                                ]"
                            >
                                {{ selectedLog.action }}
                            </span>
                            <span class="text-slate-300 text-[10px]">•</span>
                            <span
                                class="text-[9px] font-bold text-slate-400 uppercase tracking-widest bg-slate-100 px-2 py-0.5 rounded-md"
                            >
                                {{ selectedLog.resource }}
                            </span>
                        </div>
                    </div>
                    <button
                        @click="showDetailModal = false"
                        class="p-1.5 hover:bg-slate-100 text-slate-400 hover:text-slate-600 rounded-lg transition-all"
                    >
                        <svg
                            xmlns="http://www.w3.org/2000/svg"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke-width="2.5"
                            stroke="currentColor"
                            class="w-4 h-4"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M6 18L18 6M6 6l12 12"
                            />
                        </svg>
                    </button>
                </div>

                <div class="space-y-4">
                    <div class="grid grid-cols-2 gap-4">
                        <div
                            class="bg-slate-50/50 p-3 rounded-xl border border-slate-100"
                        >
                            <p
                                class="text-[8px] font-black text-slate-400 uppercase tracking-widest mb-1"
                            >
                                Triggered By
                            </p>
                            <div class="flex items-center gap-2">
                                <div
                                    class="w-5 h-5 rounded bg-indigo-100 flex items-center justify-center text-indigo-700 font-bold text-[8px] overflow-hidden"
                                >
                                    <img
                                        v-if="selectedLog.user?.image && selectedLog.user?.image !== 'user.png'"
                                        :src="selectedLog.user.image.startsWith('http') ? selectedLog.user.image : '/storage/' + selectedLog.user.image"
                                        :alt="selectedLog.user.full_name"
                                        class="h-full w-full object-cover"
                                    />
                                    <template v-else>
                                        {{ selectedLog.user?.full_name?.charAt(0) }}
                                    </template>
                                </div>
                                <p
                                    class="text-xs font-bold text-slate-700 truncate"
                                >
                                    {{
                                        selectedLog.user?.full_name || "System"
                                    }}
                                </p>
                            </div>

                        </div>
                        <div
                            class="bg-slate-50/50 p-3 rounded-xl border border-slate-100"
                        >
                            <p
                                class="text-[8px] font-black text-slate-400 uppercase tracking-widest mb-1"
                            >
                                Timestamp
                            </p>
                            <p class="text-xs font-bold text-slate-700">
                                {{ formatDate(selectedLog.created_at) }}
                            </p>
                        </div>
                    </div>

                    <div
                        class="bg-slate-50/50 p-3 rounded-xl border border-slate-100"
                    >
                        <p
                            class="text-[8px] font-black text-slate-400 uppercase tracking-widest mb-1.5"
                        >
                            Action Description
                        </p>
                        <p
                            class="text-xs font-medium text-slate-600 leading-relaxed"
                            v-html="formatDescription(selectedLog.description)"
                        ></p>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div
                            class="bg-slate-50/50 p-3 rounded-xl border border-slate-100"
                        >
                            <p
                                class="text-[8px] font-black text-slate-400 uppercase tracking-widest mb-1"
                            >
                                IP Address
                            </p>
                            <span
                                class="text-[10px] font-mono font-bold text-indigo-600 bg-indigo-50 px-1.5 py-0.5 rounded"
                                >{{ selectedLog.ip_address || "N/A" }}</span
                            >
                        </div>
                        <div
                            class="bg-slate-50/50 p-3 rounded-xl border border-slate-100"
                        >
                            <p
                                class="text-[8px] font-black text-slate-400 uppercase tracking-widest mb-1"
                            >
                                Environment
                            </p>
                            <p
                                class="text-[9px] font-medium text-slate-400 truncate italic"
                                :title="selectedLog.user_agent"
                            >
                                {{ selectedLog.user_agent }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Payload Snapshot -->
                <div v-if="selectedLog.payload_after" class="mt-6">
                    <div class="flex items-center gap-2 mb-3 px-1">
                        <div class="w-1 h-1 rounded-full bg-emerald-500"></div>
                        <p
                            class="text-[9px] font-black text-slate-400 uppercase tracking-widest"
                        >
                            Data Snapshot
                        </p>
                    </div>
                    <div
                        class="bg-slate-900 rounded-xl p-4 shadow-inner overflow-x-auto ring-1 ring-slate-800"
                    >
                        <pre
                            class="text-[10px] text-emerald-400 font-mono leading-relaxed"
                            >{{
                                JSON.stringify(
                                    selectedLog.payload_after,
                                    null,
                                    2,
                                )
                            }}</pre
                        >
                    </div>
                </div>
            </div>
        </Modal>
    </AppSidebar>
</template>
