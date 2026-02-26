<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const title = computed(() => props.project?.project_name);

const props = defineProps({
    project: Object,
});


</script>

<template>
    <Head :title="title"/>

</template>
