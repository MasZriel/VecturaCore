<script setup>
import { Head } from '@inertiajs/vue3';
import Nav from '@/Components/Nav.vue';
const namePage = 'Welcome';

</script>


<template>
    <Head :title="namePage"></Head>
    <div class="max-w-7xl mx-auto py-12">
        <Nav />

    </div>
</template>
