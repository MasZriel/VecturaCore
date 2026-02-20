<script setup>
import { ref } from "vue";
import { Link, usePage } from "@inertiajs/vue3";
import AppSideLogo from "@/Components/AppSideLogo.vue";

const openProfile = ref(false);
const { auth } = usePage().props;
</script>

<template>
    <div class="flex h-screen bg-gray-50">
        <aside
            class="w-20 bg-white border-r border-gray-200 flex flex-col items-center py-6"
        >
            <div class="mb-10">
                <AppSideLogo class="w-10 h-auto" />
            </div>

            <nav class="flex flex-col space-y-6">
                <Link
                    v-for="n in 4"
                    :key="n"
                    href="#"
                    class="p-3 rounded-xl transition-colors duration-200 text-gray-400 hover:bg-gray-100 hover:text-gray-900 group"
                >
                    <svg
                        class="w-6 h-6"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    >
                        <path
                            d="M20 21C20 19.6044 20 18.9067 19.8278 18.3389C19.44 17.0605 18.4395 16.06 17.1611 15.6722C16.5933 15.5 15.8956 15.5 14.5 15.5H9.5C8.10444 15.5 7.40665 15.5 6.83886 15.6722C5.56045 16.06 4.56004 17.0605 4.17224 18.3389C4 18.9067 4 19.6044 4 21M16.5 7.5C16.5 9.98528 14.4853 12 12 12C9.51472 12 7.5 9.98528 7.5 7.5C7.5 5.01472 9.51472 3 12 3C14.4853 3 16.5 5.01472 16.5 7.5Z"
                        />
                    </svg>
                </Link>
            </nav>
        </aside>

        <div class="flex-1 flex flex-col">
            <header
                class="h-16 bg-white border-b border-gray-200 px-8 flex items-center justify-end"
            >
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
                            class="w-10 h-10 rounded-full bg-gray-900 overflow-hidden"
                        >
                            <img src="https://ui-avatars.com" alt="Profile" />
                        </button>

                        <div
                            v-if="openProfile"
                            class="absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-lg border z-50"
                        >
                            <div class="p-3 border-b">
                                <p class="font-semibold text-sm">
                                    {{ auth.user.username }}
                                </p>
                                <p class="text-xs text-gray-500">
                                    {{ auth.user.email }}
                                </p>
                            </div>
                            <Link
                                href="/profile"
                                class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100"
                            >
                                Profile
                            </Link>
                            <Link
                                href="/settings"
                                class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100"
                            >
                                Settings
                            </Link>
                            <Link
                                :href="route('admin.approval')"
                                class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100"
                            >
                                Notice
                            </Link>
                            <Link
                                href="/logout"
                                method="post"
                                as="button"
                                class="block w-full text-left px-4 py-2 text-sm text-red-600 hover:bg-gray-100"
                            >
                                Logout
                            </Link>
                        </div>
                    </div>
                </div>
            </header>
            <main class="flex-1 overflow-y-auto">
                <slot />
            </main>
        </div>
    </div>
</template>
