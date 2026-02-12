<script setup>
import { Link } from "@inertiajs/vue3";
</script>

<template>
    <nav class="flex items-center justify-between px-12 py-10  fixed top-0 left-0 right-0 z-[99999] ">
        <div class="flex items-center">
            <Link :href="route('welcome')" class="absolute left-16 z-[1000000]">
                <img
                    class="h-32 w-full"
                    src="/assets/img/icons.png"
                    alt="vecturacore"
                />
            </Link>
        </div>
        <div class="flex items-center gap-4">
            <Link :href="route('login')" class="text-lg font-semibold"
                >Login</Link
            >
            <Link :href="route('register')" class="bg-[#694F5D] py-1 px-4 text-lg font-semibold  text-white"
                >Sign Up</Link
            >
    </div>
    </nav>
</template>
