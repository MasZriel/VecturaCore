<script setup>
import { Head, Link, router, usePage } from "@inertiajs/vue3";
import AppSidebar from "@/Components/AppSidebar.vue";
import { computed, ref } from "vue";
import {
    Combobox,
    ComboboxInput,
    ComboboxOption,
    ComboboxOptions,
    Listbox,
    ListboxButton,
    ListboxOptions,
    ListboxOption,
} from "@headlessui/vue";

const page = usePage();
const props = defineProps({
    project: Object,
    users: Array,
});

const openAddMembers = ref(false);
const title = page.props?.project?.project_name;
const permissions = computed(() => page.props?.auth?.permissions ?? {});
const query = ref("");

const selectedUsers = ref([]);
const selectedTasks = ref([]);
const showAllTasks = ref(false);

const viewTasks = computed(() => {
    const tasks = [...props.project.tasks].sort((a, b) => new Date(b.updated_at) - new Date(a.updated_at));
    return showAllTasks.value
        ? tasks
        : tasks.slice(0, 5);
});

const filteredUsers = computed(() => {
    return query.value === ""
        ? props.users
        : props.users.filter((user) =>
              user.username.toLowerCase().includes(query.value.toLowerCase()),
          );
});

const addMember = () => {
    if (selectedUsers.value.length === 0 || selectedTasks.value.length === 0)
        return;

    selectedTasks.value.forEach((task) => {
        selectedUsers.value.forEach((user) => {
            router.post(
                route("tasks.addMember", {
                    role: permissions.value.can_manage_users
                        ? "admin"
                        : "manager",
                    tasks: task.id,
                }),
                {
                    user_id: user.id,
                },
                {
                    preserveState: true,
                    onSuccess: () => {
                        if (
                            task ===
                                selectedTasks.value[
                                    selectedTasks.value.length - 1
                                ] &&
                            user ===
                                selectedUsers.value[
                                    selectedUsers.value.length - 1
                                ]
                        ) {
                            selectedUsers.value = [];
                            selectedTasks.value = [];
                            openAddMembers.value = false;
                        }
                    },
                },
            );
        });
    });
};

const removeSelectedUser = (userToRemove) => {
    selectedUsers.value = selectedUsers.value.filter(
        (user) => user.id !== userToRemove.id,
    );
};

const removeSelectedTask = (taskToRemove) => {
    selectedTasks.value = selectedTasks.value.filter(
        (task) => task.id !== taskToRemove.id,
    );
};

const badgesRole = (roles) => {
    const rolesMap = {
        project_manager: {
            bg: "bg-emerald-100",
        },
        staff: {
            bg: "bg-sky-100",
        },
    };
    return (
        rolesMap[roles] || {
            bg: "bg-black",
        }
    );
};

const getStatusBadge = (status) => {
    const statusMap = {
        active: {
            bg: "bg-emerald-100",
            text: "text-emerald-800",
            icon: "M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z",
            label: "Active",
            dot: "bg-emerald-700",
        },
        pending: {
            bg: "bg-amber-100",
            text: "text-amber-800",
            icon: "M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z",
            label: "Pending",
            dot: "bg-amber-700",
        },
        completed: {
            bg: "bg-sky-100",
            text: "text-sky-800",
            icon: "M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z",
            label: "Completed",
            dot: "bg-sky-700",
        },
        on_hold: {
            bg: "bg-slate-100",
            text: "text-slate-800",
            icon: "M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z",
            label: "On Hold",
            dot: "bg-slate-700",
        },
        cancelled: {
            bg: "bg-rose-100",
            text: "text-rose-800",
            icon: "M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z",
            label: "Cancelled",
            dot: "bg-rose-700",
        },
    };
    return (
        statusMap[status] || {
            bg: "bg-slate-100",
            text: "text-slate-800",
            icon: "M5 12h.01M12 12h.01M19 12h.01M6 12a1 1 0 11-2 0 1 1 0 012 0zm7 0a1 1 0 11-2 0 1 1 0 012 0zm7 0a1 1 0 11-2 0 1 1 0 012 0z",
            label: status || "Unknown",
            dot: "bg-slate-700",
        }
    );
};

const formatDate = (date) => {
    if (!date) return "-";
    return new Date(date).toLocaleDateString("us-US", {
        day: "numeric",
        month: "long",
        year: "numeric",
    });
};

const calculateProgress = () => {
    if (!props.project?.start_date || !props.project?.end_date) return 0;

    const start = new Date(props.project.start_date);
    const end = new Date(props.project.end_date);
    const now = new Date();

    if (now < start) return 0;
    if (now > end) return 100;

    const total = end - start;
    const elapsed = now - start;
    return Math.round((elapsed / total) * 100);
};

const projectProgress = computed(() => calculateProgress());

const getProgressColor = (progress) => {
    if (progress < 30) return "bg-blue-500";
    if (progress < 70) return "bg-yellow-500";
    return "bg-green-500";
};

const getTaskStatusBadge = (status) => {
    const statusMap = {
        to_do: { 
            bg: "bg-slate-100", 
            text: "text-slate-700", 
            label: "To Do" 
        },
        in_progress: {
            bg: "bg-sky-100",
            text: "text-sky-700",
            label: "In Progress",
        },
        in_review: {
            bg: "bg-rose-100",
            text: "text-rose-700",
            label: "In Review",
        },
        done: { 
            bg: "bg-emerald-100", 
            text: "text-emerald-700", 
            label: "Done" 
        },
    };
    return statusMap[status] || statusMap.to_do;
};

const removeMember = (member) => {
    if (!confirm('Are you sure delete this member?')) return;

    props.project.tasks.forEach((task) => {
        if (task.assigned_users?.some((user) => user.id === member.id)) {
            router.delete(
                route('tasks.removeMember', {
                    role: permissions.value.can_manage_users ? 'admin' : 'manager',
                    tasks: task.id,
                }),
                {
                    data: { user_id: member.id },
                    preserveState: true,
                    preserveScroll: true,
                }
            );
        }
    });
};

const uniqueMembers = computed(() => {
    const allMembers = props.project.tasks.flatMap(
        (task) => task.assigned_users || [],
    );
    const show = new Set();
    return allMembers.filter((member) => {
        if (show.has(member.id)) return false;
        show.add(member.id);
        return true;
    });
});

const totalMember = computed(() => uniqueMembers.value.length);

const sortedTasks = computed(() => {
    return [...props.project.tasks].sort((a, b) => {
        return new Date(a.start_date) - new Date(b.start_date);
    });
});
</script>

<template>
    <Head :title="title" />
    <AppSidebar>
        <div class="max-w-7xl mx-auto py-6 sm:px-6 lg:px-8">
            <div class="bg-white shadow overflow-hidden sm:rounded-lg mb-6">
                <div
                    class="px-6 py-5 border-b border-gray-200 sm:flex sm:items-center sm:justify-between"
                >
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <div
                                    class="h-12 w-12 rounded-lg bg-indigo-100 flex items-center justify-center"
                                >
                                    <svg
                                        class="h-6 w-6 text-indigo-600"
                                        fill="none"
                                        stroke="currentColor"
                                        viewBox="0 0 24 24"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"
                                        />
                                    </svg>
                                </div>
                            </div>
                            <div class="ml-4">
                                <h1
                                    class="text-2xl font-bold capitalize text-gray-900 truncate"
                                >
                                    {{ project.project_name }}
                                </h1>
                                <p class="text-sm text-gray-500">
                                    CODE: {{ project.project_code }}
                                </p>
                            </div>
                        </div>
                    </div>
                    <div class="mt-4 flex sm:mt-0 sm:ml-4 space-x-3">
                        <div class="flex items-center capitalize">
                            <span
                                class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium"
                                :class="[
                                    getStatusBadge(project.status).bg,
                                    getStatusBadge(project.status).text,
                                ]"
                            >
                                <span
                                    class="mr-1.5 h-2 w-2 rounded-full"
                                    :class="getStatusBadge(project.status).dot"
                                ></span>
                                {{ getStatusBadge(project.status).label }}
                            </span>
                        </div>
                    </div>
                </div>

                <div
                    class="grid grid-cols-1 sm:grid-cols-4 gap-4 p-6 bg-gray-50"
                >
                    <div class="bg-white rounded-lg p-4 shadow-sm">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <div
                                    class="h-10 w-10 rounded-lg bg-blue-100 flex items-center justify-center"
                                >
                                    <svg
                                        class="h-5 w-5 text-blue-600"
                                        fill="none"
                                        stroke="currentColor"
                                        viewBox="0 0 24 24"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"
                                        />
                                    </svg>
                                </div>
                            </div>
                            <div class="ml-3">
                                <p class="text-sm text-gray-500">
                                    Team Members
                                </p>
                                <span>{{ totalMember }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-lg p-4 shadow-sm">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <div
                                    class="h-10 w-10 rounded-lg bg-green-100 flex items-center justify-center"
                                >
                                    <svg
                                        class="h-5 w-5 text-green-600"
                                        fill="none"
                                        stroke="currentColor"
                                        viewBox="0 0 24 24"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"
                                        />
                                    </svg>
                                </div>
                            </div>
                            <div class="ml-3">
                                <p class="text-sm text-gray-500">Total Tasks</p>
                                <p>{{ project.tasks.length }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-lg p-4 shadow-sm">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <div
                                    class="h-10 w-10 rounded-lg bg-purple-100 flex items-center justify-center"
                                >
                                    <svg
                                        class="h-5 w-5 text-purple-600"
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
                            </div>
                            <div class="ml-3">
                                <p class="text-sm text-gray-500">Start Date</p>
                                <p class="text-sm font-semibold text-gray-900">
                                    {{ formatDate(project.start_date) }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-lg p-4 shadow-sm">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <div
                                    class="h-10 w-10 rounded-lg bg-orange-100 flex items-center justify-center"
                                >
                                    <svg
                                        class="h-5 w-5 text-orange-600"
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
                            </div>
                            <div class="ml-3">
                                <p class="text-sm text-gray-500">End Date</p>
                                <p class="text-sm font-semibold text-gray-900">
                                    {{ formatDate(project.end_date) }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="px-6 py-4 border-t border-gray-200">
                    <div class="flex items-center justify-between mb-2">
                        <h3 class="text-sm font-medium text-gray-700">
                            Project Progress
                        </h3>
                        <span class="text-sm font-medium text-gray-900"
                            >{{ projectProgress }}%</span
                        >
                    </div>
                    <div class="w-full bg-gray-200 rounded-full h-2.5">
                        <div
                            class="h-2.5 rounded-full transition-all duration-500"
                            :class="getProgressColor(projectProgress)"
                            :style="{ width: projectProgress + '%' }"
                        ></div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="lg:col-span-2 space-y-6">
                    <div class="bg-white shadow overflow-hidden sm:rounded-lg">
                        <div class="px-6 py-4 border-b border-gray-200">
                            <h3 class="text-lg font-medium text-gray-900">
                                Description
                            </h3>
                        </div>
                        <div class="px-6 py-4">
                            <p class="text-gray-700 whitespace-pre-wrap">
                                {{
                                    project.description ||
                                    "No description provided"
                                }}
                            </p>
                        </div>
                    </div>

                    <div class="bg-white shadow overflow-hidden sm:rounded-lg">
                        <div
                            class="px-6 py-4 border-b border-gray-200 flex justify-between items-center"
                        >
                            <h3 class="text-lg font-medium text-gray-900">
                                Recent Tasks
                            </h3>
                        </div>
                        <div class="divide-y divide-gray-200">
                            <div
                                v-for="task in viewTasks"
                                :key="task.id"
                                class="px-6 py-4 hover:bg-gray-50 transition-colors duration-150"
                            >
                                <div class="flex items-center justify-between">
                                    <span>{{ task.task_name }}</span>
                                    <div class="flex items-center capitalize">
                                        <span
                                            :class="[
                                                getTaskStatusBadge(task.status)
                                                    .bg,
                                                getTaskStatusBadge(task.status)
                                                    .text,
                                            ]"
                                            class="rounded-lg px-4 border-2"
                                            >{{
                                                task.status.replace("_", " ")
                                            }}</span
                                        >
                                    </div>
                                </div>
                            </div>
                            <div
                                v-if="project.tasks.length > 5"
                                class="px-6 py-3 text-center"
                            >
                                <button
                                    @click="showAllTasks = !showAllTasks"
                                    type="button"
                                    class="text-sm text-indigo-600 hover:text-indigo-500"
                                >
                                    View All
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white shadow overflow-hidden sm:rounded-lg">
                        <div class="px-6 py-4 border-b border-gray-200">
                            <h3 class="text-lg font-medium text-gray-900">
                                Project Execution Roadmap
                            </h3>
                        </div>
                        <div class="px-6 py-4">
                            <div class="relative">
                                <div
                                    class="absolute left-4 top-0 bottom-0 w-0.5 bg-gray-200"
                                ></div>
                                <div class="space-y-6">
                                    <div class="relative flex items-start">
                                        <div class="absolute left-0 mt-1">
                                            <div
                                                class="h-8 w-8 rounded-full bg-green-100 flex items-center justify-center border-2 border-white ring-4 ring-gray-50"
                                            >
                                                <svg
                                                    class="h-4 w-4 text-green-600"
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
                                            </div>
                                        </div>
                                        <div class="ml-12">
                                            <p
                                                class="text-sm font-bold text-indigo-700"
                                            >
                                                Project Kickoff
                                            </p>
                                            <p class="text-xs text-gray-500 font-medium">
                                                {{
                                                    formatDate(
                                                        project.start_date,
                                                    )
                                                }}
                                            </p>
                                        </div>
                                    </div>

                                    <div v-for="task in sortedTasks" :key="task.id" class="relative flex items-start">
                                        <div class="absolute left-0 mt-1">
                                            <div
                                                class="h-8 w-8 rounded-full flex items-center justify-center border-2 border-white ring-4 ring-gray-50"
                                                :class="[
                                                    task.status === 'done' ? 'bg-emerald-100' : 
                                                    task.status === 'in_progress' ? 'bg-blue-100 animate-pulse' : 
                                                    task.status === 'in_review' ? 'bg-amber-100' : 'bg-slate-100'
                                                ]"
                                            >
                                                <svg
                                                    class="h-4 w-4"
                                                    :class="[
                                                        task.status === 'done' ? 'text-emerald-600' : 
                                                        task.status === 'in_progress' ? 'text-blue-600' : 
                                                        task.status === 'in_review' ? 'text-amber-600' : 'text-slate-400'
                                                    ]"
                                                    fill="none"
                                                    stroke="currentColor"
                                                    viewBox="0 0 24 24"
                                                >
                                                    <path v-if="task.status === 'done'"
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M5 13l4 4L19 7"
                                                    />
                                                    <path v-else-if="task.status === 'in_progress'"
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"
                                                    />
                                                    <path v-else-if="task.status === 'in_review'"
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"
                                                    />
                                                    <path v-else
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"
                                                    />
                                                </svg>
                                            </div>
                                        </div>
                                        <div class="ml-12">
                                            <div class="flex items-center gap-2">
                                                <p class="text-sm font-semibold text-gray-900 capitalize">
                                                    {{ task.task_name }}
                                                </p>
                                                <span :class="[
                                                    getTaskStatusBadge(task.status).bg,
                                                    getTaskStatusBadge(task.status).text,
                                                ]" class="text-[10px] px-2 py-0.5 rounded-full font-bold uppercase tracking-wider">
                                                    {{ task.status.replace('_', ' ') }}
                                                </span>
                                            </div>
                                            <p class="text-xs text-gray-500">
                                                {{ formatDate(task.start_date) }} - {{ formatDate(task.end_date) }}
                                            </p>
                                        </div>
                                    </div>

                                    <div class="relative flex items-start">
                                        <div class="absolute left-0 mt-1">
                                            <div
                                                class="h-8 w-8 rounded-full bg-orange-100 flex items-center justify-center border-2 border-white ring-4 ring-gray-50"
                                            >
                                                <svg
                                                    class="h-4 w-4 text-orange-600"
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
                                        </div>
                                        <div class="ml-12">
                                            <p
                                                class="text-sm font-bold text-orange-700"
                                            >
                                                Project Final Deadline
                                            </p>
                                            <p class="text-xs text-gray-500 font-medium">
                                                {{
                                                    formatDate(project.end_date)
                                                }}
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="space-y-6">
                    <div class="bg-white shadow overflow-hidden sm:rounded-lg">
                        <div class="px-6 py-4 border-b border-gray-200">
                            <h3 class="text-lg font-medium text-gray-900">
                                Project Owner
                            </h3>
                        </div>
                        <div class="px-6 py-4">
                            <div class="flex items-center">
                                <div class="flex-shrink-0">
                                    <div
                                        class="h-12 w-12 rounded-full bg-indigo-100 flex items-center justify-center overflow-hidden"
                                    >
                                        <img
                                            v-if="project.created_by?.image && project.created_by?.image !== 'user.png'"
                                            :src="project.created_by.image.startsWith('http') ? project.created_by.image : '/storage/' + project.created_by.image"
                                            :alt="project.created_by.username"
                                            class="h-full w-full object-cover"
                                        />
                                        <span
                                            v-else
                                            class="text-lg font-medium text-indigo-600 uppercase"
                                        >
                                            {{
                                                project.created_by?.username?.charAt(
                                                    0,
                                                ) || "?"
                                            }}
                                        </span>
                                    </div>
                                </div>
                                <div class="ml-4">
                                    <p
                                        class="text-sm font-medium text-gray-900 capitalize"
                                    >
                                        {{
                                            project.created_by?.username ||
                                            "Unknown"
                                        }}
                                    </p>
                                    <p class="text-xs text-gray-500 capitalize">
                                        {{
                                            project.created_by?.active_roles?.[0].role_name.replace(
                                                "_",
                                                " ",
                                            ) || "No Role"
                                        }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white shadow overflow-hidden sm:rounded-lg">
                        <div class="px-6 py-4 border-b border-gray-200">
                            <h3 class="text-lg font-medium text-gray-900">
                                Team Members
                            </h3>
                        </div>
                        <div class="px-6 py-4">
                            <div
                                v-for="member in uniqueMembers"
                                :key="member.id"
                                class="flex items-center py-1 justify-between capitalize"
                            >
                                <div class="flex items-center gap-4">
                                    <div
                                        class="inline-flex items-center justify-center w-8 h-8 rounded-full text-xs font-bold uppercase overflow-hidden"
                                        :class="
                                            badgesRole(
                                                member.active_roles?.[0]
                                                    ?.role_name,
                                            ).bg
                                        "
                                    >
                                        <img
                                            v-if="member.image && member.image !== 'user.png'"
                                            :src="member.image.startsWith('http') ? member.image : '/storage/' + member.image"
                                            :alt="member.full_name"
                                            class="h-full w-full object-cover"
                                        />
                                        <template v-else>
                                            {{ member.full_name?.charAt(0) }}
                                        </template>
                                    </div>
                                    {{ member.full_name }}
                                </div>

                                <button
                                    v-if="permissions.can_manage_projects"
                                    @click="removeMember(member)"
                                    type="button"
                                >
                                    <svg
                                        class="h-4"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        xmlns="http://www.w3.org/2000/svg"
                                    >
                                        <path
                                            d="M8 12H16M22 12C22 17.5228 17.5228 22 12 22C6.47715 22 2 17.5228 2 12C2 6.47715 6.47715 2 12 2C17.5228 2 22 6.47715 22 12Z"
                                            stroke="currentColor"
                                            stroke-width="2"
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                        />
                                    </svg>
                                </button>
                            </div>
                            <button
                                v-if="permissions.can_manage_projects"
                                @click="openAddMembers = !openAddMembers"
                                class="mt-4 w-full inline-flex justify-center items-center px-4 py-2 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500"
                            >
                                <svg
                                    class="-ml-1 mr-2 h-4 w-4 text-gray-500"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"
                                    />
                                </svg>
                                Add Member
                            </button>

                            <transition
                                enter-active-class="transition duration-200 ease-out"
                                enter-from-class="opacity-0 scale-95"
                                enter-to-class="opacity-100 scale-100"
                                leave-active-class="transition duration-150 ease-in"
                                leave-from-class="opacity-100 scale-100"
                                leave-to-class="opacity-0 scale-95"
                            >
                                <div
                                    v-if="openAddMembers"
                                    class="fixed inset-0 z-40 flex items-center justify-center p-4"
                                    aria-labelledby="modal-title"
                                    role="dialog"
                                    aria-modal="true"
                                >
                                    <div
                                        class="absolute inset-0 bg-gray-900/60 backdrop-blur-sm"
                                        @click="openAddMembers = false"
                                        aria-hidden="true"
                                    ></div>

                                    <div
                                        class="relative w-full max-w-md bg-white rounded-2xl shadow-2xl overflow-hidden"
                                    >
                                        <div
                                            class="h-1 w-full bg-indigo-600"
                                        ></div>

                                        <div class="px-6 pt-5 pb-4">
                                            <div
                                                class="flex items-start justify-between"
                                            >
                                                <div>
                                                    <h3
                                                        class="text-lg font-semibold text-gray-900"
                                                        id="modal-title"
                                                    >
                                                        Add Team Members
                                                    </h3>
                                                    <p
                                                        class="mt-0.5 text-sm text-gray-500"
                                                    >
                                                        Assign users to one or
                                                        more tasks in this
                                                        project.
                                                    </p>
                                                </div>
                                                <button
                                                    @click="
                                                        openAddMembers = false
                                                    "
                                                    type="button"
                                                    class="ml-4 mt-0.5 rounded-lg p-1.5 text-gray-400 hover:text-gray-600 hover:bg-gray-100 transition-colors focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                                >
                                                    <svg
                                                        class="h-5 w-5"
                                                        fill="none"
                                                        viewBox="0 0 24 24"
                                                        stroke="currentColor"
                                                        stroke-width="2"
                                                    >
                                                        <path
                                                            stroke-linecap="round"
                                                            stroke-linejoin="round"
                                                            d="M6 18L18 6M6 6l12 12"
                                                        />
                                                    </svg>
                                                </button>
                                            </div>
                                        </div>

                                        <div
                                            class="border-t border-gray-100"
                                        ></div>

                                        <div class="px-6 py-5 space-y-5">
                                            <div>
                                                <label
                                                    class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1.5"
                                                >
                                                    Tasks
                                                </label>
                                                <Listbox
                                                    v-model="selectedTasks"
                                                    multiple
                                                >
                                                    <div class="relative">
                                                        <ListboxButton
                                                            class="relative w-full min-h-[42px] border border-gray-200 rounded-xl px-3 py-2 text-left bg-gray-50 hover:bg-white hover:border-indigo-300 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-all"
                                                        >
                                                            <div
                                                                class="flex flex-wrap gap-1.5 pr-6"
                                                            >
                                                                <template
                                                                    v-if="
                                                                        selectedTasks.length >
                                                                        0
                                                                    "
                                                                >
                                                                    <span
                                                                        v-for="task in selectedTasks"
                                                                        :key="
                                                                            task.id
                                                                        "
                                                                        class="inline-flex items-center gap-1 pl-2.5 pr-1.5 py-0.5 bg-indigo-50 border border-indigo-200 text-indigo-700 rounded-lg text-xs font-medium"
                                                                    >
                                                                        {{
                                                                            task.task_name
                                                                        }}
                                                                        <span
                                                                            @click.stop="
                                                                                removeSelectedTask(
                                                                                    task,
                                                                                )
                                                                            "
                                                                            class="flex items-center justify-center w-4 h-4 rounded-full hover:bg-indigo-200 text-indigo-500 hover:text-indigo-800 cursor-pointer transition-colors"
                                                                        >
                                                                            <svg
                                                                                class="h-2.5 w-2.5"
                                                                                fill="none"
                                                                                viewBox="0 0 24 24"
                                                                                stroke="currentColor"
                                                                                stroke-width="3"
                                                                            >
                                                                                <path
                                                                                    stroke-linecap="round"
                                                                                    stroke-linejoin="round"
                                                                                    d="M6 18L18 6M6 6l12 12"
                                                                                />
                                                                            </svg>
                                                                        </span>
                                                                    </span>
                                                                </template>
                                                                <span
                                                                    v-else
                                                                    class="text-sm text-gray-400 py-0.5"
                                                                    >Select
                                                                    tasks...</span
                                                                >
                                                            </div>
                                                            <span
                                                                class="absolute inset-y-0 right-0 flex items-center pr-2.5 pointer-events-none"
                                                            >
                                                                <svg
                                                                    class="h-4 w-4 text-gray-400"
                                                                    viewBox="0 0 20 20"
                                                                    fill="currentColor"
                                                                >
                                                                    <path
                                                                        fill-rule="evenodd"
                                                                        d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"
                                                                        clip-rule="evenodd"
                                                                    />
                                                                </svg>
                                                            </span>
                                                        </ListboxButton>

                                                        <transition
                                                            enter-active-class="transition duration-100 ease-out"
                                                            enter-from-class="opacity-0 -translate-y-1"
                                                            enter-to-class="opacity-100 translate-y-0"
                                                            leave-active-class="transition duration-75 ease-in"
                                                            leave-from-class="opacity-100"
                                                            leave-to-class="opacity-0"
                                                        >
                                                            <ListboxOptions
                                                                class="absolute z-20 mt-1.5 w-full bg-white border border-gray-200 shadow-xl max-h-52 rounded-xl py-1.5 text-sm overflow-auto focus:outline-none"
                                                            >
                                                                <ListboxOption
                                                                    v-for="task in project.tasks"
                                                                    :key="
                                                                        task.id
                                                                    "
                                                                    :value="
                                                                        task
                                                                    "
                                                                    v-slot="{
                                                                        active,
                                                                        selected,
                                                                    }"
                                                                >
                                                                    <li
                                                                        :class="[
                                                                            'flex items-center justify-between cursor-pointer select-none px-3 py-2 mx-1.5 rounded-lg transition-colors',
                                                                            active
                                                                                ? 'bg-indigo-50 text-indigo-900'
                                                                                : 'text-gray-700',
                                                                        ]"
                                                                    >
                                                                        <span
                                                                            :class="
                                                                                selected
                                                                                    ? 'font-medium'
                                                                                    : ''
                                                                            "
                                                                            >{{
                                                                                task.task_name
                                                                            }}</span
                                                                        >
                                                                        <span
                                                                            v-if="
                                                                                selected
                                                                            "
                                                                            class="text-indigo-500 flex-shrink-0"
                                                                        >
                                                                            <svg
                                                                                class="h-4 w-4"
                                                                                viewBox="0 0 20 20"
                                                                                fill="currentColor"
                                                                            >
                                                                                <path
                                                                                    fill-rule="evenodd"
                                                                                    d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"
                                                                                    clip-rule="evenodd"
                                                                                />
                                                                            </svg>
                                                                        </span>
                                                                    </li>
                                                                </ListboxOption>
                                                            </ListboxOptions>
                                                        </transition>
                                                    </div>
                                                </Listbox>
                                            </div>

                                            <div>
                                                <label
                                                    class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1.5"
                                                >
                                                    Members
                                                </label>
                                                <Combobox
                                                    v-model="selectedUsers"
                                                    multiple
                                                >
                                                    <div class="relative">
                                                        <div
                                                            class="flex flex-wrap items-center gap-1.5 min-h-[42px] w-full border border-gray-200 rounded-xl px-3 py-2 bg-gray-50 hover:bg-white hover:border-indigo-300 focus-within:bg-white focus-within:border-indigo-500 focus-within:ring-2 focus-within:ring-indigo-500 transition-all"
                                                        >
                                                            <span
                                                                v-for="user in selectedUsers"
                                                                :key="user.id"
                                                                class="inline-flex items-center gap-1 pl-2 pr-1.5 py-0.5 bg-indigo-50 border border-indigo-200 text-indigo-700 rounded-lg text-xs font-medium flex-shrink-0"
                                                            >
                                                                <span
                                                                    class="inline-flex items-center justify-center w-4 h-4 rounded-full bg-indigo-200 text-indigo-700 text-xs font-bold uppercase flex-shrink-0"
                                                                >
                                                                    {{
                                                                        user.username?.charAt(
                                                                            0,
                                                                        )
                                                                    }}
                                                                </span>
                                                                {{
                                                                    user.username
                                                                }}
                                                                <span
                                                                    @click.stop="
                                                                        removeSelectedUser(
                                                                            user,
                                                                        )
                                                                    "
                                                                    class="flex items-center justify-center w-4 h-4 rounded-full hover:bg-indigo-200 text-indigo-500 hover:text-indigo-800 cursor-pointer transition-colors"
                                                                >
                                                                    <svg
                                                                        class="h-2.5 w-2.5"
                                                                        fill="none"
                                                                        viewBox="0 0 24 24"
                                                                        stroke="currentColor"
                                                                        stroke-width="3"
                                                                    >
                                                                        <path
                                                                            stroke-linecap="round"
                                                                            stroke-linejoin="round"
                                                                            d="M6 18L18 6M6 6l12 12"
                                                                        />
                                                                    </svg>
                                                                </span>
                                                            </span>
                                                            <ComboboxInput
                                                                @change="
                                                                    query =
                                                                        $event
                                                                            .target
                                                                            .value
                                                                "
                                                                class="flex-1 min-w-[80px] bg-transparent text-sm text-gray-700 placeholder-gray-400 border-0 ring-0 focus:ring-0 focus:outline-none p-0"
                                                                placeholder="Search users..."
                                                            />
                                                        </div>

                                                        <transition
                                                            enter-active-class="transition duration-100 ease-out"
                                                            enter-from-class="opacity-0 -translate-y-1"
                                                            enter-to-class="opacity-100 translate-y-0"
                                                            leave-active-class="transition duration-75 ease-in"
                                                            leave-from-class="opacity-100"
                                                            leave-to-class="opacity-0"
                                                        >
                                                            <ComboboxOptions
                                                                class="absolute z-20 mt-1.5 w-full bg-white border border-gray-200 shadow-xl max-h-52 rounded-xl py-1.5 text-sm overflow-auto focus:outline-none"
                                                            >
                                                                <div
                                                                    v-if="
                                                                        filteredUsers.length ===
                                                                        0
                                                                    "
                                                                    class="px-4 py-3 text-sm text-gray-400 text-center"
                                                                >
                                                                    No users
                                                                    found
                                                                </div>
                                                                <ComboboxOption
                                                                    v-for="user in filteredUsers"
                                                                    :key="
                                                                        user.id
                                                                    "
                                                                    :value="
                                                                        user
                                                                    "
                                                                    v-slot="{
                                                                        active,
                                                                        selected,
                                                                    }"
                                                                >
                                                                    <li
                                                                        :class="[
                                                                            'flex items-center gap-2.5 cursor-pointer select-none px-3 py-2 mx-1.5 rounded-lg transition-colors',
                                                                            active
                                                                                ? 'bg-indigo-50 text-indigo-900'
                                                                                : 'text-gray-700',
                                                                        ]"
                                                                    >
                                                                        <span
                                                                            class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-indigo-100 text-indigo-600 text-xs font-bold uppercase flex-shrink-0"
                                                                        >
                                                                            {{
                                                                                user.username?.charAt(
                                                                                    0,
                                                                                )
                                                                            }}
                                                                        </span>
                                                                        <span
                                                                            :class="
                                                                                selected
                                                                                    ? 'font-medium flex-1'
                                                                                    : 'flex-1'
                                                                            "
                                                                            >{{
                                                                                user.username
                                                                            }}</span
                                                                        >
                                                                        <span
                                                                            v-if="
                                                                                selected
                                                                            "
                                                                            class="text-indigo-500 flex-shrink-0"
                                                                        >
                                                                            <svg
                                                                                class="h-4 w-4"
                                                                                viewBox="0 0 20 20"
                                                                                fill="currentColor"
                                                                            >
                                                                                <path
                                                                                    fill-rule="evenodd"
                                                                                    d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"
                                                                                    clip-rule="evenodd"
                                                                                />
                                                                            </svg>
                                                                        </span>
                                                                    </li>
                                                                </ComboboxOption>
                                                            </ComboboxOptions>
                                                        </transition>
                                                    </div>
                                                </Combobox>
                                            </div>
                                        </div>

                                        <div
                                            class="border-t border-gray-100"
                                        ></div>

                                        <div
                                            class="px-6 py-4 flex items-center justify-between"
                                        >
                                            <p class="text-xs text-gray-400">
                                                <span
                                                    v-if="
                                                        selectedUsers.length >
                                                            0 &&
                                                        selectedTasks.length > 0
                                                    "
                                                >
                                                    Assigning
                                                    {{ selectedUsers.length }}
                                                    user{{
                                                        selectedUsers.length > 1
                                                            ? "s"
                                                            : ""
                                                    }}
                                                    to
                                                    {{ selectedTasks.length }}
                                                    task{{
                                                        selectedTasks.length > 1
                                                            ? "s"
                                                            : ""
                                                    }}
                                                </span>
                                                <span v-else
                                                    >Select tasks and members to
                                                    continue.</span
                                                >
                                            </p>
                                            <div
                                                class="flex items-center gap-2"
                                            >
                                                <button
                                                    @click="
                                                        openAddMembers = false
                                                    "
                                                    type="button"
                                                    class="px-4 py-2 rounded-xl text-sm font-medium text-gray-600 bg-gray-100 hover:bg-gray-200 transition-colors focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-gray-400"
                                                >
                                                    Cancel
                                                </button>
                                                <button
                                                    @click="addMember"
                                                    type="button"
                                                    :disabled="
                                                        selectedUsers.length ===
                                                            0 ||
                                                        selectedTasks.length ===
                                                            0
                                                    "
                                                    :class="[
                                                        'px-4 py-2 rounded-xl text-sm font-medium text-white transition-all focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500',
                                                        selectedUsers.length >
                                                            0 &&
                                                        selectedTasks.length > 0
                                                            ? 'bg-indigo-600 hover:bg-indigo-700 shadow-sm hover:shadow-md'
                                                            : 'bg-indigo-200 cursor-not-allowed',
                                                    ]"
                                                >
                                                    Add Members
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </transition>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppSidebar>
</template>
