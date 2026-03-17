<script setup>
import { Head, Link } from "@inertiajs/vue3";
import Nav from "@/Components/Nav.vue";
import Footer from "@/Components/Footer.vue";
import { ref } from "vue";

const namePage = "Welcome";

const showModal = ref(false);
</script>

<template>
    <Head :title="namePage" />
    <div class="min-h-screen bg-white">
        <Nav />

        <section class="relative pt-44 pb-32 overflow-hidden">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="grid lg:grid-cols-2 gap-12 items-center">
                    <div class="text-center lg:text-left">
                        <h1
                            class="text-4xl sm:text-5xl lg:text-6xl font-bold text-gray-900 tracking-tight mb-6"
                        >
                            Build Better
                            <span class="text-blue-600">Digital Products</span>
                        </h1>
                        <p
                            class="text-lg text-gray-600 mb-8 max-w-2xl mx-auto lg:mx-0"
                        >
                            Streamline your workflow with our powerful platform.
                            Designed for modern teams who want to ship faster
                            and build better.
                        </p>
                        <div
                            class="flex flex-col sm:flex-row gap-4 justify-center lg:justify-start"
                        >
                            <Link
                                :href="route('register')"
                                class="px-8 py-4 bg-gray-900 text-white font-semibold rounded-xl hover:bg-gray-800 transition-colors duration-200 shadow-lg hover:shadow-xl"
                            >
                                Get Started
                            </Link>
                            <button
                                @click="showModal = true"
                                class="px-8 py-4 bg-white text-gray-900 font-semibold rounded-xl border-2 border-gray-200 hover:border-gray-300 hover:bg-gray-50 transition-all duration-200 flex items-center justify-center gap-2"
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
                                        d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"
                                    />
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                                    />
                                </svg>
                                Watch Demo
                            </button>
                        </div>
                    </div>

                    <div
                        v-if="showModal"
                        class="fixed inset-0 z-50 flex items-center justify-center bg-black/70"
                        @click.self="showModal = false"
                    >
                        <div class="relative w-full max-w-3xl mx-4">
                            <button
                                @click="showModal = false"
                                class="absolute -top-10 right-0 text-white text-3xl"
                            >
                                &times;
                            </button>
                            <div class="relative pt-[56.25%]">
                                <iframe
                                    class="absolute inset-0 w-full h-full rounded-xl"
                                    src="https://youtube.com/embed/g4d87r15MtQ?si=oMRN9SByvf5U3Q2G"
                                    frameborder="0"
                                    allow="autoplay; encrypted-media"
                                    allowfullscreen
                                ></iframe>
                            </div>
                        </div>
                    </div>

                    <div class="relative">
                        <div class="grid grid-cols-2 gap-6">
                            <div class="space-y-6">
                                <div
                                    class="bg-yellow-50 p-6 rounded-2xl rotate-[-1deg] shadow-sm hover:shadow-md hover:rotate-0 transition-all duration-300 border border-yellow-100"
                                >
                                    <div class="flex items-start gap-3">
                                        <div
                                            class="w-8 h-8 bg-yellow-200 rounded-lg flex-shrink-0"
                                        ></div>
                                        <div class="flex-1">
                                            <div
                                                class="h-3 w-24 bg-yellow-200 rounded mb-2"
                                            ></div>
                                            <div
                                                class="h-2 w-full bg-yellow-100 rounded"
                                            ></div>
                                            <div
                                                class="h-2 w-3/4 bg-yellow-100 rounded mt-1"
                                            ></div>
                                        </div>
                                    </div>
                                </div>

                                <div
                                    class="bg-blue-50 p-6 rounded-2xl rotate-[1deg] shadow-sm hover:shadow-md hover:rotate-0 transition-all duration-300 border border-blue-100"
                                >
                                    <div class="space-y-3">
                                        <div class="flex gap-2">
                                            <div
                                                class="w-6 h-6 bg-blue-200 rounded-full"
                                            ></div>
                                            <div
                                                class="w-6 h-6 bg-blue-200 rounded-full"
                                            ></div>
                                            <div
                                                class="w-6 h-6 bg-blue-200 rounded-full"
                                            ></div>
                                        </div>
                                        <div
                                            class="h-2 w-full bg-blue-100 rounded"
                                        ></div>
                                        <div
                                            class="h-2 w-5/6 bg-blue-100 rounded"
                                        ></div>
                                        <div
                                            class="h-2 w-4/6 bg-blue-100 rounded"
                                        ></div>
                                    </div>
                                </div>
                            </div>

                            <div class="space-y-6 mt-12">
                                <div
                                    class="bg-emerald-50 p-6 rounded-2xl rotate-[-2deg] shadow-sm hover:shadow-md hover:rotate-0 transition-all duration-300 border border-emerald-100"
                                >
                                    <div class="flex items-center gap-3 mb-4">
                                        <div
                                            class="w-10 h-10 bg-emerald-200 rounded-xl"
                                        ></div>
                                        <div>
                                            <div
                                                class="h-3 w-20 bg-emerald-200 rounded mb-1"
                                            ></div>
                                            <div
                                                class="h-2 w-16 bg-emerald-100 rounded"
                                            ></div>
                                        </div>
                                    </div>
                                    <div class="space-y-2">
                                        <div
                                            class="h-2 w-full bg-emerald-100 rounded"
                                        ></div>
                                        <div
                                            class="h-2 w-5/6 bg-emerald-100 rounded"
                                        ></div>
                                    </div>
                                </div>

                                <div
                                    class="bg-purple-50 p-5 rounded-2xl rotate-[2deg] shadow-sm hover:shadow-md hover:rotate-0 transition-all duration-300 border border-purple-100"
                                >
                                    <div class="flex gap-2 mb-3">
                                        <div
                                            class="w-2 h-2 bg-purple-200 rounded-full"
                                        ></div>
                                    </div>
                                    <div class="space-y-2">
                                        <div
                                            class="h-2 w-full bg-purple-100 rounded"
                                        ></div>
                                        <div
                                            class="h-2 w-4/5 bg-purple-100 rounded"
                                        ></div>
                                    </div>
                                </div>

                                <div
                                    class="bg-rose-50 p-4 rounded-xl rotate-[-1deg] shadow-sm hover:shadow-md hover:rotate-0 transition-all duration-300 border border-rose-100"
                                >
                                    <div
                                        class="flex items-center justify-between mb-2"
                                    >
                                        <div
                                            class="w-4 h-4 bg-rose-200 rounded"
                                        ></div>
                                        <div class="flex gap-1">
                                            <div
                                                class="w-1 h-1 bg-rose-200 rounded-full"
                                            ></div>
                                            <div
                                                class="w-1 h-1 bg-rose-200 rounded-full"
                                            ></div>
                                        </div>
                                    </div>
                                    <div
                                        class="h-2 w-full bg-rose-100 rounded mb-1"
                                    ></div>
                                    <div
                                        class="h-2 w-3/4 bg-rose-100 rounded"
                                    ></div>
                                </div>
                            </div>
                        </div>

                        <div
                            class="absolute top-2 right-8 w-4 h-4 bg-gray-300 rounded-full rotate-45 shadow-sm"
                        ></div>
                        <div
                            class="absolute bottom-12 left-4 w-3 h-3 bg-gray-300 rounded-full rotate-12 shadow-sm"
                        ></div>
                    </div>
                </div>
            </div>
        </section>

        <section class="py-24 bg-gray-50">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="text-center mb-16">
                    <h2
                        class="text-3xl sm:text-4xl font-bold text-gray-900 mb-4"
                    >
                        Everything you need to succeed
                    </h2>
                    <p class="text-lg text-gray-600 max-w-2xl mx-auto">
                        Powerful features that help you build better products
                        faster
                    </p>
                </div>

                <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-8">
                    <div
                        v-for="i in 4"
                        :key="i"
                        class="bg-white p-6 rounded-2xl shadow-sm hover:shadow-md transition-shadow duration-200"
                    >
                        <div
                            class="w-12 h-12 bg-blue-100 rounded-xl mb-4"
                        ></div>
                        <h3 class="text-xl font-semibold text-gray-900 mb-2">
                            Feature Title
                        </h3>
                        <p class="text-gray-600">
                            Lorem ipsum dolor sit amet, consectetur adipiscing
                            elit.
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <section class="pb-24 py-24">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="grid lg:grid-cols-3 gap-8">
                    <div
                        class="lg:col-span-2 bg-gray-900 text-white p-8 rounded-3xl"
                    >
                        <div class="h-48 bg-gray-800 rounded-2xl mb-6"></div>
                        <h3 class="text-2xl font-bold mb-3">
                            Main Feature Highlight
                        </h3>
                        <p class="text-gray-300 mb-4">
                            Discover how our platform can transform your
                            workflow
                        </p>
                        <Link
                            :href="route('register')"
                            class="text-blue-400 font-semibold hover:text-blue-300 transition-colors"
                        >
                            Learn more →
                        </Link>
                    </div>

                    <div class="bg-gray-100 p-8 rounded-3xl">
                        <div
                            class="w-16 h-16 bg-gray-200 rounded-2xl mb-4"
                        ></div>
                        <h3 class="text-xl font-bold text-gray-900 mb-2">
                            Quick Integration
                        </h3>
                        <p class="text-gray-600 mb-4">
                            Connect with your favorite tools in minutes
                        </p>
                        <div class="flex gap-2">
                            <div
                                v-for="j in 3"
                                :key="j"
                                class="w-10 h-10 bg-gray-200 rounded-lg"
                            ></div>
                        </div>
                    </div>
                </div>

                <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-8 mt-8">
                    <div
                        v-for="i in 4"
                        :key="i"
                        class="bg-gray-50 p-6 rounded-2xl"
                    >
                        <div
                            class="w-10 h-10 bg-gray-200 rounded-lg mb-3"
                        ></div>
                        <h4 class="font-semibold text-gray-900 mb-2">
                            Feature {i}
                        </h4>
                        <p class="text-sm text-gray-600">
                            Brief description of this amazing feature
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <Footer />
    </div>
</template>

<style scoped>
@keyframes fadeIn {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

section {
    animation: fadeIn 0.6s ease-out forwards;
}
</style>
