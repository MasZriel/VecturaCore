<script setup>
import { ref } from "vue";
import { Link } from "@inertiajs/vue3";

const isOpenMenu = ref(false);
</script>

<template>
    <nav
        class="flex items-center justify-between h-12 2xl:h-32 px-12 2xl:px-12 py-8 fixed top-0 left-0 2xl:left-24 right-0 z-[1000] max-w-8xl"
    >
        <Link :href="route('welcome')" class="z-[1002]">
            <img
                class="h-24 md:h-36 lg:h-40 2xl:h-40 2xl:w-40"
                src="/assets/img/flexicons.png"
                alt="vecturacore"
            />
        </Link>

        <div class="hidden md:flex items-center gap-6 mr-0 2xl:mr-24">
            <Link
                :href="route('login')"
                prefetch
                class="text-lg font-semibold hover:text-gray-600 transition-colors"
            >
                Login
            </Link>
            <Link
                :href="route('register')"
                prefetch
                class="group flex items-center bg-black rounded-lg text-white px-5 py-2 text-lg font-semibold transition-all duration-300"
            >
                Sign Up
                <div
                    class="max-w-0 opacity-0 group-hover:max-w-[30px] group-hover:opacity-100 group-hover:ml-2 transition-all duration-500 ease-in-out overflow-hidden flex items-center"
                >
                    <svg
                        class="h-6 w-6 transform rotate-0 group-hover:-rotate-45 transition-transform duration-500"
                        viewBox="0 0 24 24"
                        fill="none"
                        xmlns="http://www.w3.org"
                    >
                        <path
                            d="M7 7L17 17M17 17V7M17 17H7"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        />
                    </svg>
                </div>
            </Link>
        </div>

        <button
            @click="isOpenMenu = !isOpenMenu"
            class="md:hidden fixed right-12 z-[1002] w-8 h-8 flex items-center justify-center focus:outline-none"
            aria-label="Menu"
        >
            <div class="relative w-6 h-5">
                <span
                    class="absolute block h-0.5 w-6 bg-black transform transition-all duration-300 ease-in-out"
                    :class="
                        isOpenMenu ? 'rotate-45 translate-y-2' : 'translate-y-0'
                    "
                ></span>
                <span
                    class="absolute block h-0.5 w-6 bg-black top-2 transition-all duration-200 ease-in-out"
                    :class="
                        isOpenMenu ? 'opacity-0 -translate-x-2' : 'opacity-100'
                    "
                ></span>
                <span
                    class="absolute block h-0.5 w-6 bg-black transform transition-all duration-300 ease-in-out"
                    :class="
                        isOpenMenu
                            ? '-rotate-45 translate-y-2'
                            : 'translate-y-4'
                    "
                ></span>
            </div>
        </button>

        <Transition
            enter-active-class="transition duration-500 ease-out"
            enter-from-class="opacity-0 -translate-y-full"
            enter-to-class="opacity-100 translate-y-0"
            leave-active-class="transition duration-400 ease-in"
            leave-from-class="opacity-100 translate-y-0"
            leave-to-class="opacity-0 -translate-y-full"
        >
            <div
                v-if="isOpenMenu"
                class="md:hidden fixed inset-0 bg-white z-[1001] flex flex-col items-center justify-center gap-8"
            >
                <Link
                    :href="route('login')"
                    class="text-2xl font-bold"
                    @click="isOpenMenu = false"
                >
                    Login
                </Link>
                <Link
                    :href="route('register')"
                    class="group flex items-center bg-black rounded-xl text-white px-8 py-3 text-2xl font-bold transition-all duration-300"
                    @click="isOpenMenu = false"
                >
                    Sign Up
                    <div
                        class="max-w-0 opacity-0 group-hover:max-w-[40px] group-hover:opacity-100 group-hover:ml-3 transition-all duration-500 overflow-hidden"
                    >
                        <svg
                            class="h-8 w-8 transform -rotate-45"
                            viewBox="0 0 24 24"
                            fill="none"
                            xmlns="http://www.w3.org"
                        >
                            <path
                                d="M7 7L17 17M17 17V7M17 17H7"
                                stroke="currentColor"
                                stroke-width="2.5"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            />
                        </svg>
                    </div>
                </Link>
            </div>
        </Transition>
    </nav>
</template>
