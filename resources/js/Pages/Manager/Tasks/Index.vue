<script setup>
import { Head, Link, router, usePage } from "@inertiajs/vue3";
import AppSidebar from "@/Components/AppSidebar.vue";
import { ref, computed, onMounted, onUnmounted, watch, nextTick } from "vue";
import {
    Listbox,
    ListboxButton,
    ListboxOptions,
    ListboxOption,
} from "@headlessui/vue";

import Swiper from "swiper";
import { Navigation, Pagination, Keyboard, Grid } from "swiper/modules";
import "swiper/css";
import "swiper/css/navigation";
import "swiper/css/pagination";
import "swiper/css/grid";

const page = usePage();
const permissions = computed(() => page.props?.auth?.permissions ?? {});
const props = defineProps({
    tasks: Array,
    filters: Object,
});

const searchQuery = ref(props.filters?.search || "");
const statusFilter = ref(props.filters?.status || "");
const priorityFilter = ref(props.filters?.priority || "");

const openDropdownId = ref(null);
const toogleOpen = (taskId) => {
    openDropdownId.value = openDropdownId.value === taskId ? null : taskId;
};

const statusOptions = [
    {
        value: "pending",
        label: "Pending",
        color: "bg-amber-100 text-amber-700",
    },
    {
        value: "in_progress",
        label: "In Progress",
        color: "bg-sky-100 text-sky-700",
    },
    {
        value: "done",
        label: "Done",
        color: "bg-emerald-100 text-emerald-700",
    },
    {
        value: "cancelled",
        label: "Cancelled",
        color: "bg-rose-100 text-rose-700",
    },
    { value: "to_do", label: "To Do", color: "bg-slate-100 text-slate-700" },
];

const priorityOptions = [
    { value: "low", label: "Low", color: "bg-emerald-100 text-emerald-700" },
    { value: "medium", label: "Medium", color: "bg-sky-100 text-sky-700" },
    { value: "high", label: "High", color: "bg-orange-100 text-orange-700" },
    { value: "urgent", label: "Urgent", color: "bg-rose-100 text-rose-700" },
];

const formatHours = (hours) => {
    if (!hours && hours !== 0) return "00:00";
    const totalMinutes = Math.round(hours * 60);
    const h = Math.floor(totalMinutes / 60);
    const m = totalMinutes % 60;
    return `${h.toString().padStart(2, "0")}:${m.toString().padStart(2, "0")}`;
};

const formatDate = (date) => {
    if (!date) return "-";
    const d = new Date(date);
    return d.toLocaleDateString("us-US", {
        day: "numeric",
        month: "short",
        year: "numeric",
    });
};

const getStatusColor = (status) => {
    const statusMap = {
        pending: "bg-amber-100 text-amber-700",
        in_progress: "bg-sky-100 text-sky-700",
        done: "bg-emerald-100 text-emerald-700",
        cancelled: "bg-rose-100 text-rose-700",
        to_do: "bg-slate-100 text-slate-700",
    };
    return statusMap[status] || "bg-slate-100 text-slate-700";
};

const getPriorityColor = (priority) => {
    const priorityMap = {
        low: "bg-emerald-100 text-emerald-700",
        medium: "bg-sky-100 text-sky-700",
        high: "bg-orange-100 text-orange-700",
        urgent: "bg-rose-100 text-rose-700",
    };
    return priorityMap[priority] || "bg-slate-100 text-slate-700";
};


const getCardStatus = (status) => {
    const map = {
        pending: "border-t-4 border-t-amber-500",
        in_progress: "border-t-4 border-t-sky-500",
        done: "border-t-4 border-t-emerlad-500",
        cancelled: "border-t-4 border-t-rose-500",
        to_do: "border-t-4 border-t-slate-500",
    };
    return map[status] || 'border-t-4 border-black';
}

const getInitial = (fullName) => {
    if (!fullName) return "?";
    return fullName.charAt(0).toUpperCase();
};

const getAvatarColor = (name) => {
    if (!name) return "bg-slate-200 text-slate-700";
    const colors = [
        "bg-rose-200 text-rose-700",
        "bg-sky-200 text-sky-700",
        "bg-emerald-200 text-emerald-700",
        "bg-amber-200 text-amber-700",
        "bg-purple-200 text-purple-700",
        "bg-pink-200 text-pink-700",
        "bg-indigo-200 text-indigo-700",
        "bg-orange-200 text-orange-700",
    ];
    const index = name.charCodeAt(0) % colors.length;
    return colors[index];
};

const selectedStatusLabel = computed(() => {
    if (!statusFilter.value) return "All Status";
    return (
        statusOptions.find((status) => status.value === statusFilter.value)
            ?.label || "All Status"
    );
});

const applyFilters = () => {
        router.get(route('tasks.index', {
            role: permissions.value.can_manage_users ? 'admin' : 'manager',
        }),
        {
            search: searchQuery.value || undefined,
            status: statusFilter.value || undefined,
            priority: priorityFilter.value || undefined,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true
        }
    );
}

let debounceTimer = null;

watch(searchQuery, () => {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(() => {
        applyFilters();
    }, 300);
});

watch([statusFilter, priorityFilter], () => {
    applyFilters();
});


onMounted(() => {
    const swiper = new Swiper(".task-swiper", {
        modules: [Navigation, Pagination, Keyboard, Grid],
        slidesPerView: 1,
        slidesPerGroup: 1,
        grid: {
            rows: 2,
            fill: "row",
        },
        spaceBetween: 20,
        keyboard: {
            enabled: true,
            onlyInViewport: false,
        },
        pagination: {
            el: ".custom-swiper-pagination",
            clickable: true,
            type: "bullets",
        },
        breakpoints: {
            640: {
                slidesPerView: 2,
                slidesPerGroup: 2,
                grid: {
                    rows: 2,
                    fill: "row",
                },
                spaceBetween: 20,
            },
            1024: {
                slidesPerView: 3,
                slidesPerGroup: 3,
                grid: {
                    rows: 2,
                    fill: "row",
                },
                spaceBetween: 24,
            },
        },
    });
});

const deleteTasks = (taskId) => {
    if (confirm("Are you sure you want to delete this tasks?")) {
        router.delete(
            route("tasks.destroy", {
                role: permissions.value.can_manage_users ? "admin" : "manager",
                tasks: taskId,
            }),
        );
    }
};

const toogleEdit = (taskId) => {
    router.get(
        route("tasks.edit", {
            role: permissions.value.can_manage_users ? "admin" : "manager",
            tasks: taskId,
        }),
    );
};

const updateStatus = (taskId, newStatus) => {
    router.patch(
        route("tasks.updateStatus", {
            role: permissions.value.can_manage_users ? "admin" : "manager",
            tasks: taskId,
        }),
        {
            status: newStatus,
        },
    );
};



</script>

<template>
    <Head title="Tasks" />
    <AppSidebar>
        <div class="mb-10 space-y-6">
            <div class="flex items-center gap-4">
                <div class="relative flex-1">
                    <div
                        class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none"
                    >
                        <svg
                            class="h-5 w-5 text-slate-400"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"
                            />
                        </svg>
                    </div>
                    <input
                        type="text"
                        v-model="searchQuery"
                        placeholder="Search tasks by name..."
                        class="w-full pl-12 pr-4 py-3 text-sm border border-slate-200 rounded-2xl bg-white placeholder-slate-400 focus:outline-none focus:border-slate-300 focus:ring-0 transition-all shadow-sm"
                    />
                </div>

                <Listbox v-model="statusFilter">
                    <div class="relative min-w-[160px]">
                        <ListboxButton
                            class="relative w-full pl-4 pr-10 py-3 text-sm border border-slate-200 rounded-2xl bg-white text-left focus:outline-none focus:border-slate-300 shadow-sm cursor-pointer"
                        >
                            <span class="text-slate-700">{{
                                selectedStatusLabel
                            }}</span>
                            <span
                                class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none"
                            >
                                <svg
                                    class="h-4 w-4 text-slate-400"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M19 9l-7 7-7-7"
                                    />
                                </svg>
                            </span>
                        </ListboxButton>

                        <transition
                            leave-active-class="transition duration-100 ease-in"
                            leave-from-class="opacity-100"
                            leave-to-class="opacity-0"
                        >
                            <ListboxOptions
                                class="absolute z-50 mt-2 w-full bg-white border border-slate-200 rounded-xl shadow-lg overflow-hidden focus:outline-none"
                            >
                                <ListboxOption
                                    :value="''"
                                    v-slot="{ active, selected }"
                                    as="template"
                                >
                                    <li
                                        :class="[
                                            'px-4 py-2.5 text-sm cursor-pointer flex items-center justify-between',
                                            active ? 'bg-slate-50' : '',
                                        ]"
                                    >
                                        <span
                                            :class="
                                                selected
                                                    ? 'font-semibold text-slate-900'
                                                    : 'text-slate-600'
                                            "
                                            >All Status</span
                                        >
                                        <svg
                                            v-if="selected"
                                            class="w-4 h-4 text-slate-900"
                                            fill="none"
                                            stroke="currentColor"
                                            viewBox="0 0 24 24"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M5 13l4 4L19 7"
                                            />
                                        </svg>
                                    </li>
                                </ListboxOption>

                                <ListboxOption
                                    v-for="status in statusOptions"
                                    :key="status.value"
                                    :value="status.value"
                                    v-slot="{ active, selected }"
                                    as="template"
                                >
                                    <li
                                        :class="[
                                            'px-4 py-2.5 text-sm cursor-pointer flex items-center justify-between',
                                            active ? 'bg-slate-50' : '',
                                        ]"
                                    >
                                        <span
                                            :class="
                                                selected
                                                    ? 'font-semibold text-slate-900'
                                                    : 'text-slate-600'
                                            "
                                        >
                                            {{ status.label }}
                                        </span>
                                        <svg
                                            v-if="selected"
                                            class="w-4 h-4 text-slate-900"
                                            fill="none"
                                            stroke="currentColor"
                                            viewBox="0 0 24 24"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M5 13l4 4L19 7"
                                            />
                                        </svg>
                                    </li>
                                </ListboxOption>
                            </ListboxOptions>
                        </transition>
                    </div>
                </Listbox>

                <Link
                    v-if="permissions.can_manage_projects"
                    :href="
                        route('tasks.create', {
                            role: permissions.can_manage_users
                                ? 'admin'
                                : 'manager',
                        })
                    "
                    class="px-5 py-3 text-sm font-medium text-white bg-slate-900 rounded-2xl hover:bg-slate-800 transition-all inline-flex items-center gap-2 shadow-sm"
                >
                    <svg
                        class="w-4 h-4"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M12 4v16m8-8H4"
                        />
                    </svg>
                    New Task
                </Link>
            </div>

            <div
                class="flex items-center gap-2 p-1 bg-slate-50 rounded-2xl inline-flex border border-slate-200"
            >
                <button
                    @click="priorityFilter = ''"
                    :class="[
                        'px-5 py-2.5 text-sm font-medium rounded-xl transition-all',
                        !priorityFilter
                            ? 'bg-white text-slate-900 shadow-sm border border-slate-200'
                            : 'text-slate-600 hover:text-slate-900',
                    ]"
                >
                    All
                </button>
                <button
                    v-for="priority in priorityOptions"
                    :key="priority.value"
                    @click="priorityFilter = priority.value"
                    :class="[
                        'px-5 py-2.5 text-sm font-medium rounded-xl transition-all',
                        priorityFilter === priority.value
                            ? priority.color +
                              ' shadow-sm border border-transparent'
                            : 'text-slate-600 hover:text-slate-900',
                    ]"
                >
                    {{ priority.label }}
                </button>
            </div>
        </div>

        <div class="swiper-container">
            <div class="task-swiper swiper">
                <div class="swiper-wrapper">
                    <div
                        v-for="task in props.tasks"
                        :key="task.id"
                        class="swiper-slide"
                    >
                        <div
                            :class="['group bg-white border border-slate-200 rounded-2xl hover:shadow-xl hover:border-slate-300 transition-all duration-200 overflow-hidden h-full',
                                getCardStatus(task.status)
                            ]"
                        >
                            <div class="p-6 h-full flex flex-col">
                                <Link
                                    :href="
                                        route('tasks.show', {
                                            role: permissions.can_manage_users ? 'admin' : (permissions.can_manage_activity_log && !permissions.can_manage_projects ? 'auditor' : 'manager'),
                                            tasks: task.id,
                                        })
                                    "
                                    class="mb-5"
                                >
                                    <div class="flex items-center">
                                        <h3
                                            class="text-lg font-semibold text-slate-900 line-clamp-2 flex-1 capitalize leading-tight pt-2"
                                        >
                                            {{ task.task_name }}
                                        </h3>
                                        <span class="-translate-x-4">{{ task.task_code }}</span>
                                        <button
                                            @click.stop.prevent="
                                                toogleOpen(task.id)
                                            "
                                        >
                                            <svg
                                                class="h-5"
                                                viewBox="0 0 24 24"
                                                fill="none"
                                                xmlns="http://www.w3.org/2000/svg"
                                            >
                                                <path
                                                    d="M12 13C12.5523 13 13 12.5523 13 12C13 11.4477 12.5523 11 12 11C11.4477 11 11 11.4477 11 12C11 12.5523 11.4477 13 12 13Z"
                                                    stroke="currentColor"
                                                    stroke-width="2"
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                />
                                                <path
                                                    d="M12 6C12.5523 6 13 5.55228 13 5C13 4.44772 12.5523 4 12 4C11.4477 4 11 4.44772 11 5C11 5.55228 11.4477 6 12 6Z"
                                                    stroke="currentColor"
                                                    stroke-width="2"
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                />
                                                <path
                                                    d="M12 20C12.5523 20 13 19.5523 13 19C13 18.4477 12.5523 18 12 18C11.4477 18 11 18.4477 11 19C11 19.5523 11.4477 20 12 20Z"
                                                    stroke="currentColor"
                                                    stroke-width="2"
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                />
                                            </svg>
                                        </button>
                                        <div class="relative">
                                            <transition
                                                enter-active-class="transition-all duration-300 ease-[cubic-bezier(0.4,0,0.2,1)]"
                                                enter-from-class="opacity-0 scale-95"
                                                enter-to-class="opacity-100 scale-100"
                                                leave-active-class="transition-all duration-200 ease-[cubic-bezier(0.4,0,0.2,1)]"
                                                leave-from-class="opacity-100 scale-100"
                                                leave-to-class="opacity-0 scale-95"
                                            >
                                                <div
                                                    v-if="
                                                        openDropdownId ===
                                                        task.id
                                                    "
                                                    class="absolute z-50 bg-white py-4 h-auto w-32 rounded-lg shadow-md border -right-4 top-6 border-gray-200"
                                                >
                                                    <div
                                                        class="flex flex-col items-start px-6 space-y-2"
                                                    >
                                                        <button
                                                            @click.stop.prevent="
                                                                toogleEdit(
                                                                    task.id,
                                                                )
                                                            "
                                                            class="flex items-center gap-2"
                                                        >
                                                            <svg
                                                                class="h-4"
                                                                viewBox="0 0 24 24"
                                                                fill="none"
                                                                xmlns="http://www.w3.org/2000/svg"
                                                            >
                                                                <path
                                                                    d="M11 3.99998H6.8C5.11984 3.99998 4.27976 3.99998 3.63803 4.32696C3.07354 4.61458 2.6146 5.07353 2.32698 5.63801C2 6.27975 2 7.11983 2 8.79998V17.2C2 18.8801 2 19.7202 2.32698 20.362C2.6146 20.9264 3.07354 21.3854 3.63803 21.673C4.27976 22 5.11984 22 6.8 22H15.2C16.8802 22 17.7202 22 18.362 21.673C18.9265 21.3854 19.3854 20.9264 19.673 20.362C20 19.7202 20 18.8801 20 17.2V13M7.99997 16H9.67452C10.1637 16 10.4083 16 10.6385 15.9447C10.8425 15.8957 11.0376 15.8149 11.2166 15.7053C11.4184 15.5816 11.5914 15.4086 11.9373 15.0627L21.5 5.49998C22.3284 4.67156 22.3284 3.32841 21.5 2.49998C20.6716 1.67156 19.3284 1.67155 18.5 2.49998L8.93723 12.0627C8.59133 12.4086 8.41838 12.5816 8.29469 12.7834C8.18504 12.9624 8.10423 13.1574 8.05523 13.3615C7.99997 13.5917 7.99997 13.8363 7.99997 14.3255V16Z"
                                                                    stroke="currentColor"
                                                                    stroke-width="2"
                                                                    stroke-linecap="round"
                                                                    stroke-linejoin="round"
                                                                />
                                                            </svg>
                                                            Edit
                                                        </button>

                                                        <button
                                                            @click.stop.prevent="
                                                                deleteTasks(
                                                                    task.id,
                                                                )
                                                            "
                                                            class="flex items-center gap-2"
                                                        >
                                                            <svg
                                                                class="h-4"
                                                                viewBox="0 0 24 24"
                                                                fill="none"
                                                                xmlns="http://www.w3.org/2000/svg"
                                                            >
                                                                <path
                                                                    d="M9 3H15M3 6H21M19 6L18.2987 16.5193C18.1935 18.0975 18.1409 18.8867 17.8 19.485C17.4999 20.0118 17.0472 20.4353 16.5017 20.6997C15.882 21 15.0911 21 13.5093 21H10.4907C8.90891 21 8.11803 21 7.49834 20.6997C6.95276 20.4353 6.50009 20.0118 6.19998 19.485C5.85911 18.8867 5.8065 18.0975 5.70129 16.5193L5 6M10 10.5V15.5M14 10.5V15.5"
                                                                    stroke="currentColor"
                                                                    stroke-width="2"
                                                                    stroke-linecap="round"
                                                                    stroke-linejoin="round"
                                                                />
                                                            </svg>
                                                            Delete
                                                        </button>
                                                    </div>
                                                </div>
                                            </transition>
                                        </div>
                                    </div>
                                    <div
                                        class="flex items-center justify-between mt-4"
                                    >
                                        <div class="flex items-center gap-2">
                                            <span class="text-xs text-slate-400"
                                                >Created by</span
                                            >
                                            <span
                                                class="text-sm font-medium text-slate-700"
                                            >
                                                {{
                                                    task.created_by
                                                        ?.full_name || "Unknown"
                                                }}
                                            </span>
                                        </div>
                                        <span
                                            :class="[
                                                'px-3 py-1.5 text-xs font-semibold rounded-xl capitalize whitespace-nowrap',
                                                getPriorityColor(task.priority),
                                            ]"
                                        >
                                            {{ task.priority }}
                                        </span>
                                    </div>
                                </Link>

                                <div class="grid grid-cols-2 gap-3 mb-5">
                                    <div class="bg-slate-50 rounded-xl p-3">
                                        <div class="flex items-center gap-2.5">
                                            <div
                                                class="w-8 h-8 bg-white rounded-lg flex items-center justify-center shadow-sm"
                                            >
                                                <svg
                                                    class="w-4 h-4 text-slate-500"
                                                    fill="none"
                                                    stroke="currentColor"
                                                    viewBox="0 0 24 24"
                                                >
                                                    <path
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"
                                                    />
                                                </svg>
                                            </div>
                                            <div>
                                                <p
                                                    class="text-xs text-slate-400 mb-0.5"
                                                >
                                                    Hours
                                                </p>
                                                <p
                                                    class="text-base font-semibold text-slate-800"
                                                >
                                                    {{
                                                        formatHours(
                                                            task.estimated_hours,
                                                        )
                                                    }}
                                                </p>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="bg-slate-50 rounded-xl p-3">
                                        <div class="flex items-center gap-2.5">
                                            <div
                                                class="w-8 h-8 bg-white rounded-lg flex items-center justify-center shadow-sm"
                                            >
                                                <svg
                                                    class="w-4 h-4 text-slate-500"
                                                    fill="none"
                                                    stroke="currentColor"
                                                    viewBox="0 0 24 24"
                                                >
                                                    <path
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"
                                                    />
                                                </svg>
                                            </div>
                                            <div>
                                                <p
                                                    class="text-xs text-slate-400 mb-0.5"
                                                >
                                                    Status
                                                </p>
                                                <Listbox
                                                    @update:model-value="
                                                        (newStatus) =>
                                                            updateStatus(
                                                                task.id,
                                                                newStatus,
                                                            )
                                                    "
                                                >
                                                    <ListboxButton
                                                        :class="[
                                                            'text-xs font-semibold px-2.5 py-1 rounded-lg inline-block capitalize cursor-pointer hover:ring-2 hover:ring-slate-300 transition-all',
                                                            getStatusColor(
                                                                task.status,
                                                            ),
                                                        ]"
                                                    >
                                                        {{
                                                            task.status.replace(
                                                                "_",
                                                                " ",
                                                            )
                                                        }}
                                                    </ListboxButton>
                                                    <transition
                                                        enter-active-class="transition duration-100 ease-out"
                                                        enter-from-class="transform scale-95 opacity-0"
                                                        enter-to-class="transform scale-100 opacity-100"
                                                        leave-active-class="transition duration-75 ease-in"
                                                        leave-from-class="transform scale-100 opacity-100"
                                                        leave-to-class="transform scale-95 opacity-0"
                                                    >
                                                        <ListboxOptions
                                                            class="absolute z-[60] mt-1 bg-white border border-slate-200 rounded-xl shadow-xl py-1 focus:outline-none min-w-[120px]"
                                                        >
                                                            <ListboxOption
                                                                v-for="opt in statusOptions"
                                                                :key="opt.value"
                                                                :value="
                                                                    opt.value
                                                                "
                                                                v-slot="{
                                                                    active,
                                                                    selected,
                                                                }"
                                                            >
                                                                <li
                                                                    :class="[
                                                                        'px-3 py-2 text-xs cursor-pointer flex items-center justify-between',
                                                                        active
                                                                            ? 'bg-slate-50 text-slate-900'
                                                                            : 'text-slate-600',
                                                                    ]"
                                                                >
                                                                    <span
                                                                        :class="[
                                                                            selected
                                                                                ? 'font-bold'
                                                                                : '',
                                                                        ]"
                                                                        >{{
                                                                            opt.label
                                                                        }}</span
                                                                    >
                                                                    <div
                                                                        v-if="
                                                                            selected
                                                                        "
                                                                        class="w-1.5 h-1.5 rounded-full bg-slate-900"
                                                                    ></div>
                                                                </li>
                                                            </ListboxOption>
                                                        </ListboxOptions>
                                                    </transition>
                                                </Listbox>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="bg-slate-50 rounded-xl p-3">
                                        <div class="flex items-center gap-2.5">
                                            <div
                                                class="w-8 h-8 bg-white rounded-lg flex items-center justify-center shadow-sm"
                                            >
                                                <svg
                                                    class="w-4 h-4 text-slate-500"
                                                    fill="none"
                                                    stroke="currentColor"
                                                    viewBox="0 0 24 24"
                                                >
                                                    <path
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"
                                                    />
                                                </svg>
                                            </div>
                                            <div>
                                                <p
                                                    class="text-xs text-slate-400 mb-0.5"
                                                >
                                                    Start
                                                </p>
                                                <p
                                                    class="text-sm font-medium text-slate-700"
                                                >
                                                    {{
                                                        formatDate(
                                                            task.start_date,
                                                        )
                                                    }}
                                                </p>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="bg-slate-50 rounded-xl p-3">
                                        <div class="flex items-center gap-2.5">
                                            <div
                                                class="w-8 h-8 bg-white rounded-lg flex items-center justify-center shadow-sm"
                                            >
                                                <svg
                                                    class="w-4 h-4 text-slate-500"
                                                    fill="none"
                                                    stroke="currentColor"
                                                    viewBox="0 0 24 24"
                                                >
                                                    <path
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"
                                                    />
                                                </svg>
                                            </div>
                                            <div>
                                                <p
                                                    class="text-xs text-slate-400 mb-0.5"
                                                >
                                                    End
                                                </p>
                                                <p
                                                    class="text-sm font-medium text-slate-700"
                                                >
                                                    {{
                                                        formatDate(
                                                            task.end_date,
                                                        )
                                                    }}
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div
                                    class="pt-4 border-t border-slate-100 mt-auto"
                                >
                                    <div
                                        class="flex items-center justify-between"
                                    >
                                        <div class="flex items-center gap-2">
                                            <span
                                                class="text-xs font-medium text-slate-400"
                                                >Collaborators</span
                                            >
                                            <span
                                                class="text-xs bg-slate-100 text-slate-600 px-3 py-2 rounded-full"
                                            >
                                                {{
                                                    task.assigned_users
                                                        ?.length || 0
                                                }}
                                            </span>
                                        </div>
                                        <div class="flex -space-x-2">
                                            <div
                                                v-for="(collab, index) in (
                                                    task.assigned_users || []
                                                ).slice(0, 4)"
                                                :key="index"
                                                :class="[
                                                    'w-8 h-8 rounded-xl border-2 border-white flex items-center justify-center text-xs font-medium shadow-sm',
                                                    getAvatarColor(
                                                        collab.full_name,
                                                    ),
                                                ]"
                                                :title="collab.full_name"
                                            >
                                                {{
                                                    getInitial(collab.full_name)
                                                }}
                                            </div>
                                            <div
                                                v-if="
                                                    (task.assigned_users
                                                        ?.length || 0) > 4
                                                "
                                                class="w-8 h-8 rounded-xl bg-slate-100 border-2 border-white flex items-center justify-center text-xs font-medium text-slate-600 shadow-sm"
                                            >
                                                +{{
                                                    task.assigned_users.length -
                                                    4
                                                }}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="custom-swiper-pagination"></div>
            </div>
        </div>

        <div
            v-if="props.tasks.length === 0"
            class="py-12 text-center bg-white rounded-2xl border border-slate-200 mt-6"
        >
            <div
                class="w-20 h-20 bg-slate-50 rounded-2xl flex items-center justify-center mx-auto mb-4"
            >
                <svg
                    class="w-10 h-10 text-slate-300"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="1.5"
                        d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"
                    />
                </svg>
            </div>
            <h3 class="text-lg font-semibold text-slate-900 mb-2">
                No tasks found
            </h3>
            <p class="text-sm text-slate-400">
                Try adjusting your search or filters to find what you're looking
                for
            </p>
        </div>
    </AppSidebar>
</template>

<style scoped>
.swiper-container {
    position: relative;
    width: 100%;
}

.task-swiper {
    position: relative;
    overflow: hidden;
    height: auto;
    padding: 0 40px 50px;
}

.swiper-wrapper {
    height: auto;
}

.swiper-slide {
    height: auto;
}

.custom-swiper-pagination {
    display: flex;
    justify-content: center;
    gap: 8px;
    margin-top: 24px;
    z-index: 10;
}

:deep(.custom-swiper-pagination .swiper-pagination-bullet) {
    width: 10px;
    height: 10px;
    background: #cbd5e1;
    opacity: 0.7;
    border-radius: 50%;
    cursor: pointer;
    transition: all 0.3s ease;
    margin: 0 !important;
    display: inline-block;
}

:deep(.custom-swiper-pagination .swiper-pagination-bullet-active) {
    background: #334155;
    opacity: 1;
    transform: scale(1.2);
    width: 12px;
    height: 12px;
}

:deep(.custom-swiper-pagination .swiper-pagination-bullet:hover) {
    opacity: 1;
    background: #64748b;
}

.line-clamp-2 {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

select {
    background-image: none;
}

.group:hover {
    transform: translateY(-2px);
}

::-webkit-scrollbar {
    width: 8px;
    height: 8px;
}

::-webkit-scrollbar-track {
    background: #f1f5f9;
    border-radius: 10px;
}

::-webkit-scrollbar-thumb {
    background: #cbd5e1;
    border-radius: 10px;
}

::-webkit-scrollbar-thumb:hover {
    background: #94a3b8;
}
</style>
