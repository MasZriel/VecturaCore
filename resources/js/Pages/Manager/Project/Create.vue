<script setup>
import { Head, Link, usePage, useForm } from "@inertiajs/vue3";
import AppSidebar from "@/Components/AppSidebar.vue";
import { computed,  } from "vue";

const page = usePage();


const permissions = computed(() => page.props?.auth?.permissions ?? {});

const form = useForm({
    project_name: "",
    description: "",
    start_date: "",
    end_date: "",
});



function submit() {
    form.post(
        route("project.store", {
            role: permissions.value.can_manage_users ? "admin" : "manager",
        }),
    );
}
</script>

<template>
    <Head title="Create Project" />
    <AppSidebar>
        <div class="max-w-4xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
            <div class="mb-8">
                <h1 class="text-2xl font-light text-gray-900 tracking-tight">
                    Create New Project
                </h1>
                <p class="text-sm text-gray-500 mt-1">
                    Add a new project to the system
                </p>
            </div>

            <div
                class="bg-white rounded-lg border border-gray-200 shadow-sm overflow-hidden"
            >
                <form @submit.prevent="submit" class="divide-y divide-gray-200">
                    <div class="p-6 space-y-6">
                        <h2
                            class="text-xs font-semibold text-gray-400 uppercase tracking-wider"
                        >
                            Project Information
                        </h2>

                        <div class="relative">
                            <input
                                id="project_name"
                                type="text"
                                v-model="form.project_name"
                                class="peer w-full h-12 px-4 text-gray-900 bg-white border border-gray-300 rounded-lg focus:outline-none focus:border-gray-600 focus:ring-1 focus:ring-gray-600 transition-colors text-sm"
                                :class="{
                                    'border-red-500': form.errors.project_name,
                                }"
                                placeholder=" "
                            />
                            <label
                                for="project_name"
                                class="absolute text-sm text-gray-500 duration-200 ease-in-out transform -translate-y-3 scale-75 top-3 z-10 origin-[0] bg-white px-2 peer-placeholder-shown:scale-100 peer-placeholder-shown:translate-y-0 peer-placeholder-shown:top-3 peer-focus:px-2 peer-focus:-translate-y-3 peer-focus:scale-75 peer-focus:top-3 left-3 transition-all"
                                :class="{
                                    'text-red-500': form.errors.project_name,
                                }"
                            >
                                Project Name
                            </label>
                            <p
                                v-if="form.errors.project_name"
                                class="mt-1 text-xs text-red-500"
                            >
                                {{ form.errors.project_name }}
                            </p>
                        </div>

                        <div class="relative">
                            <textarea
                                id="description"
                                v-model="form.description"
                                rows="4"
                                class="peer w-full px-4 py-3 text-gray-900 bg-white border border-gray-300 rounded-lg focus:outline-none focus:border-gray-600 focus:ring-1 focus:ring-gray-600 transition-colors text-sm resize-none"
                                :class="{
                                    'border-red-500': form.errors.description,
                                }"
                                placeholder=" "
                            ></textarea>
                            <label
                                for="description"
                                class="absolute text-sm text-gray-500 duration-200 ease-in-out transform -translate-y-3 scale-75 top-3 z-10 origin-[0] bg-white px-2 peer-placeholder-shown:scale-100 peer-placeholder-shown:translate-y-0 peer-placeholder-shown:top-3 peer-focus:px-2 peer-focus:-translate-y-3 peer-focus:scale-75 peer-focus:top-3 left-3 transition-all"
                                :class="{
                                    'text-red-500': form.errors.description,
                                }"
                            >
                                Description
                            </label>
                            <p
                                v-if="form.errors.description"
                                class="mt-1 text-xs text-red-500"
                            >
                                {{ form.errors.description }}
                            </p>
                        </div>
                    </div>

                    <div class="p-6 space-y-6">
                        <h2
                            class="text-xs font-semibold text-gray-400 uppercase tracking-wider"
                        >
                            Project Timeline
                        </h2>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div class="relative">
                                <input
                                    id="start_date"
                                    type="date"
                                    v-model="form.start_date"
                                    class="peer w-full h-12 px-4 text-gray-900 bg-white border border-gray-300 rounded-lg focus:outline-none focus:border-gray-600 focus:ring-1 focus:ring-gray-600 transition-colors text-sm"
                                    :class="{
                                        'border-red-500':
                                            form.errors.start_date,
                                    }"
                                    placeholder=" "
                                />
                                <label
                                    for="start_date"
                                    class="absolute text-sm text-gray-500 duration-200 ease-in-out transform -translate-y-3 scale-75 top-3 z-10 origin-[0] bg-white px-2 peer-placeholder-shown:scale-100 peer-placeholder-shown:translate-y-0 peer-placeholder-shown:top-3 peer-focus:px-2 peer-focus:-translate-y-3 peer-focus:scale-75 peer-focus:top-3 left-3 transition-all"
                                    :class="{
                                        'text-red-500': form.errors.start_date,
                                    }"
                                >
                                    Start Date
                                </label>
                                <p
                                    v-if="form.errors.start_date"
                                    class="mt-1 text-xs text-red-500"
                                >
                                    {{ form.errors.start_date }}
                                </p>
                            </div>

                            <div class="relative">
                                <input
                                    id="end_date"
                                    type="date"
                                    v-model="form.end_date"
                                    class="peer w-full h-12 px-4 text-gray-900 bg-white border border-gray-300 rounded-lg focus:outline-none focus:border-gray-600 focus:ring-1 focus:ring-gray-600 transition-colors text-sm"
                                    :class="{
                                        'border-red-500': form.errors.end_date,
                                    }"
                                    placeholder=" "
                                />
                                <label
                                    for="end_date"
                                    class="absolute text-sm text-gray-500 duration-200 ease-in-out transform -translate-y-3 scale-75 top-3 z-10 origin-[0] bg-white px-2 peer-placeholder-shown:scale-100 peer-placeholder-shown:translate-y-0 peer-placeholder-shown:top-3 peer-focus:px-2 peer-focus:-translate-y-3 peer-focus:scale-75 peer-focus:top-3 left-3 transition-all"
                                    :class="{
                                        'text-red-500': form.errors.end_date,
                                    }"
                                >
                                    End Date
                                </label>
                                <p
                                    v-if="form.errors.end_date"
                                    class="mt-1 text-xs text-red-500"
                                >
                                    {{ form.errors.end_date }}
                                </p>
                            </div>
                        </div>

                        <p class="text-xs text-gray-400 mt-1">
                            Select the project start and end dates
                        </p>
                    </div>

                    <div
                        class="px-6 py-4 bg-gray-50 flex items-center justify-between"
                    >
                        <Link
                            prefetch
                            :href="
                                route('project.index', {
                                    role: permissions.can_manage_users
                                        ? 'admin'
                                        : 'manager',
                                })
                            "
                            class="text-sm text-gray-600 hover:text-gray-900 transition-colors font-medium"
                        >
                            Cancel
                        </Link>

                        <div class="flex items-center space-x-3">
                            <button
                                type="button"
                                @click="form.reset()"
                                class="px-4 py-2 text-sm text-gray-600 hover:text-gray-900 transition-colors font-medium"
                                v-if="form.isDirty"
                            >
                                Reset
                            </button>

                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="px-6 py-2.5 bg-gray-900 text-white text-sm font-medium hover:bg-gray-800 focus:outline-none focus:ring-2 focus:ring-gray-900 focus:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed transition-all rounded-lg"
                            >
                                <span
                                    v-if="form.processing"
                                    class="flex items-center"
                                >
                                    <svg
                                        class="animate-spin -ml-1 mr-2 h-4 w-4 text-white"
                                        fill="none"
                                        viewBox="0 0 24 24"
                                    >
                                        <circle
                                            class="opacity-25"
                                            cx="12"
                                            cy="12"
                                            r="10"
                                            stroke="currentColor"
                                            stroke-width="4"
                                        ></circle>
                                        <path
                                            class="opacity-75"
                                            fill="currentColor"
                                            d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
                                        ></path>
                                    </svg>
                                    Creating...
                                </span>
                                <span v-else>Create Project</span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            <p class="text-xs text-gray-400 mt-4 text-center">
                All fields are required
            </p>
        </div>
    </AppSidebar>
</template>

<style scoped>
.peer:placeholder-shown ~ label {
    font-size: 0.875rem;
    top: 0.75rem;
    transform: translateY(0) scale(1);
    background-color: transparent;
    padding-left: 0.5rem;
    padding-right: 0.5rem;
    z-index: 5;
}

.peer:focus ~ label,
.peer:not(:placeholder-shown) ~ label {
    top: 0rem;
    transform: translateY(-50%) scale(0.85);
    background-color: white;
    padding-left: 0.5rem;
    padding-right: 0.5rem;
    font-size: 0.875rem;
    z-index: 10;
}

.peer:focus ~ label {
    color: #4b5563;
}

input:focus,
select:focus,
textarea:focus {
    outline: none;
    border-color: #4b5563;
    box-shadow: 0 0 0 1px #4b5563;
}

input,
label,
textarea {
    transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
}

input[type="date"] {
    color-scheme: light;
}

input[type="date"]::-webkit-calendar-picker-indicator {
    opacity: 0.5;
    cursor: pointer;
}

input[type="date"]::-webkit-calendar-picker-indicator:hover {
    opacity: 1;
}

*:not(input):not(label):not(textarea) {
    transition: none;
}
</style>
