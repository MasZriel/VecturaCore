<script setup>
import { Head, Link, usePage } from "@inertiajs/vue3";
import AppSidebar from "@/Components/AppSidebar.vue";
import { computed } from "vue";

const page = usePage();
const props = defineProps({
    project: Object,
});

const title = page.props?.project?.project_name;
const permissions = computed(() => page.props?.auth?.permissions ?? {});

const totalMember = computed(() => {
    const total = props.project.tasks.flatMap((tasks) => tasks.assigned_users);
    return total.length;
});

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

const tasks = computed(() => [
    {
        id: 1,
        name: "Design System Setup",
        status: "done",
        assignee: "Jane Smith",
    },
    {
        id: 2,
        name: "API Integration",
        status: "in_progress",
        assignee: "John Doe",
    },
    {
        id: 3,
        name: "Frontend Development",
        status: "in_progress",
        assignee: "Mike Johnson",
    },
    { id: 4, name: "Testing", status: "to_do", assignee: "Jane Smith" },
]);

const getTaskStatusBadge = (status) => {
    const statusMap = {
        to_do: { bg: "bg-gray-100", text: "text-gray-800", label: "To Do" },
        in_progress: {
            bg: "bg-blue-100",
            text: "text-blue-800",
            label: "In Progress",
        },
        in_review: {
            bg: "bg-yellow-100",
            text: "text-yellow-800",
            label: "In Review",
        },
        done: { bg: "bg-green-100", text: "text-green-800", label: "Done" },
    };
    return statusMap[status] || statusMap.to_do;
};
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
                                    ID: {{ project.project_code }} · Created
                                    {{ formatDate(project.created_at) }}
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
                                    class="mr-1.5 h-2 w-2 rounded-full "
                                    :class="getStatusBadge(project.status).dot"
                                ></span>
                                {{ getStatusBadge(project.status).label }}
                            </span>
                        </div>
                        <button
                            class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 transition-colors duration-200"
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
                                    d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z"
                                />
                            </svg>
                            Share
                        </button>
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

                                <span>
                                    {{ totalMember }}
                                </span>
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
                                <p>
                                    {{ project.tasks.length }}
                                </p>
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
                            <Link
                                href="/tasks"
                                class="text-sm text-indigo-600 hover:text-indigo-500"
                                >View all</Link
                            >
                        </div>
                        <div class="divide-y divide-gray-200">
                            <div
                                v-for="task in tasks"
                                :key="task.id"
                                class="px-6 py-4 hover:bg-gray-50 transition-colors duration-150"
                            >
                                <div class="flex items-center justify-between">
                                    <div class="flex-1">
                                        <p
                                            class="text-sm font-medium text-gray-900"
                                        >
                                            {{ task.name }}
                                        </p>
                                        <p class="text-xs text-gray-500">
                                            Assigned to: {{ task.assignee }}
                                        </p>
                                    </div>
                                    <div class="ml-4">
                                        <span
                                            :class="[
                                                'px-2 py-1 rounded-full text-xs font-medium',
                                                getTaskStatusBadge(task.status)
                                                    .bg,
                                                getTaskStatusBadge(task.status)
                                                    .text,
                                            ]"
                                        >
                                            {{
                                                getTaskStatusBadge(task.status)
                                                    .label
                                            }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white shadow overflow-hidden sm:rounded-lg">
                        <div class="px-6 py-4 border-b border-gray-200">
                            <h3 class="text-lg font-medium text-gray-900">
                                Project Timeline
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
                                                class="h-8 w-8 rounded-full bg-green-100 flex items-center justify-center"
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
                                                class="text-sm font-medium text-gray-900"
                                            >
                                                Project Started
                                            </p>
                                            <p class="text-xs text-gray-500">
                                                {{
                                                    formatDate(
                                                        project.start_date,
                                                    )
                                                }}
                                            </p>
                                        </div>
                                    </div>
                                    <div class="relative flex items-start">
                                        <div class="absolute left-0 mt-1">
                                            <div
                                                class="h-8 w-8 rounded-full bg-blue-100 flex items-center justify-center"
                                            >
                                                <svg
                                                    class="h-4 w-4 text-blue-600"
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
                                        </div>
                                        <div class="ml-12">
                                            <p
                                                class="text-sm font-medium text-gray-900"
                                            >
                                                In Progress
                                            </p>
                                            <p class="text-xs text-gray-500">
                                                Current phase
                                            </p>
                                        </div>
                                    </div>
                                    <div class="relative flex items-start">
                                        <div class="absolute left-0 mt-1">
                                            <div
                                                class="h-8 w-8 rounded-full bg-gray-100 flex items-center justify-center"
                                            >
                                                <svg
                                                    class="h-4 w-4 text-gray-400"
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
                                                class="text-sm font-medium text-gray-900"
                                            >
                                                Target Completion
                                            </p>
                                            <p class="text-xs text-gray-500">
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
                                        class="h-12 w-12 rounded-full bg-indigo-100 flex items-center justify-center"
                                    >
                                        <span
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
                                        class="text-sm font-medium text-gray-900"
                                    >
                                        {{
                                            project.created_by?.username ||
                                            "Unknown"
                                        }}
                                    </p>
                                    <p class="text-xs text-gray-500">
                                        Project Manager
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
                            <div v-for="task in project.tasks">
                                <div
                                    v-for="member in task.assigned_users"
                                    :key="member.id"
                                >
                                    {{ member.full_name }}
                                </div>
                            </div>
                            <button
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
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppSidebar>
</template>
