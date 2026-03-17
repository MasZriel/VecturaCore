<script setup>
import { Link } from "@inertiajs/vue3";
import ApplicationLogo from "@/Components/ApplicationLogo.vue";
import { ref } from "vue";


const email = ref("");
</script>

<template>
    <footer class="relative">
        <div class="bg-gray-50 pt-32 pb-16 md:rounded-t-[5rem]">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex justify-center mb-24">
                    <div
                        class="bg-gradient-to-br from-gray-900 to-gray-800 rounded-3xl md:rounded-[4rem] w-full lg:w-4/5 p-8 md:p-16 shadow-2xl"
                    >
                        <div
                            class="grid grid-cols-1 justify-items-center gap-6 md:gap-8"
                        >
                            <h1
                                class="text-white text-3xl md:text-4xl lg:text-5xl font-bold text-center max-w-3xl leading-tight"
                            >
                                Ready to transform your project management?
                            </h1>
                            <p
                                class="text-gray-300 text-center max-w-2xl text-lg"
                            >
                                Join thousands of teams already using our
                                platform to streamline their workflow.
                            </p>
                            <Link
                                :href="route('register')"
                                class="group bg-white text-gray-900 font-semibold px-8 py-4 rounded-full hover:bg-gray-100 transition-all duration-300 shadow-lg hover:shadow-xl flex items-center gap-2"
                            >
                                Get Started Now
                                <svg
                                    class="w-5 h-5 group-hover:translate-x-1 transition-transform"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M17 8l4 4m0 0l-4 4m4-4H3"
                                    />
                                </svg>
                            </Link>
                        </div>
                    </div>
                </div>

                <div
                    class="flex flex-col md:flex-row items-center justify-between gap-8 pb-12 border-b border-gray-200"
                >
                    <div class="text-center md:text-left">
                        <ApplicationLogo class="mb-4 translate-x-24 md:translate-x-0" />
                        <p class="text-gray-500 text-sm max-w-xs">
                            Modern platform for modern teams. Built for
                            enterprises that demand security and performance.
                        </p>
                    </div>

                    <div class="w-full md:w-auto">
                        <div class="text-center md:text-left mb-3">
                            <h3
                                class="text-sm font-semibold text-gray-900 mb-1"
                            >
                                Subscribe to our newsletter
                            </h3>
                            <p class="text-xs text-gray-500">
                                Get the latest updates about features, releases,
                                and company news.
                            </p>
                        </div>

                        <form class="flex flex-col sm:flex-row gap-3">
                            <div class="relative flex-1">
                                <input
                                    type="email"
                                    v-model="email"
                                    placeholder="Enter your email"
                                    class="w-full sm:w-72 px-5 py-4 bg-white rounded-xl border border-gray-200 focus:outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100 transition-all"
                                    required
                                />
                            </div>
                            <button
                                type="submit"
                                class="px-6 py-4 bg-gray-900 text-white font-semibold rounded-xl hover:bg-gray-800 transition-colors whitespace-nowrap shadow-md hover:shadow-lg flex items-center justify-center gap-2"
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
                                        d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"
                                    />
                                </svg>
                                Subscribe
                            </button>
                        </form>

                        <p
                            class="text-xs text-gray-400 mt-3 text-center md:text-left flex items-center gap-1"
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
                                    d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"
                                />
                            </svg>
                            No spam, unsubscribe anytime
                        </p>
                    </div>
                </div>

                <div
                    class="flex flex-col md:flex-row justify-between items-center gap-6 pt-8"
                >
                    <div class="flex space-x-4">
                        <a
                            href="https://www.linkedin.com/in/azril-fathan-fadlilah-4a1a98381/"
                            class="w-10 h-10 bg-gray-200 rounded-full flex items-center justify-center text-gray-600 hover:bg-[#0077b5] hover:text-white transition-all"
                            aria-label="LinkedIn"
                        >
                            <svg
                                class="w-5 h-5"
                                fill="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    d="M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433c-1.144 0-2.063-.926-2.063-2.065 0-1.138.92-2.063 2.063-2.063 1.14 0 2.064.925 2.064 2.063 0 1.139-.925 2.065-2.064 2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.222 0h.003z"
                                />
                            </svg>
                        </a>

                        <a
                            href="#"
                            class="w-10 h-10 bg-gray-200 rounded-full flex items-center justify-center text-gray-600 hover:bg-[#1DA1F2] hover:text-white transition-all"
                            aria-label="Twitter"
                        >
                            <svg
                                class="w-5 h-5"
                                fill="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    d="M23.953 4.57a10 10 0 01-2.825.775 4.958 4.958 0 002.163-2.723c-.951.555-2.005.959-3.127 1.184a4.92 4.92 0 00-8.384 4.482C7.69 8.095 4.067 6.13 1.64 3.162a4.822 4.822 0 00-.666 2.475c0 1.71.87 3.213 2.188 4.096a4.904 4.904 0 01-2.228-.616v.06a4.923 4.923 0 003.946 4.827 4.996 4.996 0 01-2.212.085 4.937 4.937 0 004.604 3.417 9.868 9.868 0 01-6.102 2.104c-.39 0-.779-.023-1.17-.067a13.995 13.995 0 0021.774-3.432c2.612-4.952 1.574-9.186-.02-11.881z"
                                />
                            </svg>
                        </a>
                        <a
                            href="https://www.instagram.com/secrets_.21/"
                            class="w-10 h-10 bg-gray-200 rounded-full flex items-center justify-center text-gray-600 hover:bg-[#1DA1F2] hover:text-white transition-all"
                            aria-label="Instagram"
                        >
                            <svg
                                class="w-5 h-5"
                                fill="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zM5.838 12a6.162 6.162 0 1112.324 0 6.162 6.162 0 01-12.324 0zM12 16a4 4 0 110-8 4 4 0 010 8zm4.965-10.405a1.44 1.44 0 112.881.001 1.44 1.44 0 01-2.881-.001z"
                                />
                            </svg>
                        </a>
                    </div>

                    <p class="text-sm text-gray-400">
                        &copy; {{ new Date().getFullYear() }} VecturaCore. All
                        rights reserved.
                    </p>
                </div>
            </div>
        </div>
    </footer>
</template>
