<script setup>
import { ref, computed, watch } from "vue";
import { Link, usePage } from "@inertiajs/vue3";
import AplicationLogo from "@/Components/ApplicationLogo.vue";
import AppSideLogo from "@/Components/AppSideLogo.vue";

const { auth } = usePage().props;

const openProfile = ref(false);
const openSidebar = ref(true);
const openDropdown = ref(false);
const activityDropdown = ref(false);

const page = usePage();
const permissions = computed(() => page.props.auth.permissions);

const dashboardRole = computed(() => {
    if (permissions.value.can_manage_users) {
        return route("admin.dashboard");
    } else if (permissions.value.can_manage_projects) {
        return route("manager.dashboard");
    } else if (permissions.value.can_projects_read) {
        return route("staff.dashboard");
    } else if (permissions.value.can_manage_activity_log) {
        return route("auditor.dashboard");
    }
    return route("dashboard");
});


const logsRole = () => {
    const role = permissions.value.can_manage_users ? 'admin'
               : (permissions.value.can_manage_projects ? 'manager'
               : (permissions.value.can_projects_read && !permissions.value.can_manage_activity_report ? 'staff' : 'auditor'));

    if(permissions.value.can_manage_activity_log){
        return route('activityLog.index', { role: role });
    }
    else if(permissions.value.can_projects_read){
        return route('activityLogs.index', { role: role });
    }
};






const approvalRole = () => {
    if(permissions.value.can_manage_activity_report){
        return route('activityApproval.index', {role: permissions.value.can_manage_users ? 'admin' : (permissions.value.can_manage_projects ? 'manager' : 'auditor')});
    }
}

const reportRole = () => {
    if(permissions.value.can_manage_activity_report){
        return route('reports.index', {role: permissions.value.can_manage_users ? 'admin' : (permissions.value.can_manage_projects ? 'manager' : 'auditor')});
    }
}


const toggleManagement = () => {
    openDropdown.value = !openDropdown.value;

    if (openSidebar.value && openDropdown.value) {
        activityDropdown.value = false;
    }
};
const toggleActivity = () => {
    activityDropdown.value = !activityDropdown.value;

    if (openSidebar.value && activityDropdown.value) {
        openDropdown.value = false;
    }
};

const toggleSidebar = () => {
    openSidebar.value = !openSidebar.value;

    openDropdown.value = false;
    activityDropdown.value = false;
};

const showFlash = ref(false);
watch(() => page.props.flash, (newFlash) => {
    if (newFlash?.success || newFlash?.error) {
        showFlash.value = true;

        // Reset timeout jika ada pesan baru masuk sebelum yang lama hilang
        if (window.flashTimeout) clearTimeout(window.flashTimeout);

        window.flashTimeout = setTimeout(() => {
            showFlash.value = false;
        }, 5000);
    }
}, { deep: true, immediate: true });
</script>

<template>
    <div class="flex h-screen bg-gray-50 overflow-hidden">
        <div class="fixed top-4 right-4 z-[100] flex flex-col gap-2 pointer-events-none">
            <transition
                enter-active-class="transform ease-out duration-300 transition"
                enter-from-class="translate-y-2 opacity-0 sm:translate-y-0 sm:translate-x-2"
                enter-to-class="translate-y-0 opacity-100 sm:translate-x-0"
                leave-active-class="transition ease-in duration-100"
                leave-from-class="opacity-100"
                leave-to-class="opacity-0"
            >
                <div v-if="page.props.flash.success && showFlash" class="max-w-md w-64 bg-white shadow-lg rounded-lg pointer-events-auto ring-1 ring-black ring-opacity-5 overflow-hidden">
                    <div class="p-4">
                        <div class="flex items-start">
                            <div class="flex-shrink-0">
                                <svg class="h-6 w-6 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                            <div class="ml-3 w-0 flex-1 pt-0.5">
                                <p class="text-sm font-bold text-gray-900">Success!</p>
                                <p class="mt-1 text-sm text-gray-500">{{ page.props.flash.success }}</p>
                            </div>
                            <div class="ml-4 flex-shrink-0 flex">
                                <button @click="showFlash = false" class="bg-white rounded-md inline-flex text-gray-400 hover:text-gray-500 focus:outline-none">
                                    <span class="sr-only">Close</span>
                                    <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                                        <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd" />
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </transition>

            <transition
                enter-active-class="transform ease-out duration-300 transition"
                enter-from-class="translate-y-2 opacity-0 sm:translate-y-0 sm:translate-x-2"
                enter-to-class="translate-y-0 opacity-100 sm:translate-x-0"
                leave-active-class="transition ease-in duration-100"
                leave-from-class="opacity-100"
                leave-to-class="opacity-0"
            >
                <div v-if="page.props.flash.error && showFlash" class="max-w-md w-64 bg-white shadow-lg rounded-lg pointer-events-auto ring-1 ring-black ring-opacity-5 overflow-hidden border-l-4 border-rose-500">
                    <div class="p-4">
                        <div class="flex items-start">
                            <div class="flex-shrink-0">
                                <svg class="h-6 w-6 text-rose-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                            <div class="ml-3 w-0 flex-1 pt-0.5">
                                <p class="text-sm font-bold text-gray-900">Error</p>
                                <p class="mt-1 text-sm text-gray-500">{{ page.props.flash.error }}</p>
                            </div>
                            <div class="ml-4 flex-shrink-0 flex">
                                <button @click="showFlash = false" class="bg-white rounded-md inline-flex text-gray-400 hover:text-gray-500 focus:outline-none">
                                    <span class="sr-only">Close</span>
                                    <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                                        <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd" />
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </transition>
        </div>

        <aside
            :class="[
                'bg-white border-r border-gray-200 flex flex-col items-center pt-3 transition-all duration-300 ease-in-out isolate z-50',
                openSidebar
                    ? 'w-20 opacity-100 overflow-visible'
                    : 'w-64 opacity-100 overflow-hidden',
            ]"
        >
            <div
                class="relative mb-10 w-full h-14 flex items-center justify-center"
            >
                <Link v-if="openSidebar" prefetch :href="dashboardRole">
                    <AppSideLogo class="h-12 w-auto object-contain" />
                </Link>

                <Link v-else prefetch :href="dashboardRole">
                    <AplicationLogo
                        class="absolute inset-0 m-auto h-36 w-auto object-contain translate-y-1"
                    />
                </Link>
            </div>

            <nav class="flex flex-col space-y-6">
                <div class="relative group">
                    <Link
                        prefetch
                        :href="dashboardRole"
                        class="flex items-center gap-2 p-3 rounded-xl transition-colors duration-200 text-gray-400 hover:bg-gray-100 hover:text-gray-900"
                    >
                        <svg
                            class="h-auto w-6"
                            viewBox="0 0 24 24"
                            fill="none"
                            xmlns="http://www.w3.org/2000/svg"
                        >
                            <path
                                d="M9 21V13.6C9 13.0399 9 12.7599 9.10899 12.546C9.20487 12.3578 9.35785 12.2049 9.54601 12.109C9.75992 12 10.0399 12 10.6 12H13.4C13.9601 12 14.2401 12 14.454 12.109C14.6422 12.2049 14.7951 12.3578 14.891 12.546C15 12.7599 15 13.0399 15 13.6V21M11.0177 2.764L4.23539 8.03912C3.78202 8.39175 3.55534 8.56806 3.39203 8.78886C3.24737 8.98444 3.1396 9.20478 3.07403 9.43905C3 9.70352 3 9.9907 3 10.5651V17.8C3 18.9201 3 19.4801 3.21799 19.908C3.40973 20.2843 3.71569 20.5903 4.09202 20.782C4.51984 21 5.07989 21 6.2 21H17.8C18.9201 21 19.4802 21 19.908 20.782C20.2843 20.5903 20.5903 20.2843 20.782 19.908C21 19.4801 21 18.9201 21 17.8V10.5651C21 9.9907 21 9.70352 20.926 9.43905C20.8604 9.20478 20.7526 8.98444 20.608 8.78886C20.4447 8.56806 20.218 8.39175 19.7646 8.03913L12.9823 2.764C12.631 2.49075 12.4553 2.35412 12.2613 2.3016C12.0902 2.25526 11.9098 2.25526 11.7387 2.3016C11.5447 2.35412 11.369 2.49075 11.0177 2.764Z"
                                stroke="currentColor"
                                stroke-width="2"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            />
                        </svg>
                        <p v-if="!openSidebar">Dashboard</p>
                        <p
                            v-else
                            class="absolute bg-gray-500 px-4 font-semibold text-white rounded-lg left-12 opacity-0 transition-opacity duration-200 group-hover:opacity-100 group-hover:delay-[2000ms]"
                        >
                            Dashboard
                        </p>
                    </Link>
                </div>
                <div class="relative group">
                    <button
                        @click="toggleManagement"
                        class="flex items-center gap-2 p-3 rounded-xl transition-colors duration-200 text-gray-400 hover:bg-gray-100 hover:text-gray-900"
                    >
                        <svg
                            class="h-auto w-6"
                            viewBox="0 0 24 24"
                            fill="none"
                            xmlns="http://www.w3.org/2000/svg"
                        >
                            <path
                                d="M13 7L11.8845 4.76892C11.5634 4.1268 11.4029 3.80573 11.1634 3.57116C10.9516 3.36373 10.6963 3.20597 10.4161 3.10931C10.0992 3 9.74021 3 9.02229 3H5.2C4.0799 3 3.51984 3 3.09202 3.21799C2.71569 3.40973 2.40973 3.71569 2.21799 4.09202C2 4.51984 2 5.0799 2 6.2V7M2 7H17.2C18.8802 7 19.7202 7 20.362 7.32698C20.9265 7.6146 21.3854 8.07354 21.673 8.63803C22 9.27976 22 10.1198 22 11.8V16.2C22 17.8802 22 18.7202 21.673 19.362C21.3854 19.9265 20.9265 20.3854 20.362 20.673C19.7202 21 18.8802 21 17.2 21H6.8C5.11984 21 4.27976 21 3.63803 20.673C3.07354 20.3854 2.6146 19.9265 2.32698 19.362C2 18.7202 2 17.8802 2 16.2V7Z"
                                stroke="currentColor"
                                stroke-width="2"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            />
                        </svg>
                        <p v-if="!openSidebar">Management</p>
                        <svg
                            v-if="!openSidebar"
                            :class="[
                                'ml-auto w-4 h-4 transition-transform duration-300 ease-in-out',
                                openDropdown ? 'rotate-0' : '-rotate-90',
                            ]"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M19 9l-7 7-7-7"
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
                            v-if="openDropdown && !openSidebar"
                            class="flex justify-end mt-2"
                        >
                            <div class="flex flex-col space-y-2 w-[8.5rem]">
                                <Link
                                    v-if="
                                        permissions.can_manage_users ||
                                        permissions.can_manage_projects ||
                                        permissions.can_manage_activity_log ||
                                        permissions.can_projects_read
                                    "
                                    prefetch
                                    :href="
                                        route('project.index', {
                                            role: permissions.can_manage_users
                                                ? 'admin'
                                                : permissions.can_manage_activity_log &&
                                                    permissions.can_manage_projects
                                                  ? 'manager'
                                                  : permissions.can_projects_read &&
                                                      !permissions.can_manage_activity_report
                                                    ? 'staff'
                                                    : 'auditor',
                                        })
                                    "
                                    class="flex items-center gap-2 text-gray-400 rounded-lg py-1 px-4 hover:bg-gray-100 hover:text-gray-900 transition-colors"
                                >
                                    Project
                                </Link>
                                <Link
                                    v-if="
                                        permissions.can_manage_users ||
                                        permissions.can_manage_tasks ||
                                        permissions.can_manage_activity_log
                                    "
                                    prefetch
                                    :href="
                                        route('tasks.index', {
                                            role: permissions.can_manage_users
                                                ? 'admin'
                                                : permissions.can_manage_activity_log &&
                                                    permissions.can_manage_projects
                                                  ? 'manager'
                                                  : permissions.can_projects_read &&
                                                      !permissions.can_manage_activity_report
                                                    ? 'staff'
                                                    : 'auditor',
                                        })
                                    "
                                    class="flex items-center gap-2 text-gray-400 rounded-lg py-1 px-4 hover:bg-gray-100 hover:text-gray-900 transition-colors"
                                >
                                    Tasks
                                </Link>
                            </div>
                        </div>
                    </transition>

                    <transition
                        enter-active-class="transition-all duration-300 ease-[cubic-bezier(0.4,0,0.2,1)]"
                        enter-from-class="opacity-0 -translatpe-x-2 scale-95"
                        enter-to-class="opacity-100 translate-x-0 scale-100"
                        leave-active-class="transition-all duration-200 ease-[cubic-bezier(0.4,0,0.2,1)]"
                        leave-from-class="opacity-100 translate-x-0 scale-100"
                        leave-to-class="opacity-0 -translate-x-2 scale-95"
                    >
                        <div
                            v-if="openDropdown && openSidebar"
                            class="absolute left-full top-0 ml-3 bg-white rounded-xl shadow-xl border border-gray-100 py-2 px-2 z-50 w-40 origin-left"
                        >
                            <Link
                            prefetch
                                :href="
                                    route('project.index', {
                                        role: permissions.can_manage_users
                                            ? 'admin'
                                            : permissions.can_manage_activity_log &&
                                                permissions.can_manage_projects
                                              ? 'manager'
                                              : permissions.can_projects_read &&
                                                  !permissions.can_manage_activity_report
                                                ? 'staff'
                                                : 'auditor',
                                    })
                                "
                                v-if="
                                    permissions.can_manage_users ||
                                    permissions.can_manage_projects ||
                                    permissions.can_manage_activity_log ||
                                    permissions.can_projects_read
                                "

                                class="flex items-center gap-2 text-gray-500 rounded-lg py-2 px-2 hover:bg-gray-100 hover:text-gray-900 transition-colors text-sm"
                            >
                                Project
                            </Link>
                            <Link
                                v-if="
                                    permissions.can_manage_users ||
                                    permissions.can_manage_tasks ||
                                    permissions.can_manage_activity_log
                                "
                                :href="
                                    route('tasks.index', {
                                        role: permissions.can_manage_users
                                            ? 'admin'
                                            : permissions.can_manage_activity_log &&
                                                permissions.can_manage_projects
                                              ? 'manager'
                                              : permissions.can_projects_read &&
                                                  !permissions.can_manage_activity_report
                                                ? 'staff'
                                                : 'auditor',
                                    })
                                "
                                prefetch
                                class="flex items-center gap-2 text-gray-500 rounded-lg py-2 px-2 hover:bg-gray-100 hover:text-gray-900 transition-colors text-sm"
                            >
                                Tasks
                            </Link>
                        </div>
                    </transition>
                </div>
                <div
                    v-if="
                        permissions.can_manage_users ||
                        permissions.can_manage_projects ||
                        permissions.can_projects_read
                    "
                    class="relative group"
                >
                    <button
                        @click="toggleActivity"
                        class="flex items-center gap-2 p-3 w-full rounded-xl transition-colors duration-200 text-gray-400 hover:bg-gray-100 hover:text-gray-900"
                    >
                        <svg
                            class="h-auto w-6"
                            viewBox="0 0 24 24"
                            fill="none"
                            xmlns="http://www.w3.org/2000/svg"
                        >
                            <path
                                d="M12 3H16.2C17.8802 3 18.7202 3 19.362 3.32698C19.9265 3.6146 20.3854 4.07354 20.673 4.63803C21 5.27976 21 6.11984 21 7.8V16.2C21 17.8802 21 18.7202 20.673 19.362C20.3854 19.9265 19.9265 20.3854 19.362 20.673C18.7202 21 17.8802 21 16.2 21H7.8C6.11984 21 5.27976 21 4.63803 20.673C4.07354 20.3854 3.6146 19.9265 3.32698 19.362C3 18.7202 3 17.8802 3 16.2V12M8 13V17M16 11V17M12 7V17M2 5H8"
                                stroke="currentColor"
                                stroke-width="2"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            />
                        </svg>
                        <p v-if="!openSidebar" class="flex items-center gap-2">
                            Activity
                            <svg
                                :class="[
                                    'ml-auto w-4 h-4 transition-transform duration-300 ease-in-out',
                                    activityDropdown
                                        ? 'rotate-0'
                                        : '-rotate-90',
                                ]"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M19 9l-7 7-7-7"
                                />
                            </svg>
                        </p>
                        <p
                            v-else
                            class="absolute bg-gray-500 px-4 font-semibold text-white rounded-lg left-12 opacity-0 transition-opacity duration-200 group-hover:opacity-100 group-hover:delay-[2000ms]"
                        >
                            Activity
                        </p>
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
                            v-if="activityDropdown && !openSidebar"
                            class="flex justify-end mt-2"
                        >
                            <div class="flex flex-col space-y-2 w-[8.5rem]">
                                <Link
                                prefetch
                                    :href="logsRole()"
                                    class="flex items-center gap-2 text-gray-400 rounded-lg py-1 px-4 hover:bg-gray-100 hover:text-gray-900 transition-colors"
                                >
                                    Log
                                </Link>

                                <Link
                                v-if="permissions.can_manage_activity_report"
                                :href="route('revision.index', {role: permissions.can_manage_users ? 'admin' : (permissions.can_manage_projects ? 'manager' : 'auditor')})"
                                prefetch
                                    class="flex items-center gap-2 text-gray-400 rounded-lg py-1 px-4 hover:bg-gray-100 hover:text-gray-900 transition-colors"
                                >
                                    Revision Log
                                </Link>

                                <Link
                                    v-if="permissions.can_manage_activity_report"
                                    :href="approvalRole()"
                                    prefetch
                                    class="flex items-center gap-2 text-gray-400 rounded-lg py-1 px-4 hover:bg-gray-100 hover:text-gray-900 transition-colors"
                                >
                                    Approval
                                </Link>

                                <Link
                                    v-if="permissions.can_manage_activity_report"
                                    :href="reportRole()"
                                    prefetch
                                    class="flex items-center gap-2 text-gray-400 rounded-lg py-1 px-4 hover:bg-gray-100 hover:text-gray-900 transition-colors"
                                >
                                    Report
                                </Link>
                            </div>
                        </div>
                    </transition>

                    <transition
                        enter-active-class="transition-all duration-300 ease-[cubic-bezier(0.4,0,0.2,1)]"
                        enter-from-class="opacity-0 -translate-x-2 scale-95"
                        enter-to-class="opacity-100 translate-x-0 scale-100"
                        leave-active-class="transition-all duration-200 ease-[cubic-bezier(0.4,0,0.2,1)]"
                        leave-from-class="opacity-100 translate-x-0 scale-100"
                        leave-to-class="opacity-0 -translate-x-2 scale-95"
                    >
                        <div
                            v-if="activityDropdown && openSidebar"
                            class="absolute left-full top-0 ml-3 bg-white rounded-xl shadow-xl border border-gray-100 py-2 px-2 z-50 w-40 origin-left"
                        >
                            <div class="flex flex-col">
                                <Link
                                    :href="logsRole()"
                                    prefetch
                                    class="flex items-center gap-2 text-gray-500 rounded-lg py-2 px-2 hover:bg-gray-100 hover:text-gray-900 transition-colors text-sm"
                                >
                                    Log
                                </Link>

                                <Link
                                    v-if="permissions.can_manage_activity_report"
                                    :href="route('revision.index', {role: permissions.can_manage_users ? 'admin' : (permissions.can_manage_projects ? 'manager' : 'auditor')})"
                                    prefetch
                                    class="flex items-center gap-2 text-gray-500 rounded-lg py-2 px-2 hover:bg-gray-100 hover:text-gray-900 transition-colors text-sm"
                                >
                                    Revision Log
                                </Link>

                                <Link
                                    v-if="permissions.can_manage_activity_report"
                                    :href="approvalRole()"
                                    prefetch
                                    class="flex items-center gap-2 text-gray-500 rounded-lg py-2 px-2 hover:bg-gray-100 hover:text-gray-900 transition-colors text-sm"
                                >
                                    Approval
                                </Link>

                                <Link
                                    v-if="permissions.can_manage_activity_report"
                                    :href="reportRole()"
                                    prefetch
                                    class="flex items-center gap-2 text-gray-500 rounded-lg py-2 px-2 hover:bg-gray-100 hover:text-gray-900 transition-colors text-sm"
                                >
                                    Report
                                </Link>
                            </div>
                        </div>
                    </transition>
                </div>
                <div class="relative group">
                    <Link
                        v-if="permissions.can_manage_users"
                        prefetch
                        :href="route('admin.users.index')"
                        class="flex items-center gap-2 p-3 rounded-xl transition-colors duration-200 text-gray-400 hover:bg-gray-100 hover:text-gray-900"
                    >
                        <svg
                            class="h-auto w-6"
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
                        <p v-if="!openSidebar">Users</p>
                        <p
                            v-else
                            class="absolute bg-gray-500 px-4 font-semibold text-white rounded-lg left-12 opacity-0 transition-opacity duration-200 group-hover:opacity-100 group-hover:delay-[2000ms]"
                        >
                            Users
                        </p>
                    </Link>
                </div>
            </nav>
        </aside>

        <div class="flex-1 flex flex-col min-w-0">
            <header
                class="h-16 bg-white border-b border-gray-100 px-8 flex items-center justify-between z-50"
            >
                <button
                    @click="toggleSidebar"
                    class="p-2 rounded-lg hover:bg-gray-100 text-gray-500 transition-colors focus:outline-none"
                >
                    <svg
                        v-if="openSidebar"
                        xmlns="http://www.w3.org/2000/svg"
                        class="h-6 w-6"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke="currentColor"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M4 6h16M4 12h16M4 18h7"
                        />
                    </svg>
                    <svg
                        v-else
                        xmlns="http://www.w3.org/2000/svg"
                        class="h-6 w-6"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke="currentColor"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M4 6h16M4 12h16M4 18h16"
                        />
                    </svg>
                </button>

                <div class="flex items-center space-x-6">
                    <div
                        class="flex items-center space-x-2 bg-emerald-50 px-3 py-1 rounded-full"
                    >
                        <div class="w-2 h-2 bg-emerald-500 rounded-full"></div>
                        <span
                            class="text-[10px] font-bold text-emerald-600 uppercase tracking-wider"
                            >Active</span
                        >
                    </div>

                    <div class="relative">
                        <button
                            @click="openProfile = !openProfile"
                            class="w-10 h-10 rounded-full bg-gray-900 overflow-hidden ring-2 ring-transparent hover:ring-emerald-400 transition-all"
                        >
                            <img
                                :src="`https://ui-avatars.com/api/?name=${auth.user.username}&background=random`"
                                alt="Profile"
                            />
                        </button>

                        <transition
                            enter-active-class="transition duration-200 ease-out"
                            enter-from-class="transform scale-95 opacity-0"
                            enter-to-class="transform scale-100 opacity-100"
                            leave-active-class="transition duration-75 ease-in"
                            leave-from-class="transform scale-100 opacity-100"
                            leave-to-class="transform scale-95 opacity-0"
                        >
                            <div
                                v-if="openProfile"
                                class="absolute right-0 mt-2 w-52 bg-white rounded-xl shadow-xl border border-gray-100 z-50 py-2"
                            >
                                <div
                                    class="px-4 py-3 border-b border-gray-50 mb-1"
                                >
                                    <p
                                        class="font-bold text-sm text-gray-900 truncate"
                                    >
                                        {{ auth.user.username }}
                                    </p>
                                    <p class="text-xs text-gray-500 truncate">
                                        {{ auth.user.email }}
                                    </p>
                                </div>
                                <Link
                                    href="/profile"
                                    class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 transition-colors"
                                    >Profile</Link
                                >
                                <Link
                                    href="/settings"
                                    class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 transition-colors"
                                    >Settings</Link
                                >
                                <Link
                                    v-if="permissions.can_manage_users"
                                    :href="route('admin.approval')"
                                    class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 transition-colors"
                                    >Notice</Link
                                >
                                <div class="border-t border-gray-50 mt-1 pt-1">
                                    <Link
                                        href="/logout"
                                        method="post"
                                        as="button"
                                        class="block w-full text-left px-4 py-2 text-sm text-red-600 hover:bg-red-50 transition-colors font-medium"
                                    >
                                        Logout
                                    </Link>
                                </div>
                            </div>
                        </transition>
                    </div>
                </div>
            </header>

            <transition
                enter-active-class="transition-all duration-300 ease-out"
                enter-from-class="opacity-0"
                enter-to-class="opacity-100"
                leave-active-class="transition-all duration-200 ease-in"
                leave-from-class="opacity-100"
                leave-to-class="opacity-0"
            >
                <div
                    v-if="!openSidebar"
                    @click="openSidebar = true"
                    class="absolute inset-0 bg-black/20 backdrop-blur-sm z-40"
                />
            </transition>

            <main
                :class="[
                    'flex-1 overflow-y-auto p-6 transition-all duration-300',
                    !openSidebar ? 'blur-sm pointer-events-none' : '',
                ]"
            >
                <slot />
            </main>
        </div>
    </div>
</template>
