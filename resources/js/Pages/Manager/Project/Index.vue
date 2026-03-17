<script setup>
import { Head, Link, usePage, router } from "@inertiajs/vue3";
import AppSidebar from "@/Components/AppSidebar.vue";
import Modal from "@/Components/Modal.vue";
import SecondaryButton from "@/Components/SecondaryButton.vue";
import DangerButton from "@/Components/DangerButton.vue";
import { computed, ref, onMounted, onUnmounted,  watch, nextTick } from "vue";

import Swiper from "swiper";
import { Navigation, Pagination, Keyboard, Grid } from "swiper/modules";
import "swiper/css";
import "swiper/css/navigation";
import "swiper/css/pagination";
import "swiper/css/grid";

const page = usePage();

const props = defineProps({
    project: Object,
    projects: Array,
    filters: Object,
    statusCounts: Object,
});

const searchQuery = ref(props.filters?.search || "");
const selectedStatus = ref(props.filters?.selectedStatus || "");
const openDropdownId = ref(null);
const permissions = computed(() => page.props?.auth?.permissions ?? {});

const confirmingProjectDeletion = ref(false);
const projectToDelete = ref(null);

let swiperInstance = null;

const toggleDropdown = (projectId) => {
    openDropdownId.value =
        openDropdownId.value === projectId ? null : projectId;
};

const getStatusColor = (status) => {
    const colors = {
        draft: "bg-white-600 text-white",
        active: "bg-emerald-600 text-white",
        on_hold: "bg-amber-600 text-white",
        completed: "bg-green-600 text-white",
        archived: "bg-purple-600 text-white ",
    };
    return colors[status?.toLowerCase()] || "bg-gray-600 text-white";
};

const getStatusIcon = (status) => {
    const icons = {
        draft: "M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z",
        active: "M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z M21 12a9 9 0 11-18 0 9 9 0 0118 0z",
        on_hold: "M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z",
        completed: "M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z",
        archived:
            "M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4",
    };
    return icons[status?.toLowerCase()] || icons.draft;
};

const formatDate = (date) => {
    if (!date) return "-";
    return new Date(date).toLocaleDateString("us-US", {
        day: "numeric",
        month: "short",
        year: "numeric",
    });
};

const statusOptions = [
    { value: "all", label: "All Status", color: "gray" },
    { value: "draft", label: "Draft", color: "gray" },
    { value: "active", label: "Active", color: "emerald" },
    { value: "on_hold", label: "On Hold", color: "amber" },
    { value: "completed", label: "Completed", color: "green" },
    { value: "archived", label: "Archived", color: "purple" },
];

const initSwiper = () => {
    if (swiperInstance) {
        swiperInstance.destroy(true, true);
    }

    swiperInstance = new Swiper(".project-swiper", {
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
};

onMounted(() => {
    if (window.Echo) {
        window.Echo.private('projects')
            .listen('.ProjectCreated', (e) => {
                // HANYA reload jika kita sedang di halaman Index
                // Ini mencegah URL halaman /create berubah secara tidak sengaja
                if (route().current('project.index')) {
                    console.log('ProjectCreated event received on Index page:', e);

                    // CLEAN RELOAD: Mengambil data terbaru TANPA menambah parameter ke URL
                    router.reload({
                        only: ['projects'],
                        preserveScroll: true,
                        preserveState: true, // Menjaga state agar URL tetap bersih
                        onSuccess: () => {
                            console.log("Projects updated successfully via Clean Reload");
                        }
                    });
                }
            });
    }

    initSwiper();
});

onUnmounted(() => {
    if (window.Echo) {
        window.Echo.leave('projects');
        console.log('Echo listener for projects cleared');
    }
});

watch(
    () => props.projects,
    () => {
        nextTick(() => {
            initSwiper();

            const swiperEl = document.querySelector('.project-swiper')?.swiper;
            if(swiperEl){
                swiperEl.update();
                console.log('Success Update swiper');
            }
        });
    },
    {deep: true}
);

const deleteProject = (projectId) => {
    projectToDelete.value = projectId;
    confirmingProjectDeletion.value = true;
};

const confirmDelete = () => {
    router.delete(
        route("project.destroy", {
            role: permissions.value.can_manage_users ? "admin" : "manager",
            project: projectToDelete.value,
        }),
        {
            onFinish: () => closeModal(),
            preserveScroll: true,
        }
    );
};

const closeModal = () => {
    confirmingProjectDeletion.value = false;
    projectToDelete.value = null;
};

let searchTimeout = null;

watch([searchQuery, selectedStatus], ([search, status]) => {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        router.get(
            route("project.index", {
                role: permissions.value.can_manage_users
                    ? "admin"
                    : permissions.value.can_manage_projects &&
                        !permissions.value.can_manage_activity_log
                      ? "manager"
                      : permissions.value.can_projects_read &&
                          !permissions.value.can_manage_activity_report
                        ? "staff"
                        : "auditor",
            }),
            {
                search: search || undefined,
                selectedStatus: status === "all" ? undefined : status,
            },
            {
                preserveState: true,
                replace: true,
            },
        );
    }, 300);
});
</script>

<template>
    <Head title="Project Management" />
    <AppSidebar>
        <div class="min-h-screen bg-gray-50 p-6">
            <div class="mb-10 space-y-6">
                <div
                    class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4"
                >
                    <div>
                        <h1 class="text-2xl font-bold text-gray-900">
                            Projects
                        </h1>
                    </div>

                    <div class="flex items-center gap-3">
                        <Link
                            href="/trash"
                            class="px-5 py-3 text-sm font-medium text-slate-600 bg-white border border-slate-200 rounded-2xl hover:bg-slate-50 hover:border-slate-300 transition-all inline-flex items-center gap-2 shadow-sm"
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
                                    d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"
                                />
                            </svg>
                            Trash
                        </Link>

                        <Link
                            prefetch
                            v-if="permissions.can_manage_projects"
                            :href="
                                route('project.create', {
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
                            New Project
                        </Link>
                    </div>
                </div>

                <div class="max-w-md">
                    <div class="relative">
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
                            v-model="searchQuery"
                            type="text"
                            class="w-full pl-12 pr-4 py-3 text-sm border border-slate-200 rounded-2xl bg-white placeholder-slate-400 focus:outline-none focus:border-slate-300 focus:ring-0 transition-all shadow-sm"
                            placeholder="Search projects by name or description..."
                        />
                    </div>
                </div>

                <div
                    class="flex items-center gap-2 p-1 bg-slate-50 rounded-2xl inline-flex border border-slate-200"
                >
                    <button
                        @click="selectedStatus = 'all'"
                        :class="[
                            'px-5 py-2.5 text-sm font-medium rounded-xl transition-all',
                            selectedStatus === 'all'
                                ? 'bg-white text-slate-900 shadow-sm border border-slate-200'
                                : 'text-slate-600 hover:text-slate-900',
                        ]"
                    >
                        All
                    </button>
                    <button
                        v-for="status in statusOptions.filter(
                            (s) => s.value !== 'all',
                        )"
                        :key="status.value"
                        @click="selectedStatus = status.value"
                        :class="[
                            'px-5 py-2.5 text-sm font-medium rounded-xl transition-all',
                            selectedStatus === status.value
                                ? `${
                                      status.color === 'emerald'
                                          ? 'bg-emerald-100 text-emerald-700'
                                          : status.color === 'amber'
                                            ? 'bg-amber-100 text-amber-700'
                                            : status.color === 'green'
                                              ? 'bg-green-100 text-green-700'
                                              : status.color === 'purple'
                                                ? 'bg-purple-100 text-purple-700'
                                                : 'bg-slate-100 text-slate-700'
                                  } shadow-sm border border-transparent`
                                : 'text-slate-600 hover:text-slate-900',
                        ]"
                    >
                        {{ status.label }}
                    </button>
                </div>
            </div>

            <div class="swiper-container">
                <div class="project-swiper swiper">
                    <div class="swiper-wrapper">
                        <div
                            v-for="project in props.projects"
                            :key="project.id"
                            class="swiper-slide"
                        >
                            <div
                                class="group bg-white rounded-xl hover:border-gray-300 hover:shadow-lg transition-all w-full duration-200 h-full"
                                style="
                                    border: 2px solid #e5e7eb;
                                    box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
                                "
                            >
                                <div
                                    class="relative h-40 rounded-t-xl overflow-hidden"
                                >
                                    <div
                                        :class="[
                                            'absolute inset-0',
                                            project.status?.toLowerCase() ===
                                            'active'
                                                ? 'bg-emerald-600'
                                                : project.status?.toLowerCase() ===
                                                    'on_hold'
                                                  ? 'bg-amber-600'
                                                  : project.status?.toLowerCase() ===
                                                      'completed'
                                                    ? 'bg-green-600'
                                                    : project.status?.toLowerCase() ===
                                                        'archived'
                                                      ? 'bg-purple-600'
                                                      : 'bg-gray-600',
                                        ]"
                                    >
                                        <div
                                            class="absolute inset-0 opacity-10"
                                        >
                                            <svg
                                                width="100%"
                                                height="100%"
                                                xmlns="http://www.w3.org/2000/svg"
                                            >
                                                <defs>
                                                    <pattern
                                                        id="grid"
                                                        patternUnits="userSpaceOnUse"
                                                        width="20"
                                                        height="20"
                                                    >
                                                        <path
                                                            d="M 20 0 L 0 0 0 20"
                                                            fill="none"
                                                            stroke="white"
                                                            stroke-width="0.5"
                                                        />
                                                    </pattern>
                                                </defs>
                                                <rect
                                                    width="100%"
                                                    height="100%"
                                                    fill="url(#grid)"
                                                />
                                            </svg>
                                        </div>
                                    </div>

                                    <div
                                        class="absolute top-3 left-3 right-3 flex items-center justify-between z-30"
                                    >
                                        <span
                                            class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs capitalize font-medium rounded-md shadow-sm"
                                            :class="
                                                getStatusColor(project.status)
                                            "
                                        >
                                            <svg
                                                class="w-3.5 h-3.5"
                                                fill="none"
                                                stroke="currentColor"
                                                viewBox="0 0 24 24"
                                            >
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="2"
                                                    :d="
                                                        getStatusIcon(
                                                            project.status,
                                                        )
                                                    "
                                                />
                                            </svg>
                                            {{
                                                project.status?.replace(
                                                    /_/g,
                                                    " ",
                                                ) || "Draft"
                                            }}
                                        </span>
                                        <div v-if="permissions.can_manage_projects">
                                            <button
                                                @click="
                                                    toggleDropdown(project.id)
                                                "
                                                class="text-white hover:text-gray-200 transition-colors"
                                            >
                                                <svg
                                                    class="w-5 h-5"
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
                                                        project.id
                                                    "
                                                    class="absolute z-50 bg-white py-4 h-auto w-32 right-0 top-8 rounded-lg shadow-md translate-x-3 border-t-2 border border-black"
                                                >
                                                    <div
                                                        class="flex flex-col gap-2 text-black"
                                                    >
                                                        <Link
                                                            :href="
                                                                route(
                                                                    'project.edit',
                                                                    {
                                                                        role: permissions.can_manage_users
                                                                            ? 'admin'
                                                                            : 'manager',
                                                                        project:
                                                                            project.id,
                                                                    },
                                                                )
                                                            "
                                                            class="flex items-center gap-2 px-4 hover:text-slate-600 transition-colors"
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
                                                        </Link>
                                                        <button
                                                            @click="
                                                                deleteProject(
                                                                    project.id,
                                                                )
                                                            "
                                                            class="flex items-center gap-2 px-4 hover:text-red-600 transition-colors"
                                                        >
                                                            <svg
                                                                class="h-4"
                                                                viewBox="0 0 24 24"
                                                                fill="none"
                                                                xmlns="http://www.w3.org/2000/svg"
                                                            >
                                                                <path
                                                                    d="M16 6V5.2C16 4.0799 16 3.51984 15.782 3.09202C15.5903 2.71569 15.2843 2.40973 14.908 2.21799C14.4802 2 13.9201 2 12.8 2H11.2C10.0799 2 9.51984 2 9.09202 2.21799C8.71569 2.40973 8.40973 2.71569 8.21799 3.09202C8 3.51984 8 4.0799 8 5.2V6M3 6H21M19 6V17.2C19 18.8802 19 19.7202 18.673 20.362C18.3854 20.9265 17.9265 21.3854 17.362 21.673C16.7202 22 15.8802 22 14.2 22H9.8C8.11984 22 7.27976 22 6.63803 21.673C6.07354 21.3854 5.6146 20.9265 5.32698 20.362C5 19.7202 5 18.8802 5 17.2V6"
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
                                </div>

                                <div class="relative">
                                    <div class="absolute -top-6 right-4 z-20">
                                        <div
                                            class="w-12 h-12 bg-white rounded-xl shadow-md border border-gray-200 flex items-center justify-center transform group-hover:scale-110 transition-transform"
                                        >
                                            <span
                                                class="text-lg font-bold text-gray-700"
                                            >
                                                {{
                                                    project.project_name
                                                        ?.toUpperCase()
                                                        .charAt(0) || "P"
                                                }}
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                <div class="p-5 pt-8 relative">
                                    <div
                                        class="flex items-start justify-between mb-2"
                                    >
                                        <h3
                                            class="text-base font-semibold text-gray-900 line-clamp-1 capitalize flex-1"
                                        >
                                            {{
                                                project.project_name?.toLowerCase()
                                            }}
                                        </h3>
                                        <span
                                            v-if="project.priority"
                                            class="ml-2 flex-shrink-0"
                                        >
                                            <span
                                                :class="[
                                                    'inline-block w-2 h-2 rounded-full',
                                                    project.priority === 'high'
                                                        ? 'bg-red-500'
                                                        : project.priority ===
                                                            'medium'
                                                          ? 'bg-amber-500'
                                                          : 'bg-blue-500',
                                                ]"
                                            ></span>
                                        </span>
                                    </div>

                                    <p
                                        class="text-sm text-gray-500 mb-4 break-words min-h-[40px] w-full h-24 line-clamp-3"
                                    >
                                        {{
                                            project.description ||
                                            "No description provided"
                                        }}
                                    </p>

                                    <div class="space-y-2 mb-4">
                                        <div
                                            class="flex items-center justify-between text-xs text-gray-500"
                                        >
                                            <div
                                                class="flex items-center gap-2"
                                            >
                                                <svg
                                                    class="h-4"
                                                    viewBox="0 0 24 24"
                                                    fill="none"
                                                    xmlns="http://www.w3.org/2000/svg"
                                                >
                                                    <path
                                                        d="M20 21C20 19.6044 20 18.9067 19.8278 18.3389C19.44 17.0605 18.4395 16.06 17.1611 15.6722C16.5933 15.5 15.8956 15.5 14.5 15.5H9.5C8.10444 15.5 7.40665 15.5 6.83886 15.6722C5.56045 16.06 4.56004 17.0605 4.17224 18.3389C4 18.9067 4 19.6044 4 21M16.5 7.5C16.5 9.98528 14.4853 12 12 12C9.51472 12 7.5 9.98528 7.5 7.5C7.5 5.01472 9.51472 3 12 3C14.4853 3 16.5 5.01472 16.5 7.5Z"
                                                        stroke="currentColor"
                                                        stroke-width="2"
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                    />
                                                </svg>
                                                <span
                                                    class="capitalize font-semibold text-sm mt-1.5"
                                                    >{{
                                                        project.created_by
                                                            ?.username
                                                    }}</span
                                                >
                                            </div>
                                            <div class="flex items-center">
                                                <svg
                                                    class="w-3.5 h-3.5 mr-2 text-gray-400 flex-shrink-0"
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
                                                <span class="truncate">
                                                    {{
                                                        formatDate(
                                                            project.start_date,
                                                        )
                                                    }}
                                                    -
                                                    {{
                                                        formatDate(
                                                            project.end_date,
                                                        )
                                                    }}
                                                </span>
                                            </div>
                                        </div>

                                        <div
                                            v-if="project.team_count"
                                            class="flex items-center text-xs text-gray-500"
                                        >
                                            <svg
                                                class="w-3.5 h-3.5 mr-2 text-gray-400"
                                                fill="none"
                                                stroke="currentColor"
                                                viewBox="0 0 24 24"
                                            >
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="2"
                                                    d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"
                                                />
                                            </svg>
                                            <span
                                                >{{
                                                    project.team_count
                                                }}
                                                members</span
                                            >
                                        </div>
                                    </div>

                                    <div
                                        v-if="project.progress !== undefined"
                                        class="mb-4"
                                    >
                                        <div
                                            class="flex items-center justify-between text-xs mb-1"
                                        >
                                            <span class="text-gray-500"
                                                >Progress</span
                                            >
                                            <span
                                                class="font-medium text-gray-700"
                                                >{{ project.progress }}%</span
                                            >
                                        </div>
                                        <div
                                            class="h-1.5 bg-gray-100 rounded-full overflow-hidden"
                                        >
                                            <div
                                                class="h-full bg-black rounded-full transition-all duration-300"
                                                :style="{
                                                    width:
                                                        project.progress + '%',
                                                }"
                                            ></div>
                                        </div>
                                    </div>

                                    <Link
                                        prefetch
                                        :href="
                                            route('project.show', {
                                                role: permissions.can_manage_users
                                                    ? 'admin'
                                                    : (permissions.can_manage_projects &&
                                                        !permissions.can_manage_activity_log
                                                      ? 'manager'
                                                      : (permissions.can_projects_read ? 'staff' : 'auditor')),
                                                project: project.id,
                                            })
                                        "
                                        class="inline-flex items-center justify-center w-full px-3 py-2 text-sm font-medium text-gray-700 bg-gray-50 rounded-lg hover:bg-gray-100 transition-colors group border border-gray-200"
                                    >
                                        <span>View Details</span>
                                        <svg
                                            class="w-4 h-4 ml-1 transition-transform group-hover:translate-x-1"
                                            fill="none"
                                            stroke="currentColor"
                                            viewBox="0 0 24 24"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M9 5l7 7-7 7"
                                            />
                                        </svg>
                                    </Link>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="custom-swiper-pagination"></div>
                </div>
            </div>

            <div
                v-if="props.projects?.length === 0"
                class="py-16 text-center bg-white rounded-2xl border border-slate-200 mt-6"
            >
                <div
                    class="w-20 h-20 bg-gray-100 rounded-2xl flex items-center justify-center mx-auto mb-4 border border-gray-200"
                >
                    <svg
                        class="w-10 h-10 text-gray-400"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="1.5"
                            d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"
                        />
                    </svg>
                </div>
                <h3 class="text-lg font-medium text-gray-900 mb-2">
                    {{ searchQuery ? "No projects found" : "No projects yet" }}
                </h3>
                <p class="text-sm text-gray-500 mb-4">
                    {{
                        searchQuery
                            ? "Try adjusting your search criteria"
                            : "Get started by creating a new project"
                    }}
                </p>
                <Link
                    v-if="permissions.can_manage_projects"
                    :href="
                        route('project.create', {
                            role: permissions.can_manage_users
                                ? 'admin'
                                : 'manager',
                        })
                    "
                    class="inline-flex items-center px-4 py-2 text-sm font-medium text-white bg-black rounded-lg hover:bg-gray-800 border border-gray-800"
                >
                    <svg
                        class="w-4 h-4 mr-2"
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
                    Create New Project
                </Link>
            </div>
        </div>

        <!-- Confirmation Modal -->
        <Modal :show="confirmingProjectDeletion" @close="closeModal" max-width="md">
            <div class="p-6">
                <div class="flex items-center gap-4 mb-6">
                    <div class="w-12 h-12 rounded-full bg-rose-100 flex items-center justify-center text-rose-600 flex-shrink-0">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-lg font-bold text-slate-900">Delete Project Permanently?</h2>
                        <p class="text-sm text-slate-500 mt-1 leading-relaxed">
                            Are you sure you want to delete this project? This action will:
                        </p>
                        <ul class="text-xs text-rose-600 mt-2 space-y-1 list-disc list-inside font-medium">
                            <li>Permanently remove all project data</li>
                            <li>Delete associated tasks and activity logs</li>
                            <li>Remove all team member assignments</li>
                            <li>Impact future reports and analytics</li>
                        </ul>
                        <p class="text-[11px] text-slate-400 mt-3 italic">
                            *This action is irreversible and cannot be undone.
                        </p>
                    </div>
                </div>

                <div class="flex justify-end gap-3">
                    <SecondaryButton @click="closeModal" class="rounded-xl px-6">
                        Cancel
                    </SecondaryButton>
                    <button
                        @click="confirmDelete"
                        class="px-6 py-2 bg-rose-600 hover:bg-rose-700 text-white text-sm font-bold rounded-xl transition-all shadow-lg shadow-rose-100"
                    >
                        Delete Project
                    </button>
                </div>
            </div>
        </Modal>
    </AppSidebar>
</template>

<style scoped>
.swiper-container {
    position: relative;
    width: 100%;
}

.project-swiper {
    position: relative;
    overflow: hidden;
    height: auto;
    padding-bottom: 50px;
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

.line-clamp-1 {
    display: -webkit-box;
    -webkit-line-clamp: 1;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.line-clamp-3 {
    display: -webkit-box;
    -webkit-line-clamp: 3;
    -webkit-box-orient: vertical;
    overflow: hidden;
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
