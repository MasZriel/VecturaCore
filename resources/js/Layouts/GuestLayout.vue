<script setup>
import { Link } from "@inertiajs/vue3";
import women from "@/Components/assets/svg/women.svg";
import clock from "@/Components/assets/svg/clock.svg";
import vas from "@/Components/assets/svg/vas.svg";
import bookself from "@/Components/assets/svg/bookself.svg";
import man from "@/Components/assets/svg/man.svg";
import ac from "@/Components/assets/svg/ac.svg";
import rakbooks from "@/Components/assets/svg/rakbooks.svg";
</script>

<template>
    <div class="relative ">
        <div
            class="flex min-h-screen flex-col items-center  bg-gray-100 pt-0 sm:justify-center md:pt-6"
        >

            <div class="absolute border-b-2 w-[90%] h-[80%] bottom-16"></div>
            <img
                :src="women"
                alt="women"
                class="hidden lg:block absolute h-[38%] lg:right-12 2xl:right-32 bottom-12 "
            />
            <img
                :src="bookself"
                alt="bookself"
                class="absolute bottom-96 right-20"
            />
            <img
                :src="clock"
                alt="clock"
                class="hidden md:block absolute md:right-12 lg:right-40 2xl:right-96 top-12"
            />
            <img
                :src="vas"
                alt="vas"
                class="absolute h-32 md:right-12 lg:right-0 2xl:right-20 bottom-12"
            />
            <img :src="man" alt="man" class="hidden md:hidden lg:block absolute h-[50%] lg:w-[32%] lg:left-12 2xl:left-32 bottom-12">

            <img :src="ac" alt="ac" class="hidden md:hidden lg:block absolute h-16  lg:left-10 2xl:left-32  lg:top-32 2xl:top-64">
            <img :src="rakbooks" alt="rakbooks" class="hidden md:block lg:hidden 2xl:hidden absolute h-96 bottom-12 left-12">

            <div
                class="mt-0 md:mt-6 w-full overflow-hidden bg-white shadow-lg px-12 py-20 sm:max-w-md md:rounded-[80px] z-10"
            >
                <slot />
            </div>
        </div>
    </div>
</template>
