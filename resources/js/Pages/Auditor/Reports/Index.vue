<script setup>
import { Head, router, usePage } from "@inertiajs/vue3";
import AppSidebar from "@/Components/AppSidebar.vue";
import Modal from "@/Components/Modal.vue";
import { ref, watch, onMounted, onUnmounted, computed } from "vue";
import {
    Listbox,
    ListboxButton,
    ListboxOptions,
    ListboxOption,
} from "@headlessui/vue";

const page = usePage();
const props = defineProps({
    data: Object,
    filters: Object,
    projects: Array,
    users: Array,
});

// View states
const showAllUsers = ref(false);
const displayedUsers = computed(() => {
    if (showAllUsers.value) return props.data.userWorkHours;
    return props.data.userWorkHours.slice(0, 10);
});

const showAllProjects = ref(false);
const displayedProjects = computed(() => {
    if (showAllProjects.value) return props.data.projectWorkload;
    return props.data.projectWorkload.slice(0, 10);
});

// Labels for Headless UI Filters
const selectedProjectLabel = computed(() => {
    const project = props.projects.find(p => p.id == filterForm.value.project_id);
    return project ? project.project_name : "All Projects";
});

const selectedUserLabel = computed(() => {
    const user = props.users.find(u => u.id == filterForm.value.user_id);
    return user ? user.full_name : "All Staff";
});

// Pagination for Delayed Tasks
const delayedTasksPage = ref(1);
const itemsPerPage = 10;
const totalDelayedTasks = computed(() => props.data.delayedTasks.length);
const totalDelayedPages = computed(() =>
    Math.ceil(totalDelayedTasks.value / itemsPerPage),
);

const displayedDelayedTasks = computed(() => {
    const start = (delayedTasksPage.value - 1) * itemsPerPage;
    const end = start + itemsPerPage;
    return props.data.delayedTasks.slice(start, end);
});

// Reset page when filters change
watch(
    () => props.data.delayedTasks,
    () => {
        delayedTasksPage.value = 1;
    },
);

const selectedTask = ref(null);
const showModal = ref(false);

const openTaskDetail = (task) => {
    selectedTask.value = task;
    showModal.value = true;
};

const calculateDelay = (deadline, completedAt) => {
    const start = new Date(deadline);
    const end = new Date(completedAt);
    const diffTime = Math.abs(end - start);
    const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
    return diffDays;
};

onMounted(() => {
    window.Echo.private("approvals").listen(".ActivityLogUpdated", (e) => {
        router.reload({
            only: ["data"],
            preserveScroll: true,
        });
    });
});

onUnmounted(() => {
    window.Echo.leave("approvals");
});

const filterForm = ref({
    start_date: props.filters.start_date,
    end_date: props.filters.end_date,
    project_id: props.filters.project_id || "",
    user_id: props.filters.user_id || "",
});

const currentRole = computed(() => {
    const perms = page.props.auth.permissions;
    if (perms.can_manage_users) return "admin";
    if (perms.can_manage_projects) return "manager";
    if (perms.can_projects_read && !perms.can_manage_activity_report)
        return "staff";
    return "auditor";
});

const applyFilter = () => {
    router.get(
        route("reports.index", { role: currentRole.value }),
        filterForm.value,
        {
            preserveState: true,
            replace: true,
            only: ["data", "filters"],
        },
    );
};

watch(() => filterForm.value.project_id, () => {
    applyFilter();
});

watch(() => filterForm.value.user_id, () => {
    applyFilter();
});

const isExporting = ref(false);
const exportReport = () => {
    isExporting.value = true;
    window.location.href = route("reports.export", {
        role: currentRole.value,
        ...filterForm.value,
    });

    setTimeout(() => {
        isExporting.value = false;
    }, 2000);
};

const isExportingPdf = ref(false);
const exportPdf = () => {
    isExportingPdf.value = true;
    window.location.href = route("reports.pdf", {
        role: currentRole.value,
        ...filterForm.value,
    });

    setTimeout(() => {
        isExportingPdf.value = false;
    }, 2000);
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
    return new Date(date).toLocaleDateString("us-US", {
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
            <div
                class="mb-8 flex flex-col md:flex-row md:items-center md:justify-between gap-4"
            >
                <div>
                    <h1 class="text-2xl font-bold text-slate-900">
                        Reports & Analytics
                    </h1>
                    <p class="text-sm text-slate-500 mt-1">
                        Monitor productivity, project workload, and task
                        compliance.
                    </p>
                </div>

                <!-- Filter Bar -->
                <div
                    class="bg-white p-3 rounded-2xl border border-slate-200 shadow-sm flex flex-wrap items-center gap-3"
                >
                    <div class="flex items-center gap-2">
                        <input
                            type="date"
                            v-model="filterForm.start_date"
                            @change="applyFilter"
                            class="text-xs border-slate-200 rounded-lg focus:ring-indigo-500 focus:border-indigo-500 py-1.5 shadow-sm"
                        />
                        <span class="text-slate-400 text-xs font-bold">to</span>
                        <input
                            type="date"
                            v-model="filterForm.end_date"
                            @change="applyFilter"
                            class="text-xs border-slate-200 rounded-lg focus:ring-indigo-500 focus:border-indigo-500 py-1.5 shadow-sm"
                        />
                    </div>

                    <!-- Project Filter (Headless UI) -->
                    <Listbox v-model="filterForm.project_id">
                        <div class="relative min-w-[140px]">
                            <ListboxButton
                                class="relative w-full pl-3 pr-8 py-1.5 text-xs border border-slate-200 rounded-lg bg-white text-left focus:outline-none focus:ring-1 focus:ring-indigo-500 transition-all shadow-sm cursor-pointer"
                            >
                                <span class="block truncate font-medium text-slate-700">
                                    {{ selectedProjectLabel }}
                                </span>
                                <span class="absolute inset-y-0 right-0 flex items-center pr-2 pointer-events-none">
                                    <svg class="h-3.5 w-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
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
                                    class="absolute z-50 mt-1 w-full max-h-60 overflow-auto bg-white border border-slate-100 rounded-xl shadow-xl py-1 focus:outline-none text-[11px]"
                                >
                                    <ListboxOption v-slot="{ active, selected }" value="" as="template">
                                        <li :class="['px-3 py-1.5 cursor-pointer flex items-center justify-between', active ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600']">
                                            <span :class="[selected ? 'font-bold' : 'font-normal']">All Projects</span>
                                            <svg v-if="selected" class="h-3 h-3" fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
                                            </svg>
                                        </li>
                                    </ListboxOption>
                                    <ListboxOption
                                        v-for="p in projects"
                                        :key="p.id"
                                        :value="p.id"
                                        v-slot="{ active, selected }"
                                        as="template"
                                    >
                                        <li :class="['px-3 py-1.5 cursor-pointer flex items-center justify-between', active ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600']">
                                            <span :class="[selected ? 'font-bold' : 'font-normal']">{{ p.project_name }}</span>
                                            <svg v-if="selected" class="h-3 h-3" fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
                                            </svg>
                                        </li>
                                    </ListboxOption>
                                </ListboxOptions>
                            </transition>
                        </div>
                    </Listbox>

                    <!-- User Filter (Headless UI) -->
                    <Listbox v-model="filterForm.user_id">
                        <div class="relative min-w-[140px]">
                            <ListboxButton
                                class="relative w-full pl-3 pr-8 py-1.5 text-xs border border-slate-200 rounded-lg bg-white text-left focus:outline-none focus:ring-1 focus:ring-indigo-500 transition-all shadow-sm cursor-pointer"
                            >
                                <span class="block truncate font-medium text-slate-700">
                                    {{ selectedUserLabel }}
                                </span>
                                <span class="absolute inset-y-0 right-0 flex items-center pr-2 pointer-events-none">
                                    <svg class="h-3.5 w-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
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
                                    class="absolute z-50 mt-1 w-full max-h-60 overflow-auto bg-white border border-slate-100 rounded-xl shadow-xl py-1 focus:outline-none text-[11px]"
                                >
                                    <ListboxOption v-slot="{ active, selected }" value="" as="template">
                                        <li :class="['px-3 py-1.5 cursor-pointer flex items-center justify-between', active ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600']">
                                            <span :class="[selected ? 'font-bold' : 'font-normal']">All Staff</span>
                                            <svg v-if="selected" class="h-3 h-3" fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
                                            </svg>
                                        </li>
                                    </ListboxOption>
                                    <ListboxOption
                                        v-for="u in users"
                                        :key="u.id"
                                        :value="u.id"
                                        v-slot="{ active, selected }"
                                        as="template"
                                    >
                                        <li :class="['px-3 py-1.5 cursor-pointer flex items-center justify-between', active ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600']">
                                            <span :class="[selected ? 'font-bold' : 'font-normal']">{{ u.full_name }}</span>
                                            <svg v-if="selected" class="h-3 h-3" fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
                                            </svg>
                                        </li>
                                    </ListboxOption>
                                </ListboxOptions>
                            </transition>
                        </div>
                    </Listbox>

                    <button
                        @click="exportPdf"
                        :disabled="isExportingPdf"
                        class="flex items-center gap-2 px-3 py-1.5 bg-rose-600 hover:bg-rose-700 disabled:opacity-60 disabled:cursor-not-allowed text-white text-xs font-bold rounded-lg transition-colors shadow-sm"
                    >
                        <svg
                            xmlns="http://www.w3.org/2000/svg"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke-width="2"
                            stroke="currentColor"
                            class="w-3.5 h-3.5"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m.75 12 3 3m0 0 3-3m-3 3v-6m-1.5-9H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z"
                            />
                        </svg>
                        {{ isExportingPdf ? "Exporting..." : "Export PDF" }}
                    </button>

                    <button
                        @click="exportReport"
                        :disabled="isExporting"
                        class="flex items-center gap-2 px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 disabled:opacity-60 disabled:cursor-not-allowed text-white text-xs font-bold rounded-lg transition-colors shadow-sm"
                    >
                        <svg
                            xmlns="http://www.w3.org/2000/svg"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke-width="2"
                            stroke="currentColor"
                            class="w-3.5 h-3.5"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3"
                            />
                        </svg>
                        {{ isExporting ? "Exporting..." : "Export Excel" }}
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                <!-- User Working Hours -->
                <div
                    class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden"
                >
                    <div
                        class="px-6 py-4 border-b border-slate-100 bg-slate-50/50"
                    >
                        <div class="flex items-center justify-between">
                            <h2
                                class="text-sm font-bold text-slate-800 uppercase tracking-wider"
                            >
                                Working Hours per User
                            </h2>
                            <span
                                class="px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-600 text-[9px] font-black uppercase tracking-widest"
                            >
                                {{
                                    $page.props.auth.user.role === "admin"
                                        ? "Global View"
                                        : $page.props.auth.user.role ===
                                            "auditor"
                                          ? "Manager & Staff"
                                          : "Staff Only"
                                }}
                            </span>
                        </div>
                        <p
                            class="text-[10px] text-slate-500 mt-1 font-medium leading-relaxed"
                        >
                            Total validated productive hours.
                            <span
                                v-if="
                                    $page.props.auth.user.role ===
                                    'project_manager'
                                "
                                >Monitoring <b>Staff</b> productivity
                                only.</span
                            >
                            <span
                                v-else-if="
                                    $page.props.auth.user.role === 'auditor'
                                "
                                >Monitoring
                                <b>Manager & Staff</b> productivity.</span
                            >
                            <span v-else
                                >Full <b>Administrative</b> access to all user
                                working hours.</span
                            >
                        </p>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-100">
                            <thead class="bg-white">
                                <tr>
                                    <th
                                        class="px-6 py-3 text-left text-[10px] font-bold text-slate-400 uppercase tracking-widest"
                                    >
                                        User
                                    </th>
                                    <th
                                        class="px-6 py-3 text-right text-[10px] font-bold text-slate-400 uppercase tracking-widest"
                                    >
                                        Total Hours
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-50">
                                <tr
                                    v-for="user in displayedUsers"
                                    :key="user.id"
                                    class="hover:bg-slate-50 transition-colors"
                                >
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center gap-3">
                                            <div
                                                class="w-8 h-8 rounded-lg bg-indigo-100 flex items-center justify-center text-indigo-700 text-xs font-bold overflow-hidden"
                                            >
                                                <img
                                                    v-if="user.image && user.image !== 'user.png'"
                                                    :src="user.image.startsWith('http') ? user.image : '/storage/' + user.image"
                                                    :alt="user.full_name"
                                                    class="h-full w-full object-cover"
                                                />
                                                <template v-else>
                                                    {{ user.full_name.charAt(0) }}
                                                </template>
                                            </div>
                                            <div class="flex flex-col">

                                                <span
                                                    class="text-sm font-semibold text-slate-900"
                                                    >{{ user.full_name }}</span
                                                >
                                                <span
                                                    class="text-[10px] text-slate-500"
                                                    >@{{ user.username }}</span
                                                >
                                            </div>
                                        </div>
                                    </td>
                                    <td
                                        class="px-6 py-4 whitespace-nowrap text-right text-sm font-bold text-indigo-600"
                                    >
                                        {{ formatDuration(user.total_hours) }}
                                    </td>
                                </tr>
                                <tr v-if="!data.userWorkHours.length">
                                    <td
                                        colspan="2"
                                        class="px-6 py-8 text-center text-sm text-slate-400 italic"
                                    >
                                        No data found
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <!-- View All Toggle -->
                    <div
                        v-if="data.userWorkHours.length > 10"
                        class="px-6 py-3 bg-slate-50/50 border-t border-slate-100 flex justify-center"
                    >
                        <button
                            @click="showAllUsers = !showAllUsers"
                            class="text-[10px] font-black uppercase tracking-widest text-indigo-600 hover:text-indigo-800 transition-colors flex items-center gap-1.5"
                        >
                            {{
                                showAllUsers
                                    ? "Show Less"
                                    : `View All (+${data.userWorkHours.length - 10} More Users)`
                            }}
                            <svg
                                xmlns="http://www.w3.org/2000/svg"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke-width="2.5"
                                stroke="currentColor"
                                class="w-3 h-3 transition-transform"
                                :class="{ 'rotate-180': showAllUsers }"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="m19.5 8.25-7.5 7.5-7.5-7.5"
                                />
                            </svg>
                        </button>
                    </div>
                </div>

                <!-- Project Workload -->
                <div
                    class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden"
                >
                    <div
                        class="px-6 py-4 border-b border-slate-100 bg-slate-50/50"
                    >
                        <h2
                            class="text-sm font-bold text-slate-800 uppercase tracking-wider"
                        >
                            Workload per Project
                        </h2>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-100">
                            <thead class="bg-white">
                                <tr>
                                    <th
                                        class="px-6 py-3 text-left text-[10px] font-bold text-slate-400 uppercase tracking-widest"
                                    >
                                        Project
                                    </th>
                                    <th
                                        class="px-6 py-3 text-right text-[10px] font-bold text-slate-400 uppercase tracking-widest"
                                    >
                                        Logged Time
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-50">
                                <tr
                                    v-for="project in displayedProjects"
                                    :key="project.id"
                                    class="hover:bg-slate-50 transition-colors"
                                >
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex flex-col">
                                            <span
                                                class="text-sm font-semibold text-slate-900"
                                                >{{
                                                    project.project_name
                                                }}</span
                                            >
                                            <span
                                                class="text-[10px] text-slate-500 font-mono"
                                                >{{
                                                    project.project_code
                                                }}</span
                                            >
                                        </div>
                                    </td>
                                    <td
                                        class="px-6 py-4 whitespace-nowrap text-right text-sm font-bold text-emerald-600"
                                    >
                                        {{
                                            formatDuration(project.total_hours)
                                        }}
                                    </td>
                                </tr>
                                <tr v-if="!data.projectWorkload.length">
                                    <td
                                        colspan="2"
                                        class="px-6 py-8 text-center text-sm text-slate-400 italic"
                                    >
                                        No data found
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <!-- View All Toggle -->
                    <div
                        v-if="data.projectWorkload.length > 10"
                        class="px-6 py-3 bg-slate-50/50 border-t border-slate-100 flex justify-center"
                    >
                        <button
                            @click="showAllProjects = !showAllProjects"
                            class="text-[10px] font-black uppercase tracking-widest text-indigo-600 hover:text-indigo-800 transition-colors flex items-center gap-1.5"
                        >
                            {{
                                showAllProjects
                                    ? "Show Less"
                                    : `View All (+${data.projectWorkload.length - 10} More Projects)`
                            }}
                            <svg
                                xmlns="http://www.w3.org/2000/svg"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke-width="2.5"
                                stroke="currentColor"
                                class="w-3 h-3 transition-transform"
                                :class="{ 'rotate-180': showAllProjects }"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="m19.5 8.25-7.5 7.5-7.5-7.5"
                                />
                            </svg>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Delayed Tasks -->
            <div
                class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden"
            >
                <div
                    class="px-6 py-4 border-b border-slate-100 bg-slate-50/50 flex items-center justify-between"
                >
                    <h2
                        class="text-sm font-bold text-slate-800 uppercase tracking-wider"
                    >
                        Delayed Tasks (Completed after Deadline)
                    </h2>
                    <span
                        class="px-2 py-0.5 rounded-md bg-rose-100 text-rose-700 text-[10px] font-bold uppercase tracking-wider"
                        >Alert</span
                    >
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100">
                        <thead class="bg-white">
                            <tr>
                                <th
                                    class="px-6 py-3 text-left text-[10px] font-bold text-slate-400 uppercase tracking-widest"
                                >
                                    Task / Project
                                </th>
                                <th
                                    class="px-6 py-3 text-left text-[10px] font-bold text-slate-400 uppercase tracking-widest"
                                >
                                    Assigned Staff
                                </th>
                                <th
                                    class="px-6 py-3 text-left text-[10px] font-bold text-slate-400 uppercase tracking-widest"
                                >
                                    Deadline
                                </th>
                                <th
                                    class="px-6 py-3 text-left text-[10px] font-bold text-slate-400 uppercase tracking-widest"
                                >
                                    Completed At
                                </th>
                                <th
                                    class="px-6 py-3 text-center text-[10px] font-bold text-slate-400 uppercase tracking-widest"
                                >
                                    Delay
                                </th>
                                <th
                                    class="px-6 py-3 text-right text-[10px] font-bold text-slate-400 uppercase tracking-widest"
                                >
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50">
                            <tr
                                v-for="task in displayedDelayedTasks"
                                :key="task.id"
                                class="hover:bg-rose-50/30 transition-colors"
                            >
                                <td class="px-6 py-4">
                                    <div class="flex flex-col">
                                        <span
                                            class="text-sm font-semibold text-slate-900"
                                            >{{ task.task_name }}</span
                                        >
                                        <span
                                            class="text-[10px] text-slate-500 italic"
                                            >{{
                                                task.project?.project_name
                                            }}</span
                                        >
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex -space-x-2">
                                        <div
                                            v-for="user in task.assigned_users"
                                            :key="user.id"
                                            class="w-6 h-6 rounded-full border-2 border-white bg-indigo-500 flex items-center justify-center text-[8px] text-white font-bold overflow-hidden"
                                            :title="user.full_name"
                                        >
                                            <img
                                                v-if="user.image && user.image !== 'user.png'"
                                                :src="user.image.startsWith('http') ? user.image : '/storage/' + user.image"
                                                :alt="user.full_name"
                                                class="h-full w-full object-cover"
                                            />
                                            <template v-else>
                                                {{ user.full_name.charAt(0) }}
                                            </template>
                                        </div>
                                    </div>
                                </td>

                                <td
                                    class="px-6 py-4 whitespace-nowrap text-xs text-slate-600 font-medium"
                                >
                                    {{ formatDate(task.end_date) }}
                                </td>
                                <td
                                    class="px-6 py-4 whitespace-nowrap text-xs text-rose-600 font-bold"
                                >
                                    {{ formatDate(task.last_activity_date) }}
                                </td>
                                <td
                                    class="px-6 py-4 whitespace-nowrap text-center"
                                >
                                    <span
                                        class="px-2 py-0.5 rounded text-[10px] font-bold bg-rose-50 text-rose-600 border border-rose-100"
                                    >
                                        {{
                                            calculateDelay(
                                                task.end_date,
                                                task.last_activity_date,
                                            )
                                        }}
                                        Days Late
                                    </span>
                                </td>
                                <td
                                    class="px-6 py-4 whitespace-nowrap text-right"
                                >
                                    <button
                                        @click="openTaskDetail(task)"
                                        class="p-1.5 bg-white hover:bg-rose-100 text-rose-600 border border-rose-200 rounded-lg transition-all shadow-sm"
                                    >
                                        <svg
                                            xmlns="http://www.w3.org/2000/svg"
                                            fill="none"
                                            viewBox="0 0 24 24"
                                            stroke-width="2"
                                            stroke="currentColor"
                                            class="w-3.5 h-3.5"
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
                            <tr v-if="!data.delayedTasks.length">
                                <td
                                    colspan="6"
                                    class="px-6 py-8 text-center text-sm text-emerald-500 font-medium"
                                >
                                    🎉 Great job! No tasks are delayed in this
                                    period.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <!-- Pagination Controls for Delayed Tasks -->
                <div
                    v-if="totalDelayedPages > 1"
                    class="px-6 py-3 bg-slate-50/50 border-t border-slate-100 flex items-center justify-between"
                >
                    <span
                        class="text-[10px] font-bold text-slate-500 uppercase tracking-widest"
                    >
                        Showing
                        {{ (delayedTasksPage - 1) * itemsPerPage + 1 }} -
                        {{
                            Math.min(
                                delayedTasksPage * itemsPerPage,
                                totalDelayedTasks,
                            )
                        }}
                        of {{ totalDelayedTasks }} Tasks
                    </span>
                    <div class="flex items-center gap-2">
                        <button
                            @click="delayedTasksPage--"
                            :disabled="delayedTasksPage === 1"
                            class="p-1.5 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
                        >
                            <svg
                                xmlns="http://www.w3.org/2000/svg"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke-width="2"
                                stroke="currentColor"
                                class="w-3.5 h-3.5"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M15.75 19.5L8.25 12l7.5-7.5"
                                />
                            </svg>
                        </button>
                        <div class="flex items-center gap-1">
                            <button
                                v-for="page in totalDelayedPages"
                                :key="page"
                                @click="delayedTasksPage = page"
                                class="w-7 h-7 flex items-center justify-center rounded-lg text-xs font-bold transition-all"
                                :class="
                                    delayedTasksPage === page
                                        ? 'bg-indigo-600 text-white shadow-sm'
                                        : 'bg-white text-slate-600 border border-slate-200 hover:border-indigo-300 hover:text-indigo-600'
                                "
                            >
                                {{ page }}
                            </button>
                        </div>
                        <button
                            @click="delayedTasksPage++"
                            :disabled="delayedTasksPage === totalDelayedPages"
                            class="p-1.5 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
                        >
                            <svg
                                xmlns="http://www.w3.org/2000/svg"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke-width="2"
                                stroke="currentColor"
                                class="w-3.5 h-3.5"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M8.25 4.5l7.5 7.5-7.5 7.5"
                                />
                            </svg>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Delay Detail Modal -->
        <Modal :show="showModal" @close="showModal = false" max-width="lg">
            <div class="p-6">
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-lg font-bold text-slate-900">
                        Delayed Task Analysis
                    </h3>
                    <button
                        @click="showModal = false"
                        class="text-slate-400 hover:text-slate-600 transition-colors"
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
                                d="M6 18L18 6M6 6l12 12"
                            />
                        </svg>
                    </button>
                </div>

                <div v-if="selectedTask" class="space-y-6">
                    <!-- Task Summary -->
                    <div
                        class="bg-rose-50 border border-rose-100 rounded-2xl p-4"
                    >
                        <div class="flex items-start gap-4">
                            <div
                                class="w-12 h-12 rounded-xl bg-rose-600 flex items-center justify-center text-white shrink-0 shadow-lg shadow-rose-200"
                            >
                                <svg
                                    xmlns="http://www.w3.org/2000/svg"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke-width="2"
                                    stroke="currentColor"
                                    class="w-6 h-6"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z"
                                    />
                                </svg>
                            </div>
                            <div>
                                <h4 class="text-base font-bold text-slate-900">
                                    {{ selectedTask.task_name }}
                                </h4>
                                <p
                                    class="text-xs text-slate-500 font-medium uppercase tracking-wider mt-0.5"
                                >
                                    {{ selectedTask.project?.project_name }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Timeline Comparison -->
                    <div class="grid grid-cols-2 gap-4">
                        <div
                            class="p-3 rounded-xl border border-slate-100 bg-slate-50"
                        >
                            <p
                                class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1"
                            >
                                Expected Deadline
                            </p>
                            <p class="text-sm font-bold text-slate-700">
                                {{ formatDate(selectedTask.end_date) }}
                            </p>
                        </div>
                        <div
                            class="p-3 rounded-xl border border-rose-100 bg-rose-50/50"
                        >
                            <p
                                class="text-[10px] font-bold text-rose-400 uppercase tracking-widest mb-1"
                            >
                                Actual Completion
                            </p>
                            <p class="text-sm font-bold text-rose-700">
                                {{
                                    formatDate(selectedTask.last_activity_date)
                                }}
                            </p>
                        </div>
                    </div>

                    <!-- Delay Analysis -->
                    <div class="space-y-3">
                        <h5
                            class="text-xs font-bold text-slate-800 uppercase tracking-widest flex items-center gap-2"
                        >
                            <span
                                class="w-1.5 h-1.5 rounded-full bg-indigo-500"
                            ></span>
                            Analysis Detail
                        </h5>
                        <div
                            class="bg-slate-50 rounded-2xl p-4 border border-slate-100"
                        >
                            <div
                                class="flex items-center justify-between mb-3 pb-3 border-b border-slate-200/60"
                            >
                                <span class="text-xs text-slate-500 font-medium"
                                    >Total Delay Duration</span
                                >
                                <span class="text-sm font-black text-rose-600"
                                    >{{
                                        calculateDelay(
                                            selectedTask.end_date,
                                            selectedTask.last_activity_date,
                                        )
                                    }}
                                    Days Late</span
                                >
                            </div>

                            <div class="mb-4">
                                <p
                                    class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-3"
                                >
                                    Staff Responsible for Delay:
                                </p>
                                <div class="space-y-2">
                                    <div
                                        v-for="user in selectedTask.assigned_users"
                                        :key="user.id"
                                        class="flex items-center gap-3 bg-white p-2 rounded-xl border border-slate-100 shadow-sm"
                                    >
                                        <div
                                            class="w-7 h-7 rounded-full bg-indigo-600 flex items-center justify-center text-[10px] text-white font-black shadow-sm border-2 border-indigo-100 overflow-hidden"
                                        >
                                            <img
                                                v-if="user.image && user.image !== 'user.png'"
                                                :src="user.image.startsWith('http') ? user.image : '/storage/' + user.image"
                                                :alt="user.full_name"
                                                class="h-full w-full object-cover"
                                            />
                                            <template v-else>
                                                {{ user.full_name.charAt(0) }}
                                            </template>
                                        </div>
                                        <div class="flex flex-col">

                                            <span
                                                class="text-xs font-bold text-slate-800"
                                                >{{ user.full_name }}</span
                                            >
                                            <span
                                                class="text-[9px] text-slate-400 uppercase font-medium"
                                                >Task Member</span
                                            >
                                        </div>
                                    </div>
                                    <div
                                        v-if="
                                            !selectedTask.assigned_users?.length
                                        "
                                        class="text-xs text-slate-400 italic py-2 text-center bg-white rounded-xl border border-dashed border-slate-200"
                                    >
                                        No staff assigned.
                                    </div>
                                </div>
                            </div>

                            <div>
                                <p
                                    class="text-[10px] text-slate-400 font-bold uppercase tracking-widest mb-2"
                                >
                                    System Analysis:
                                </p>
                                <p
                                    class="text-xs text-slate-600 italic leading-relaxed bg-white p-3 rounded-xl border border-slate-100"
                                >
                                    This task was completed after the set
                                    deadline. The system detected the last
                                    activity was logged and approved on
                                    {{
                                        formatDate(
                                            selectedTask.last_activity_date,
                                        )
                                    }}.
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end">
                        <button
                            @click="showModal = false"
                            class="px-6 py-2 bg-slate-900 text-white text-xs font-bold rounded-xl hover:bg-slate-800 transition-colors"
                        >
                            Close Analysis
                        </button>
                    </div>
                </div>
            </div>
        </Modal>
    </AppSidebar>
</template>
