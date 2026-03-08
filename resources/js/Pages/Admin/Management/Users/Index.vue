<script setup>
import { Head, Link, router } from "@inertiajs/vue3";
import AppSidebar from "@/Components/AppSidebar.vue";
import { ref, watch, computed } from "vue";
import {
    Listbox,
    ListboxButton,
    ListboxOptions,
    ListboxOption,
} from "@headlessui/vue";

const props = defineProps({
    users: Object,
    filters: Object,
});

const search = ref(props.filters?.search || "");
const role = ref(props.filters?.roles || "");

const roleOptions = [
    { id: "all", name: "All Roles", value: "" },
    { id: "admin", name: "Admin", value: "admin" },
    {
        id: "project_manager",
        name: "Project Manager",
        value: "project_manager",
    },
    {
        id: "auditor",
        name: "Auditor",
        value: "auditor",
    },
    { id: "staff", name: "Staff", value: "staff" },
];

const selectedOption = computed({
    get: () =>
        roleOptions.find((opt) => opt.value === role.value) || roleOptions[0],
    set: (option) => {
        role.value = option.value;
    },
});

watch([search, role], function () {
    router.get(
        route("admin.users.index"),
        {
            search: search.value,
            roles: role.value,
        },
        {
            preserveState: true,
            replace: true,
        },
    );
});

function formatRole(name) {
    return name.replace(/_/g, " ").replace(/\b\w/g, (c) => c.toUpperCase());
}

function deleteUsers(user) {
    if (confirm(`Are you sure you want to delete "${user.username}"?`)) {
        router.delete(route("admin.users.destroy", user.id));
    }
}
</script>

<template>
    <Head title="Management Users" />
    <AppSidebar>
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-semibold text-gray-900">
                    Management Users
                </h1>
                <p class="text-sm text-gray-500 mt-1">
                    Manage and organize your users here
                </p>
            </div>
            <div class="flex items-center gap-6">
                <Link
                    class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 transition-colors shadow-sm"
                >
                    Export Data
                </Link>
                <Link
                    :href="route('admin.users.create')"
                    class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 transition-colors shadow-sm"
                >
                    Add User
                </Link>
            </div>
        </div>

        <div
            class="bg-white rounded-xl border border-gray-200 overflow-hidden shadow-sm"
        >
            <div class="p-4 border-b border-gray-200 bg-gray-50/50">
                <div class="flex gap-3">
                    <div class="flex-1 max-w-md">
                        <div class="relative">
                            <input
                                v-model="search"
                                type="text"
                                placeholder="Search by username or email..."
                                class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent"
                            />
                            <svg
                                class="absolute left-3 top-2.5 h-4 w-4 text-gray-400"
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
                    </div>

                    <div class="w-48">
                        <Listbox v-model="selectedOption">
                            <div class="relative">
                                <ListboxButton
                                    class="relative w-full py-2 pl-3 pr-10 text-left bg-white border border-gray-300 rounded-lg shadow-sm cursor-pointer focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent sm:text-sm"
                                >
                                    <span class="block truncate">{{
                                        selectedOption.name
                                    }}</span>
                                    <span
                                        class="absolute inset-y-0 right-0 flex items-center pr-2 pointer-events-none"
                                    >
                                        <svg
                                            class="w-5 h-5 text-gray-400"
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
                                    enter-active-class="transition duration-100 ease-out"
                                    enter-from-class="transform scale-95 opacity-0"
                                    enter-to-class="transform scale-100 opacity-100"
                                    leave-active-class="transition duration-75 ease-in"
                                    leave-from-class="transform scale-100 opacity-100"
                                    leave-to-class="transform scale-95 opacity-0"
                                >
                                    <ListboxOptions
                                        class="absolute z-10 w-full py-1 mt-1 overflow-auto text-base bg-white rounded-md shadow-lg max-h-60 ring-1 ring-black ring-opacity-5 focus:outline-none sm:text-sm"
                                    >
                                        <ListboxOption
                                            v-for="option in roleOptions"
                                            :key="option.id"
                                            :value="option"
                                            as="template"
                                            v-slot="{ active, selected }"
                                        >
                                            <li
                                                :class="[
                                                    active
                                                        ? 'bg-indigo-600 text-white'
                                                        : 'text-gray-900',
                                                    'cursor-pointer select-none relative py-2 pl-3 pr-9 list-none',
                                                ]"
                                            >
                                                <span
                                                    :class="[
                                                        selected
                                                            ? 'font-semibold'
                                                            : 'font-normal',
                                                        'block truncate',
                                                    ]"
                                                >
                                                    {{ option.name }}
                                                </span>
                                                <span
                                                    v-if="selected"
                                                    :class="[
                                                        active
                                                            ? 'text-white'
                                                            : 'text-indigo-600',
                                                        'absolute inset-y-0 right-0 flex items-center pr-3',
                                                    ]"
                                                >
                                                    <svg
                                                        class="w-5 h-5"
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
                                                </span>
                                            </li>
                                        </ListboxOption>
                                    </ListboxOptions>
                                </transition>
                            </div>
                        </Listbox>
                    </div>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="bg-gray-50 border-b border-gray-200">
                            <th
                                class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"
                            >
                                #
                            </th>
                            <th
                                class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"
                            >
                                Username
                            </th>
                            <th
                                class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"
                            >
                                Email
                            </th>
                            <th
                                class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"
                            >
                                Role
                            </th>
                            <th
                                class="px-6 py-4 text-center text-xs font-medium text-gray-500 uppercase tracking-wider"
                            >
                                Actions
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <tr
                            v-for="(user, number) in users.data"
                            :key="user.id"
                            class="hover:bg-gray-50 transition-colors group"
                        >
                            <td
                                class="px-6 py-4 whitespace-nowrap text-gray-500"
                            >
                                {{ number + 1 }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <div
                                        class="h-8 w-8 rounded-full bg-indigo-100 flex items-center justify-center"
                                    >
                                        <span
                                            class="text-indigo-600 font-medium text-sm"
                                        >
                                            {{
                                                user.username
                                                    .charAt(0)
                                                    .toUpperCase()
                                            }}
                                        </span>
                                    </div>
                                    <div class="ml-3">
                                        <p class="font-medium text-gray-900">
                                            {{ user.username }}
                                        </p>
                                    </div>
                                </div>
                            </td>
                            <td
                                class="px-6 py-4 whitespace-nowrap text-gray-600"
                            >
                                {{ user.email }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex flex-wrap gap-1">
                                    <span
                                        v-for="role in user.roles"
                                        :key="role.id"
                                        class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium"
                                        :class="{
                                            'bg-purple-100 text-purple-800':
                                                role.role_name === 'admin',
                                            'bg-blue-100 text-blue-800':
                                                role.role_name ===
                                                'project_manager',
                                            'bg-blue-100 text-yellow-800':
                                                role.role_name ===
                                                'auditor',
                                            'bg-emerald-100 text-emerald-800':
                                                role.role_name === 'staff',
                                        }"
                                    >
                                        {{ formatRole(role.role_name) }}
                                    </span>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div
                                    class="flex items-center justify-center gap-6"
                                >
                                    <Link
                                        :href="
                                            route('admin.users.edit', user.id)
                                        "
                                        class="text-gray-600 hover:text-indigo-600 transition-colors"
                                    >
                                        <svg
                                            class="h-4 w-4"
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="2"
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                        >
                                            <path
                                                d="M11 3.99998H6.8C5.11984 3.99998 4.27976 3.99998 3.63803 4.32696C3.07354 4.61458 2.6146 5.07353 2.32698 5.63801C2 6.27975 2 7.11983 2 8.79998V17.2C2 18.8801 2 19.7202 2.32698 20.362C2.6146 20.9264 3.07354 21.3854 3.63803 21.673C4.27976 22 5.11984 22 6.8 22H15.2C16.8802 22 17.7202 22 18.362 21.673C18.9265 21.3854 19.3854 20.9264 19.673 20.362C20 19.7202 20 18.8801 20 17.2V13M7.99997 16H9.67452C10.1637 16 10.4083 16 10.6385 15.9447C10.8425 15.8957 11.0376 15.8149 11.2166 15.7053C11.4184 15.5816 11.5914 15.4086 11.9373 15.0627L21.5 5.49998C22.3284 4.67156 22.3284 3.32841 21.5 2.49998C20.6716 1.67156 19.3284 1.67155 18.5 2.49998L8.93723 12.0627C8.59133 12.4086 8.41838 12.5816 8.29469 12.7834C8.18504 12.9624 8.10423 13.1574 8.05523 13.3615C7.99997 13.5917 7.99997 13.8363 7.99997 14.3255V16Z"
                                            />
                                        </svg>
                                    </Link>
                                    <button
                                        @click="deleteUsers(user)"
                                        class="text-gray-600 hover:text-red-600 transition-colors"
                                    >
                                        <svg
                                            class="h-4 w-4"
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="2"
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                        >
                                            <path
                                                d="M16 6V5.2C16 4.0799 16 3.51984 15.782 3.09202C15.5903 2.71569 15.2843 2.40973 14.908 2.21799C14.4802 2 13.9201 2 12.8 2H11.2C10.0799 2 9.51984 2 9.09202 2.21799C8.71569 2.40973 8.40973 2.71569 8.21799 3.09202C8 3.51984 8 4.0799 8 5.2V6M3 6H21M19 6V17.2C19 18.8802 19 19.7202 18.673 20.362C18.3854 20.9265 17.9265 21.3854 17.362 21.673C16.7202 22 15.8802 22 14.2 22H9.8C8.11984 22 7.27976 22 6.63803 21.673C6.07354 21.3854 5.6146 20.9265 5.32698 20.362C5 19.7202 5 18.8802 5 17.2V6"
                                            />
                                        </svg>
                                    </button>
                                </div>
                            </td>
                        </tr>

                        <tr v-if="users.data.length === 0">
                            <td colspan="5" class="px-6 py-12 text-center">
                                <svg
                                    class="mx-auto h-12 w-12 text-gray-400"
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
                                <h3
                                    class="mt-2 text-sm font-medium text-gray-900"
                                >
                                    No users found
                                </h3>
                                <p class="mt-1 text-sm text-gray-500">
                                    Get started by creating a new user.
                                </p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div
                v-if="users.links && users.links.length > 3"
                class="px-6 py-4 border-t border-gray-200 bg-gray-50/50"
            >
                <div class="flex items-center justify-between">
                    <p class="text-sm text-gray-500">
                        Showing
                        <span class="font-medium">{{ users.from || 0 }}</span>
                        to
                        <span class="font-medium">{{ users.to || 0 }}</span> of
                        <span class="font-medium">{{ users.total || 0 }}</span>
                        results
                    </p>
                    <div class="flex gap-2">
                        <template v-for="link in users.links" :key="link.label">
                            <Link
                                v-if="link.url"
                                :href="link.url"
                                v-html="link.label"
                                class="px-3 py-2 rounded-lg text-sm font-medium transition-colors"
                                :class="[
                                    link.active
                                        ? 'bg-indigo-600 text-white'
                                        : 'text-gray-700 hover:bg-gray-100',
                                ]"
                            />
                            <span
                                v-else
                                v-html="link.label"
                                class="px-3 py-2 rounded-lg text-sm font-medium text-gray-300 cursor-not-allowed"
                            />
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </AppSidebar>
</template>
